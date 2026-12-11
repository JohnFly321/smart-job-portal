<?php
$page_title = 'Apply for Job';
require_once '../config/config.php';
check_role('candidate');

// Include notification functions
require_once '../includes/notifications.php';

$job_id = (int)($_GET['job_id'] ?? 0);
$cand_id = $_SESSION['candidate_id'];
$user_id = $_SESSION['user_id'];
$success = $error = '';

// Get job details
$stmt = $conn->prepare("SELECT j.*, e.company_name, e.logo_path AS company_logo_path
                        FROM jobs j
                        JOIN employers e ON j.employer_id = e.id
                        WHERE j.id = ? AND j.status = 'active'
                          AND (j.deadline IS NULL OR j.deadline >= CURRENT_DATE)");
$stmt->bind_param("i", $job_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    include '../includes/header.php';
    ?>
    <div class="container py-5 candidate-page">
        <div class="candidate-empty-state">
            <span class="candidate-empty-icon"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
            <h1 class="h5">This job is no longer available</h1>
            <p class="text-muted mb-3">It may have closed or reached its application deadline. Browse current roles to find another opportunity.</p>
            <a href="browse_jobs.php" class="btn btn-primary">Browse jobs</a>
        </div>
    </div>
    <?php
    include '../includes/footer.php';
    exit;
}

// Check if already applied
$check = $conn->prepare("SELECT id FROM applications WHERE candidate_id = ? AND job_id = ?");
$check->bind_param("ii", $cand_id, $job_id);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $error = "You have already applied for this job.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    require_valid_csrf_token();
    $cover_letter = sanitize($_POST['cover_letter']);
    
    $stmt = $conn->prepare("INSERT INTO applications (candidate_id, job_id, cover_letter, status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("iis", $cand_id, $job_id, $cover_letter);
    
    if ($stmt->execute()) {
        $success = "Application submitted successfully!";
        log_activity($user_id, 'apply_job', "Applied for job ID: $job_id");
        
        // ==========================================
        // NEW: Send Notification to the Employer
        // ==========================================
        $emp_stmt = $conn->prepare("SELECT e.user_id FROM jobs j JOIN employers e ON j.employer_id = e.id WHERE j.id = ?");
        $emp_stmt->bind_param("i", $job_id);
        $emp_stmt->execute();
        $employer = $emp_stmt->get_result()->fetch_assoc();
        
        if ($employer) {
            $message = "You received a new application for the job: '" . $job['title'] . "' from " . $_SESSION['user_name'];
            send_notification($employer['user_id'], $message);
        }
        // ==========================================
        
    } else {
        $error = "Failed to submit application.";
    }
}

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="browse_jobs.php" class="candidate-back-link mb-3"><i class="fas fa-arrow-left me-2" aria-hidden="true"></i>Back to jobs</a>
            <section class="card candidate-form-panel">
                <div class="candidate-page-heading">
                    <p class="candidate-eyebrow">APPLICATION</p>
                    <h1 class="h2 mb-2">Apply for <?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="candidate-application-company text-muted mb-0">
                        <?php if (!empty($job['company_logo_path'])): ?>
                            <img class="company-logo-image company-logo-image--application"
                                 src="<?= SITE_URL ?>/<?= htmlspecialchars($job['company_logo_path'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?> logo">
                        <?php else: ?>
                            <i class="fas fa-building me-2" aria-hidden="true"></i>
                        <?php endif; ?>
                        <span><?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                </div>
                <?php if (!empty($job['image'])): ?>
                    <div class="candidate-application-job-image">
                        <img src="<?= SITE_URL ?>/<?= htmlspecialchars($job['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="" loading="lazy">
                    </div>
                <?php endif; ?>
                <div class="candidate-application-job-summary">
                    <span><i class="fas fa-map-marker-alt me-2" aria-hidden="true"></i><?= htmlspecialchars($job['location'] ?: 'Location not specified', ENT_QUOTES, 'UTF-8') ?></span>
                    <span><i class="fas fa-briefcase me-2" aria-hidden="true"></i><?= htmlspecialchars($job['job_type'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span><i class="fas fa-chart-line me-2" aria-hidden="true"></i><?= htmlspecialchars($job['experience_level'], ENT_QUOTES, 'UTF-8') ?> experience</span>
                    <?php if ($job['salary_min'] !== null || $job['salary_max'] !== null): ?>
                        <span><i class="fas fa-coins me-2" aria-hidden="true"></i>
                            <?php if ($job['salary_min'] !== null && $job['salary_max'] !== null): ?>
                                $<?= number_format((float)$job['salary_min']) ?>–$<?= number_format((float)$job['salary_max']) ?>
                            <?php elseif ($job['salary_min'] !== null): ?>
                                From $<?= number_format((float)$job['salary_min']) ?>
                            <?php else: ?>
                                Up to $<?= number_format((float)$job['salary_max']) ?>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($job['deadline'])): ?>
                        <span><i class="far fa-calendar-alt me-2" aria-hidden="true"></i>Apply by <?= htmlspecialchars(format_date($job['deadline']), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="candidate-job-description-block">
                    <h2 class="h5">About this role</h2>
                    <p><?= nl2br(htmlspecialchars($job['description'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php if (!empty($job['responsibilities'])): ?>
                        <h3 class="h6 mt-4">Responsibilities</h3>
                        <p><?= nl2br(htmlspecialchars($job['responsibilities'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($job['requirements'])): ?>
                        <h3 class="h6 mt-4">Requirements</h3>
                        <p><?= nl2br(htmlspecialchars($job['requirements'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php endif; ?>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success" role="status">
                        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?> <a href="my_applications.php" class="alert-link">View your applications</a>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        <?php if (strpos($error, 'already applied') !== false): ?>
                            <a href="my_applications.php" class="alert-link">View your applications</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$success && !$error): ?>
                <form method="POST" class="candidate-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="application-cover-letter" class="form-label">Cover letter</label>
                        <textarea id="application-cover-letter" name="cover_letter" class="form-control" rows="7" placeholder="Tell the employer why you are a great fit..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Submit application</button>
                </form>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>