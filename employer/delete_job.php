<?php
require_once '../config/config.php';
check_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

require_valid_csrf_token();
$job_id = (int)($_POST['id'] ?? 0);
$emp_id = $_SESSION['employer_id'];

$stmt = $conn->prepare("DELETE FROM jobs WHERE id = ? AND employer_id = ?");
$stmt->bind_param("ii", $job_id, $emp_id);
$stmt->execute();

header('Location: manage_jobs.php');
exit;
?>