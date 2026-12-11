<?php
$page_title = 'Browse Jobs';
require_once '../config/config.php';
if (is_logged_in()) {
    check_role('candidate');
}

$keyword = sanitize($_GET['keyword'] ?? '');
$location = sanitize($_GET['location'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$categories = $conn->query("SELECT DISTINCT TRIM(category) AS category
                            FROM jobs
                            WHERE status = 'active'
                              AND (deadline IS NULL OR deadline >= CURRENT_DATE)
                              AND category IS NOT NULL
                              AND TRIM(category) <> ''
                            ORDER BY category")->fetch_all(MYSQLI_ASSOC);

// Base query - using posted_at as seen in your screenshots
$sql = "SELECT j.*, e.company_name, e.logo_path AS company_logo_path
        FROM jobs j
        JOIN employers e ON j.employer_id = e.id
        WHERE j.status = 'active' AND (j.deadline IS NULL OR j.deadline >= CURRENT_DATE)";
$params = [];
$types = "";

if ($keyword) {
    $sql .= " AND (
        j.title LIKE ?
        OR j.description LIKE ?
        OR j.category LIKE ?
        OR EXISTS (
            SELECT 1
            FROM job_skills js
            JOIN skills s ON s.id = js.skill_id
            WHERE js.job_id = j.id AND s.name LIKE ?
        )
    )";
    $kw = "%$keyword%";
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
    $types .= "ssss";
}
if ($location) {
    $sql .= " AND j.location LIKE ?";
    $params[] = "%$location%"; 
    $types .= "s";
}
if ($type) {
    $sql .= " AND j.job_type = ?";
    $params[] = $type; 
    $types .= "s";
}
if ($category) {
    $sql .= " AND j.category = ?";
    $params[] = $category;
    $types .= "s";
}

// FIXED: Reverted to posted_at to match your database schema
$sql .= " ORDER BY j.posted_at DESC, j.id DESC";

$stmt = $conn->prepare($sql);

// Safety check for prepared statement
if (!$stmt) {
    die("Database Error: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    die("Query Execution Error: " . $stmt->error);
}

$jobs = $stmt->get_result();

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="candidate-page-heading">
        <p class="candidate-eyebrow">FIND YOUR NEXT OPPORTUNITY</p>
        <h1 class="h2 mb-2">Browse jobs</h1>
        <p class="text-muted mb-0">Explore roles across industries. Search by job title, field, skill, location, or employment type.</p>
    </div>
    
    <!-- Search Filter -->
    <div class="card candidate-filter-panel mb-4">
        <div class="candidate-panel-heading">
            <div>
                <h2 class="h5 mb-1">Search opportunities</h2>
                <p class="text-muted small mb-0">Adjust your search anytime to explore more roles.</p>
            </div>
        </div>
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="job-keyword" class="form-label">Job title, field, or skill</label>
                <input id="job-keyword" type="text" name="keyword" class="form-control" placeholder="e.g. teaching, sales, bookkeeping" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-3">
                <label for="job-location" class="form-label">Location</label>
                <input id="job-location" type="text" name="location" class="form-control" placeholder="City, region, or remote" value="<?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
                <label for="job-category" class="form-label">Career field</label>
                <select id="job-category" name="category" class="form-select">
                    <option value="">All fields</option>
                    <?php foreach ($categories as $available_category): ?>
                        <?php $category_name = $available_category['category']; ?>
                        <option value="<?= htmlspecialchars($category_name, ENT_QUOTES, 'UTF-8') ?>" <?= $category === $category_name ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category_name, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="job-type" class="form-label">Employment type</label>
                <select id="job-type" name="type" class="form-select">
                    <option value="">All Job Types</option>
                    <option value="Full-time" <?= $type=='Full-time'?'selected':'' ?>>Full-time</option>
                    <option value="Part-time" <?= $type=='Part-time'?'selected':'' ?>>Part-time</option>
                    <option value="Contract" <?= $type=='Contract'?'selected':'' ?>>Contract</option>
                    <option value="Internship" <?= $type=='Internship'?'selected':'' ?>>Internship</option>
                    <option value="Remote" <?= $type=='Remote'?'selected':'' ?>>Remote</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1" aria-hidden="true"></i> Search</button>
            </div>
        </form>
    </div>

    <!-- Job Listings -->
    <?php if ($jobs->num_rows > 0): ?>
        <div class="candidate-results-heading">
            <h2 class="h5 mb-0">Available jobs</h2>
            <span class="text-muted small"><?= (int)$jobs->num_rows ?> <?= $jobs->num_rows === 1 ? 'role' : 'roles' ?></span>
        </div>
        <?php while ($job = $jobs->fetch_assoc()): ?>
            <?php
            $has_salary_min = $job['salary_min'] !== null && $job['salary_min'] !== '';
            $has_salary_max = $job['salary_max'] !== null && $job['salary_max'] !== '';
            $description = trim(strip_tags($job['description']));
            ?>
            <article class="job-card candidate-job-card">
                <?php if (!empty($job['image'])): ?>
                    <div class="job-image-container candidate-job-image">
                        <img src="<?= SITE_URL ?>/<?= htmlspecialchars($job['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                <?php endif; ?>
                <div class="candidate-job-content">
                    <div class="candidate-job-main">
                        <div class="candidate-job-title-row">
                            <h3 class="h5 mb-1"><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <span class="badge bg-info"><?= htmlspecialchars($job['job_type'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <p class="candidate-job-company mb-3">
                            <?php if (!empty($job['company_logo_path'])): ?>
                                <img class="company-logo-image company-logo-image--thumb"
                                     src="<?= SITE_URL ?>/<?= htmlspecialchars($job['company_logo_path'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?> logo">
                            <?php else: ?>
                                <i class="fas fa-building me-2" aria-hidden="true"></i>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span><i class="fas fa-map-marker-alt me-2" aria-hidden="true"></i><?= htmlspecialchars($job['location'] ?: 'Location not specified', ENT_QUOTES, 'UTF-8') ?></span>
                        </p>
                        <div class="candidate-job-tags mb-3">
                            <span class="badge bg-light text-dark"><?= htmlspecialchars($job['experience_level'], ENT_QUOTES, 'UTF-8') ?> experience</span>
                            <?php if (!empty($job['category'])): ?>
                                <span class="badge bg-light text-dark"><?= htmlspecialchars($job['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <?php if ($has_salary_min || $has_salary_max): ?>
                                <span class="badge bg-success">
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
                        <p class="candidate-job-description mb-0"><?= htmlspecialchars(mb_strimwidth($description, 0, 180, '...'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="candidate-job-action">
                        <small class="text-muted"><i class="far fa-clock me-1" aria-hidden="true"></i><?= htmlspecialchars(time_ago($job['posted_at']), ENT_QUOTES, 'UTF-8') ?></small>
                        <?php
                        $apply_url = is_logged_in()
                            ? 'apply.php?job_id=' . (int)$job['id']
                            : SITE_URL . '/login.php?next=' . rawurlencode('candidate/apply.php?job_id=' . (int)$job['id']);
                        ?>
                        <a href="<?= htmlspecialchars($apply_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                            <?= is_logged_in() ? 'View and apply' : 'Sign in to apply' ?>
                        </a>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    <?php endif; ?>
    
    <?php if ($jobs->num_rows === 0): ?>
        <div class="candidate-empty-state">
            <span class="candidate-empty-icon"><i class="fas fa-search" aria-hidden="true"></i></span>
            <h2 class="h5">No jobs found</h2>
            <p class="text-muted mb-3">Try changing your keyword, location, or employment type.</p>
            <?php if ($keyword || $location || $type): ?>
                <a href="browse_jobs.php" class="btn btn-outline-primary">Clear search</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>