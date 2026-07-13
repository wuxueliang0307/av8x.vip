<?php
session_start();
require_once __DIR__ . '/config.php';
require_once 'inc/send_code.php';

header('Content-Type: application/json');

// 仅允许 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => '方法不允许']);
    exit;
}

$account = trim($_POST['account'] ?? '');
$type = trim($_POST['type'] ?? 'register');

if (empty($account)) {
    echo json_encode(['success' => false, 'error' => '请输入账号']);
    exit;
}

// 验证账号格式（邮箱或手机）
if (!filter_var($account, FILTER_VALIDATE_EMAIL) && !preg_match('/^1[3-9]\d{9}$/', $account)) {
    echo json_encode(['success' => false, 'error' => '请输入正确的邮箱或手机号']);
    exit;
}

// 检查账号是否已被注册（注册时才检查）
if ($type === 'register') {
    global $pdo;
    if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id FROM website_users WHERE username = ?");
        $stmt->execute([$account]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => '该邮箱已被注册']);
            exit;
        }
    } else {
        $stmt = $pdo->prepare("SELECT id FROM website_users WHERE mobile = ?");
        $stmt->execute([$account]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => '该手机号已被注册']);
            exit;
        }
    }
}

$result = sendVerificationCode($account, $type);
if ($result['success']) {
    // 存储到 session，用于注册时验证
    $_SESSION['verify_account'] = $account;
    $_SESSION['verify_type'] = $type;
    echo json_encode(['success' => true, 'message' => $result['message']]);
} else {
    echo json_encode(['success' => false, 'error' => $result['message']]);
}