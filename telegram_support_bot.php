<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$botToken    = '8807185978:AAFbh3duptaVk5CVpD62wzZMxoaO0X210aE';
$adminChatId = '7772671784';          // 站长 Chat ID
$logFile     = __DIR__ . '/logs/support_bot.log';
$dataDir     = __DIR__ . '/data';
if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);

// 常用回复语
$quickReplies = [
    '👋 您好，请稍等，马上为您处理。',
    '📋 您的问题已记录，我们会尽快回复。',
    '🔍 请提供您的广告主账号或推广码，以便我们查询。',
    '💰 充值问题请提供转账截图和交易ID。',
    '⚠️ 广告审核通常需要1-2个工作日，请耐心等待。',
    '📞 如需紧急处理，请直接联系站长 @tytdwpt888'
];

function botLog($msg) {
    global $logFile;
    file_put_contents($logFile, date('Y-m-d H:i:s') . " " . $msg . "\n", FILE_APPEND);
}

// 最近用户记录（用于常用语）
function getLastUser() {
    global $dataDir;
    $file = $dataDir . '/last_user.json';
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true);
    }
    return null;
}
function setLastUser($userId, $msgId) {
    global $dataDir;
    file_put_contents($dataDir . '/last_user.json', json_encode([
        'user_id' => $userId,
        'message_id' => $msgId,
        'time' => time()
    ]));
}

// 用户状态（是否首次联系）
function isFirstContact($userId) {
    global $dataDir;
    $file = $dataDir . '/first_contacts.json';
    $contacts = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
    if (!in_array($userId, $contacts)) {
        $contacts[] = $userId;
        file_put_contents($file, json_encode($contacts));
        return true;
    }
    return false;
}

function sendMessage($chatId, $text, $replyTo = null, $keyboard = null) {
    global $botToken;
    $data = [
        'chat_id'    => $chatId,
        'text'       => $text,
        'parse_mode' => 'HTML'
    ];
    if ($replyTo) $data['reply_to_message_id'] = $replyTo;
    if ($keyboard) $data['reply_markup'] = json_encode($keyboard);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL        => "https://api.telegram.org/bot{$botToken}/sendMessage",
        CURLOPT_POST       => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT    => 10
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    botLog("发送到 $chatId: $text");
}

function answerCallback($callbackId, $text = '') {
    global $botToken;
    $data = ['callback_query_id' => $callbackId];
    if ($text) $data['text'] = $text;
    curl_setopt_array($ch = curl_init(), [
        CURLOPT_URL => "https://api.telegram.org/bot{$botToken}/answerCallbackQuery",
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5
    ]);
    curl_exec($ch);
    curl_close($ch);
}

// ========== 主流程 ==========
botLog("=== 新请求 ===");
$content = file_get_contents('php://input');
botLog("Raw input: " . substr($content, 0, 500));
$update = json_decode($content, true);
if (!$update) {
    botLog("无效 JSON，退出");
    http_response_code(200);
    exit;
}

// 1. 处理内联键盘回调（管理员常用语）
if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    $callbackId = $callback['id'];
    $adminId = $callback['from']['id'];
    $data = $callback['data'] ?? '';

    if ($adminId == $adminChatId && strpos($data, 'quick_') === 0) {
        $index = intval(substr($data, 6));
        $lastUser = getLastUser();
        if ($lastUser && (time() - $lastUser['time'] < 3600)) {
            $replyText = $quickReplies[$index] ?? $quickReplies[0];
            sendMessage($lastUser['user_id'], "💬 客服：{$replyText}");
            sendMessage($adminId, "✅ 已发送常用语给用户 {$lastUser['user_id']}");
        } else {
            sendMessage($adminId, "⚠️ 最近没有可回复的用户消息，请先等待用户发言。");
        }
        answerCallback($callbackId, '已发送');
    } else {
        answerCallback($callbackId);
    }
    http_response_code(200);
    exit;
}

// 2. 处理普通消息
if (isset($update['message'])) {
    $msg    = $update['message'];
    $chatId = $msg['chat']['id'];
    $text   = trim($msg['text'] ?? '');
    $msgId  = $msg['message_id'];

    botLog("收到消息 from $chatId: $text");

    if ($chatId == $adminChatId) {
        // 管理员消息
        if ($text === '/quick') {
            $keyboard = ['inline_keyboard' => []];
            foreach ($quickReplies as $i => $reply) {
                $short = mb_substr($reply, 0, 30);
                $keyboard['inline_keyboard'][] = [['text' => $short, 'callback_data' => "quick_{$i}"]];
            }
            sendMessage($adminId, "📋 选择常用语发送给最近用户：", null, $keyboard);
        } elseif (isset($msg['reply_to_message'])) {
            $replyToMsg = $msg['reply_to_message'];
            if (preg_match('/\[用户ID: (\d+)\]/', $replyToMsg['text'] ?? '', $matches)) {
                $userId = $matches[1];
                sendMessage($userId, "💬 客服回复：\n" . $text);
                setLastUser($userId, $msgId);
            } else {
                sendMessage($adminId, "⚠️ 无法识别原用户，请直接回复该用户的消息。");
            }
        } else {
            sendMessage($adminId, "ℹ️ 管理端操作指南：\n"
                . "• 直接<b>回复</b>用户消息即可回复\n"
                . "• 发送 /quick 选择常用语");
        }
    } else {
        // 普通用户消息
        setLastUser($chatId, $msgId);

        // 首次联系：发送欢迎语 + Chat ID
        if (isFirstContact($chatId)) {
            sendMessage($chatId, 
                "👋 欢迎联系 AVSVA 客服！\n\n"
                . "📌 您的 Chat ID：<b>{$chatId}</b>\n"
                . "🔐 如需绑定 Telegram 通知，请在安全设置页面填写此 Chat ID。\n\n"
                . "💬 现在请直接描述您的问题，我们会在工作时间内回复。"
            );
        }

        // 特殊关键词处理
        $lowerText = strtolower($text);
        if (in_array($lowerText, ['chatid', 'chat id', '获取chatid', '/start'])) {
            // 仅回复 Chat ID，不重复欢迎语
            sendMessage($chatId, "✅ 您的 Chat ID：<b>{$chatId}</b>\n请在安全设置页面填写此号码完成绑定。");
        } elseif (in_array($lowerText, ['获取验证码', '验证码', 'bind', '绑定'])) {
            // 提示用户在网站上操作
            sendMessage($chatId, 
                "🔐 获取 Telegram 绑定验证码：\n"
                . "请前往 AVSVA 广告主后台 → 安全设置 → Telegram 绑定，\n"
                . "输入您的 Chat ID（<b>{$chatId}</b>）并点击“获取验证码”。\n"
                . "验证码将发送到当前对话中。"
            );
        } else {
            // 普通消息：转发给管理员并给用户确认
            sendMessage($chatId, "✅ 您的消息已转发给客服，请耐心等待回复。");
        }

        // 总是通知管理员（除了用户单纯查询 chatid/验证码 时通知可省略，但这里保留以便站长掌握）
        $forwardText = "📩 用户消息\n[用户ID: {$chatId}]\n{$text}";
        sendMessage($adminChatId, $forwardText);
    }
}

http_response_code(200);
echo 'OK';