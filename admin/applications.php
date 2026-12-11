<?php
$page_title = 'All Applications';
require_once '../config/config.php';
check_role('admin');

$apps = $conn->query("SELECT a.*, j.title as job_title, u.name as cand_name, e.company_name 
                      FROM applications a 
                      JOIN jobs j ON a.job_id = j.id 
                      JOIN candidates c ON a.candidate_id = c.id 
                      JOIN users u ON c.user_id = u.id 
                      JOIN employers e ON j.employer_id = e.id 
                      ORDER BY a.applied_at DESC");

include '../includes/header.php';
?>
<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-file-alt me-2"></i>All Applications (<?= $apps->num_rows ?>)</h2>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Candidate</th><th>Job</th><th>Company</th><th>Status</th><th>Applied</th></tr>
                </thead>
                <tbody>
                <?php while ($a = $apps->fetch_assoc()): 
                    $sc = ['pending'=>'warning','reviewed'=>'info','shortlisted'=>'primary','rejected'=>'danger','hired'=>'success'][$a['status']];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($a['cand_name']) ?></td>
                        <td><?= htmlspecialchars($a['job_title']) ?></td>
                        <td><?= htmlspecialchars($a['company_name']) ?></td>
                        <td><span class="badge bg-<?= $sc ?>"><?= ucfirst($a['status']) ?></span></td>
                        <td><small><?= time_ago($a['applied_at']) ?></small></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>