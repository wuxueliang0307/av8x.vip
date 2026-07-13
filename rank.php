<?php
session_start();
require_once __DIR__ . '/config.php';
$page_title = '人气榜 - AVSVA';
require_once __DIR__ . '/inc/front_header.php';

$videoRank = $pdo->query("SELECT id, title, cover, views, actress FROM videos ORDER BY views DESC LIMIT 10")->fetchAll();
$novelRank = $pdo->query("SELECT id, title, cover, views FROM novel_books ORDER BY views DESC LIMIT 10")->fetchAll();
$imageRank = $pdo->query("SELECT id, title, cover, views FROM galleries ORDER BY views DESC LIMIT 10")->fetchAll();
?>
<div>
    <h2 class="text-2xl font-bold">🎬 视频人气榜</h2>
    <?php foreach ($videoRank as $idx => $v): ?>
        <div class="flex items-center gap-4 p-3 border-b border-gray-700">
            <span class="text-xl font-bold text-blue-400"><?= $idx + 1 ?></span>
            <img src="<?= htmlspecialchars($v['cover']) ?>" class="w-12 h-12 rounded object-cover">
            <a href="video.php?id=<?= $v['id'] ?>" class="flex-1"><?= htmlspecialchars($v['title']) ?></a>
            <span><?= number_format($v['views']) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-8">
    <h2 class="text-2xl font-bold">📖 小说人气榜</h2>
    <?php foreach ($novelRank as $idx => $n): ?>
        <div class="flex items-center gap-4 p-3 border-b border-gray-700">
            <span class="text-xl font-bold text-blue-400"><?= $idx + 1 ?></span>
            
            <a href="novel.php?id=<?= $n['id'] ?>" class="flex-1"><?= htmlspecialchars($n['title']) ?></a>
            <span><?= number_format($n['views']) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-8">
    <h2 class="text-2xl font-bold">🖼️ 图集人气榜</h2>
    <?php foreach ($imageRank as $idx => $img): ?>
        <div class="flex items-center gap-4 p-3 border-b border-gray-700">
            <span class="text-xl font-bold text-blue-400"><?= $idx + 1 ?></span>
            <img src="<?= htmlspecialchars($img['cover']) ?>" class="w-12 h-12 rounded object-cover">
            <a href="image.php?id=<?= $img['id'] ?>" class="flex-1"><?= htmlspecialchars($img['title']) ?></a>
            <span><?= number_format($img['views']) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>