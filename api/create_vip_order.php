<?php
session_start();
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$user = getCurrentUser();
if (!$user || $user['status'] != 1) {
    echo json_encode(['success' => false, 'error' => '请先登录']);
    exit;
}

$package = $_POST['package'] ?? '';
$allowed = ['monthly', 'seasonal', 'yearly'];
if (!in_array($package, $allowed)) {
    echo json_encode(['success' => false, 'error' => '非法套餐']);
    exit;
}

$prices = [
    'monthly' => 29,
    'seasonal' => 69,
    'yearly' => 199,
];
$amount = $prices[$package];

$order_no = 'VIP' . date('YmdHis') . rand(1000, 9999);

// 写入订单
$stmt = $pdo->prepare("INSERT INTO recharge_orders (user_id, order_no, product_type, product_id, amount, pay_type, addtime) VALUES (?, ?, 'vip', ?, ?, 'alipay', UNIX_TIMESTAMP())");
$stmt->execute([$user['id'], $order_no, $package, $amount]);

// 构建支付参数（易支付示例）
$pay_data = [
    'pid' => PAY_APP_ID,
    'type' => 'alipay',          // 可改为 wxpay 或根据前端选择
    'out_trade_no' => $order_no,
    'notify_url' => PAY_NOTIFY_URL,
    'return_url' => PAY_RETURN_URL,
    'name' => 'AV8X VIP ' . ($package == 'monthly' ? '月卡' : ($package == 'seasonal' ? '季卡' : '年卡')),
    'money' => $amount,
    'clientip' => $_SERVER['REMOTE_ADDR'],
];

// 签名
ksort($pay_data);
$sign_str = '';
foreach ($pay_data as $k => $v) {
    $sign_str .= $k . '=' . $v . '&';
}
$sign_str = rtrim($sign_str, '&');
$sign_str .= PAY_APP_KEY;
$pay_data['sign'] = md5($sign_str);
$pay_data['sign_type'] = 'MD5';

$pay_url = PAY_API_URL . '?' . http_build_query($pay_data);

echo json_encode(['success' => true, 'pay_url' => $pay_url]);