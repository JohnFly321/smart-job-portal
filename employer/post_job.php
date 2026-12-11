<?php
$page_title = 'Post a Job';
require_once '../config/config.php';
check_role('employer');

$emp_id = $_SESSION['employer_id'];
$success = '';
$error = '';

// Get skills grouped by field for the multi-select.
$skills = $conn->query("SELECT * FROM skills ORDER BY category, name")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $requirements = sanitize($_POST['requirements']);
    $location = sanitize($_POST['location']);
    $job_type = sanitize($_POST['job_type']);
    $experience_level = sanitize($_POST['experience_level']);
    $salary_min_input = trim($_POST['salary_min'] ?? '');
    $salary_max_input = trim($_POST['salary_max'] ?? '');
    $salary_min = $salary_min_input === '' ? null : (float)$salary_min_input;
    $salary_max = $salary_max_input === '' ? null : (float)$salary_max_input;
    $category = sanitize($_POST['category']);
    $deadline = sanitize($_POST['deadline']);
    $required_skills = $_POST['required_skills'] ?? [];

    if (
        ($salary_min_input !== '' && (!is_numeric($salary_min_input) || $salary_min < 0))
        || ($salary_max_input !== '' && (!is_numeric($salary_max_input) || $salary_max < 0))
    ) {
        $error = 'Salary amounts must be valid non-negative numbers.';
    } elseif ($salary_min !== null && $salary_max !== null && $salary_min > $salary_max) {
        $error = 'Minimum salary cannot be higher than maximum salary.';
    }
    if (!$error && $deadline === '') {
        $error = 'Application deadline is required.';
    } elseif (!$error && $deadline < date('Y-m-d')) {
        $error = 'Application deadline cannot be in the past.';
    }
    
    // ==========================================
    // NEW: Handle Image Upload
    // ==========================================
    $image_path = null;
    if (!$error && isset($_FILES['job_image']) && $_FILES['job_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file_tmp = $_FILES['job_image']['tmp_name'];
        $file_ext = strtolower(pathinfo($_FILES['job_image']['name'], PATHINFO_EXTENSION));
        $allowed_mimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp'
        ];

        if ($_FILES['job_image']['error'] !== UPLOAD_ERR_OK) {
            $error = "Image upload failed. Please try again.";
        } elseif (
            $_FILES['job_image']['size'] <= 2000000
            && isset($allowed_mimes[$file_ext])
            && (new finfo(FILEINFO_MIME_TYPE))->file($file_tmp) === $allowed_mimes[$file_ext]
        ) {
            $new_filename = 'job_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_dir = __DIR__ . '/../uploads/jobs/';
            
            // Ensure directory exists
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $destination = $upload_dir . $new_filename;
            if (move_uploaded_file($file_tmp, $destination)) {
                $image_path = 'uploads/jobs/' . $new_filename;
            } else {
                $error = "Failed to upload image to server.";
            }
        } else {
            $error = "Invalid image file. Only JPG, PNG, or WEBP images under 2MB are allowed.";
        }
    }
    // ==========================================

    if (!$error) {
        // Updated INSERT to include 'image' column
        $stmt = $conn->prepare("INSERT INTO jobs (employer_id, title, description, image, requirements, location, job_type, experience_level, salary_min, salary_max, category, deadline) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        // Updated bind_param types: i, s, s, s, s, s, s, s, d, d, s, s
        $stmt->bind_param("isssssssddss", $emp_id, $title, $description, $image_path, $requirements, $location, $job_type, $experience_level, $salary_min, $salary_max, $category, $deadline);
        
        if ($stmt->execute()) {
            $job_id = $conn->insert_id;
            
            // Insert job skills
            if (!empty($required_skills)) {
                $skill_stmt = $conn->prepare("INSERT INTO job_skills (job_id, skill_id, importance) VALUES (?, ?, 'required')");
                foreach ($required_skills as $skill_id) {
                    $skill_stmt->bind_param("ii", $job_id, $skill_id);
                    $skill_stmt->execute();
                }
            }
            
            $success = "Job posted successfully!";
            log_activity($_SESSION['user_id'], 'post_job', "Posted job: $title");
        } else {
            $error = "Failed to post job to database.";
        }
    }
}

include '../includes/header.php';
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card p-4">
                <h4 class="mb-4"><i class="fas fa-briefcase me-2"></i>Post a New Job</h4>
                <?php if ($success): ?><div class="alert alert-success"><?= $success ?> <a href="manage_jobs.php">View Jobs</a></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                
                <!-- ADDED enctype="multipart/form-data" for file uploads -->
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Job Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Job Type *</label>
                            <select name="job_type" class="form-select" required>
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                                <option value="Remote">Remote</option>
                                <option value="Internship">Internship</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Experience Level *</label>
                            <select name="experience_level" class="form-select" required>
                                <option value="Entry">Entry Level</option>
                                <option value="Mid">Mid Level</option>
                                <option value="Senior">Senior Level</option>
                                <option value="Lead">Lead</option>
                                <option value="Executive">Executive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Location *</label>
                        <input type="text" name="location" class="form-control" placeholder="e.g., New York, USA or Remote" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Job Category / Field *</label>
                        <input type="text" name="category" class="form-control" placeholder="e.g., Healthcare, Education, Sales, Finance, Hospitality, or IT" maxlength="100" required>
                        <small class="form-text text-muted">Choose the field that best describes this role. Technical and non-technical categories are welcome.</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Min Salary ($) <span class="text-muted">(optional)</span></label>
                            <input type="number" name="salary_min" class="form-control" min="0" step="0.01">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Max Salary ($) <span class="text-muted">(optional)</span></label>
                            <input type="number" name="salary_max" class="form-control" min="0" step="0.01">
                        </div>
                    </div>

                    <!-- NEW: Job Image Upload Field -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Job Image / Banner (Optional)</label>
                        <input type="file" name="job_image" class="form-control" accept="image/jpeg, image/png, image/webp">
                        <small class="text-muted">Upload a professional image for the job card (JPG, PNG, WEBP). Max 2MB.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Required Skills (select all that apply) *</label>
                        <select name="required_skills[]" class="form-select" multiple size="5" required>
                            <?php
                            $current_skill_category = '';
                            foreach ($skills as $skill):
                                $skill_category = trim((string)($skill['category'] ?? ''));
                                $skill_category = $skill_category !== '' ? $skill_category : 'Other skills';
                                if ($skill_category !== $current_skill_category):
                                    if ($current_skill_category !== '') echo '</optgroup>';
                                    $current_skill_category = $skill_category;
                            ?>
                                <optgroup label="<?= htmlspecialchars($skill_category, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                                <option value="<?= (int)$skill['id'] ?>"><?= htmlspecialchars($skill['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                            <?php if ($current_skill_category !== ''): ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                        <small class="text-muted">Select role-specific technical, practical, communication, or industry skills. On a computer, use Ctrl-click or Command-click to select more than one. Candidates are compared against these when applications are reviewed.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Job Description *</label>
                        <textarea name="description" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Requirements *</label>
                        <textarea name="requirements" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Application Deadline</label>
                        <input type="date" name="deadline" class="form-control" min="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-2"></i>Post Job</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>