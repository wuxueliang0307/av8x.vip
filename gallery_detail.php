<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) die('参数错误');
require_once 'config.php';
logVisit();

$stmt = $pdo->prepare("SELECT * FROM galleries WHERE id = ?");
$stmt->execute([$id]);
$gallery = $stmt->fetch();
if (!$gallery) die('相册不存在');
$pdo->prepare("UPDATE galleries SET views = views + 1 WHERE id = ?")->execute([$id]);

require_once __DIR__ . '/inc/telegram.php';
notifyNewVisit(getClientIP(), '', '', '📷图集: ' . $gallery['title']);

$images = $pdo->prepare("SELECT * FROM gallery_images WHERE gid = ? ORDER BY sort ASC");
$images->execute([$id]);
$images = $images->fetchAll();

// 相关图集（随机推荐）
$relatedGalleries = $pdo->query("SELECT id, title, cover FROM galleries WHERE id != $id ORDER BY RAND() LIMIT 4")->fetchAll();

// 推广码
$promoCode = $_GET['ref'] ?? $_COOKIE['promoter_code'] ?? '';
$slogan = $_GET['slogan'] ?? '';
$shareUrl = "https://www.av8x.vip/gallery_detail.php?id=" . $id;
if ($promoCode) {
    $shareUrl .= '&ref=' . urlencode($promoCode);
}

// ========== SEO 优化 ==========
$desc = !empty($gallery['description']) ? '简介：' . mb_substr(strip_tags($gallery['description']), 0, 80) : '';
$page_title = htmlspecialchars($gallery['title']) . ' - 高清图集 - AV8X';
$page_description = '在线浏览《' . htmlspecialchars($gallery['title']) . '》全部图片。' . $desc . '每日更新美女写真、性感大片。';
$page_description = mb_substr($page_description, 0, 160);
$page_keywords = implode(',', array_filter([$gallery['title'], '高清图集', '美女写真', '在线浏览']));

require_once __DIR__ . '/inc/front_header.php';
?>

<style>
/* 原有样式保持不变 */
</style>

<div class="container mx-auto px-4 py-6">
    <div class="flex items-center justify-between mb-2">
        <h1 class="text-2xl font-bold" style="color:#e5e7eb;"><?= htmlspecialchars($gallery['title']) ?></h1>
        <button onclick="shareContent('<?= htmlspecialchars($slogan ?: $gallery['title']) ?>', '<?= htmlspecialchars($shareUrl) ?>')" style="background:#2563eb; color:#fff; border:none; padding:8px 18px; border-radius:8px; cursor:pointer; font-size:0.9rem; white-space:nowrap;">📤 分享</button>
    </div>
    <div class="text-gray-400 text-sm mb-6">
        <?= $gallery['views'] ?> 次浏览 · <span style="color:#3b82f6;"><?= date('Y-m-d', $gallery['addtime']) ?></span>
    </div>
    <?php if ($gallery['description']): ?>
        <div class="mb-6 text-gray-300" style="color:#cbd5e1"><?= nl2br(htmlspecialchars($gallery['description'])) ?></div>
    <?php endif; ?>
    
    <!-- 图片网格 -->
    <div class="columns-2 md:columns-3 lg:columns-4 gap-4">
        <?php foreach ($images as $img): ?>
        <div class="gallery-frame">
            <span class="logo-watermark">AVSVA</span>
            <span class="dot-badge"></span>
            <img src="<?= htmlspecialchars($img['image_url']) ?>" alt="<?= htmlspecialchars($gallery['title']) ?>" loading="lazy">
            <span class="brand-corner">AVSVA.COM</span>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- 🔥 相关图集推荐 -->
    <?php if (!empty($relatedGalleries)): ?>
    <div class="mt-8">
        <h2 class="text-lg font-bold mb-3" style="color:#f59e0b;">✨ 更多精彩图集</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <?php foreach ($relatedGalleries as $rg): ?>
            <a href="gallery_detail.php?id=<?= $rg['id'] ?>" class="block bg-gray-800 rounded-lg overflow-hidden">
                <img src="<?= htmlspecialchars($rg['cover'] ?: '/uploads/default_cover.png') ?>" class="w-full h-32 object-cover">
                <div class="p-2 text-xs truncate" style="color:#cbd5e1;"><?= htmlspecialchars($rg['title']) ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// 原有 JS 保持不变
</script>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>