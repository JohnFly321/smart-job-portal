<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['user_role'] ?? '';
$display_user_name = is_logged_in()
    ? ucwords(strtolower(trim((string)$_SESSION['user_name'])))
    : '';
$account_logo_path = null;

if (
    is_logged_in()
    && $user_role === 'employer'
    && isset($_SESSION['employer_id'], $_SESSION['user_id'])
) {
    $employer_id = (int)$_SESSION['employer_id'];
    $user_id = (int)$_SESSION['user_id'];
    $logo_stmt = $conn->prepare("SELECT logo_path FROM employers WHERE id = ? AND user_id = ?");
    if ($logo_stmt) {
        $logo_stmt->bind_param("ii", $employer_id, $user_id);
        if ($logo_stmt->execute()) {
            $logo_row = $logo_stmt->get_result()->fetch_assoc();
            $stored_logo_path = $logo_row['logo_path'] ?? '';
            if (
                preg_match('~^uploads/employers/company_[0-9]+_[a-f0-9]{32}\.(?:jpg|jpeg|png|webp)$~i', $stored_logo_path)
                && is_file(BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $stored_logo_path))
            ) {
                $account_logo_path = $stored_logo_path;
            }
        } else {
            error_log('Unable to load employer account logo: ' . $logo_stmt->error);
        }
    } else {
        error_log('Unable to prepare employer account logo lookup: ' . $conn->error);
    }
}

