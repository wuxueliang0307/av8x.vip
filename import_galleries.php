<?php
require_once __DIR__ . '/config.php';

$baseDir = '/www/wwwroot/av8x.vip/uploads/gallery/AV女优';
$dirs = array_filter(glob($baseDir . '/*', GLOB_ONLYDIR), 'is_dir');

$inserted = 0;
foreach ($dirs as $dir) {
    $title = basename($dir);
    
    // 检查是否已存在
    $exists = $pdo->prepare("SELECT id FROM galleries WHERE title = ?");
    $exists->execute([$title]);
    if ($exists->fetch()) {
        echo "⏭️ 已存在: {$title}\n";
        continue;
    }
    
    // 封面：优先 cover.jpg，否则第一张图片
    $cover = '';
    if (file_exists($dir . '/cover.jpg')) {
        $cover = '/uploads/gallery/AV女优/' . $title . '/cover.jpg';
    } else {
        $images = glob($dir . '/*.{jpg,jpeg,png,webp,gif}', GLOB_BRACE);
        if (!empty($images)) {
            $cover = '/uploads/gallery/AV女优/' . $title . '/' . basename($images[0]);
        }
    }
    
    // 统计图片数量
    $images = glob($dir . '/*.{jpg,jpeg,png,webp,gif}', GLOB_BRACE);
    $imageCount = count($images);
    $description = "共 {$imageCount} 张高清写真";
    
    // 随机浏览量
    $views = rand(500, 3000);
    
    // 插入
    $stmt = $pdo->prepare("INSERT INTO galleries (title, cover, description, views, addtime) VALUES (?, ?, ?, ?, UNIX_TIMESTAMP())");
    $stmt->execute([$title, $cover, $description, $views]);
    $inserted++;
    echo "✅ 新增: {$title} (封面: {$cover})\n";
}

echo "\n完成！共新增 {$inserted} 个图集\n";