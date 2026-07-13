<?php
session_start();
require_once __DIR__ . '/config.php';
require_once 'inc/mail_smtp.php';

header('Content-Type: application/json');

// 仅允许 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => '方法不允许']);
    exit;
}

$email = trim($_POST['email'] ?? '');
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => '请输入有效的邮箱地址']);
    exit;
}

// 检查邮箱是否已被注册
global $pdo;
$stmt = $pdo->prepare("SELECT id FROM website_users WHERE username = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => '该邮箱已被注册']);
    exit;
}

// 频率限制（60秒）
if (isset($_SESSION['email_last_send_time']) && (time() - $_SESSION['email_last_send_time'] < 60)) {
    echo json_encode(['success' => false, 'error' => '发送过于频繁，请稍后再试']);
    exit;
}

// 生成6位验证码
$code = sprintf("%06d", mt_rand(0, 999999));
$_SESSION['email_code'] = $code;
$_SESSION['email_code_expire'] = time() + 300;
$_SESSION['email_code_addr'] = $email;

// 发送邮件
$subject = '【AV8X】注册验证码';
$body = "<h2>AV8X 注册验证码</h2>
<p>您的验证码是：<strong style='font-size:24px;color:#f59e0b;'>{$code}</strong></p>
<p>验证码有效期为5分钟，请尽快使用。</p>
<p>如果非本人操作，请忽略此邮件。</p>";

$result = sendEmailSMTP($email, $subject, $body);
if ($result['success']) {
    $_SESSION['email_last_send_time'] = time();
    echo json_encode(['success' => true, 'message' => '验证码已发送到您的邮箱']);
} else {
    echo json_encode(['success' => false, 'error' => $result['message']]);
}