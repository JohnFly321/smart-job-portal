<?php
$page_title = 'Manage Jobs';
require_once '../config/config.php';
check_role('employer');

$emp_id = $_SESSION['employer_id'];
$stmt = $conn->prepare("SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as app_count 
                        FROM jobs j WHERE j.employer_id = ? ORDER BY j.posted_at DESC");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$job_listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<div class="container py-4 employer-jobs-page">
    <header class="employer-jobs-header">
        <div>
            <p class="candidate-eyebrow mb-2">EMPLOYER WORKSPACE</p>
            <h1 class="h2 mb-2">My job listings</h1>
            <p class="text-muted mb-0">Review your posted roles and manage their applications.</p>
        </div>
        <a href="post_job.php" class="btn btn-primary employer-jobs-new-link">
            <span aria-hidden="true">+</span> Post a job
        </a>
    </header>

    <?php if (empty($job_listings)): ?>
        <div class="employer-jobs-empty">
            <h2 class="h5">No jobs posted yet</h2>
            <p class="text-muted mb-3">Your listings will appear here after you publish your first role.</p>
            <a href="post_job.php" class="btn btn-primary">Post your first job</a>
        </div>
    <?php else: ?>
        <div class="employer-jobs-grid">
            <?php foreach ($job_listings as $job): ?>
                <?php
                $status_class = [
                    'active' => 'success',
                    'closed' => 'secondary',
                    'expired' => 'danger'
                ][$job['status']] ?? 'secondary';
                ?>
                <article class="employer-job-card">
                    <div class="employer-job-card-cover">
                        <?php if (!empty($job['image'])): ?>
                            <img src="<?= SITE_URL ?>/<?= htmlspecialchars($job['image'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="" loading="lazy">
                        <?php else: ?>
                            <div class="employer-job-card-placeholder" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><rect x="4" y="7" width="16" height="13" rx="2"></rect><path d="M9 7V4h6v3M4 12h16M10 12v2h4v-2"></path></svg>
                            </div>
                        <?php endif; ?>
                        <span class="badge text-bg-<?= $status_class ?> employer-job-status">
                            <?= htmlspecialchars(ucfirst($job['status']), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <div class="employer-job-card-body">
                        <div class="employer-job-card-heading">
                            <h2 class="h5 mb-1"><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="text-muted mb-0"><?= htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="employer-job-meta">
                            <span><?= htmlspecialchars($job['job_type'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span><?= htmlspecialchars($job['experience_level'], ENT_QUOTES, 'UTF-8') ?> level</span>
                            <?php if (!empty($job['category'])): ?>
                                <span><?= htmlspecialchars($job['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="employer-job-card-footer">
                            <span class="employer-job-posted">Posted <?= htmlspecialchars(time_ago($job['posted_at']), ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="employer-job-actions">
                                <a href="view_applications.php?job_id=<?= (int)$job['id'] ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    View applicants <span class="employer-job-application-count"><?= (int)$job['app_count'] ?></span>
                                </a>
                                <form method="POST" action="delete_job.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= (int)$job['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                            aria-label="Delete <?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?>"
                                            onclick="return confirm('Are you sure you want to delete this job?');">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>