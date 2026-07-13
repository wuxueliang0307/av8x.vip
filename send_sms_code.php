<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

// 仅允许 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => '方法不允许']);
    exit;
}

$phone = trim($_POST['phone'] ?? '');
if (empty($phone) || !preg_match('/^1[3-9]\d{9}$/', $phone)) {
    echo json_encode(['success' => false, 'error' => '请输入有效的手机号码']);
    exit;
}

// 检查手机号是否已被注册
global $pdo;
$stmt = $pdo->prepare("SELECT id FROM website_users WHERE mobile = ?");
$stmt->execute([$phone]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => '该手机号已被注册']);
    exit;
}

// 频率限制（60秒）
if (isset($_SESSION['sms_last_send_time']) && (time() - $_SESSION['sms_last_send_time'] < 60)) {
    echo json_encode(['success' => false, 'error' => '发送过于频繁，请稍后再试']);
    exit;
}

// 生成6位验证码
$code = sprintf("%06d", mt_rand(0, 999999));
$_SESSION['sms_code'] = $code;
$_SESSION['sms_code_expire'] = time() + 300;
$_SESSION['sms_code_addr'] = $phone;

// 短信宝发送
$user = 'cuqixinxi';
$pass = md5('170a7def1ab14e099e99a0136ac63082');
$content = "您的验证码是：{$code}，5分钟内有效。如非本人操作，请忽略。【AV8X】";
$url = "http://api.smsbao.com/sms?u={$user}&p={$pass}&m={$phone}&c=" . rawurlencode($content);

$result = @file_get_contents($url);
if ($result === '0') {
    $_SESSION['sms_last_send_time'] = time();
    echo json_encode(['success' => true, 'message' => '验证码已发送到您的手机']);
} else {
    echo json_encode(['success' => false, 'error' => '短信发送失败，请稍后重试']);
}