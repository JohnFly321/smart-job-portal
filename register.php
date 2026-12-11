<?php
$page_title = 'Create an account - SkillBridge';
require_once 'config/config.php';

if (is_logged_in()) {
    redirect(SITE_URL . '/index.php');
}

$error = '';
$role = $_POST['role'] ?? 'candidate';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($role, ['candidate', 'employer'], true)) {
        $error = 'Invalid role.';
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email already registered.';
        } else {
            $hashed = hash_password($password);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                if ($role === 'candidate') {
                    $cs = $conn->prepare("INSERT INTO candidates (user_id) VALUES (?)");
                    $cs->bind_param("i", $user_id);
                    $cs->execute();
                } else {
                    $es = $conn->prepare("INSERT INTO employers (user_id, company_name) VALUES (?, ?)");
                    $cn = $name . "'s Company";
                    $es->bind_param("is", $user_id, $cn);
                    $es->execute();
                }
                log_activity($user_id, 'register', "New $role registered");
                redirect(SITE_URL . '/login.php?registered=1');
            } else {
                $error = 'Registration failed. Please try again.';
            }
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
<body class="auth-page auth-page--register">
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
                Already have an account?
                <a href="<?= SITE_URL ?>/login.php">Sign in</a>
            </p>
        </div>
    </header>

    <main class="auth-main auth-main--register">
        <aside class="auth-intro" aria-labelledby="auth-intro-title">
            <div>
                <p class="auth-intro__eyebrow">Start with what you do well</p>
                <h1 id="auth-intro-title">Good work starts with a good connection.</h1>
                <p class="auth-intro__copy">Create a profile to find roles or introduce your organisation to people ready to contribute.</p>
                <ul class="auth-intro__points">
                    <li><strong>Candidates</strong> can present their skills and follow applications.</li>
                    <li><strong>Employers</strong> can share vacancies and manage applicants.</li>
                </ul>
            </div>
            <p class="auth-intro__footnote">Opportunities across healthcare, education, finance, business, customer service, and technology.</p>
        </aside>

        <section class="auth-form-panel" aria-labelledby="register-title">
            <div class="auth-form-heading">
                <p class="auth-form-heading__eyebrow">Join SkillBridge</p>
                <h2 id="register-title">Create your account</h2>
                <p>Choose how you will use the platform.</p>
            </div>

            <?php if ($error): ?>
                <div class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form class="auth-form" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="auth-field">
                    <label for="name">Full name</label>
                    <input id="name" type="text" name="name" autocomplete="name" required
                           value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="auth-field">
                    <label for="email">Email address</label>
                    <input id="email" type="email" name="email" autocomplete="email" required
                           value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="auth-password-grid">
                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="auth-password-field">
                            <input id="password" type="password" name="password" autocomplete="new-password"
                                   minlength="6" aria-describedby="password-help" required>
                            <button class="auth-password-toggle" type="button" data-password-toggle
                                    aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                        <small class="auth-field__help" id="password-help">Use at least 6 characters.</small>
                    </div>
                    <div class="auth-field">
                        <label for="confirm-password">Confirm password</label>
                        <div class="auth-password-field">
                            <input id="confirm-password" type="password" name="confirm_password"
                                   autocomplete="new-password" required>
                            <button class="auth-password-toggle" type="button" data-password-toggle
                                    aria-controls="confirm-password" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>
                </div>
                <fieldset class="auth-role-group">
                    <legend>I'm joining as</legend>
                    <label class="auth-role-option">
                        <input type="radio" name="role" value="candidate" <?= $role !== 'employer' ? 'checked' : '' ?>>
                        <span class="auth-role-card">
                            <span class="auth-role-card__title">Candidate</span>
                            <span class="auth-role-card__description">I'm looking for work.</span>
                        </span>
                    </label>
                    <label class="auth-role-option">
                        <input type="radio" name="role" value="employer" <?= $role === 'employer' ? 'checked' : '' ?>>
                        <span class="auth-role-card">
                            <span class="auth-role-card__title">Employer</span>
                            <span class="auth-role-card__description">I'm hiring for an organisation.</span>
                        </span>
                    </label>
                </fieldset>
                <button class="auth-submit" type="submit">Create account</button>
            </form>

            <p class="auth-switch">Already registered? <a href="<?= SITE_URL ?>/login.php">Sign in</a></p>
        </section>
    </main>

    <footer class="auth-footer">
        <span>&copy; <?= date('Y') ?> SkillBridge</span>
        <a href="<?= SITE_URL ?>/candidate/browse_jobs.php">Browse open roles</a>
    </footer>
    <script src="<?= SITE_URL ?>/assets/js/auth.js?v=<?= filemtime(__DIR__ . '/assets/js/auth.js') ?>"></script>
</body>
</html>
