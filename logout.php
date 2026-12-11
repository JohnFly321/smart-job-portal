<?php
require_once 'config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}
require_valid_csrf_token();

if (is_logged_in()) {
    log_activity($_SESSION['user_id'], 'logout', 'User logged out');
}
session_destroy();
header('Location: ' . SITE_URL . '/login.php');
exit;
?>