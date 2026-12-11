<?php
$page_title = 'Candidate Dashboard';
require_once '../config/config.php';
check_role('candidate');

$cand_id = $_SESSION['candidate_id'];
$user_id = $_SESSION['user_id'];

// Get stats
$applications = $conn->query("SELECT COUNT(*) as c FROM applications WHERE candidate_id = $cand_id")->fetch_assoc()['c'];
$dashboard_recommendations = generate_recommendations($cand_id, PHP_INT_MAX);
$recommended = count(array_filter($dashboard_recommendations, function ($recommendation) {
    return $recommendation['score'] >= 70;
}));

// Get user info
$stmt = $conn->prepare("SELECT * FROM candidates WHERE id = ?");
$stmt->bind_param("i", $cand_id);
$stmt->execute();
$candidate = $stmt->get_result()->fetch_assoc();

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="candidate-page-heading">
        <p class="candidate-eyebrow">YOUR CANDIDATE SPACE</p>
        <h1 class="h2 mb-2">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?></h1>
        <p class="text-muted mb-0">Keep your profile current and stay on top of your job search.</p>
    </div>
    
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card candidate-dashboard-stat">
                <span class="candidate-stat-icon"><i class="fas fa-file-alt" aria-hidden="true"></i></span>
                <div>
                    <h2><?= (int)$applications ?></h2>
                    <p class="text-muted mb-0">Total applications</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card candidate-dashboard-stat">
                <span class="candidate-stat-icon"><i class="fas fa-star" aria-hidden="true"></i></span>
                <div>
                    <h2><?= (int)$recommended ?></h2>
                    <p class="text-muted mb-0">High-match jobs</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card candidate-dashboard-stat">
                <span class="candidate-stat-icon"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
                <div>
                    <h2><?= (int)($candidate['experience_years'] ?? 0) ?></h2>
                    <p class="text-muted mb-0">Years of experience</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card candidate-panel h-100">
                <div class="candidate-panel-heading">
                    <div>
                        <p class="candidate-eyebrow">PROFILE</p>
                        <h2 class="h5 mb-0">Your professional summary</h2>
                    </div>
                    <a href="profile.php" class="btn btn-sm btn-outline-primary">Edit profile</a>
                </div>
                <div class="candidate-profile-summary">
                    <h3 class="h6 mb-2"><?= htmlspecialchars($candidate['headline'] ?: 'Add a professional headline') ?></h3>
                    <p class="text-muted mb-0"><?= htmlspecialchars($candidate['summary'] ?: 'Add a short summary of your experience and the work you are looking for.') ?></p>
                </div>
                <div class="candidate-panel-links">
                    <a href="skills.php"><i class="fas fa-tools me-2" aria-hidden="true"></i>Manage your skills</a>
                    <a href="my_applications.php"><i class="fas fa-file-alt me-2" aria-hidden="true"></i>Track your applications</a>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="card candidate-panel h-100">
                <div class="candidate-panel-heading">
                    <div>
                        <p class="candidate-eyebrow">NEXT STEPS</p>
                        <h2 class="h5 mb-0">Quick actions</h2>
                    </div>
                </div>
                <div class="candidate-quick-actions">
                    <a href="browse_jobs.php" class="candidate-action-link">
                        <span class="candidate-action-icon"><i class="fas fa-search" aria-hidden="true"></i></span>
                        <span><strong>Browse jobs</strong><small>Explore active opportunities</small></span>
                        <i class="fas fa-arrow-right ms-auto" aria-hidden="true"></i>
                    </a>
                    <a href="recommendations.php" class="candidate-action-link">
                        <span class="candidate-action-icon"><i class="fas fa-star" aria-hidden="true"></i></span>
                        <span><strong>View recommendations</strong><small>See roles matched to your skills</small></span>
                        <i class="fas fa-arrow-right ms-auto" aria-hidden="true"></i>
                    </a>
                    <a href="skills.php" class="candidate-action-link">
                        <span class="candidate-action-icon"><i class="fas fa-tools" aria-hidden="true"></i></span>
                        <span><strong>Update your skills</strong><small>Keep your profile relevant</small></span>
                        <i class="fas fa-arrow-right ms-auto" aria-hidden="true"></i>
                    </a>
                    <a href="my_applications.php" class="candidate-action-link">
                        <span class="candidate-action-icon"><i class="fas fa-file-alt" aria-hidden="true"></i></span>
                        <span><strong>Track applications</strong><small>Review your application history</small></span>
                        <i class="fas fa-arrow-right ms-auto" aria-hidden="true"></i>
                    </a>
                </div>
            </section>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>