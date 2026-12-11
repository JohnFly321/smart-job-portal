<?php

function password_reset_mail_settings() {
    static $settings;
    if ($settings !== null) {
        return $settings;
    }

    $settings = [];
    $local_file = __DIR__ . '/mail.local.php';
    if (!is_file($local_file)) {
        return $settings;
    }

    $config = require $local_file;
    if (!is_array($config)) {
        return $settings;
    }

    $username = trim((string)($config['username'] ?? ''));
    $password = trim((string)($config['password'] ?? ''));
    $from_email = trim((string)($config['from_email'] ?? ''));
    if (
        ($config['host'] ?? '') !== 'smtp.gmail.com'
        || (int)($config['port'] ?? 0) !== 587
        || ($config['encryption'] ?? '') !== 'tls'
        || !filter_var($username, FILTER_VALIDATE_EMAIL)
        || !filter_var($from_email, FILTER_VALIDATE_EMAIL)
        || $password === ''
        || $username === 'your-gmail-address@gmail.com'
        || $from_email === 'your-gmail-address@gmail.com'
        || $password === 'paste-your-16-character-app-password-here'
    ) {
        return $settings;
    }

    $settings = [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'username' => $username,
        'password' => preg_replace('/\s+/', '', $password),
        'from_email' => $from_email,
        'from_name' => trim((string)($config['from_name'] ?? 'SkillBridge')) ?: 'SkillBridge',
        'encryption' => 'tls',
    ];

    return $settings;
}

function password_reset_mail_is_configured() {
    return password_reset_mail_settings() !== []
        && is_file(dirname(__DIR__) . '/vendor/autoload.php');
}
