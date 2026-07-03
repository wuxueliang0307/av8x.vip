<?php
require_once __DIR__ . '/functions.php';

function telegramGetConfig() {
    global $pdo;
    if (!$pdo) { require_once __DIR__ . '/../config.php'; }
    $stmt = $pdo->query("SELECT `key`, `value` FROM site_settings WHERE `key` IN ('telegram_bot_token', 'telegram_chat_id', 'telegram_channel', 'telegram_enabled', 'telegram_notify_new_video', 'telegram_notify_new_gallery', 'telegram_notify_new_novel')");
    $cfg = [];
    while ($row = $stmt->fetch()) { $cfg[$row['key']] = $row['value']; }
    return $cfg;
}

function telegramSend($msg) {
    $cfg = telegramGetConfig();
    if (($cfg['telegram_enabled'] ?? '0') != '1') return;
    $token = $cfg['telegram_bot_token'] ?? '';
    $ids = array_filter(explode(',', $cfg['telegram_chat_id'] ?? ''));
    if (!$token || !$ids) return;
    foreach ($ids as $id) {
        $data = ['chat_id' => trim($id), 'text' => $msg, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true];
        $ch = curl_init(); curl_setopt_array($ch, [CURLOPT_URL => 'https://api.telegram.org/bot'.$token.'/sendMessage', CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
        curl_exec($ch); curl_close($ch);
    }
}

function telegramSendPhoto($caption, $photoUrl) {
    $cfg = telegramGetConfig();
    if (($cfg['telegram_enabled'] ?? '0') != '1') return;
    $token = $cfg['telegram_bot_token'] ?? '';
    $ids = array_filter(explode(',', $cfg['telegram_chat_id'] ?? ''));
    $ext = strtolower(pathinfo(parse_url($photoUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
    $method = ($ext === 'gif') ? 'sendAnimation' : 'sendPhoto';
    $field = ($ext === 'gif') ? 'animation' : 'photo';
    foreach ($ids as $id) {
        $data = ['chat_id' => trim($id), $field => $photoUrl, 'caption' => $caption, 'parse_mode' => 'HTML'];
        $ch = curl_init(); curl_setopt_array($ch, [CURLOPT_URL => 'https://api.telegram.org/bot'.$token.'/'.$method, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($ch); curl_close($ch);
    }
}

// 手动上传 → 频道
function notifyNewVideo($title, $cover, $id) {
    $cfg = telegramGetConfig();
    if (($cfg['telegram_notify_new_video'] ?? '1') != '1') return;
    $link = "<a href='https://av8x.vip/video.php?id={$id}'>点击观看AVSVA在线视频</a>";
    $caption = "AVSVA🎬 <b>新视频发布</b>\n📺 {$title}\n{$link}";
    $coverUrl = (strpos($cover, 'http') === 0) ? $cover : 'https://av8x.vip' . $cover;
    telegramSendToChannelPhoto($caption, $coverUrl);
}

function notifyNewGallery($title, $id, $cover = '') {
    $cfg = telegramGetConfig();
    if (($cfg['telegram_notify_new_gallery'] ?? '1') != '1') return;
    $link = "<a href='https://av8x.vip/gallery_detail.php?id={$id}'>点击查看AVSVA高清图集</a>";
    $caption = "AVSVA🖼️ <b>新图集发布</b>\n📷 {$title}\n{$link}";
    $coverUrl = (strpos($cover, 'http') === 0) ? $cover : 'https://av8x.vip' . $cover;
    telegramSendToChannelPhoto($caption, $coverUrl);
}

// 自动采集 → 群组+个人
function notifyAutoGallery($title, $id, $cover = '') {
    $link = "<a href='https://av8x.vip/gallery_detail.php?id={$id}'>点击查看</a>";
    $caption = "🤖 <b>爬虫脚本更新图库</b>\n📷 {$title}\n{$link}";
    $coverUrl = (strpos($cover, 'http') === 0) ? $cover : 'https://av8x.vip' . $cover;
    telegramSendPhoto($caption, $coverUrl);
}

function notifyAutoNovel($title, $id) {
    $link = "<a href='https://av8x.vip/novel_detail.php?id={$id}'>点击阅读</a>";
    telegramSend("🤖 <b>爬虫脚本更新小说</b>\n📖 {$title}\n{$link}");
}

function notifyNewNovel($title, $id) {
    $cfg = telegramGetConfig();
    if (($cfg['telegram_notify_new_novel'] ?? '1') != '1') return;
    $link = "<a href='https://av8x.vip/novel_detail.php?id={$id}'>点击阅读AVSVA热门小说</a>";
    telegramSendToChannel("AVSVA📖 <b>新小说发布</b>\n📚 {$title}\n{$link}");
}

// 频道推送
function telegramSendToChannel($msg) {
    $cfg = telegramGetConfig();
    if (($cfg['telegram_enabled'] ?? '0') != '1') return;
    $token = $cfg['telegram_bot_token'] ?? '';
    $channel = $cfg['telegram_channel'] ?? '';
    if (!$token || !$channel) return;
    $data = ['chat_id' => $channel, 'text' => $msg, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true];
    $ch = curl_init(); curl_setopt_array($ch, [CURLOPT_URL => 'https://api.telegram.org/bot'.$token.'/sendMessage', CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
    curl_exec($ch); curl_close($ch);
}

function telegramSendToChannelPhoto($caption, $photoUrl) {
    $cfg = telegramGetConfig();
    if (($cfg['telegram_enabled'] ?? '0') != '1') return;
    $token = $cfg['telegram_bot_token'] ?? '';
    $channel = $cfg['telegram_channel'] ?? '';
    if (!$token || !$channel) return;
    $ext = strtolower(pathinfo(parse_url($photoUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
    $method = ($ext === 'gif') ? 'sendAnimation' : 'sendPhoto';
    $field = ($ext === 'gif') ? 'animation' : 'photo';
    $data = ['chat_id' => $channel, $field => $photoUrl, 'caption' => $caption, 'parse_mode' => 'HTML'];
    $ch = curl_init(); curl_setopt_array($ch, [CURLOPT_URL => 'https://api.telegram.org/bot'.$token.'/'.$method, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    curl_exec($ch); curl_close($ch);
}

// 通知函数
function notifyNewVisit($ip, $country, $device, $page) {
    $msg = "👁️ <b>新访问</b>\n🌍 IP: <code>{$ip}</code>\n";
    if ($country) $msg .= "📍 {$country}\n";
    if ($device) $msg .= "📱 {$device}\n";
    if ($page) $msg .= "📄 {$page}\n";
    telegramSend($msg);
}

function notifyAdClick($adTitle, $adType, $ip, $country) {
    $msg = "💰 <b>广告点击</b>\n📢 {$adTitle}\n🏷️ {$adType}\n🌍 <code>{$ip}</code>\n";
    if ($country) $msg .= "📍 {$country}\n";
    telegramSend($msg);
}

function notifyVideoView($videoTitle, $ip, $country) {
    $msg = "🎬 <b>视频观看</b>\n📺 {$videoTitle}\n🌍 <code>{$ip}</code>\n";
    if ($country) $msg .= "📍 {$country}\n";
    telegramSend($msg);
}

function notifyVerified($ip, $next) {
    telegramSend("✅ <b>验证通过</b>\n🌍 IP: <code>{$ip}</code>\n🔗 {$next}");
}

function notifyDailyStats($visits, $clicks, $views, $shares) {
    telegramSend("📊 <b>每日统计</b>\n━━━━\n👁️ {$visits}\n👆 {$clicks}\n▶️ {$views}\n🔗 {$shares}");
}
