<?php
function sendTelegramMessage($message, $botToken = null, $chatId = null, $keyboard = null) {
    global $pdo;
    if (!$botToken || !$chatId) {
        $stmt = $pdo->query("SELECT bot_token, admin_chat_id FROM finance_config ORDER BY id DESC LIMIT 1");
        $config = $stmt->fetch();
        $botToken = $botToken ?: ($config['bot_token'] ?? '');
        $chatId = $chatId ?: ($config['admin_chat_id'] ?? '');
    }
    if (empty($botToken) || empty($chatId)) {
        $error = "Bot Token 或 Chat ID 为空";
        file_put_contents("/www/wwwroot/av8x.vip/logs/telegram_error.log", date("Y-m-d H:i:s") . " - " . $error . "\n", FILE_APPEND);
        return $error;
    }
    
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    $data = [
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    if ($keyboard !== null && is_array($keyboard)) {
        $data['reply_markup'] = json_encode($keyboard);
    }
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data),
            'timeout' => 10,
        ]
    ];
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    
    file_put_contents("/www/wwwroot/av8x.vip/logs/telegram_debug.log", date("Y-m-d H:i:s") . " 请求: " . http_build_query($data) . "\n", FILE_APPEND);
    if ($response === false) {
        $error = error_get_last();
        $msg = "发送失败：" . print_r($error, true);
        file_put_contents("/www/wwwroot/av8x.vip/logs/telegram_error.log", date("Y-m-d H:i:s") . " - " . $msg . "\n", FILE_APPEND);
        return $msg;
    } else {
        file_put_contents("/www/wwwroot/av8x.vip/logs/telegram_debug.log", date("Y-m-d H:i:s") . " 响应: " . $response . "\n", FILE_APPEND);
        return $response;
    }
}
