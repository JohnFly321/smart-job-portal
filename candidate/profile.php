<?php
$page_title = 'My Profile';
require_once '../config/config.php';
check_role('candidate');

$cand_id = $_SESSION['candidate_id'];
$user_id = $_SESSION['user_id'];
$success = $error = '';

$stmt = $conn->prepare("SELECT u.name, u.email, c.* FROM users u JOIN candidates c ON u.id = c.user_id WHERE c.id = ?");
$stmt->bind_param("i", $cand_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $headline = sanitize($_POST['headline'] ?? '');
    $summary = sanitize($_POST['summary'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $experience_years = max(0, (int)($_POST['experience_years'] ?? 0));
    $education = sanitize($_POST['education'] ?? '');
    
    $resume_path = $data['resume_path'] ?? null;
    $profile_image_path = $data['profile_image'] ?? null;
    $uploaded_paths = [];

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $image = $_FILES['profile_image'];
        $ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
        $allowed_mimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp'
        ];

        if ($image['error'] !== UPLOAD_ERR_OK) {
            $error = 'Profile picture upload failed. Please try again.';
        } elseif ($image['size'] > 2 * 1024 * 1024) {
            $error = 'Profile picture must be 2 MB or smaller.';
        } elseif (
            !isset($allowed_mimes[$ext])
            || (new finfo(FILEINFO_MIME_TYPE))->file($image['tmp_name']) !== $allowed_mimes[$ext]
            || !getimagesize($image['tmp_name'])
        ) {
            $error = 'Invalid profile picture. Upload a JPG, PNG, or WEBP image.';
        } else {
            $new_name = 'profile_' . $user_id . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
            $upload_dir = __DIR__ . '/../uploads/profile_images/';
            if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                $error = 'Failed to prepare profile picture storage.';
            } elseif (move_uploaded_file($image['tmp_name'], $upload_dir . $new_name)) {
                $profile_image_path = 'uploads/profile_images/' . $new_name;
                $uploaded_paths[] = $upload_dir . $new_name;
            } else {
                $error = 'Failed to save your profile picture.';
            }
        }
    }

    if (isset($_FILES['resume']) && $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE) {
        $ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
        $allowed_mimes = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip']
        ];

        if (!$error && $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
            $error = "Resume upload failed. Please try again.";
        } elseif (!$error && $_FILES['resume']['size'] > 10 * 1024 * 1024) {
            $error = "Resume must be 10 MB or smaller.";
        } elseif (!$error && !isset($allowed_mimes[$ext])) {
            $error = "Invalid file type. Only PDF, DOC, and DOCX are allowed.";
        } elseif (!$error) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['resume']['tmp_name']);
            if (!in_array($mime, $allowed_mimes[$ext], true)) {
                $error = "The uploaded file content does not match a supported resume type.";
            } else {
                $new_name = 'resume_' . $user_id . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
                $upload_dir = __DIR__ . '/../uploads/resumes/';
                if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                    $error = "Failed to prepare resume storage.";
                } elseif (move_uploaded_file($_FILES['resume']['tmp_name'], $upload_dir . $new_name)) {
                    $resume_path = 'uploads/resumes/' . $new_name;
                    $uploaded_paths[] = $upload_dir . $new_name;
                } else {
                    $error = "Failed to upload resume.";
                }
            }
        }
    }
    
    if (!$error) {
        $stmt = $conn->prepare("UPDATE candidates
                                SET headline=?, summary=?, phone=?, location=?, experience_years=?, education=?, resume_path=?, profile_image=?
                                WHERE id=? AND user_id=?");
        if (!$stmt) {
            error_log('Unable to prepare candidate profile update: ' . $conn->error);
            $error = "Failed to update your profile. Please try again.";
        } else {
            $stmt->bind_param(
                "ssssisssii",
                $headline,
                $summary,
                $phone,
                $location,
                $experience_years,
                $education,
                $resume_path,
                $profile_image_path,
                $cand_id,
                $user_id
            );
        }

        if (!$error && $stmt->execute()) {
            $success = "Profile updated successfully!";
            log_activity($user_id, 'update_profile', 'Candidate updated profile');
        } elseif (!$error) {
            error_log('Unable to update candidate profile: ' . $stmt->error);
            $error = "Failed to update your profile. Please try again.";
        }
    }

    if ($error) {
        foreach ($uploaded_paths as $uploaded_path) {
            if (is_file($uploaded_path) && !unlink($uploaded_path)) {
                error_log('Unable to remove uploaded candidate file after failed profile update.');
            }
        }
    }
}

