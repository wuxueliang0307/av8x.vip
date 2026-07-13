<?php
// inc/email.php – 支持双 Gmail 通道的邮件发送函数

// 手动加载 PHPMailer
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * 发送邮件（支持主/备邮箱切换）
 *
 * @param string $to 收件人邮箱
 * @param string $subject 邮件主题
 * @param string $body 邮件正文（HTML格式）
 * @param bool $use_primary true=使用主邮箱，false=使用备用邮箱
 * @return bool|string 成功返回true，失败返回错误信息
 */
function sendEmail($to, $subject, $body, $use_primary = true) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // 根据参数选择发件通道
        if ($use_primary) {
            // ===== 主邮箱配置 =====
            $mail->Host       = 'smtp.gmail.com';
            $mail->Username   = 'av8x.vip@gmail.com';
            $mail->Password   = 'rfvp ujpe ijka qbit';  // 务必修改！
            $mail->setFrom('av8x.vip@gmail.com', 'AV8X视讯');
        } else {
            // ===== 备用邮箱配置 =====
            $mail->Host       = 'smtp.gmail.com';
            $mail->Username   = 'avsva.av8x.vip@gmail.com';
            $mail->Password   = 'adia qqzf tnic ixxs'; // 务必修改！
            $mail->setFrom('avsva.av8x.vip@gmail.com', 'AV8X视讯');
        }

        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body); // 纯文本备用

        $mail->send();
        return true;
    } catch (Exception $e) {
        return "邮件发送失败：" . $mail->ErrorInfo;
    }
}

/**
 * 生成6位数字验证码
 * @return string 6位数字
 */
function generateCode() {
    return sprintf("%06d", mt_rand(0, 999999));
}