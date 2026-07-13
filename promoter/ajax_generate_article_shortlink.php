<?php
session_start();
require_once __DIR__ . '/config.php';
$promoter = promoterAuth();

header('Content-Type: application/json');

$article_id = intval($_POST['article_id'] ?? 0);
if (!$article_id) {
    echo json_encode(['success' => false, 'error' => '参数错误']);
    exit;
}

// 生成短码的函数（与 qrcode.php 中的一致）
function generateShortCode($pdo) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $maxAttempts = 50;
    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $length = rand(3, 6);
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        $stmt = $pdo->prepare("SELECT id FROM promo_links WHERE short_code = ?");
        $stmt->execute([$code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }
    return substr(md5(uniqid(mt_rand(), true)), 0, 6);
}

// 检查是否已有该推广员为这篇文章生成的短链接
$slogan_marker = 'AI故事#' . $article_id;
$stmt = $pdo->prepare("SELECT id, short_code FROM promo_links WHERE promoter_id = ? AND slogan = ? LIMIT 1");
$stmt->execute([$promoter['id'], $slogan_marker]);
$existing = $stmt->fetch();

if ($existing) {
    $short_url = getPromoUrl($existing['short_code']);
    echo json_encode(['success' => true, 'short_url' => $short_url]);
    exit;
}

// 生成新短链接
$short_code = generateShortCode($pdo);
$stmt = $pdo->prepare("INSERT INTO promo_links (promoter_id, slogan, image_url, short_code, addtime) VALUES (?, ?, '', ?, UNIX_TIMESTAMP())");
$stmt->execute([$promoter['id'], $slogan_marker, $short_code]);
$short_url = getPromoUrl($short_code);

echo json_encode(['success' => true, 'short_url' => $short_url]);