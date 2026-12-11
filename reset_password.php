<?php
$page_title = 'Choose a new password - SkillBridge';
require_once 'config/config.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['token'] ?? '')
    : ($_GET['token'] ?? '');
$token_is_valid_format = is_string($token) && preg_match('/^[a-f0-9]{64}$/i', $token);
$token_hash = $token_is_valid_format ? hash('sha256', $token) : '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $password_input = $_POST['password'] ?? '';
    $confirm_input = $_POST['confirm_password'] ?? '';
    $password = is_string($password_input) ? $password_input : '';
    $confirm = is_string($confirm_input) ? $confirm_input : '';

    if (!$token_is_valid_format) {
        $error = 'This reset link is invalid or has expired. Request a new one.';
    } elseif (!is_string($password_input) || !is_string($confirm_input)) {
        $error = 'Enter a valid password and confirmation.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $lookup = $conn->prepare("SELECT user_id
                                  FROM password_reset_tokens
                                  WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                                  LIMIT 1");
        $lookup->bind_param('s', $token_hash);
        $lookup->execute();
        $reset = $lookup->get_result()->fetch_assoc();

        if (!$reset) {
            $error = 'This reset link is invalid or has expired. Request a new one.';
        } else {
            $user_id = (int)$reset['user_id'];
            $password_hash = hash_password($password);

            $conn->begin_transaction();
            $lock = $conn->prepare("SELECT user_id
                                    FROM password_reset_tokens
                                    WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                                    FOR UPDATE");
            $lock->bind_param('s', $token_hash);
            $lock->execute();
            $locked_reset = $lock->get_result()->fetch_assoc();

            if (!$locked_reset || (int)$locked_reset['user_id'] !== $user_id) {
                $conn->rollback();
                $error = 'This reset link is invalid or has expired. Request a new one.';
            } else {
                $update_user = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_user->bind_param('si', $password_hash, $user_id);
                $update_user->execute();

                $revoke = $conn->prepare("UPDATE password_reset_tokens
                                          SET used_at = NOW()
                                          WHERE user_id = ? AND used_at IS NULL");
                $revoke->bind_param('i', $user_id);
                $revoke->execute();
                $conn->commit();

                redirect(SITE_URL . '/login.php?password_reset=1');
            }
        }
    }
}

if (!$success && $token_is_valid_format) {
    $check = $conn->prepare("SELECT id
                             FROM password_reset_tokens
                             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                             LIMIT 1");
    $check->bind_param('s', $token_hash);
    $check->execute();
    $success = $check->get_result()->num_rows === 1;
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
                <h1 id="auth-intro-title">Choose a new password.</h1>
                <p class="auth-intro__copy">Use a password you do not use on other websites.</p>
            </div>
            <p class="auth-intro__footnote">Reset links expire after one hour and can only be used once.</p>
        </aside>

        <section class="auth-form-panel" aria-labelledby="reset-title">
            <div class="auth-form-heading">
                <p class="auth-form-heading__eyebrow">Password recovery</p>
                <h2 id="reset-title">Set a new password</h2>
                <p>Choose a password with at least 6 characters.</p>
            </div>

            <?php if ($success): ?>
                <?php if ($error !== ''): ?>
                    <div class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form class="auth-form" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="auth-field">
                        <label for="password">New password</label>
                        <div class="auth-password-field">
                            <input id="password" type="password" name="password" autocomplete="new-password" minlength="6" required>
                            <button class="auth-password-toggle" type="button" data-password-toggle
                                    aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>
                    <div class="auth-field">
                        <label for="confirm-password">Confirm new password</label>
                        <div class="auth-password-field">
                            <input id="confirm-password" type="password" name="confirm_password" autocomplete="new-password" required>
                            <button class="auth-password-toggle" type="button" data-password-toggle
                                    aria-controls="confirm-password" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>
                    <button class="auth-submit" type="submit">Update password</button>
                </form>
            <?php else: ?>
                <div class="auth-message auth-message--error" role="alert">
                    <?= htmlspecialchars($error !== '' ? $error : 'This reset link is invalid or has expired. Request a new one.', ENT_QUOTES, 'UTF-8') ?>
                </div>
                <p class="auth-switch"><a href="<?= SITE_URL ?>/forgot_password.php">Request another reset link</a></p>
            <?php endif; ?>

            <p class="auth-switch"><a href="<?= SITE_URL ?>/login.php">Return to sign in</a></p>
        </section>
    </main>

    <footer class="auth-footer">
        <span>&copy; <?= date('Y') ?> SkillBridge</span>
        <a href="<?= SITE_URL ?>/forgot_password.php">Request a reset link</a>
    </footer>
    <script src="<?= SITE_URL ?>/assets/js/auth.js?v=<?= filemtime(__DIR__ . '/assets/js/auth.js') ?>"></script>
</body>
</html>
