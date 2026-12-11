<?php
$page_title = 'Employer Dashboard';
require_once '../config/config.php';
check_role('employer');

$emp_id = $_SESSION['employer_id'];
$user_id = $_SESSION['user_id'];

$total_jobs = $conn->query("SELECT COUNT(*) as c FROM jobs WHERE employer_id = $emp_id")->fetch_assoc()['c'];
$total_apps = $conn->query("SELECT COUNT(*) as c FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.employer_id = $emp_id")->fetch_assoc()['c'];

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="candidate-page-heading">
        <p class="candidate-eyebrow">EMPLOYER WORKSPACE</p>
        <h1 class="h2 mb-2">Employer overview</h1>
        <p class="text-muted mb-0">Manage your listings and keep track of applicant activity.</p>
    </div>

    <div class="employer-dashboard-grid mb-4">
        <section class="stat-card employer-stat-card">
            <span class="employer-stat-icon" aria-hidden="true"><i class="fas fa-briefcase"></i></span>
            <div>
                <strong class="employer-stat-value"><?= (int)$total_jobs ?></strong>
                <p>Active job postings</p>
            </div>
        </section>
        <section class="stat-card employer-stat-card">
            <span class="employer-stat-icon" aria-hidden="true"><i class="fas fa-users"></i></span>
            <div>
                <strong class="employer-stat-value"><?= (int)$total_apps ?></strong>
                <p>Applications received</p>
            </div>
        </section>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card candidate-panel h-100">
                <div class="candidate-panel-heading">
                    <div>
                        <p class="candidate-eyebrow">QUICK ACTIONS</p>
                        <h2 class="h5 mb-0">Workspace</h2>
                    </div>
                </div>
                <div class="employer-dashboard-actions mt-3">
                    <a href="post_job.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Post a job</a>
                    <a href="manage_jobs.php" class="btn btn-outline-primary"><i class="fas fa-list me-2"></i>Manage listings</a>
                </div>
            </section>
        </div>
        <div class="col-lg-8">
            <section class="card candidate-panel h-100">
                <div class="candidate-panel-heading">
                    <div>
                        <p class="candidate-eyebrow">APPLICATIONS</p>
                        <h2 class="h5 mb-0">Applications by job</h2>
                    </div>
                </div>
                <div class="pt-3">
                    <canvas id="appChart" height="110" aria-label="Applications received for each job"></canvas>
                </div>
            </section>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php
$app_data = $conn->query("SELECT j.title, COUNT(a.id) as count FROM jobs j 
                          LEFT JOIN applications a ON j.id = a.job_id 
                          WHERE j.employer_id = $emp_id GROUP BY j.id")->fetch_all(MYSQLI_ASSOC);
?>
<script>
    new Chart(document.getElementById('appChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($app_data, 'title'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [{
                label: 'Applications Received',
                data: <?= json_encode(array_column($app_data, 'count'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                backgroundColor: '#175b78',
                borderRadius: 6,
                borderSkipped: false,
                maxBarThickness: 48
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, precision: 0 },
                    grid: { color: '#e7edf2' }
                }
            }
        }
    });
</script>
<?php include '../includes/footer.php'; ?>