<?php

$page_title = 'Home - SkillBridge';
require_once 'config/config.php';

$total_jobs = $conn->query("SELECT COUNT(*) as c FROM jobs
                            WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURRENT_DATE)")->fetch_assoc()['c'];
$total_candidates = $conn->query("SELECT COUNT(*) as c FROM candidates")->fetch_assoc()['c'];
$total_employers = $conn->query("SELECT COUNT(*) as c FROM employers")->fetch_assoc()['c'];

$latest_jobs = $conn->query("SELECT j.*, e.company_name, e.logo_path AS company_logo_path,
                             (SELECT GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR '|')
                              FROM job_skills js
                              JOIN skills s ON s.id = js.skill_id
                              WHERE js.job_id = j.id AND js.importance = 'required') AS required_skills
                             FROM jobs j
                             JOIN employers e ON j.employer_id = e.id
                             WHERE j.status = 'active'
                               AND (j.deadline IS NULL OR j.deadline >= CURRENT_DATE)
                             ORDER BY j.posted_at DESC, j.id DESC LIMIT 6");

$popular_categories = $conn->query("SELECT DISTINCT category FROM jobs
                                    WHERE status = 'active'
                                      AND (deadline IS NULL OR deadline >= CURRENT_DATE)
                                      AND category IS NOT NULL
                                      AND TRIM(category) <> ''
                                    ORDER BY category
                                    LIMIT 8");
$supported_fields = [
    'Healthcare & Wellness',
    'Education & Training',
    'Business & Administration',
    'Finance & Accounting',
    'Sales & Marketing',
    'Customer Service',
    'Hospitality & Retail',
    'Logistics & Skilled Trades',
    'Technology & Data'
];

include 'includes/header.php';
?>

<div class="home-page">
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="home-hero-copy">
                        <p class="home-eyebrow">A BETTER WAY TO FIND YOUR NEXT ROLE</p>
                        <h1 class="mb-3">Find work that fits your skills.</h1>
                        <p class="lead mb-4">Explore roles across healthcare, education, business, customer service, sales, technology, and more. Build a profile around the skills and experience you bring.</p>
                        <div class="home-hero-actions d-flex flex-wrap gap-3">
                            <?php if (!is_logged_in()): ?>
                                <a class="btn btn-light" href="<?= SITE_URL ?>/register.php">Create an account</a>
                                <a class="btn btn-outline-light" href="<?= SITE_URL ?>/register.php">Hiring? Join as an employer</a>
                            <?php elseif ($_SESSION['user_role'] === 'candidate'): ?>
                                <a class="btn btn-light" href="<?= SITE_URL ?>/candidate/browse_jobs.php">Browse jobs</a>
                                <a class="btn btn-outline-light" href="<?= SITE_URL ?>/candidate/recommendations.php">Your recommendations</a>
                            <?php elseif ($_SESSION['user_role'] === 'employer'): ?>
                                <a class="btn btn-light" href="<?= SITE_URL ?>/employer/post_job.php">Post a job</a>
                                <a class="btn btn-outline-light" href="<?= SITE_URL ?>/employer/manage_jobs.php">Manage jobs</a>
                            <?php else: ?>
                                <a class="btn btn-light" href="<?= SITE_URL ?>/admin/dashboard.php">Admin dashboard</a>
                            <?php endif; ?>
                        </div>
                        <?php if (!is_logged_in()): ?>
                            <p class="home-hero-note mb-0">Choose a candidate or employer account when you register.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="home-search-panel">
                        <div class="home-search-heading">
                            <span class="home-search-icon" aria-hidden="true">
                                <svg class="nav-icon" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                            </span>
                            <div>
                                <h2 class="h4 mb-1">Search opportunities</h2>
                                <p class="text-muted mb-0">Start with a role, skill, or location.</p>
                            </div>
                        </div>
                        <form action="<?= SITE_URL ?>/candidate/browse_jobs.php" method="GET" class="row g-3">
                            <div class="col-12">
                                <label for="home-keyword" class="form-label">Job title, field, or skill</label>
                                <input id="home-keyword" type="text" name="keyword" class="form-control" placeholder="e.g. teaching, sales, bookkeeping">
                            </div>
                            <div class="col-12">
                                <label for="home-location" class="form-label">Location</label>
                                <input id="home-location" type="text" name="location" class="form-control" placeholder="City, region, or remote">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100">
                                    <svg class="nav-icon me-2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>Search jobs
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="home-featured-section py-5" id="featured-jobs">
        <div class="container">
            <div class="home-section-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <p class="home-eyebrow mb-2">FRESH OPPORTUNITIES</p>
                    <h2 class="mb-2">Recently posted jobs</h2>
                    <p class="text-muted mb-0">Explore active roles shared by employers on the platform.</p>
                </div>
                <a href="<?= SITE_URL ?>/candidate/browse_jobs.php" class="btn btn-outline-primary">Browse all jobs <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
            </div>

            <?php if ($latest_jobs->num_rows > 0): ?>
                <div class="row g-3">
                    <?php while ($job = $latest_jobs->fetch_assoc()): ?>
                        <?php
                        $has_salary_min = $job['salary_min'] !== null && $job['salary_min'] !== '';
                        $has_salary_max = $job['salary_max'] !== null && $job['salary_max'] !== '';
                        $job_action_url = is_logged_in() && $_SESSION['user_role'] === 'candidate'
                            ? SITE_URL . '/candidate/apply.php?job_id=' . (int)$job['id']
                            : SITE_URL . '/login.php?next=' . rawurlencode('candidate/apply.php?job_id=' . (int)$job['id']);
                        $company_words = preg_split('/\s+/', trim((string)$job['company_name']));
                        $company_initials = strtoupper(
                            substr($company_words[0] ?? '', 0, 1)
                            . (isset($company_words[1]) ? substr($company_words[1], 0, 1) : '')
                        );
                        $required_skill_tags = !empty($job['required_skills'])
                            ? explode('|', $job['required_skills'])
                            : [];
                        ?>
                        <div class="col-md-6">
                            <article class="home-job-card h-100">
                                <?php if (!empty($job['image'])): ?>
                                    <div class="home-job-card-image">
                                        <img src="<?= SITE_URL ?>/<?= htmlspecialchars($job['image'], ENT_QUOTES, 'UTF-8') ?>"
                                             alt="" loading="lazy">
                                    </div>
                                <?php endif; ?>
                                <div class="home-job-card-top">
                                    <div class="home-job-company">
                                        <?php if (!empty($job['company_logo_path'])): ?>
                                            <img class="company-logo-image company-logo-image--thumb"
                                                 src="<?= SITE_URL ?>/<?= htmlspecialchars($job['company_logo_path'], ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="">
                                        <?php else: ?>
                                            <span class="home-company-monogram" aria-hidden="true"><?= htmlspecialchars($company_initials, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <span class="badge bg-info"><?= htmlspecialchars($job['job_type']) ?></span>
                                </div>
                                <h3 class="home-job-title"><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <div class="home-job-meta">
                                    <span><?= htmlspecialchars($job['location'] ?: 'Location not specified', ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($has_salary_min || $has_salary_max): ?>
                                        <span class="home-job-salary">
                                            <?php if ($has_salary_min && $has_salary_max): ?>
                                                $<?= number_format((float)$job['salary_min']) ?>–$<?= number_format((float)$job['salary_max']) ?>
                                            <?php elseif ($has_salary_min): ?>
                                                From $<?= number_format((float)$job['salary_min']) ?>
                                            <?php else: ?>
                                                Up to $<?= number_format((float)$job['salary_max']) ?>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($required_skill_tags)): ?>
                                    <div class="home-job-skills" aria-label="Required skills">
                                        <?php foreach (array_slice($required_skill_tags, 0, 3) as $skill_tag): ?>
                                            <span class="home-job-skill"><?= htmlspecialchars($skill_tag, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($required_skill_tags) > 3): ?>
                                            <span class="home-job-skill home-job-skill-more">+<?= count($required_skill_tags) - 3 ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="home-job-card-footer">
                                    <?php if (!empty($job['category'])): ?>
                                        <span class="home-job-category"><?= htmlspecialchars($job['category']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small"><?= htmlspecialchars($job['experience_level']) ?> experience</span>
                                    <?php endif; ?>
                                    <?php if (!is_logged_in() || $_SESSION['user_role'] === 'candidate'): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($job_action_url, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= is_logged_in() ? 'Apply now' : 'Sign in to apply' ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="home-role-note">Candidate applications</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="home-empty-state">
                    <span class="home-empty-icon" aria-hidden="true"><i class="fas fa-briefcase"></i></span>
                    <h3 class="h5">No active jobs just yet</h3>
                    <p class="text-muted mb-0">New opportunities will appear here as employers post them.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="home-category-section py-5">
        <div class="container">
            <div class="home-section-heading text-center">
                <p class="home-eyebrow mb-2">MORE THAN ONE KIND OF CAREER</p>
                <h2 class="mb-2">Opportunities across industries</h2>
                <p class="text-muted mb-0">SkillBridge supports technical and non-technical work. These are examples of fields employers can post in.</p>
            </div>
            <div class="home-category-list mb-4" aria-label="Examples of supported career fields">
                <?php foreach ($supported_fields as $field): ?>
                    <span class="home-category-item"><?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
            </div>
            <?php if ($popular_categories->num_rows > 0): ?>
                <p class="text-center small text-muted mb-2">Categories in current listings</p>
                <div class="home-category-list">
                    <?php while ($category = $popular_categories->fetch_assoc()): ?>
                        <a class="home-category-item text-decoration-none"
                           href="<?= SITE_URL ?>/candidate/browse_jobs.php?category=<?= rawurlencode($category['category']) ?>">
                            <?= htmlspecialchars($category['category'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="home-category-empty text-muted text-center mb-0">Active job categories will appear here as employers post roles.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="home-work-section py-5">
        <div class="container">
            <div class="home-section-heading text-center">
                <p class="home-eyebrow mb-2">SIMPLE BY DESIGN</p>
                <h2 class="mb-2">How it works</h2>
                <p class="text-muted mb-0">A straightforward path for candidates and employers.</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-6">
                    <article class="home-work-card">
                        <div class="home-work-icon" aria-hidden="true"><i class="fas fa-user-tie"></i></div>
                        <div>
                            <p class="home-work-label">FOR CANDIDATES</p>
                            <h3 class="h5">Move your search forward</h3>
                            <p class="text-muted mb-3">Showcase professional, practical, creative, and technical skills, then find roles that fit your experience.</p>
                            <?php if (!is_logged_in()): ?>
                                <a href="<?= SITE_URL ?>/register.php" class="home-text-link">Create a candidate account <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                            <?php elseif ($_SESSION['user_role'] === 'candidate'): ?>
                                <a href="<?= SITE_URL ?>/candidate/browse_jobs.php" class="home-text-link">Browse current jobs <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                            <?php else: ?>
                                <span class="home-role-note">For candidate accounts</span>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
                <div class="col-lg-6">
                    <article class="home-work-card">
                        <div class="home-work-icon" aria-hidden="true"><i class="fas fa-building"></i></div>
                        <div>
                            <p class="home-work-label">FOR EMPLOYERS</p>
                            <h3 class="h5">Connect with applicants</h3>
                            <p class="text-muted mb-3">Set up a company profile, post a role, and review applications from your dashboard.</p>
                            <?php if (!is_logged_in()): ?>
                                <a href="<?= SITE_URL ?>/register.php" class="home-text-link">Create an employer account <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                            <?php elseif ($_SESSION['user_role'] === 'employer'): ?>
                                <a href="<?= SITE_URL ?>/employer/post_job.php" class="home-text-link">Post a job <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                            <?php else: ?>
                                <span class="home-role-note">For employer accounts</span>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="home-matching-section py-5">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <p class="home-eyebrow mb-2">A MORE RELEVANT SEARCH</p>
                    <h2 class="mb-3">Recommendations built around your skills</h2>
                    <p class="text-muted mb-0">Add skills and experience to your profile to get job recommendations ranked against the skills employers request. You stay in control of which opportunities to explore.</p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <?php if (!is_logged_in()): ?>
                        <a href="<?= SITE_URL ?>/register.php" class="btn btn-primary">Create a candidate profile <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
                    <?php elseif ($_SESSION['user_role'] === 'candidate'): ?>
                        <a href="<?= SITE_URL ?>/candidate/recommendations.php" class="btn btn-primary">Explore recommendations <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
                    <?php else: ?>
                        <span class="home-role-note">Recommendations are available to candidates</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="home-stats-section py-4">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="home-stat">
                        <span class="home-stat-icon" aria-hidden="true"><i class="fas fa-briefcase"></i></span>
                        <div><h2><?= number_format((int)$total_jobs) ?></h2><p class="mb-0">Active opportunities</p></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="home-stat">
                        <span class="home-stat-icon" aria-hidden="true"><i class="fas fa-user-friends"></i></span>
                        <div><h2><?= number_format((int)$total_candidates) ?></h2><p class="mb-0">Candidate profiles</p></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="home-stat">
                        <span class="home-stat-icon" aria-hidden="true"><i class="fas fa-building"></i></span>
                        <div><h2><?= number_format((int)$total_employers) ?></h2><p class="mb-0">Employer profiles</p></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'includes/footer.php'; ?>
