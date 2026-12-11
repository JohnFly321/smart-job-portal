<?php
$page_title = 'Contact Messages';
require_once '../config/config.php';
check_role('admin');

$messages = $conn->query("SELECT id, name, email, message, created_at
                          FROM contact_messages
                          ORDER BY created_at DESC");
$message_count = $messages ? (int)$messages->num_rows : 0;
if (!$messages) {
    error_log('Unable to load contact messages: ' . $conn->error);
}

include '../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
            <p class="candidate-eyebrow">SITE ENQUIRIES</p>
            <h1 class="h2 mb-1">Contact messages</h1>
            <p class="text-muted mb-0"><?= $message_count ?> saved message<?= $message_count === 1 ? '' : 's' ?></p>
        </div>
    </div>

    <?php if (!$messages): ?>
        <div class="alert alert-danger" role="alert">Contact messages could not be loaded. Please try again later.</div>
    <?php elseif ($message_count === 0): ?>
        <div class="candidate-empty-state">
            <span class="candidate-empty-icon"><i class="fas fa-inbox" aria-hidden="true"></i></span>
            <h2 class="h5">No contact messages yet</h2>
            <p class="text-muted mb-0">Messages submitted through the Contact page will appear here.</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php while ($message = $messages->fetch_assoc()): ?>
                <div class="col-12">
                    <article class="card p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h2 class="h5 mb-1"><?= htmlspecialchars($message['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <a href="mailto:<?= htmlspecialchars($message['email'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($message['email'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </div>
                            <small class="text-muted"><?= htmlspecialchars(format_date($message['created_at']), ENT_QUOTES, 'UTF-8') ?></small>
                        </div>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                    </article>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>
