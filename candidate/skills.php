<?php
$page_title = 'My Skills';
require_once '../config/config.php';
check_role('candidate');

$cand_id = $_SESSION['candidate_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    if (($_POST['action'] ?? '') === 'delete') {
        $del_id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM candidate_skills WHERE id = ? AND candidate_id = ?");
        $stmt->bind_param("ii", $del_id, $cand_id);
        $stmt->execute();
        header('Location: skills.php');
        exit;
    } elseif (isset($_POST['add_skill'])) {
        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $proficiency = sanitize($_POST['proficiency'] ?? '');
        $years = (float)($_POST['years_experience'] ?? 0);

        $stmt = $conn->prepare("INSERT INTO candidate_skills (candidate_id, skill_id, proficiency, years_experience) VALUES (?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE proficiency = VALUES(proficiency), years_experience = VALUES(years_experience)");
        $stmt->bind_param("iisd", $cand_id, $skill_id, $proficiency, $years);
        if ($stmt->execute()) {
            $success = "Skill added/updated!";
        } else {
            $error = "Failed to add skill.";
        }
    }
}

// Get existing skills
$my_skills = $conn->prepare("SELECT cs.id, cs.proficiency, cs.years_experience, s.name, s.category 
                             FROM candidate_skills cs 
                             JOIN skills s ON cs.skill_id = s.id 
                             WHERE cs.candidate_id = ? ORDER BY s.name");
$my_skills->bind_param("i", $cand_id);
$my_skills->execute();
$my_skills_result = $my_skills->get_result();

// Get all available skills
$all_skills = $conn->query("SELECT * FROM skills ORDER BY category, name")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="candidate-page-heading">
        <p class="candidate-eyebrow">PROFILE DETAILS</p>
        <h1 class="h2 mb-2">Manage your skills</h1>
        <p class="text-muted mb-0">Add the professional, practical, creative, and technical skills that reflect your experience. They help match you with relevant roles across industries.</p>
    </div>

    <?php if ($success): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="row g-4">
        <!-- My Skills -->
        <div class="col-lg-7">
            <section class="card candidate-panel h-100">
                <div class="candidate-panel-heading">
                    <div>
                        <p class="candidate-eyebrow">YOUR PROFILE</p>
                        <h2 class="h5 mb-0">Added skills <span class="candidate-count"><?= (int)$my_skills_result->num_rows ?></span></h2>
                    </div>
                </div>
                <?php if ($my_skills_result->num_rows === 0): ?>
                    <div class="candidate-empty-state candidate-empty-state-compact">
                        <span class="candidate-empty-icon"><i class="fas fa-tools" aria-hidden="true"></i></span>
                        <h3 class="h6">No skills added yet</h3>
                        <p class="text-muted mb-0">Choose a skill and add your proficiency to get started.</p>
                    </div>
                <?php else: ?>
                    <?php while ($skill = $my_skills_result->fetch_assoc()): 
                        $prof_color = [
                            'beginner' => 'secondary', 'intermediate' => 'info', 
                            'advanced' => 'primary', 'expert' => 'success'
                        ][$skill['proficiency']];
                    ?>
                    <div class="candidate-skill-row">
                        <div class="candidate-skill-details">
                            <strong><?= htmlspecialchars($skill['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($skill['category'])): ?>
                                <span class="small text-muted"><?= htmlspecialchars($skill['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <span class="candidate-skill-meta">
                                <span class="badge bg-<?= $prof_color ?>"><?= ucfirst(htmlspecialchars($skill['proficiency'], ENT_QUOTES, 'UTF-8')) ?></span>
                                <small class="text-muted"><?= htmlspecialchars((string)$skill['years_experience'], ENT_QUOTES, 'UTF-8') ?> yrs</small>
                            </span>
                        </div>
                        <form method="POST" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$skill['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Remove <?= htmlspecialchars($skill['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    onclick="return confirm('Remove this skill?');">
                                <i class="fas fa-trash-alt" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </section>
        </div>

        <!-- Add Skill Form -->
        <div class="col-lg-5">
            <section class="card candidate-panel">
                <div class="candidate-panel-heading">
                    <div>
                        <p class="candidate-eyebrow">BUILD YOUR PROFILE</p>
                        <h2 class="h5 mb-0">Add a skill</h2>
                    </div>
                </div>
                <?php if (empty($all_skills)): ?>
                    <div class="candidate-empty-state candidate-empty-state-compact">
                        <p class="text-muted mb-0">There are no skills available to add right now.</p>
                    </div>
                <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="candidate-skill" class="form-label">Select skill <span class="text-danger">*</span></label>
                        <select id="candidate-skill" name="skill_id" class="form-select" required>
                            <option value="">-- Choose a skill --</option>
                            <?php 
                            $current_cat = '';
                            foreach ($all_skills as $s): 
                                $category = trim((string)($s['category'] ?? ''));
                                $category = $category !== '' ? $category : 'Other skills';
                                if ($category !== $current_cat) {
                                    if ($current_cat !== '') echo '</optgroup>';
                                    echo '<optgroup label="' . htmlspecialchars($category, ENT_QUOTES, 'UTF-8') . '">';
                                    $current_cat = $category;
                                }
                            ?>
                                <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                            <?php if ($current_cat !== ''): ?></optgroup><?php endif; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="candidate-proficiency" class="form-label">Proficiency level <span class="text-danger">*</span></label>
                        <select id="candidate-proficiency" name="proficiency" class="form-select" required>
                            <option value="beginner">Beginner</option>
                            <option value="intermediate" selected>Intermediate</option>
                            <option value="advanced">Advanced</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="candidate-skill-years" class="form-label">Years of experience <span class="text-danger">*</span></label>
                        <input id="candidate-skill-years" type="number" name="years_experience" class="form-control" min="0" max="30" step="0.5" value="1" required>
                    </div>
                    <button type="submit" name="add_skill" class="btn btn-primary w-100">
                        <i class="fas fa-plus me-2" aria-hidden="true"></i>Add skill
                    </button>
                </form>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>