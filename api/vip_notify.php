<?php
require_once __DIR__ . '/../config.php';

// 记录日志（调试用，可注释掉）
// file_put_contents(__DIR__ . '/../logs/vip_notify.log', json_encode($_POST) . PHP_EOL, FILE_APPEND);

$order_no = $_POST['out_trade_no'] ?? '';
$total_fee = $_POST['money'] ?? 0;
$sign = $_POST['sign'] ?? '';

if (empty($order_no) || empty($total_fee)) {
    die('fail');
}

// 验证签名
$post = $_POST;
unset($post['sign'], $post['sign_type']);
ksort($post);
$sign_str = '';
foreach ($post as $k => $v) {
    $sign_str .= $k . '=' . $v . '&';
}
$sign_str = rtrim($sign_str, '&');
$sign_str .= PAY_APP_KEY;

if (md5($sign_str) != $sign) {
    die('sign error');
}

// 查找订单
$stmt = $pdo->prepare("SELECT * FROM recharge_orders WHERE order_no = ? AND status = 0");
$stmt->execute([$order_no]);
$order = $stmt->fetch();
if (!$order) {
    die('order not found');
}

// 金额校验
if (abs($order['amount'] - $total_fee) > 0.01) {
    die('amount error');
}

// 更新订单和VIP
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("UPDATE recharge_orders SET status = 1, pay_time = UNIX_TIMESTAMP() WHERE id = ?");
    $stmt->execute([$order['id']]);

    $days = 0;
    switch ($order['product_id']) {
        case 'monthly': $days = 30; break;
        case 'seasonal': $days = 90; break;
        case 'yearly': $days = 365; break;
    }

    // 查询现有VIP
    $stmt = $pdo->prepare("SELECT id, expire_time FROM vip_users WHERE user_id = ? AND status = 1");
    $stmt->execute([$order['user_id']]);
    $vip = $stmt->fetch();

    if ($vip) {
        $base = max($vip['expire_time'], time());
        $new_expire = $base + $days * 86400;
        $stmt = $pdo->prepare("UPDATE vip_users SET package = ?, expire_time = ?, status = 1 WHERE id = ?");
        $stmt->execute([$order['product_id'], $new_expire, $vip['id']]);
    } else {
        $new_expire = time() + $days * 86400;
        $stmt = $pdo->prepare("INSERT INTO vip_users (user_id, package, expire_time, status) VALUES (?, ?, ?, 1)");
        $stmt->execute([$order['user_id'], $order['product_id'], $new_expire]);
    }

    $pdo->commit();
    die('success');
} catch (Exception $e) {
    $pdo->rollBack();
    die('fail');
}