$stmt = $conn->prepare("SELECT u.name, u.email, c.* FROM users u JOIN candidates c ON u.id = c.user_id WHERE c.id = ?");
$stmt->bind_param("i", $cand_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

include '../includes/header.php';
?>
<div class="container py-4 candidate-page">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <section class="card candidate-form-panel">
                <div class="candidate-page-heading">
                    <p class="candidate-eyebrow">YOUR PROFESSIONAL PROFILE</p>
                    <h1 class="h2 mb-2">Edit profile</h1>
                    <p class="text-muted mb-0">Keep your experience and contact details up to date.</p>
                </div>
                <?php if ($success): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data" class="candidate-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-4">
                        <label for="profile-image" class="form-label">Profile picture</label>
                        <?php if (!empty($data['profile_image'])): ?>
                            <div class="mb-2">
                                <img class="candidate-profile-image candidate-profile-image--preview"
                                     src="<?= SITE_URL ?>/<?= htmlspecialchars($data['profile_image'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8') ?> profile picture">
                            </div>
                        <?php endif; ?>
                        <input id="profile-image" type="file" name="profile_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <small class="form-text text-muted">JPG, PNG, or WEBP; maximum 2 MB. Your picture will be visible to employers reviewing your applications.</small>
                    </div>
                    <div class="row" id="account-details">
                        <div class="col-md-6 mb-3">
                            <label for="profile-name" class="form-label">Full name</label>
                            <input id="profile-name" type="text" class="form-control" value="<?= htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8') ?>" disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="profile-email" class="form-label">Email</label>
                            <input id="profile-email" type="email" class="form-control" value="<?= htmlspecialchars($data['email'], ENT_QUOTES, 'UTF-8') ?>" disabled>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="profile-headline" class="form-label">Professional headline</label>
                        <input id="profile-headline" type="text" name="headline" class="form-control" value="<?= htmlspecialchars($data['headline'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Teacher, Bookkeeper, Sales Associate, or Web Developer">
                    </div>
                    <div class="mb-3">
                        <label for="profile-summary" class="form-label">Professional summary</label>
                        <textarea id="profile-summary" name="summary" class="form-control" rows="4"><?= htmlspecialchars($data['summary'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <small class="form-text text-muted">Describe your experience, strengths, and achievements in your field. You do not need a technology background.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="profile-phone" class="form-label">Phone</label>
                            <input id="profile-phone" type="text" name="phone" class="form-control" value="<?= htmlspecialchars($data['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="profile-location" class="form-label">Location</label>
                            <input id="profile-location" type="text" name="location" class="form-control" value="<?= htmlspecialchars($data['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="profile-experience" class="form-label">Years of experience</label>
                            <input id="profile-experience" type="number" name="experience_years" class="form-control" min="0" value="<?= (int)$data['experience_years'] ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="profile-education" class="form-label">Education</label>
                            <input id="profile-education" type="text" name="education" class="form-control" value="<?= htmlspecialchars($data['education'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="profile-resume" class="form-label">Resume</label>
                        <input id="profile-resume" type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx">
                        <?php if ($data['resume_path']): ?>
                            <small class="form-text">Current resume: <a href="<?= SITE_URL ?>/download_resume.php?own=1">Download resume</a></small>
                        <?php endif; ?>
                        <small class="form-text">PDF, DOC, or DOCX; maximum size 10 MB.</small>
                    </div>
                    <div class="candidate-form-actions">
                        <button type="submit" class="btn btn-primary">Save changes</button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>