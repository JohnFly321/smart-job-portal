<?php
$page_title = 'Notifications';
require_once 'config/config.php';
require_once 'includes/notifications.php';
if (!is_logged_in()) redirect(SITE_URL . '/login.php');

$user_id = $_SESSION['user_id'];
mark_all_read($user_id); // Mark as read when viewed
$notifications = get_user_notifications($user_id);

include 'includes/header.php';
?>
<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-bell me-2 text-warning"></i>Notifications</h2>
    <?php if ($notifications->num_rows === 0): ?>
        <div class="alert alert-info text-center">No notifications yet.</div>
    <?php else: ?>
        <?php while ($n = $notifications->fetch_assoc()): ?>
            <div class="card p-3 mb-2 border-start border-4 border-warning">
                <p class="mb-1"><?= htmlspecialchars($n['message']) ?></p>
                <small class="text-muted"><?= time_ago($n['created_at']) ?></small>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>