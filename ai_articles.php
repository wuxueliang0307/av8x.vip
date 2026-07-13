<?php
/**
 * AI 多平台故事文案生成器（软植入版）
 * 定时任务: *\/30 * * * * /usr/bin/php /www/wwwroot/av8x.vip/ai_articles.php
 */
require_once __DIR__ . '/config.php';
global $pdo;

$api_key = defined('DEEPSEEK_API_KEY') ? DEEPSEEK_API_KEY : '';
if (empty($api_key)) die("❌ DeepSeek API Key 未配置\n");

define('DEEPSEEK_API_URL', 'https://api.deepseek.com/v1/chat/completions');
define('SITE_DOMAIN', 'https://av8x.vip'); // 你的站点

// ========== 平台定义（可自行增删） ==========
$platforms = [
    'weibo'      => ['name' => '微博',    'count' => 2, 'style' => '口语化故事分享，带情绪，300字内，结尾用“👇继续看”自然植入链接'],
    'zhihu'      => ['name' => '知乎',    'count' => 2, 'style' => '第一人称回答体，情节真实，400字内，段中自然说“想了解更多可以去这里”，植入链接'],
    'tieba'      => ['name' => '百度贴吧','count' => 2, 'style' => '求助/直播口吻，短小悬念，200字内，结尾说“后续我放这了”植入链接'],
    'toutiao'    => ['name' => '今日头条','count' => 2, 'style' => '新闻故事体，350字内，结尾自然带“查看详情”链接'],
    'xiaohongshu'=> ['name' => '小红书',  'count' => 2, 'style' => '心情日记体，加emoji，200字内，末尾用“🔗”引导链接'],
    'douyin'     => ['name' => '抖音文案','count' => 2, 'style' => '口播短文案，150字内，一句话钩子，结尾“👇”带链接'],
    'kuaishou'   => ['name' => '快手',    'count' => 2, 'style' => '老铁唠嗑风，200字内，中间提一嘴“有好东西看”插入链接'],
    'soul'       => ['name' => 'Soul',    'count' => 2, 'style' => '瞬间/心情帖，细腻情感，250字内，末尾说“完整故事在”植入链接'],
    'douban'     => ['name' => '豆瓣',    'count' => 2, 'style' => '日记/小组帖，文艺叙事，300字内，自然提起“可以继续看”插入链接'],
    'wechat_friend'=> ['name' => '微信朋友圈','count' => 2, 'style' => '深夜感慨，简短走心，120字内，末尾“查看全文”带链接'],
];

// ========== 构建 Prompt ==========
$prompt = "你是深夜情感电台主播，专门写普通人爱看的情感故事、成人话题、恋爱小剧场。\n";
$prompt .= "请为以下平台各生成相应数量的帖子，要求：\n";
$prompt .= "1. 内容像是网友的真实分享，绝不能出现“广告”“推广”“点击下载”等硬广告词。\n";
$prompt .= "2. 把推广链接自然植入到情节里，比如“我把后续放这了”“想看的可以去这里”“完整故事戳👇”等，用 [链接] 占位。\n";
$prompt .= "3. 话题围绕：暧昧、出轨、合租、前任、婚姻、出轨、寂寞、深夜聊天、办公室恋情、姐弟恋等成人情感。\n";
$prompt .= "4. 语气要真实，带emoji和口语化，让人忍不住想点开。\n\n";
$total = 0;
foreach ($platforms as $key => $p) {
    $c = $p['count'];
    $prompt .= "【{$p['name']}】生成 {$c} 篇，{$p['style']}。\n";
    $total += $c;
}
$prompt .= "\n输出格式必须严格遵守：\n";
$prompt .= "平台: [平台名]\n标题: [标题]\n内容: [正文，中间或末尾用 [链接] 占位]\n---\n";
$prompt .= "（每条之间用“---”分隔，不要额外解释）";

// ========== 调用 DeepSeek ==========
$data = [
    'model' => 'deepseek-chat',
    'messages' => [
        ['role' => 'system', 'content' => '你是情感故事写手，擅长把推广链接藏在故事里。'],
        ['role' => 'user', 'content' => $prompt]
    ],
    'temperature' => 0.95,
    'max_tokens' => 4000
];

$ch = curl_init(DEEPSEEK_API_URL);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ],
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 120,
]);
$res = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200 || empty($res)) {
    file_put_contents(__DIR__.'/logs/ai_articles_error.log',
        date('Y-m-d H:i:s')." API请求失败 HTTP{$http_code}\n", FILE_APPEND);
    die("❌ API请求失败\n");
}

$result = json_decode($res, true);
$content = $result['choices'][0]['message']['content'] ?? '';
if (empty($content)) die("❌ 返回内容为空\n");

// ========== 解析并入库 ==========
$blocks = preg_split('/\n---\n/', $content);
$inserted = 0;
$now = time();

foreach ($blocks as $block) {
    $block = trim($block);
    if (empty($block)) continue;

    preg_match('/平台:\s*(.+)/u', $block, $p);
    preg_match('/标题:\s*(.+)/u', $block, $t);
    preg_match('/内容:\s*(.+)/s', $block, $c);

    $platform_name = trim($p[1] ?? '');
    $title = trim($t[1] ?? '');
    $body = trim($c[1] ?? '');

    if (empty($platform_name) || empty($title) || empty($body)) continue;

    // 映射平台标识
    $platform_key = array_search($platform_name, array_column($platforms, 'name'));
    if ($platform_key === false) $platform_key = strtolower($platform_name);

    $body = str_replace('[链接]', '{{LINK}}', $body);

    // 入库
    $stmt = $pdo->prepare("INSERT INTO platform_articles (platform, title, content, link, addtime) VALUES (?, ?, ?, '', ?)");
    $stmt->execute([$platform_key, $title, $body, $now]);
    $id = $pdo->lastInsertId();

    // 生成真实链接
    $real_link = SITE_DOMAIN . '/article.php?id=' . $id;
    $body = str_replace('{{LINK}}', $real_link, $body);

    $upd = $pdo->prepare("UPDATE platform_articles SET content = ?, link = ? WHERE id = ?");
    $upd->execute([$body, $real_link, $id]);

    $inserted++;
}

echo date('H:i:s') . " ✅ 成功生成并入库 {$inserted} 条故事文案\n";