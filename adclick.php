<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/inc/telegram.php';

// ========== 广告点击记录 ==========
$adId       = max(0, intval($_GET['id'] ?? 0));
$url        = trim($_GET['url'] ?? '');
$share_code = trim($_GET['share_code'] ?? $_COOKIE['promoter_code'] ?? $_GET['ref'] ?? '');

if ($adId > 0 && !empty($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM ads WHERE id = ? LIMIT 1");
        $stmt->execute([$adId]);
        $ad = $stmt->fetch();
        if ($ad) {
            logAdClick($adId, $ad['title'], $ad['type'], '', $url, $share_code);
            notifyAdClick($ad['title'], $ad['type'], getClientIP(), '');
        }
    } catch (Exception $e) {
        error_log("广告点击记录失败: " . $e->getMessage());
    }
}

// ========== 安全跳转（无验证拦截） ==========
if (!empty($url) && filter_var($url, FILTER_VALIDATE_URL)) {
    header('Location: ' . $url);
} else {
    header('Location: home.php');
}
exit;