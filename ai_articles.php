<?php
/**
 * AI 文章生成器 - 每 30 分钟自动创建一篇娱乐资讯
 * 调用 DeepSeek API，插入 seo_articles 表
 * 定时任务：*\/30 * * * * /usr/bin/php /www/wwwroot/av8x.vip/ai_articles.php >> /www/wwwroot/av8x.vip/logs/ai_articles.log 2>&1
 */

require_once __DIR__ . '/config.php';

// ========== 配置 ==========
$api_key = defined('DEEPSEEK_API_KEY') ? DEEPSEEK_API_KEY : '';
if (empty($api_key)) {
    die("❌ DeepSeek API Key 未配置\n");
}
define('DEEPSEEK_API_URL', 'https://api.deepseek.com/v1/chat/completions');

// ========== 随机话题 ==========
$topics = [
    ['cat' => '娱乐八卦', 'kw' => ['明星绯闻', '娱乐圈爆料', '网红八卦', '明星恋情', '艺人私生活']],
    ['cat' => '影视推荐', 'kw' => ['新片推荐', '热门剧集', '经典电影', '成人影片推荐', '午夜剧场']],
    ['cat' => '美女写真', 'kw' => ['女神写真', '模特私房', '性感大片', '火辣身材', '绝美颜值']],
    ['cat' => '两性情感', 'kw' => ['恋爱技巧', '夫妻生活', '约会攻略', '情感故事', '暧昧瞬间']],
    ['cat' => '社会热点', 'kw' => ['网络热议', '热门话题', '奇闻趣事', '惊人内幕', '劲爆消息']],
];

$topic = $topics[array_rand($topics)];
$main_kw = $topic['kw'][array_rand($topic['kw'])];

// ========== 构建 Prompt ==========
$prompts = [
    "你是成人娱乐网站的编辑。写一篇关于【{$main_kw}】的热点文章。要求：标题用【】括起来，要劲爆吸引眼球，正文800-1200字，像新闻爆料风格。",
    "以【{$main_kw}】为主题，写一篇让人忍不住点进来的资讯。标题要炸裂，内容要有料，800字以上。",
    "写一篇关于【{$main_kw}】的娱乐头条。用夸张但吸引人的标题，正文详实有趣，适合成人网站。"
];
$prompt = $prompts[array_rand($prompts)];

$data = [
    'model' => 'deepseek-chat',
    'messages' => [
        ['role' => 'system', 'content' => '你是娱乐资讯高级编辑，擅长写吸引眼球的劲爆文章。'],
        ['role' => 'user', 'content' => $prompt]
    ],
    'temperature' => 0.85,
    'max_tokens' => 2000
];

// ========== 调用 API ==========
$ch = curl_init(DEEPSEEK_API_URL);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ],
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 90,
]);

$res = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200 || empty($res)) {
    $log_msg = date('Y-m-d H:i:s') . " API 请求失败，HTTP {$http_code}\n";
    file_put_contents(__DIR__ . '/logs/ai_articles_error.log', $log_msg, FILE_APPEND);
    die("❌ API 请求失败\n");
}

$result = json_decode($res, true);
if (!isset($result['choices'][0]['message']['content'])) {
    $log_msg = date('Y-m-d H:i:s') . " 响应解析错误: {$res}\n";
    file_put_contents(__DIR__ . '/logs/ai_articles_error.log', $log_msg, FILE_APPEND);
    die("❌ 响应解析错误\n");
}

// ========== 解析内容 ==========
$content = $result['choices'][0]['message']['content'];
preg_match('/【(.+?)】/', $content, $m);
$title = $m[1] ?? "{$main_kw}最新爆料";
$body = trim(preg_replace('/【.+?】/', '', $content));

// ========== 提取关键词 ==========
$keywords = implode(',', array_unique(array_merge([$main_kw, $topic['cat']], $topic['kw'])));

// ========== 根据话题匹配本地封面 ==========
$topic_to_dir = [
    '娱乐八卦' => 'star',
    '影视推荐' => 'movie',
    '美女写真' => 'girl',
    '两性情感' => 'love',
    '社会热点' => 'hot',
];

$dir = $topic_to_dir[$topic['cat']] ?? 'hot';
$coverDir = __DIR__ . '/uploads/article_covers/' . $dir;

$image_url = '/uploads/default_cover.jpg'; // 默认封面
if (is_dir($coverDir)) {
    $files = glob($coverDir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
    if (!empty($files)) {
        $randFile = basename($files[array_rand($files)]);
        $image_url = '/uploads/article_covers/' . $dir . '/' . $randFile;
    }
}

// ========== 插入数据库 ==========
// 随机浏览量 (50~2000)
$views = rand(50, 2000);

// 文章作者/来源伪装
$sources = ['AV8X资讯', '娱乐周刊', '夜线观察', '娱乐圈爆料', '独家报道'];
$source = $sources[array_rand($sources)];

$stmt = $pdo->prepare("INSERT INTO seo_articles (title, content, keywords, image_url, source, status, addtime, views) VALUES (?, ?, ?, ?, ?, 1, UNIX_TIMESTAMP(), ?)");
$stmt->execute([$title, $body, $keywords, $image_url, $source, $views]);

echo date('H:i:s') . " ✅ {$title}\n";