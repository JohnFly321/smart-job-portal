<?php
$page_title = 'Admin Dashboard';
require_once '../config/config.php';
check_role('admin');

// Stats
$total_users = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$total_candidates = $conn->query("SELECT COUNT(*) as c FROM candidates")->fetch_assoc()['c'];
$total_employers = $conn->query("SELECT COUNT(*) as c FROM employers")->fetch_assoc()['c'];
$total_jobs = $conn->query("SELECT COUNT(*) as c FROM jobs")->fetch_assoc()['c'];
$total_apps = $conn->query("SELECT COUNT(*) as c FROM applications")->fetch_assoc()['c'];
$active_jobs = $conn->query("SELECT COUNT(*) as c FROM jobs WHERE status='active'")->fetch_assoc()['c'];

// Recent activity
$recent_activity = $conn->query("SELECT al.*, u.name FROM activity_log al 
                                  LEFT JOIN users u ON al.user_id = u.id 
                                  ORDER BY al.created_at DESC LIMIT 10");

include '../includes/header.php';
?>
<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-shield-alt me-2 text-primary"></i>Admin Dashboard</h2>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-icon bg-primary mx-auto mb-2"><i class="fas fa-users"></i></div>
                <h3 class="text-primary mb-0"><?= $total_users ?></h3>
                <small class="text-muted">Total Users</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-icon bg-success mx-auto mb-2"><i class="fas fa-user-tie"></i></div>
                <h3 class="text-success mb-0"><?= $total_candidates ?></h3>
                <small class="text-muted">Candidates</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-icon bg-info mx-auto mb-2"><i class="fas fa-building"></i></div>
                <h3 class="text-info mb-0"><?= $total_employers ?></h3>
                <small class="text-muted">Employers</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card text-center">
                <div class="stat-icon bg-warning mx-auto mb-2"><i class="fas fa-briefcase"></i></div>
                <h3 class="text-warning mb-0"><?= $active_jobs ?>/<?= $total_jobs ?></h3>
                <small class="text-muted">Active/Total Jobs</small>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card p-4">
                <h5>Quick Links</h5>
                <a href="users.php" class="btn btn-outline-primary w-100 mb-2"><i class="fas fa-users me-2"></i>Manage Users</a>
                <a href="jobs.php" class="btn btn-outline-primary w-100 mb-2"><i class="fas fa-briefcase me-2"></i>Manage Jobs</a>
                <a href="applications.php" class="btn btn-outline-primary w-100 mb-2"><i class="fas fa-file-alt me-2"></i>All Applications</a>
                <a href="contact_messages.php" class="btn btn-outline-primary w-100 mb-2"><i class="fas fa-envelope me-2"></i>Contact Messages</a>
                <a href="skills.php" class="btn btn-outline-primary w-100 mb-2"><i class="fas fa-tools me-2"></i>Manage Skills</a>
                <a href="activity.php" class="btn btn-outline-primary w-100"><i class="fas fa-history me-2"></i>Activity Logs</a>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card p-4">
                <h5 class="mb-3">Recent Activity</h5>
                <?php if ($recent_activity->num_rows === 0): ?>
                    <p class="text-muted">No recent activity.</p>
                <?php else: while ($act = $recent_activity->fetch_assoc()): ?>
                    <div class="d-flex border-bottom pb-2 mb-2">
                        <div class="flex-grow-1">
                            <strong><?= htmlspecialchars($act['name'] ?: 'System') ?></strong>
                            <span class="badge bg-secondary ms-1"><?= htmlspecialchars($act['action']) ?></span>
                            <div class="small text-muted"><?= htmlspecialchars($act['details']) ?></div>
                        </div>
                        <small class="text-muted"><?= time_ago($act['created_at']) ?></small>
                    </div>
                <?php endwhile; endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Integration -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card p-4">
            <h5>Jobs by Category</h5>
            <canvas id="jobsChart"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-4">
            <h5>Users by Role</h5>
            <canvas id="usersChart"></canvas>
        </div>
    </div>
</div>

<?php
// Fetch data for charts
$cat_data = $conn->query("SELECT category, COUNT(*) as count FROM jobs GROUP BY category")->fetch_all(MYSQLI_ASSOC);
$role_data = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role")->fetch_all(MYSQLI_ASSOC);
?>

<script>
    // Jobs Chart
    new Chart(document.getElementById('jobsChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($cat_data, 'category'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [{
                data: <?= json_encode(array_column($cat_data, 'count'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                backgroundColor: ['#4361ee', '#3f37c9', '#4cc9f0', '#06d6a0', '#f72585']
            }]
        }
    });

    // Users Chart
    new Chart(document.getElementById('usersChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($role_data, 'role'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [{
                label: 'Total Users',
                data: <?= json_encode(array_column($role_data, 'count'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                backgroundColor: '#4361ee'
            }]
        },
        options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });
</script>
<?php include '../includes/footer.php'; ?>