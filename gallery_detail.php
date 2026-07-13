<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) die('参数错误');
require_once __DIR__ . '/config.php';
logVisit();

// ====== 用户登录状态 ======
$user = getCurrentUser();
$isGuest = !$user || $user['status'] != 1;
$user_id = $user ? $user['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM galleries WHERE id = ?");
$stmt->execute([$id]);
$gallery = $stmt->fetch();
if (!$gallery) die('相册不存在');
$pdo->prepare("UPDATE galleries SET views = views + 1 WHERE id = ?")->execute([$id]);

// ====== 收藏处理（切换收藏状态） ======
$isFavorited = false;
if ($user_id) {
    // 检查是否已收藏
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND type = 'gallery' AND target_id = ?");
    $stmt->execute([$user_id, $id]);
    $isFavorited = $stmt->fetch() ? true : false;

    // 处理收藏/取消收藏请求
    if (isset($_GET['fav_action'])) {
        $action = $_GET['fav_action'];
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, type, target_id, addtime) VALUES (?, 'gallery', ?, ?)");
            $stmt->execute([$user_id, $id, time()]);
            $isFavorited = true;
        } elseif ($action === 'remove') {
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND type = 'gallery' AND target_id = ?");
            $stmt->execute([$user_id, $id]);
            $isFavorited = false;
        }
        header("Location: gallery_detail.php?id=$id");
        exit;
    }
}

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
/* 原有样式保持不变，新增收藏按钮样式 */
.gallery-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 0.5rem;
}
.gallery-header h1 {
    font-size: 1.5rem;
    font-weight: bold;
    color: #e5e7eb;
    margin: 0;
}
.gallery-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.action-btn {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    border: 1px solid #374151;
    background: #1e293b;
    color: #cbd5e1;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: 0.2s;
}
.action-btn:hover {
    background: #3b82f6;
    border-color: #3b82f6;
    color: #fff;
}
.action-btn.favorited {
    background: #dc2626;
    border-color: #dc2626;
    color: #fff;
}
.action-btn.favorited:hover {
    background: #b91c1c;
}
</style>

<div class="container mx-auto px-4 py-6">
    <div class="gallery-header">
        <h1><?= htmlspecialchars($gallery['title']) ?></h1>
        <div class="gallery-actions">
            <!-- 收藏按钮 -->
            <?php if (!$isGuest): ?>
                <?php if ($isFavorited): ?>
                    <a href="?id=<?= $id ?>&fav_action=remove" class="action-btn favorited" onclick="return confirm('确定取消收藏吗？')">❤️ 已收藏</a>
                <?php else: ?>
                    <a href="?id=<?= $id ?>&fav_action=add" class="action-btn">🤍 收藏</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/login.php" class="action-btn">🔒 登录收藏</a>
            <?php endif; ?>
            <button onclick="shareContent('<?= htmlspecialchars($slogan ?: $gallery['title']) ?>', '<?= htmlspecialchars($shareUrl) ?>')" class="action-btn" style="background:#2563eb; border-color:#2563eb; color:#fff;">📤 分享</button>
        </div>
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
// 原有 shareContent 函数保持不变（如果需要）
function shareContent(title, url) {
    if (navigator.share) {
        navigator.share({ title: title, url: url }).catch(function(){});
    } else {
        var input = document.createElement('textarea');
        input.value = url;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
        alert('链接已复制，可粘贴分享！');
    }
}
</script>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>