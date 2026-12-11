<?php

require_once BASE_PATH . '/config/mail.php';

function create_password_reset_mailer() {
    require_once BASE_PATH . '/vendor/autoload.php';

    $settings = password_reset_mail_settings();
    if ($settings === []) {
        throw new RuntimeException('Password reset email settings are incomplete.');
    }

    $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $settings['host'];
    $mailer->SMTPAuth = true;
    $mailer->Username = $settings['username'];
    $mailer->Password = $settings['password'];
    $mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = $settings['port'];
    $mailer->CharSet = 'UTF-8';
    $mailer->Timeout = 15;
    $mailer->setFrom($settings['from_email'], $settings['from_name']);
    $mailer->smtpConnect();

    return $mailer;
}

function send_password_reset_email($mailer, $recipient_email, $recipient_name, $reset_url) {
    try {
        $mailer->addAddress($recipient_email, $recipient_name);
        $mailer->isHTML(true);
        $mailer->Subject = 'Reset your SkillBridge password';
        $safe_url = htmlspecialchars($reset_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mailer->Body = '<p>Hello ' . htmlspecialchars($recipient_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ',</p>'
            . '<p>We received a request to reset the password for your SkillBridge account.</p>'
            . '<p><a href="' . $safe_url . '">Reset your password</a></p>'
            . '<p>This link expires in one hour and can only be used once. If you did not request this, you can ignore this email.</p>'
            . '<p>SkillBridge</p>';
        $mailer->AltBody = "Hello $recipient_name,\n\n"
            . "Use this link to reset your SkillBridge password. It expires in one hour and can only be used once:\n"
            . "$reset_url\n\n"
            . "If you did not request this, you can ignore this email.\n\nSkillBridge";
        $mailer->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $exception) {
        error_log('Password reset email delivery failed: ' . $mailer->ErrorInfo);
        return false;
    } finally {
        $mailer->smtpClose();
    }
}