$account_profile_url = $user_role === 'candidate'
    ? SITE_URL . '/candidate/profile.php#account-details'
    : ($user_role === 'employer' ? SITE_URL . '/employer/profile.php#company-profile' : SITE_URL . '/admin/dashboard.php');
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top <?= is_logged_in() ? 'app-sidebar' : 'public-navbar' ?>" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= SITE_URL ?>/index.php" aria-label="SkillBridge home">
            <svg class="brand-mark" viewBox="0 0 36 36" aria-hidden="true" focusable="false">
                <circle cx="18" cy="18" r="17" fill="currentColor"></circle>
                <path d="M8.5 22.5h19M11 22.5v-2.1a7 7 0 0 1 14 0v2.1M14 22.5v-1.6a4 4 0 0 1 8 0v1.6" fill="none" stroke="var(--brand-mark-stroke, #4f46a8)" stroke-linecap="round" stroke-width="2"></path>
            </svg>
            <span><?= SITE_NAME ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto app-primary-nav">
                <?php if (!is_logged_in()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'browse_jobs.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/candidate/browse_jobs.php">Find jobs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'about.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'contact.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/contact.php">Contact</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/index.php">
                            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3.5 10 8.5-7 8.5 7v10.5h-6v-6h-5v6h-6z"></path></svg>
                            <span>Home</span>
                        </a>
                    </li>
                    <?php if ($user_role === 'candidate'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/candidate/dashboard.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"></rect></svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= in_array($current_page, ['browse_jobs.php', 'apply.php'], true) ? 'active' : '' ?>" href="<?= SITE_URL ?>/candidate/browse_jobs.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                                <span>Browse Jobs</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'recommendations.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/candidate/recommendations.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4.5h12v16l-6-3.8-6 3.8z"></path><path d="m9 9 2 2 4-4"></path></svg>
                                <span>Recommendations</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'my_applications.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/candidate/my_applications.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h7l4 4v13H7z"></path><path d="M14 3.5v4h4M10 12h5M10 16h5"></path></svg>
                                <span>Applications</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'skills.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/candidate/skills.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path><circle cx="9" cy="6" r="2"></circle><circle cx="15" cy="12" r="2"></circle><circle cx="8" cy="18" r="2"></circle></svg>
                                <span>Skills</span>
                            </a>
                        </li>
                    <?php elseif ($user_role === 'employer'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/employer/dashboard.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"></rect></svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'post_job.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/employer/post_job.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                                <span>Post a Job</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= in_array($current_page, ['manage_jobs.php', 'view_applications.php'], true) ? 'active' : '' ?>" href="<?= SITE_URL ?>/employer/manage_jobs.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5.5h14M5 12h14M5 18.5h14"></path><circle cx="3" cy="5.5" r=".6" fill="currentColor" stroke="none"></circle><circle cx="3" cy="12" r=".6" fill="currentColor" stroke="none"></circle><circle cx="3" cy="18.5" r=".6" fill="currentColor" stroke="none"></circle></svg>
                                <span>Manage Jobs</span>
                            </a>
                        </li>
                    <?php elseif ($user_role === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/dashboard.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"></rect><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"></rect><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"></rect></svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'users.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/users.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"></circle><path d="M3.5 20v-1.5a5.5 5.5 0 0 1 11 0V20M16 5a3.5 3.5 0 0 1 0 6.8M18 14a4 4 0 0 1 2.5 3.7V20"></path></svg>
                                <span>Users</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'jobs.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/jobs.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="7" width="16" height="13" rx="2"></rect><path d="M9 7V4h6v3M4 12h16M10 12v2h4v-2"></path></svg>
                                <span>Jobs</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'applications.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/applications.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h7l4 4v13H7z"></path><path d="M14 3.5v4h4M10 12h5M10 16h5"></path></svg>
                                <span>Applications</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'contact_messages.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/admin/contact_messages.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>
                                <span>Messages</span>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav app-utility-nav">
                <?php if (is_logged_in()): ?>
                    <?php
                    require_once __DIR__ . '/notifications.php';
                    $unread = (int)get_unread_count($_SESSION['user_id']);
                    ?>
                    <li class="nav-item">
                        <a class="nav-link app-notifications-link <?= in_array($current_page, ['view_notifications.php', 'notifications.php'], true) ? 'active' : '' ?>"
                           href="<?= SITE_URL ?>/view_notifications.php"
                           aria-label="Notifications<?= $unread > 0 ? ', ' . $unread . ' unread' : '' ?>">
                            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
                            <span>Notifications</span>
                            <?php if ($unread > 0): ?>
                                <span class="badge rounded-pill bg-danger"><?= $unread ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item account-menu-wrap">
                        <button class="nav-link account-menu-trigger" type="button" id="accountMenuTrigger"
                                aria-expanded="false" aria-controls="accountMenu" aria-haspopup="true">
                            <?php if ($account_logo_path !== null): ?>
                                <img class="navbar-account-logo"
                                     src="<?= SITE_URL ?>/<?= htmlspecialchars($account_logo_path, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="">
                            <?php else: ?>
                                <span class="account-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($display_user_name, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <span class="account-name"><?= htmlspecialchars($display_user_name, ENT_QUOTES, 'UTF-8') ?></span>
                            <svg class="account-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4"></path></svg>
                        </button>
                        <div class="account-menu" id="accountMenu" aria-labelledby="accountMenuTrigger" hidden>
                            <p class="account-menu-label"><?= htmlspecialchars(ucfirst($user_role), ENT_QUOTES, 'UTF-8') ?> account</p>
                            <?php if ($user_role === 'candidate'): ?>
                                <a class="account-menu-item" href="<?= SITE_URL ?>/candidate/profile.php">View Profile</a>
                                <a class="account-menu-item" href="<?= SITE_URL ?>/candidate/skills.php">Edit Skills</a>
                                <a class="account-menu-item" href="<?= htmlspecialchars($account_profile_url, ENT_QUOTES, 'UTF-8') ?>">Account Settings</a>
                            <?php elseif ($user_role === 'employer'): ?>
                                <a class="account-menu-item" href="<?= SITE_URL ?>/employer/profile.php">Company Profile</a>
                            <?php else: ?>
                                <a class="account-menu-item" href="<?= SITE_URL ?>/admin/dashboard.php">Admin Dashboard</a>
                            <?php endif; ?>
                            <div class="account-menu-divider"></div>
                            <form method="POST" action="<?= SITE_URL ?>/logout.php">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="account-menu-item account-menu-logout">Log Out</button>
                            </form>
                        </div>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link <?= $current_page === 'login.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/login.php">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-light ms-2" href="<?= SITE_URL ?>/register.php">Create account</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
