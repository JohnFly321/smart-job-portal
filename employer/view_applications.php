<?php
$page_title = 'View Applications';
require_once '../config/config.php';
check_role('employer');

$job_id = (int)($_POST['job_id'] ?? $_GET['job_id'] ?? 0);
$emp_id = $_SESSION['employer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
}

// Verify job belongs to this employer
$check = $conn->prepare("SELECT j.* FROM jobs j WHERE j.id = ? AND j.employer_id = ?");
$check->bind_param("ii", $job_id, $emp_id);
$check->execute();
$job = $check->get_result()->fetch_assoc();
if (!$job) die("Access denied or job not found.");

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['app_id'])) {
    $app_id = (int)$_POST['app_id'];
    $action = $_POST['action'];
    $valid = ['reviewed','shortlisted','rejected','hired'];
    
    if (in_array($action, $valid)) {
        // Update status
        $stmt = $conn->prepare("UPDATE applications SET status = ? WHERE id = ? AND job_id = ?");
        $stmt->bind_param("sii", $action, $app_id, $job_id);
        if (!$stmt->execute()) {
            error_log('Failed to update application status: ' . $stmt->error);
            http_response_code(500);
            exit('Unable to update application status. Please try again.');
        }
        
        // Send Notification
        require_once '../includes/notifications.php';
        $app_stmt = $conn->prepare("SELECT candidate_id FROM applications WHERE id = ? AND job_id = ?");
        $app_stmt->bind_param("ii", $app_id, $job_id);
        $app_stmt->execute();
        $app_data = $app_stmt->get_result()->fetch_assoc();
        
        if ($app_data) {
            $cand_stmt = $conn->prepare("SELECT user_id FROM candidates WHERE id = ?");
            $cand_stmt->bind_param("i", $app_data['candidate_id']);
            $cand_stmt->execute();
            $cand_user = $cand_stmt->get_result()->fetch_assoc();
            
            if ($cand_user) {
                send_notification($cand_user['user_id'], "Your application for '{$job['title']}' has been updated to: " . ucfirst($action));
            }
        }
    }
    header('Location: view_applications.php?job_id=' . $job_id);
    exit;
}

// Get applications
$stmt = $conn->prepare("SELECT a.*, c.id as cand_id, c.headline, c.resume_path, c.profile_image, c.experience_years, u.name, u.email 
                        FROM applications a 
                        JOIN candidates c ON a.candidate_id = c.id 
                        JOIN users u ON c.user_id = u.id 
                        WHERE a.job_id = ? ORDER BY a.applied_at DESC");
$stmt->bind_param("i", $job_id);
$stmt->execute();
$apps = $stmt->get_result();

include '../includes/header.php';
?>
<div class="container py-4">
    <a href="manage_jobs.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left"></i> Back</a>
    <h2 class="mb-1">Applications for: <?= htmlspecialchars($job['title']) ?></h2>
    <p class="text-muted mb-4"><?= $apps->num_rows ?> application(s) received</p>

    <?php if ($apps->num_rows === 0): ?>
        <div class="alert alert-info text-center">No applications yet for this job.</div>
    <?php else: ?>
        <?php while ($app = $apps->fetch_assoc()): 
            $status_color = [
                'pending' => 'warning', 'reviewed' => 'info', 
                'shortlisted' => 'primary', 'rejected' => 'danger', 'hired' => 'success'
            ][$app['status']] ?? 'secondary';
            $match = calculate_match_score($app['cand_id'], $job_id);
        ?>
        <div class="card p-3 mb-3">
            <div class="row align-items-center">
                <div class="col-md-5">
                    <?php if (!empty($app['profile_image'])): ?>
                        <img class="candidate-profile-image candidate-profile-image--applicant mb-2"
                             src="<?= SITE_URL ?>/<?= htmlspecialchars($app['profile_image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($app['name'], ENT_QUOTES, 'UTF-8') ?> profile picture">
                    <?php endif; ?>
                    <h5 class="mb-1"><?= htmlspecialchars($app['name']) ?></h5>
                    <p class="mb-1 text-muted small"><i class="fas fa-envelope me-1"></i><?= htmlspecialchars($app['email']) ?></p>
                    <p class="mb-1 small"><?= htmlspecialchars($app['headline'] ?: 'No headline') ?></p>
                    <small class="text-muted"><i class="fas fa-clock me-1"></i><?= $app['experience_years'] ?> years experience</small>
                </div>
                <div class="col-md-2 text-center">
                    <?php 
                    $badge = $match['score'] >= 80 ? 'match-high' : ($match['score'] >= 50 ? 'match-medium' : 'match-low');
                    ?>
                    <span class="match-badge <?= $badge ?>"><?= $match['score'] ?>% Match</span>
                </div>
                <div class="col-md-2 text-center">
                    <span class="badge bg-<?= $status_color ?> fs-6"><?= ucfirst($app['status']) ?></span>
                </div>
                <div class="col-md-3">
                    <div class="btn-group w-100 mb-2">
                        <?php if ($app['resume_path']): ?>
                            <a href="<?= SITE_URL ?>/download_resume.php?application_id=<?= (int)$app['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-file-pdf"></i> Resume
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-secondary dropdown-toggle w-100" data-bs-toggle="dropdown">
                            Change Status
                        </button>
                        <div class="dropdown-menu">
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="job_id" value="<?= $job_id ?>">
                                <input type="hidden" name="app_id" value="<?= (int)$app['id'] ?>">
                                <button class="dropdown-item" type="submit" name="action" value="reviewed">Mark Reviewed</button>
                                <button class="dropdown-item" type="submit" name="action" value="shortlisted">Shortlist</button>
                                <button class="dropdown-item" type="submit" name="action" value="rejected">Reject</button>
                                <button class="dropdown-item text-success" type="submit" name="action" value="hired">Hire</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php if ($app['cover_letter']): ?>
                <div class="mt-3 p-2 bg-light rounded">
                    <small class="d-block text-muted mb-1"><strong>Cover Letter:</strong></small>
                    <small><?= nl2br(htmlspecialchars($app['cover_letter'])) ?></small>
                </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>