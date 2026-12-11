<?php
$page_title = 'Reset your password - SkillBridge';
require_once 'config/config.php';
require_once 'includes/password_reset.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$error = '';
$message = '';
$email_input = $_POST['email'] ?? '';
$email = is_string($email_input) ? trim($email_input) : '';
$mail_configured = password_reset_mail_is_configured();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!$mail_configured) {
        $error = 'Password recovery email is not configured yet. Please contact the site administrator.';
    } else {
        try {
            $mailer = create_password_reset_mailer();
        } catch (\PHPMailer\PHPMailer\Exception $exception) {
            error_log('Password reset SMTP connection failed: ' . $exception->getMessage());
            $error = 'Password recovery email is temporarily unavailable. Please try again later or contact support.';
        } catch (RuntimeException $exception) {
            error_log('Password reset email configuration error: ' . $exception->getMessage());
            $error = 'Password recovery email is temporarily unavailable. Please contact support.';
        }

        if ($error === '') {
            $lookup = $conn->prepare("SELECT id, name, email FROM users WHERE email = ? AND status = 'active' LIMIT 1");
            $lookup->bind_param('s', $email);
            $lookup->execute();
            $user = $lookup->get_result()->fetch_assoc();

            if ($user) {
                $cleanup = $conn->prepare("DELETE FROM password_reset_tokens WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");
                $cleanup->execute();

                $limit = $conn->prepare("SELECT COUNT(*) AS request_count
                                         FROM password_reset_tokens
                                         WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
                $limit->bind_param('i', $user['id']);
                $limit->execute();
                $request_count = (int)$limit->get_result()->fetch_assoc()['request_count'];

                if ($request_count < 3) {
                    $token = bin2hex(random_bytes(32));
                    $token_hash = hash('sha256', $token);

                    $conn->begin_transaction();
                    $invalidate = $conn->prepare("UPDATE password_reset_tokens
                                                  SET used_at = NOW()
                                                  WHERE user_id = ? AND used_at IS NULL");
                    $invalidate->bind_param('i', $user['id']);
                    $invalidate->execute();

                    $insert = $conn->prepare("INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                                              VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
                    $insert->bind_param('is', $user['id'], $token_hash);
                    $insert->execute();
                    $conn->commit();

                    $reset_url = SITE_URL . '/reset_password.php?token=' . rawurlencode($token);
                    if (!send_password_reset_email($mailer, $user['email'], $user['name'], $reset_url)) {
                        $revoke = $conn->prepare("UPDATE password_reset_tokens SET used_at = NOW() WHERE token_hash = ?");
                        $revoke->bind_param('s', $token_hash);
                        $revoke->execute();
                    }
                } else {
                    $mailer->smtpClose();
                }
            } else {
                $mailer->smtpClose();
            }

            $message = 'If an active account uses that email address, a reset link may be sent. Check your spam folder; if no email arrives, contact site support.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="referrer" content="no-referrer">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= SITE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="auth-page auth-page--login">
    <header class="auth-header">
        <div class="auth-header__inner">
            <a class="auth-brand" href="<?= SITE_URL ?>/index.php" aria-label="SkillBridge home">
                <svg class="auth-brand__mark" viewBox="0 0 36 36" aria-hidden="true" focusable="false">
                    <circle cx="18" cy="18" r="17"></circle>
                    <path d="M8.5 22.5h19M11 22.5v-2.1a7 7 0 0 1 14 0v2.1M14 22.5v-1.6a4 4 0 0 1 8 0v1.6"></path>
                </svg>
                <span>SkillBridge</span>
            </a>
            <p class="auth-header__action"><a href="<?= SITE_URL ?>/login.php">Back to sign in</a></p>
        </div>
    </header>

    <main class="auth-main auth-main--login">
        <aside class="auth-intro" aria-labelledby="auth-intro-title">
            <div>
                <p class="auth-intro__eyebrow">Account access</p>
                <h1 id="auth-intro-title">Get back to your next step.</h1>
                <p class="auth-intro__copy">We’ll send a secure link to the email address associated with your account.</p>
            </div>
            <p class="auth-intro__footnote">For your protection, reset links expire after one hour and work only once.</p>
        </aside>

        <section class="auth-form-panel" aria-labelledby="forgot-title">
            <div class="auth-form-heading">
                <p class="auth-form-heading__eyebrow">Password recovery</p>
                <h2 id="forgot-title">Forgot your password?</h2>
                <p>Enter your account email and we’ll help you reset it.</p>
            </div>

            <?php if (!$mail_configured): ?>
                <div class="auth-message auth-message--error" role="status">
                    Password recovery email is not configured yet. Please contact the site administrator.
                </div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($message !== ''): ?>
                <div class="auth-message auth-message--success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form class="auth-form" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="auth-field">
                    <label for="email">Email address</label>
                    <input id="email" type="email" name="email" autocomplete="email" required
                           value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <button class="auth-submit" type="submit" <?= !$mail_configured ? 'disabled' : '' ?>>Send reset link</button>
            </form>

            <p class="auth-switch"><a href="<?= SITE_URL ?>/login.php">Return to sign in</a></p>
        </section>
    </main>

    <footer class="auth-footer">
        <span>&copy; <?= date('Y') ?> SkillBridge</span>
        <a href="<?= SITE_URL ?>/register.php">Create an account</a>
    </footer>
</body>
</html>
