<?php
/**
 * Telegram Bot Webhook 处理器（完整版）
 * 支持绑定、广告管理、数据查询
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/telegram.php';

// 读取输入
$content = file_get_contents('php://input');
$update = json_decode($content, true);

if (!$update) {
    http_response_code(400);
    exit;
}

// 处理消息
if (isset($update['message'])) {
    $message = $update['message'];
    $chatId = $message['chat']['id'];
    $text = trim($message['text'] ?? '');
    $userId = $message['from']['id'] ?? null;

    if ($text === '') {
        http_response_code(200);
        exit;
    }

    // 分割命令和参数
    $parts = explode(' ', $text, 3);
    $command = strtolower($parts[0]);
    $param1 = $parts[1] ?? '';
    $param2 = $parts[2] ?? '';

    // 获取当前广告主（根据 chat_id）
    $advertiser = getAdvertiserByChatId($chatId);

    // 处理无需绑定的命令
    if ($command === '/start') {
        $reply = "👋 欢迎使用 AVSVA 广告管理助手！\n\n";
        if ($advertiser) {
            $reply .= "您已绑定账户：{$advertiser['username']}\n";
            $reply .= "发送 /help 查看可用命令。";
        } else {
            $reply .= "请先绑定您的广告主账户：\n/bind 用户名 密码";
        }
        sendReply($chatId, $reply);
        exit;
    }

    if ($command === '/bind' && $param1 && $param2) {
        handleBind($chatId, $param1, $param2);
        exit;
    }

    if ($command === '/help') {
        $reply = "📋 可用命令：\n";
        $reply .= "/bind 用户名 密码 - 绑定账户\n";
        $reply .= "/unbind - 解绑账户\n";
        $reply .= "/ads - 查看广告列表\n";
        $reply .= "/create 标题 链接 预算 单价 - 创建广告\n";
        $reply .= "/pause 广告ID - 暂停广告\n";
        $reply .= "/resume 广告ID - 恢复广告\n";
        $reply .= "/stats - 查看所有广告数据汇总\n";
        $reply .= "/stats 广告ID - 查看单个广告数据\n";
        $reply .= "/help - 显示此帮助";
        sendReply($chatId, $reply);
        exit;
    }

    // 以下命令需要绑定
    if (!$advertiser) {
        sendReply($chatId, "❌ 请先绑定账户：/bind 用户名 密码");
        exit;
    }

    // 处理需要绑定的命令
    switch ($command) {
        case '/unbind':
            handleUnbind($chatId);
            break;
        case '/ads':
            handleListAds($chatId, $advertiser['id']);
            break;
        case '/create':
            handleCreateAd($chatId, $advertiser['id'], $param1, $param2);
            break;
        case '/pause':
            handlePauseAd($chatId, $advertiser['id'], $param1);
            break;
        case '/resume':
            handleResumeAd($chatId, $advertiser['id'], $param1);
            break;
        case '/stats':
            handleStats($chatId, $advertiser['id'], $param1);
            break;
        default:
            sendReply($chatId, "❌ 未知命令，发送 /help 查看帮助。");
    }
}

http_response_code(200);

// ---------- 辅助函数 ----------

function getAdvertiserByChatId($chatId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM advertisers WHERE telegram_chat_id = ?");
    $stmt->execute([$chatId]);
    return $stmt->fetch();
}

function sendReply($chatId, $message) {
    sendTelegramMessage($message, null, $chatId);
}

function handleBind($chatId, $username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM advertisers WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        sendReply($chatId, "❌ 用户名或密码错误，请重新输入。");
        return;
    }

    // 检查该chat_id是否已被其他账户绑定
    $check = $pdo->prepare("SELECT id FROM advertisers WHERE telegram_chat_id = ? AND id != ?");
    $check->execute([$chatId, $user['id']]);
    if ($check->fetch()) {
        sendReply($chatId, "❌ 此 Telegram 账号已绑定其他广告主账户，请先解绑。");
        return;
    }

    $update = $pdo->prepare("UPDATE advertisers SET telegram_chat_id = ? WHERE id = ?");
    $update->execute([$chatId, $user['id']]);

    sendReply($chatId, "✅ 绑定成功！欢迎回来，{$user['username']}。");
}

function handleUnbind($chatId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE advertisers SET telegram_chat_id = NULL WHERE telegram_chat_id = ?");
    $stmt->execute([$chatId]);
    sendReply($chatId, "✅ 已解绑，您将不再收到广告通知。");
}

function handleListAds($chatId, $advertiserId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, title, status, budget, spent, clicks, impressions FROM ads WHERE advertiser_id = ? ORDER BY id DESC");
    $stmt->execute([$advertiserId]);
    $ads = $stmt->fetchAll();

    if (!$ads) {
        sendReply($chatId, "📭 您还没有广告。");
        return;
    }

    $reply = "📋 您的广告列表：\n";
    foreach ($ads as $ad) {
        $statusMap = ['pending'=>'待审核', 'active'=>'投放中', 'paused'=>'已暂停', 'completed'=>'已完成'];
        $status = $statusMap[$ad['status']] ?? $ad['status'];
        $reply .= "ID: {$ad['id']} | {$ad['title']}\n";
        $reply .= "状态: {$status} | 预算: ¥{$ad['budget']} | 花费: ¥{$ad['spent']}\n";
        $reply .= "点击: {$ad['clicks']} | 展示: {$ad['impressions']}\n\n";
    }
    sendReply($chatId, $reply);
}

function handleCreateAd($chatId, $advertiserId, $title, $params) {
    global $pdo;
    $parts = explode(' ', trim($title . ' ' . $params), 4);
    if (count($parts) < 4) {
        sendReply($chatId, "❌ 格式错误：/create 标题 链接 预算 单价");
        return;
    }
    list($title, $link, $budget, $cpc) = $parts;
    $budget = floatval($budget);
    $cpc = floatval($cpc);
    if ($budget <= 0 || $cpc <= 0) {
        sendReply($chatId, "❌ 预算和单价必须大于0。");
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO ads (advertiser_id, title, link, budget, cpc, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->execute([$advertiserId, $title, $link, $budget, $cpc]);
    $adId = $pdo->lastInsertId();

    sendReply($chatId, "✅ 广告创建成功！ID: {$adId}\n等待审核中。");
}

function handlePauseAd($chatId, $advertiserId, $adId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE ads SET status = 'paused' WHERE id = ? AND advertiser_id = ? AND status = 'active'");
    $stmt->execute([$adId, $advertiserId]);
    if ($stmt->rowCount()) {
        sendReply($chatId, "✅ 广告 ID {$adId} 已暂停。");
    } else {
        sendReply($chatId, "❌ 广告不存在或状态不正确。");
    }
}

function handleResumeAd($chatId, $advertiserId, $adId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE ads SET status = 'active' WHERE id = ? AND advertiser_id = ? AND status = 'paused'");
    $stmt->execute([$adId, $advertiserId]);
    if ($stmt->rowCount()) {
        sendReply($chatId, "✅ 广告 ID {$adId} 已恢复投放。");
    } else {
        sendReply($chatId, "❌ 广告不存在或状态不正确。");
    }
}

function handleStats($chatId, $advertiserId, $adId) {
    global $pdo;
    if ($adId) {
        $stmt = $pdo->prepare("SELECT id, title, clicks, impressions, spent, budget FROM ads WHERE id = ? AND advertiser_id = ?");
        $stmt->execute([$adId, $advertiserId]);
        $ad = $stmt->fetch();
        if (!$ad) {
            sendReply($chatId, "❌ 广告不存在。");
            return;
        }
        $reply = "📊 广告 ID: {$ad['id']} - {$ad['title']}\n";
        $reply .= "展示: {$ad['impressions']} | 点击: {$ad['clicks']}\n";
        $reply .= "花费: ¥{$ad['spent']} / 预算: ¥{$ad['budget']}";
        sendReply($chatId, $reply);
    } else {
        $stmt = $pdo->prepare("SELECT SUM(clicks) as total_clicks, SUM(impressions) as total_impressions, SUM(spent) as total_spent FROM ads WHERE advertiser_id = ?");
        $stmt->execute([$advertiserId]);
        $row = $stmt->fetch();
        $reply = "📊 您的广告汇总数据：\n";
        $reply .= "总展示: {$row['total_impressions']}\n";
        $reply .= "总点击: {$row['total_clicks']}\n";
        $reply .= "总花费: ¥{$row['total_spent']}";
        sendReply($chatId, $reply);
    }
}
