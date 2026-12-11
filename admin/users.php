<?php
$page_title = 'Manage Users';
require_once '../config/config.php';
check_role('admin');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $user_id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($user_id !== (int)$_SESSION['user_id'] && $action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    } elseif ($user_id !== (int)$_SESSION['user_id'] && in_array($action, ['active','inactive','suspended'], true)) {
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $user_id);
        $stmt->execute();
    }
    header('Location: users.php');
    exit;
}

$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

include '../includes/header.php';
?>
<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-users me-2"></i>Manage Users (<?= $users->num_rows ?>)</h2>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge bg-primary"><?= ucfirst($u['role']) ?></span></td>
                        <td>
                            <?php $sc = ['active'=>'success','inactive'=>'secondary','suspended'=>'danger'][$u['status']]; ?>
                            <span class="badge bg-<?= $sc ?>"><?= ucfirst($u['status']) ?></span>
                        </td>
                        <td><small><?= format_date($u['created_at']) ?></small></td>
                        <td>
                            <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">Action</button>
                                <div class="dropdown-menu">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button class="dropdown-item" type="submit" name="action" value="active">Activate</button>
                                        <button class="dropdown-item" type="submit" name="action" value="suspended">Suspend</button>
                                        <hr class="dropdown-divider">
                                        <button class="dropdown-item text-danger" type="submit" name="action" value="delete"
                                                onclick="return confirm('Delete this user?');">Delete</button>
                                    </form>
                                </div>
                            </div>
                            <?php else: ?>
                                <em class="text-muted small">Current User</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>