<?php
$page_title = 'Sign in - SkillBridge';
require_once 'config/config.php';

if (is_logged_in()) {
    redirect(SITE_URL . '/' . $_SESSION['user_role'] . '/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare("SELECT u.*, c.id as cand_id, e.id as emp_id
                                FROM users u
                                LEFT JOIN candidates c ON c.user_id = u.id
                                LEFT JOIN employers e ON e.user_id = u.id
                                WHERE u.email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && verify_password($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = 'Your account is ' . $user['status'] . '. Contact admin.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                if ($user['role'] === 'candidate') {
                    $_SESSION['candidate_id'] = $user['cand_id'];
                }
                if ($user['role'] === 'employer') {
                    $_SESSION['employer_id'] = $user['emp_id'];
                }

                log_activity($user['id'], 'login', 'User logged in');
                $next = $_GET['next'] ?? '';
                if (
                    $user['role'] === 'candidate'
                    && is_string($next)
                    && preg_match('/^candidate\/apply\.php\?job_id=[1-9][0-9]*$/', $next)
                ) {
                    redirect(SITE_URL . '/' . $next);
                }
                redirect(SITE_URL . '/' . $user['role'] . '/dashboard.php');
            }
        } else {
            $error = 'Invalid email or password.';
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
            <p class="auth-header__action">
                New to SkillBridge?
                <a href="<?= SITE_URL ?>/register.php">Create an account</a>
            </p>
        </div>
    </header>

    <main class="auth-main auth-main--login">
        <aside class="auth-intro" aria-labelledby="auth-intro-title">
            <div>
                <p class="auth-intro__eyebrow">A more focused job search</p>
                <h1 id="auth-intro-title">Make your next move count.</h1>
                <p class="auth-intro__copy">Find opportunities, keep your applications organised, and connect with employers in one place.</p>
                <ul class="auth-intro__points">
                    <li>Explore roles across a range of industries.</li>
                    <li>Show employers the skills and experience you bring.</li>
                    <li>Manage hiring or job searching with one account.</li>
                </ul>
            </div>
            <p class="auth-intro__footnote">Healthcare · education · business · finance · customer service · technology</p>
        </aside>

        <section class="auth-form-panel" aria-labelledby="login-title">
            <div class="auth-form-heading">
                <p class="auth-form-heading__eyebrow">Your SkillBridge account</p>
                <h2 id="login-title">Welcome back</h2>
                <p>Sign in to continue.</p>
            </div>

            <?php if ($error): ?>
                <div class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['registered'])): ?>
                <div class="auth-message auth-message--success" role="status">Your account is ready. Sign in to get started.</div>
            <?php endif; ?>
            <?php if (isset($_GET['password_reset'])): ?>
                <div class="auth-message auth-message--success" role="status">Your password has been updated. Sign in with your new password.</div>
            <?php endif; ?>

            <form class="auth-form" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="auth-field">
                    <label for="email">Email address</label>
                    <input id="email" type="email" name="email" autocomplete="email" required
                           value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="auth-field">
                    <label for="password">Password</label>
                    <div class="auth-password-field">
                        <input id="password" type="password" name="password" autocomplete="current-password" required>
                        <button class="auth-password-toggle" type="button" data-password-toggle
                                aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                </div>
                <p class="auth-forgot-link"><a href="<?= SITE_URL ?>/forgot_password.php">Forgot your password?</a></p>
                <button class="auth-submit" type="submit">Sign in</button>
            </form>

            <p class="auth-switch">Don't have an account? <a href="<?= SITE_URL ?>/register.php">Create one</a></p>
        </section>
    </main>

    <footer class="auth-footer">
        <span>&copy; <?= date('Y') ?> SkillBridge</span>
        <a href="<?= SITE_URL ?>/candidate/browse_jobs.php">Browse open roles</a>
    </footer>
    <script src="<?= SITE_URL ?>/assets/js/auth.js?v=<?= filemtime(__DIR__ . '/assets/js/auth.js') ?>"></script>
</body>
</html>
