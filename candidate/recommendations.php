<?php
$page_title = 'Job Recommendations';
require_once '../config/config.php';
check_role('candidate');

$cand_id = $_SESSION['candidate_id'];

// Generate recommendations
$recommendations = generate_recommendations($cand_id, 10);

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="candidate-page-heading">
        <p class="candidate-eyebrow">MATCHED TO YOUR PROFILE</p>
        <h1 class="h2 mb-2">Job recommendations</h1>
        <p class="text-muted mb-0">Roles are ranked using the skills and experience in your candidate profile.</p>
    </div>
    
    <?php if (empty($recommendations)): ?>
        <div class="candidate-empty-state">
            <span class="candidate-empty-icon"><i class="fas fa-star" aria-hidden="true"></i></span>
            <h2 class="h5">Recommendations will appear here</h2>
            <p class="text-muted mb-3">Add skills to your profile so available roles can be compared with your experience.</p>
            <a href="skills.php" class="btn btn-primary">Add your skills</a>
        </div>
    <?php else: ?>
        <?php foreach ($recommendations as $rec): ?>
            <?php
            $job = $rec['job'];
            $badge_class = $rec['score'] >= 80 ? 'match-high' : ($rec['score'] >= 50 ? 'match-medium' : 'match-low');
            $score = max(0, min(100, (float)$rec['score']));
            ?>
            <article class="job-card candidate-recommendation-card">
                <div class="candidate-recommendation-main">
                    <div class="candidate-job-title-row">
                        <div>
                            <h2 class="h5 mb-1"><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="candidate-job-company mb-3">
                                <span><i class="fas fa-building me-2" aria-hidden="true"></i><?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span><i class="fas fa-map-marker-alt me-2" aria-hidden="true"></i><?= htmlspecialchars($job['location'] ?: 'Location not specified', ENT_QUOTES, 'UTF-8') ?></span>
                            </p>
                        </div>
                        <span class="badge bg-info"><?= htmlspecialchars($job['job_type'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="candidate-job-tags">
                        <span class="badge bg-light text-dark"><?= htmlspecialchars($job['experience_level'], ENT_QUOTES, 'UTF-8') ?> experience</span>
                        <?php if (!empty($job['category'])): ?>
                            <span class="badge bg-light text-dark"><?= htmlspecialchars($job['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="candidate-match-explanation">
                        <p class="candidate-eyebrow mb-2">WHY THIS JOB MATCHED</p>
                        <p class="small text-muted mb-2"><i class="fas fa-chart-line me-2" aria-hidden="true"></i><?= htmlspecialchars($rec['breakdown'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if (!empty($rec['matched'])): ?>
                            <div class="candidate-matched-skills">
                                <span class="small text-muted">Matching skills:</span>
                                <?php foreach ($rec['matched'] as $matched_skill): ?>
                                    <span class="skill-tag"><?= htmlspecialchars($matched_skill, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($rec['missing'])): ?>
                            <div class="candidate-matched-skills mt-2">
                                <span class="small text-muted">Required skills not in your profile:</span>
                                <?php foreach ($rec['missing'] as $missing_skill): ?>
                                    <span class="candidate-missing-skill"><?= htmlspecialchars($missing_skill, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="candidate-recommendation-aside">
                    <span class="match-badge <?= $badge_class ?>"><?= number_format($score, 1) ?>% match</span>
                    <div class="progress candidate-match-progress" role="progressbar" aria-label="Skill and experience match" aria-valuenow="<?= (int)round($score) ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: <?= $score ?>%"></div>
                    </div>
                    <a href="apply.php?job_id=<?= (int)$job['id'] ?>" class="btn btn-sm btn-primary">View and apply</a>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>