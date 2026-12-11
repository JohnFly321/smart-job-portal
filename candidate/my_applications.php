<?php
$page_title = 'My Applications';
require_once '../config/config.php';
check_role('candidate');

$cand_id = $_SESSION['candidate_id'];

$stmt = $conn->prepare("SELECT a.*, j.title, j.location, j.job_type, e.company_name 
                        FROM applications a 
                        JOIN jobs j ON a.job_id = j.id 
                        JOIN employers e ON j.employer_id = e.id 
                        WHERE a.candidate_id = ? ORDER BY a.applied_at DESC");
$stmt->bind_param("i", $cand_id);
$stmt->execute();
$apps = $stmt->get_result();

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="candidate-page-heading">
        <p class="candidate-eyebrow">YOUR JOB SEARCH</p>
        <h1 class="h2 mb-2">My applications</h1>
        <p class="text-muted mb-0">Review the status and details of roles you have applied for.</p>
    </div>

    <?php if ($apps->num_rows === 0): ?>
        <div class="candidate-empty-state">
            <span class="candidate-empty-icon"><i class="fas fa-file-alt" aria-hidden="true"></i></span>
            <h2 class="h5">No applications yet</h2>
            <p class="text-muted mb-3">When you apply for a role, its application status will appear here.</p>
            <a href="browse_jobs.php" class="btn btn-primary">Browse jobs</a>
        </div>
    <?php else: ?>
        <?php while ($app = $apps->fetch_assoc()): 
            $status_color = [
                'pending' => 'warning', 'reviewed' => 'info', 
                'shortlisted' => 'primary', 'rejected' => 'danger', 'hired' => 'success'
            ][$app['status']];
            $status_icon = [
                'pending' => 'clock', 'reviewed' => 'eye', 
                'shortlisted' => 'star', 'rejected' => 'times-circle', 'hired' => 'check-circle'
            ][$app['status']];
        ?>
        <article class="job-card candidate-application-card">
            <div class="candidate-application-main">
                <div class="candidate-application-info">
                    <h2 class="h5 mb-1"><?= htmlspecialchars($app['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="candidate-job-company mb-3">
                        <span><i class="fas fa-building me-2" aria-hidden="true"></i><?= htmlspecialchars($app['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><i class="fas fa-map-marker-alt me-2" aria-hidden="true"></i><?= htmlspecialchars($app['location'] ?: 'Location not specified', ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                    <div class="candidate-job-tags">
                        <span class="badge bg-info"><?= htmlspecialchars($app['job_type'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="small text-muted">Applied <?= htmlspecialchars(time_ago($app['applied_at']), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
                <div class="candidate-application-status">
                    <span class="candidate-status-label">Application status</span>
                    <span class="badge bg-<?= $status_color ?>">
                        <i class="fas fa-<?= $status_icon ?> me-1" aria-hidden="true"></i><?= htmlspecialchars(ucfirst($app['status']), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
            </div>
        </article>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>