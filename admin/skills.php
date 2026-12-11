<?php
$page_title = 'Manage Skills';
require_once '../config/config.php';
check_role('admin');

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    if (($_POST['action'] ?? '') === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM skills WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header('Location: skills.php');
        exit;
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        if (!empty($name) && !empty($category)) {
            $stmt = $conn->prepare("INSERT INTO skills (name, category) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $category);
            if ($stmt->execute()) $success = "Skill added!";
            else $error = "Skill already exists or failed.";
        }
    }
}

$skills = $conn->query("SELECT * FROM skills ORDER BY category, name");

include '../includes/header.php';
?>
<div class="container py-4">
    <h2 class="mb-4"><i class="fas fa-tools me-2"></i>Manage Skills Master List</h2>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card p-4">
                <h5>Add New Skill</h5>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <input type="text" name="name" class="form-control" placeholder="Skill name (e.g., Bookkeeping, Teaching, or Excel)" required>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="category" class="form-control" placeholder="Category (e.g., Education, Finance, or Healthcare)" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Add Skill</button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card p-4">
                <h5>Existing Skills (<?= $skills->num_rows ?>)</h5>
                <div class="row">
                    <?php while ($s = $skills->fetch_assoc()): ?>
                    <div class="col-md-6 mb-2">
                        <div class="d-flex justify-content-between align-items-center border p-2 rounded">
                            <div>
                                <strong><?= htmlspecialchars($s['name']) ?></strong>
                                <small class="text-muted ms-1">(<?= htmlspecialchars($s['category']) ?>)</small>
                            </div>
                            <form method="POST" class="m-0">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Delete this skill?');">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>