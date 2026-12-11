<?php
$page_title = 'Company Profile';
require_once '../config/config.php';
check_role('employer');

$emp_id = (int)$_SESSION['employer_id'];
$user_id = (int)$_SESSION['user_id'];
$success = '';
$error = '';
$stmt = $conn->prepare("SELECT company_name, company_website, industry, company_size, location, description, logo_path
                        FROM employers WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $emp_id, $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

if (!$profile) {
    http_response_code(404);
    exit('Company profile not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $company_name = sanitize($_POST['company_name'] ?? '');
    $company_website = trim($_POST['company_website'] ?? '');
    $industry = sanitize($_POST['industry'] ?? '');
    $company_size = sanitize($_POST['company_size'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $current_logo_path = $profile['logo_path'] ?? null;
    $profile = [
        'company_name' => $company_name,
        'company_website' => $company_website,
        'industry' => $industry,
        'company_size' => $company_size,
        'location' => $location,
        'description' => $description,
        'logo_path' => $current_logo_path
    ];

    if ($company_name === '') {
        $error = 'Company name is required.';
    } elseif ($company_website !== '' && !filter_var($company_website, FILTER_VALIDATE_URL)) {
        $error = 'Enter a valid website URL, including https://.';
    }

    $new_logo_path = null;
    if (!$error && isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = $_FILES['company_logo'];
        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        $allowed_mimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp'
        ];

        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $error = 'Logo upload failed. Please try again.';
        } elseif ($upload['size'] > 2 * 1024 * 1024) {
            $error = 'Company logo must be 2 MB or smaller.';
        } elseif (
            !isset($allowed_mimes[$extension])
            || (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']) !== $allowed_mimes[$extension]
        ) {
            $error = 'Invalid logo file. Upload a JPG, PNG, or WEBP image.';
        } else {
            $upload_dir = __DIR__ . '/../uploads/employers/';
            if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                $error = 'Failed to prepare logo storage.';
            } else {
                $new_filename = 'company_' . $emp_id . '_' . bin2hex(random_bytes(16)) . '.' . $extension;
                if (move_uploaded_file($upload['tmp_name'], $upload_dir . $new_filename)) {
                    $new_logo_path = 'uploads/employers/' . $new_filename;
                } else {
                    $error = 'Failed to save the uploaded company logo.';
                }
            }
        }
    }

    if (!$error) {
        if ($new_logo_path !== null) {
            $update = $conn->prepare("UPDATE employers
                                      SET company_name = ?, company_website = ?, industry = ?, company_size = ?, location = ?, description = ?, logo_path = ?
                                      WHERE id = ? AND user_id = ?");
        } else {
            $update = $conn->prepare("UPDATE employers
                                      SET company_name = ?, company_website = ?, industry = ?, company_size = ?, location = ?, description = ?
                                      WHERE id = ? AND user_id = ?");
        }
        if (!$update) {
            error_log('Unable to prepare company profile update: ' . $conn->error);
            $error = 'We could not save your profile right now. Please try again.';
            if ($new_logo_path !== null) {
                $uploaded_logo = __DIR__ . '/../' . $new_logo_path;
                if (is_file($uploaded_logo) && !unlink($uploaded_logo)) {
                    error_log('Unable to remove uploaded company logo after failed profile update.');
                }
            }
        } else {
            if ($new_logo_path !== null) {
                $update->bind_param(
                    "sssssssii",
                    $company_name,
                    $company_website,
                    $industry,
                    $company_size,
                    $location,
                    $description,
                    $new_logo_path,
                    $emp_id,
                    $user_id
                );
            } else {
                $update->bind_param(
                    "ssssssii",
                    $company_name,
                    $company_website,
                    $industry,
                    $company_size,
                    $location,
                    $description,
                    $emp_id,
                    $user_id
                );
            }
            if ($update->execute()) {
                if ($new_logo_path !== null) {
                    $profile['logo_path'] = $new_logo_path;
                }
                $success = 'Company profile updated.';
            } else {
                error_log('Unable to update company profile: ' . $update->error);
                $error = 'We could not save your profile right now. Please try again.';
                if ($new_logo_path !== null) {
                    $uploaded_logo = __DIR__ . '/../' . $new_logo_path;
                    if (is_file($uploaded_logo) && !unlink($uploaded_logo)) {
                        error_log('Unable to remove uploaded company logo after failed profile update.');
                    }
                }
            }
        }
    }
}

include '../includes/header.php';
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="mb-4">
                <p class="candidate-eyebrow">EMPLOYER ACCOUNT</p>
                <h1 class="h2 mb-1">Company profile</h1>
                <p class="text-muted mb-0">Keep your organization details current for candidates.</p>
            </div>
            <div class="card p-4" id="company-profile">
                <?php if ($success): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-4">
                        <label for="company-logo" class="form-label">Company logo</label>
                        <?php if (!empty($profile['logo_path'])): ?>
                            <div class="mb-2">
                                <img class="company-logo-image company-logo-image--preview"
                                     src="<?= SITE_URL ?>/<?= htmlspecialchars($profile['logo_path'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($profile['company_name'], ENT_QUOTES, 'UTF-8') ?> logo">
                            </div>
                        <?php endif; ?>
                        <input id="company-logo" type="file" name="company_logo" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <small class="form-text text-muted">JPG, PNG, or WEBP; maximum 2 MB. Uploading a new logo replaces the displayed logo.</small>
                    </div>
                    <div class="mb-3">
                        <label for="company-name" class="form-label">Company name <span class="text-danger">*</span></label>
                        <input id="company-name" type="text" name="company_name" class="form-control" required maxlength="200" value="<?= htmlspecialchars($profile['company_name'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="company-website" class="form-label">Website</label>
                            <input id="company-website" type="url" name="company_website" class="form-control" maxlength="200" placeholder="https://example.com" value="<?= htmlspecialchars($profile['company_website'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="company-industry" class="form-label">Industry</label>
                            <input id="company-industry" type="text" name="industry" class="form-control" maxlength="100" value="<?= htmlspecialchars($profile['industry'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="company-size" class="form-label">Company size</label>
                            <input id="company-size" type="text" name="company_size" class="form-control" maxlength="50" value="<?= htmlspecialchars($profile['company_size'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="company-location" class="form-label">Location</label>
                            <input id="company-location" type="text" name="location" class="form-control" maxlength="150" value="<?= htmlspecialchars($profile['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="company-description" class="form-label">Company description</label>
                        <textarea id="company-description" name="description" class="form-control" rows="5"><?= htmlspecialchars($profile['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2" aria-hidden="true"></i>Save profile</button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">Back to dashboard</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
