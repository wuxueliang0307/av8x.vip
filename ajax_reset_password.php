<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '非法请求']);
    exit;
}

$account = trim($_POST['account'] ?? '');
$code = trim($_POST['code'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($account) || empty($code) || empty($password)) {
    echo json_encode(['success' => false, 'message' => '请填写完整信息']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => '密码至少6位']);
    exit;
}

// 验证验证码
$stmt = $pdo->prepare("SELECT * FROM verification_codes WHERE account = ? AND code = ? AND type = 'reset' AND used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
$stmt->execute([$account, $code]);
$record = $stmt->fetch();
if (!$record) {
    echo json_encode(['success' => false, 'message' => '验证码错误或已过期']);
    exit;
}

// 标记验证码已使用
$stmt = $pdo->prepare("UPDATE verification_codes SET used = 1 WHERE id = ?");
$stmt->execute([$record['id']]);

// 更新密码
$hashed = password_hash($password, PASSWORD_DEFAULT);
$isEmail = filter_var($account, FILTER_VALIDATE_EMAIL);
if ($isEmail) {
    $stmt = $pdo->prepare("UPDATE website_users SET password = ? WHERE email = ?");
} else {
    $stmt = $pdo->prepare("UPDATE website_users SET password = ? WHERE mobile = ?");
}
$stmt->execute([$hashed, $account]);

if ($stmt->rowCount() > 0) {
    echo json_encode(['success' => true, 'message' => '密码重置成功，请重新登录']);
} else {
    echo json_encode(['success' => false, 'message' => '重置失败，请稍后重试']);
}