<?php
require_once 'config/config.php';

if (!is_logged_in()) {
    redirect(SITE_URL . '/login.php');
}

$resume_path = null;
if ($_SESSION['user_role'] === 'candidate' && ($_GET['own'] ?? '') === '1') {
    $candidate_id = (int)($_SESSION['candidate_id'] ?? 0);
    $user_id = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT resume_path FROM candidates WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $candidate_id, $user_id);
    $stmt->execute();
    $candidate = $stmt->get_result()->fetch_assoc();
    $resume_path = $candidate['resume_path'] ?? null;
} elseif ($_SESSION['user_role'] === 'employer' && isset($_GET['application_id'])) {
    $application_id = (int)$_GET['application_id'];
    $employer_id = (int)($_SESSION['employer_id'] ?? 0);
    $stmt = $conn->prepare("SELECT c.resume_path
                            FROM applications a
                            JOIN jobs j ON a.job_id = j.id
                            JOIN candidates c ON a.candidate_id = c.id
                            WHERE a.id = ? AND j.employer_id = ?");
    $stmt->bind_param("ii", $application_id, $employer_id);
    $stmt->execute();
    $application = $stmt->get_result()->fetch_assoc();
    $resume_path = $application['resume_path'] ?? null;
} else {
    http_response_code(403);
    exit('Access denied.');
}

$resume_directory = realpath(__DIR__ . '/uploads/resumes');
$relative_path = is_string($resume_path) ? str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $resume_path) : '';
$file_path = $relative_path !== '' ? realpath(__DIR__ . DIRECTORY_SEPARATOR . $relative_path) : false;
$directory_prefix = $resume_directory ? $resume_directory . DIRECTORY_SEPARATOR : '';
$path_prefix_matches = false;
if ($file_path && $directory_prefix) {
    $path_prefix_matches = DIRECTORY_SEPARATOR === '\\'
        ? strncasecmp($file_path, $directory_prefix, strlen($directory_prefix)) === 0
        : strncmp($file_path, $directory_prefix, strlen($directory_prefix)) === 0;
}

if (
    !$resume_directory
    || !$file_path
    || !is_file($file_path)
    || !$path_prefix_matches
) {
    http_response_code(404);
    exit('Resume not found.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file_path);
$allowed_mimes = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/x-ole-storage'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip']
];
$extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));

if (!isset($allowed_mimes[$extension]) || !in_array($mime, $allowed_mimes[$extension], true)) {
    http_response_code(404);
    exit('Resume not found.');
}

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="resume.' . $extension . '"');
header('Content-Length: ' . filesize($file_path));
header('X-Content-Type-Options: nosniff');
readfile($file_path);
