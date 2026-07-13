<?php
// inc/mail_smtp.php - SMTP邮件发送（使用PHPMailer）

require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmailSMTP($to, $subject, $body, $use_backup = false) {
    $mail = new PHPMailer(true);
    try {
        $mail->CharSet = 'UTF-8';

        $mail->isSMTP();
        $mail->SMTPAuth = true;

        if ($use_backup) {
            // 备用邮箱
            $mail->Host       = SMTP_BACKUP_HOST;
            $mail->Username   = SMTP_BACKUP_USER;
            $mail->Password   = SMTP_BACKUP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_BACKUP_PORT;
            $mail->setFrom(SMTP_BACKUP_FROM, SMTP_BACKUP_FROM_NAME);
        } else {
            // 主邮箱
            $mail->Host       = SMTP_HOST;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;
            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        }

        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = mb_encode_mimeheader($subject, 'UTF-8', 'B');
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);
        $mail->send();
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $mail->ErrorInfo];
    }
}