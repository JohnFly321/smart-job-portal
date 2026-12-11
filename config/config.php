<?php
// Keep detailed errors in server logs instead of exposing them to visitors.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Application configuration
define('SITE_NAME', 'SkillBridge');
define('SITE_URL', 'http://localhost/smart-job-portal');
define('BASE_PATH', dirname(__DIR__));

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
?>