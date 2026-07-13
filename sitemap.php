<?php
header('Content-Type: application/xml; charset=utf-8');
require_once __DIR__ . '/config.php';

$urls = [];

// ========== 主要静态页 ==========
$urls[] = ['loc' => 'https://av8x.vip/', 'priority' => '1.0', 'changefreq' => 'daily'];
$urls[] = ['loc' => 'https://av8x.vip/videos_card.php', 'priority' => '0.9'];
$urls[] = ['loc' => 'https://av8x.vip/gallery.php', 'priority' => '0.8'];
$urls[] = ['loc' => 'https://av8x.vip/novels.php', 'priority' => '0.8'];
$urls[] = ['loc' => 'https://av8x.vip/rank.php', 'priority' => '0.7'];
$urls[] = ['loc' => 'https://av8x.vip/search.php', 'priority' => '0.6'];
$urls[] = ['loc' => 'https://av8x.vip/articles.php', 'priority' => '0.7'];

// ========== 分类页 ==========
$cats = $pdo->query("SELECT DISTINCT category_id FROM videos WHERE category_id > 0")->fetchAll();
foreach ($cats as $c) {
    $urls[] = [
        'loc' => 'https://av8x.vip/videos_card.php?tab=category&cid=' . $c['category_id'],
        'priority' => '0.8'
    ];
}

// ========== 标签页 ==========
$tags = $pdo->query("SELECT DISTINCT tags FROM videos WHERE tags IS NOT NULL AND tags != ''")->fetchAll();
$tagSet = [];
foreach ($tags as $t) {
    $parts = explode(',', $t['tags']);
    foreach ($parts as $p) {
        $p = trim($p);
        if (!empty($p)) $tagSet[$p] = 1;
    }
}
foreach (array_keys($tagSet) as $tag) {
    $urls[] = [
        'loc' => 'https://av8x.vip/videos_card.php?tab=tag&tag=' . urlencode($tag),
        'priority' => '0.7'
    ];
}

// ========== 视频详情页（最多 2000 个） ==========
$videos = $pdo->query("SELECT id, title, addtime, cover, video_url, tags FROM videos ORDER BY id DESC LIMIT 2000")->fetchAll();
foreach ($videos as $v) {
    $urls[] = [
        'loc' => 'https://av8x.vip/video.php?id=' . $v['id'],
        'lastmod' => date('Y-m-d\TH:i:s+08:00', $v['addtime']),
        'priority' => '0.8',
        'video' => [
            'thumbnail' => 'https://www.avsva.lol' . $v['cover'],
            'title' => $v['title'],
            'description' => mb_substr($v['title'], 0, 200) . ' - 在线播放',
            'content_loc' => 'https://www.avsva.lol' . $v['video_url'],
            'tags' => $v['tags'] ? explode(',', $v['tags']) : []
        ]
    ];
}

// ========== 图集详情页（最多 500 个） ==========
$galleries = $pdo->query("SELECT id FROM galleries ORDER BY id DESC LIMIT 500")->fetchAll();
foreach ($galleries as $g) {
    $urls[] = [
        'loc' => 'https://av8x.vip/gallery_detail.php?id=' . $g['id'],
        'priority' => '0.7'
    ];
}

// ========== 小说书详情页 ==========
$novels = $pdo->query("SELECT id FROM novel_books ORDER BY id DESC LIMIT 200")->fetchAll();
foreach ($novels as $n) {
    $urls[] = [
        'loc' => 'https://av8x.vip/novel_detail.php?id=' . $n['id'],
        'priority' => '0.7'
    ];
}

// ========== 小说章节页（新增） ==========
$chapters = $pdo->query("SELECT id FROM novel_chapters ORDER BY id DESC LIMIT 500")->fetchAll();
foreach ($chapters as $ch) {
    $urls[] = [
        'loc' => 'https://av8x.vip/novel_chapter.php?id=' . $ch['id'],
        'priority' => '0.6'
    ];
}

// ========== 文章详情页 ==========
$articles = $pdo->query("SELECT id FROM seo_articles WHERE status=1 ORDER BY id DESC LIMIT 200")->fetchAll();
foreach ($articles as $a) {
    $urls[] = [
        'loc' => 'https://av8x.vip/articles.php?id=' . $a['id'],
        'priority' => '0.6'
    ];
}

// ========== 输出 ==========
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";

foreach ($urls as $url) {
    echo '<url>' . "\n";
    echo '<loc>' . htmlspecialchars($url['loc']) . '</loc>' . "\n";
    if (!empty($url['lastmod'])) echo '<lastmod>' . $url['lastmod'] . '</lastmod>' . "\n";
    if (!empty($url['changefreq'])) echo '<changefreq>' . $url['changefreq'] . '</changefreq>' . "\n";
    if (!empty($url['priority'])) echo '<priority>' . $url['priority'] . '</priority>' . "\n";

    if (!empty($url['video'])) {
        echo '<video:video>' . "\n";
        echo '<video:thumbnail_loc>' . htmlspecialchars($url['video']['thumbnail']) . '</video:thumbnail_loc>' . "\n";
        echo '<video:title>' . htmlspecialchars(mb_substr($url['video']['title'], 0, 100)) . '</video:title>' . "\n";
        echo '<video:description>' . htmlspecialchars(mb_substr($url['video']['description'], 0, 2048)) . '</video:description>' . "\n";
        if (!empty($url['video']['content_loc'])) {
            echo '<video:content_loc>' . htmlspecialchars($url['video']['content_loc']) . '</video:content_loc>' . "\n";
        }
        if (!empty($url['video']['tags'])) {
            foreach ($url['video']['tags'] as $tag) {
                $tag = trim($tag);
                if ($tag !== '') echo '<video:tag>' . htmlspecialchars($tag) . '</video:tag>' . "\n";
            }
        }
        echo '</video:video>' . "\n";
    }

    echo '</url>' . "\n";
}

echo '</urlset>';