<?php
require_once __DIR__ . '/config.php';

// 关键词 → 目录映射
$keyword_map = [
    '明星' => 'star', '娱乐圈' => 'star', '艺人' => 'star', '绯闻' => 'star', '恋情' => 'star', '女优' => 'star',
    '电影' => 'movie', '影视' => 'movie', '新片' => 'movie', '午夜' => 'movie', '剧场' => 'movie', '影片' => 'movie', '追剧' => 'movie',
    '写真' => 'girl', '模特' => 'girl', '美女' => 'girl', '身材' => 'girl', '颜值' => 'girl',
    '恋爱' => 'love', '夫妻' => 'love', '约会' => 'love', '情感' => 'love', '暧昧' => 'love', '出轨' => 'love', '偷情' => 'love', '人妻' => 'love',
    '热点' => 'hot', '内幕' => 'hot', '爆料' => 'hot', '热议' => 'hot', '新闻' => 'hot', '奇闻' => 'hot',
];

// 预读取各目录图片列表
$dir_images = [];
$baseDir = __DIR__ . '/uploads/article_covers/';
foreach (['star','movie','girl','love','hot'] as $dir) {
    $path = $baseDir . $dir;
    if (is_dir($path)) {
        $files = glob($path . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
        $dir_images[$dir] = $files;
    } else {
        $dir_images[$dir] = [];
    }
}

// 更新所有不是新封面的文章（包括空、默认图、旧图集路径等）
$articles = $pdo->query("SELECT id, keywords, image_url FROM seo_articles WHERE image_url NOT LIKE '/uploads/article_covers/%' OR image_url IS NULL")->fetchAll();

$updated = 0;
foreach ($articles as $article) {
    $kw = $article['keywords'] ?? '';
    $matched_dir = 'hot';
    foreach ($keyword_map as $key => $dir) {
        if (stripos($kw, $key) !== false) {
            $matched_dir = $dir;
            break;
        }
    }

    if (!empty($dir_images[$matched_dir])) {
        $randFile = basename($dir_images[$matched_dir][array_rand($dir_images[$matched_dir])]);
        $new_url = '/uploads/article_covers/' . $matched_dir . '/' . $randFile;
        $pdo->prepare("UPDATE seo_articles SET image_url = ? WHERE id = ?")->execute([$new_url, $article['id']]);
        $updated++;
    }
}

echo "✅ 已更新 {$updated} 篇文章的封面\n";