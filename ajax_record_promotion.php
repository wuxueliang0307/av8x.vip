<?php
session_start();
require_once __DIR__ . '/config.php';

// ========== 佣金设置 ==========
$commissionPerVisit = 0.10;  // 每次有效访问奖励金额（元），修改这个数字即可

// ========== 逻辑处理 ==========
$ref = trim($_POST['ref'] ?? '');
if (!$ref) {
    http_response_code(400);
    exit;
}

// 当天同访客去重
$visitorKey = md5($_SERVER['REMOTE_ADDR'] . ($_SERVER['HTTP_USER_AGENT'] ?? '') . $ref . date('Y-m-d'));
$check = $pdo->prepare("SELECT id FROM promoter_visits WHERE visitor_key = ? AND created_at > UNIX_TIMESTAMP() - 86400");
$check->execute([$visitorKey]);
if ($check->fetch()) {
    exit; // 今天已记录过，不重复发放佣金
}

$promoter = $pdo->prepare("SELECT id, commission FROM promoters WHERE code = ?");
$promoter->execute([$ref]);
$promoter = $promoter->fetch();

if ($promoter) {
    // 1. 插入访问记录
    $stmt = $pdo->prepare("INSERT INTO promoter_visits (promoter_id, ref_code, visitor_key, ip, user_agent, page, created_at) VALUES (?, ?, ?, ?, ?, 'home', UNIX_TIMESTAMP())");
    $stmt->execute([$promoter['id'], $ref, $visitorKey, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);

    // 2. 增加推广员总佣金
    $pdo->prepare("UPDATE promoters SET total_commission = total_commission + ? WHERE id = ?")->execute([$commissionPerVisit, $promoter['id']]);

    // 3. 更新推广员总访问数（如果之前有这个字段，不存在则忽略）
    // $pdo->prepare("UPDATE promoters SET total_visits = total_visits + 1 WHERE id = ?")->execute([$promoter['id']]);
}