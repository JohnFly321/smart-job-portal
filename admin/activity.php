<?php
$page_title = 'Activity Log';
require_once '../config/config.php';
check_role('admin');

$logs = $conn->query("SELECT al.*, u.name FROM activity_log al 
                      LEFT JOIN users u ON al.user_id = u.id 
                      ORDER BY al.created_at DESC LIMIT 100");

include '../includes/header.php';
?>
<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-history me-2"></i>Activity Log (Latest 100)</h2>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>User</th><th>Action</th><th>Details</th><th>IP</th><th>Time</th></tr>
                </thead>
                <tbody>
                <?php while ($l = $logs->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($l['name'] ?: 'System') ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($l['action']) ?></span></td>
                        <td><small><?= htmlspecialchars($l['details']) ?></small></td>
                        <td><small class="text-muted"><?= $l['ip_address'] ?></small></td>
                        <td><small><?= time_ago($l['created_at']) ?></small></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>