<?php
session_start();
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/notifications.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

// Mark all as read when viewing
mark_all_read($_SESSION['user_id']);

$page_title = 'Notifications';
include 'includes/header.php';

$notifications = get_user_notifications($_SESSION['user_id']);
?>

<div class="container py-5">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-bell me-2"></i>Notifications</h5>
                </div>
                <div class="card-body">
                    <?php if ($notifications->num_rows > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php while ($notif = $notifications->fetch_assoc()): ?>
                                <div class="list-group-item <?= $notif['is_read'] ? '' : 'bg-light' ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <p class="mb-1"><?= htmlspecialchars($notif['message']) ?></p>
                                            <small class="text-muted"><?= time_ago($notif['created_at']) ?></small>
                                        </div>
                                        <?php if (!$notif['is_read']): ?>
                                            <span class="badge bg-primary rounded-pill">New</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center py-4">
                            <i class="fas fa-inbox fa-2x mb-3 d-block"></i>
                            No notifications yet
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>