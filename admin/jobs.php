<?php
$page_title = 'Manage Jobs';
require_once '../config/config.php';
check_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $job_id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM jobs WHERE id = ?");
        $stmt->bind_param("i", $job_id);
        $stmt->execute();
    } elseif (in_array($action, ['active','closed','expired'], true)) {
        $stmt = $conn->prepare("UPDATE jobs SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $job_id);
        $stmt->execute();
    }
    header('Location: jobs.php');
    exit;
}

$jobs = $conn->query("SELECT j.*, e.company_name, (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as apps 
                      FROM jobs j JOIN employers e ON j.employer_id = e.id ORDER BY j.posted_at DESC");

include '../includes/header.php';
?>
<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-briefcase me-2"></i>Manage Jobs (<?= $jobs->num_rows ?>)</h2>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Title</th><th>Company</th><th>Location</th><th>Type</th><th>Apps</th><th>Status</th><th>Posted</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php while ($j = $jobs->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($j['title']) ?></strong></td>
                        <td><?= htmlspecialchars($j['company_name']) ?></td>
                        <td><?= htmlspecialchars($j['location']) ?></td>
                        <td><span class="badge bg-info"><?= $j['job_type'] ?></span></td>
                        <td><?= $j['apps'] ?></td>
                        <td>
                            <?php $sc = ['active'=>'success','closed'=>'secondary','expired'=>'danger'][$j['status']]; ?>
                            <span class="badge bg-<?= $sc ?>"><?= ucfirst($j['status']) ?></span>
                        </td>
                        <td><small><?= time_ago($j['posted_at']) ?></small></td>
                        <td>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">Action</button>
                                <div class="dropdown-menu">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int)$j['id'] ?>">
                                        <button class="dropdown-item" type="submit" name="action" value="active">Activate</button>
                                        <button class="dropdown-item" type="submit" name="action" value="closed">Close</button>
                                        <button class="dropdown-item" type="submit" name="action" value="expired">Mark expired</button>
                                        <hr class="dropdown-divider">
                                        <button class="dropdown-item text-danger" type="submit" name="action" value="delete"
                                                onclick="return confirm('Delete this job?');">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>