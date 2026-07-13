<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/send_code.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '非法请求']);
    exit;
}

$account = trim($_POST['account'] ?? '');

if (empty($account)) {
    echo json_encode(['success' => false, 'message' => '请输入手机号或邮箱']);
    exit;
}

// 检查账号是否存在
$isEmail = filter_var($account, FILTER_VALIDATE_EMAIL);
if ($isEmail) {
    $stmt = $pdo->prepare("SELECT id FROM website_users WHERE email = ?");
} else {
    $stmt = $pdo->prepare("SELECT id FROM website_users WHERE mobile = ?");
}
$stmt->execute([$account]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => '该账号未注册']);
    exit;
}

// 发送验证码（type 设为 reset）
$result = sendVerificationCode($account, 'reset');
echo json_encode($result);