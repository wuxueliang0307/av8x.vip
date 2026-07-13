<?php
session_start();
require_once __DIR__ . '/config.php';

// ========== 佣金设置 ==========
$commissionPerVisit = 0.10;  // 每次有效访问奖励金额（元）

// ========== 逻辑处理 ==========
$ref = trim($_POST['ref'] ?? '');
if (!$ref) {
    http_response_code(400);
    exit;
}

// 当天同访客去重
$visitorKey = md5($_SERVER['REMOTE_ADDR'] . ($_SERVER['HTTP_USER_AGENT'] ?? '') . $ref . date('Y-m-d'));

// 检查今天是否已记录
$stmt = $pdo->prepare("SELECT id FROM promoter_visits WHERE visitor_key = ?");
$stmt->execute([$visitorKey]);
if ($stmt->fetch()) {
    exit; // 今天已记录过，不重复发放佣金
}

// 查询推广员（使用 id 作为主键）
$stmt = $pdo->prepare("SELECT id, commission FROM promoters WHERE code = ? AND status = 1");
$stmt->execute([$ref]);
$promoter = $stmt->fetch();

if ($promoter) {
    // 1. 插入访问记录（使用 promoter_id 关联 promoters.id）
    $stmt = $pdo->prepare("INSERT INTO promoter_visits (promoter_id, ref_code, visitor_key, ip, user_agent, page, created_at) VALUES (?, ?, ?, ?, ?, 'home', UNIX_TIMESTAMP())");
    $stmt->execute([$promoter['id'], $ref, $visitorKey, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);

    // 2. 增加推广员总佣金（更新 total_commission）
    $pdo->prepare("UPDATE promoters SET total_commission = total_commission + ? WHERE id = ?")->execute([$commissionPerVisit, $promoter['id']]);
}