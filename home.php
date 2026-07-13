<?php
session_start();
require_once __DIR__ . "/config.php";
logVisit();

$page_title = "首页 - av8x";
require_once __DIR__ . "/inc/front_header.php";

function getTagNamesFromIds($pdo, $tagIdsStr) {
    if (empty($tagIdsStr)) return [];
    $ids = array_slice(array_unique(array_filter(explode(",", $tagIdsStr))), 0, 3);
    if (empty($ids)) return [];
    $placeholders = implode(",", array_fill(0, count($ids), "?"));
    $stmt = $pdo->prepare("SELECT name FROM tags WHERE id IN ($placeholders) ORDER BY id");
    $stmt->execute($ids);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ===== 分类导航 =====
$categories = $pdo->query("SELECT id, name FROM categories WHERE category_type='video' AND status=1 ORDER BY sort, id")->fetchAll();

// ===== 按分类查询视频（每个分类取5个，为广告留一个位置） =====
$categoryVideos = [];
foreach ($categories as $cat) {
    $stmt = $pdo->prepare("SELECT v.id, v.title, v.cover, v.views, v.likes, v.tags, v.actress 
        FROM videos v 
        WHERE v.cid = ? 
        ORDER BY v.show_on_index DESC, v.id DESC 
        LIMIT 5");   // 原来是6，现改为5
    $stmt->execute([$cat['id']]);
    $items = $stmt->fetchAll();
    if ($items) {
        foreach ($items as &$v) {
            $v["tag_names"] = getTagNamesFromIds($pdo, $v["tags"]);
        }
        $categoryVideos[] = ["category" => $cat['name'], "cid" => $cat['id'], "videos" => $items];
    }
}

// ===== 按主题查询视频 =====
$themeList = $pdo->query("SELECT name FROM themes WHERE status=1 ORDER BY sort, id")->fetchAll(PDO::FETCH_COLUMN);
$themeVideos = [];
foreach ($themeList as $theme) {
    $stmt = $pdo->prepare("SELECT v.id, v.title, v.cover, v.views, v.likes, v.tags, v.actress, c.name as cat_name 
        FROM videos v LEFT JOIN categories c ON v.cid = c.id 
        WHERE FIND_IN_SET(?, v.theme) 
        ORDER BY v.show_on_index DESC, v.id DESC 
        LIMIT 6");
    $stmt->execute([$theme]);
    $items = $stmt->fetchAll();
    if ($items) {
        foreach ($items as &$v) {
            $v["tag_names"] = getTagNamesFromIds($pdo, $v["tags"]);
        }
        $themeVideos[] = ["theme" => $theme, "videos" => $items];
    }
}

// 热门视频（取5个，插入一个广告卡片凑成6）
$hotVideos = $pdo->query("SELECT id, title, cover, views FROM videos WHERE is_hot = 1 ORDER BY views DESC LIMIT 5")->fetchAll();
$galleries = $pdo->query("SELECT id, title, cover, views FROM galleries ORDER BY id DESC LIMIT 6")->fetchAll();
$novels = $pdo->query("SELECT id, title, cover, views FROM novel_books ORDER BY id DESC LIMIT 6")->fetchAll();

function getAnimeCover($cover, $title) {
    if (!empty($cover) && $cover !== '/uploads/default_cover.png') {
        return $cover;
    }
    static $cached = null;
    static $index = 0;
    if ($cached === null) {
        $cached = [];
        for ($i = 0; $i < 20; $i++) {
            $url = 'https://api.waifu.pics/sfw/neko';
            $json = @file_get_contents($url);
            if ($json === false) break;
            $data = json_decode($json, true);
            if (isset($data['url'])) {
                $cached[] = $data['url'];
            }
        }
        if (empty($cached)) {
            $cached[] = 'https://picsum.photos/seed/' . md5($title) . '/300/200';
        }
    }
    $url = $cached[$index % count($cached)];
    $index++;
    return $url;
}

function getNovelCover($cover, $title) {
    if (!empty($cover) && $cover !== '/uploads/default_cover.png') {
        return $cover;
    }
    static $novelImages = null;
    static $imageIndex = 0;
    if ($novelImages === null) {
        $dir = '/www/wwwroot/av8x.vip/uploads/novels';
        $novelImages = [];
        if (is_dir($dir)) {
            $files = scandir($dir);
            foreach ($files as $file) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    $novelImages[] = '/uploads/novels/' . $file;
                }
            }
        }
        if (empty($novelImages)) {
            $novelImages[] = 'https://picsum.photos/seed/' . md5($title) . '/300/200';
        }
    }
    $url = $novelImages[$imageIndex % count($novelImages)];
    $imageIndex++;
    return $url;
}
?>
<style>
/* ========== 基础 ========== */
body { background: #0f0f13; color: #e0e0e0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans SC", sans-serif; }

/* ========== 容器 ========== */
.container { max-width: 1400px; margin: 0 auto; padding: 0 1.5rem; }

/* ========== 分类导航标签 ========== */
.category-nav {
    display: flex; flex-wrap: wrap; gap: 0.5rem;
    margin-bottom: 1.5rem; padding: 0.5rem 0;
}
.cat-tag {
    display: inline-block; padding: 0.45rem 1rem;
    font-size: 0.85rem; font-weight: 500; color: #d1d5db;
    background: #1e293b; border: 1px solid #334155;
    border-radius: 9999px; text-decoration: none;
    transition: all 0.2s; white-space: nowrap;
}
.cat-tag:hover, .cat-tag.active {
    background: #f59e0b; color: #000; border-color: #f59e0b;
}

/* ========== 主题区块标题 ========== */
.theme-section { margin-bottom: 2rem; }
.theme-section h2 {
    font-size: 1.15rem; font-weight: 700; margin-bottom: 0.8rem;
    padding-left: 0.7rem; border-left: 3px solid #3b82f6;
    color: #f1f5f9; letter-spacing: 0.02em;
}
.theme-section.hot h2 { color: #f59e0b; border-left-color: #f59e0b; }
.theme-section.category h2 { color: #60a5fa; border-left-color: #60a5fa; }

/* ========== 横3竖2 网格布局 ========== */
.video-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
}

/* ========== 视频卡片 ========== */
.scroll-card {
    display: block;
    background: transparent; border: none;
    border-radius: 0.6rem; overflow: visible;
    text-decoration: none; transition: all 0.25s ease;
    position: relative;
}
.scroll-card:hover { transform: translateY(-4px); }
.scroll-card:hover img { box-shadow: 0 10px 30px rgba(59, 130, 246, 0.25); }
.scroll-card img {
    width: 100%; aspect-ratio: 16/10; object-fit: cover;
    display: block; border-radius: 0.6rem;
    transition: box-shadow 0.25s ease;
}
.scroll-card .card-info {
    display: block !important;
    padding: 0.5rem 0.25rem 0 0.25rem;
    background: transparent;
}
.scroll-card .card-title {
    display: block !important;
    font-size: 0.82rem; font-weight: 500; line-height: 1.4;
    color: #e2e8f0;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden; text-overflow: ellipsis;
}

/* 加载更多按钮 */
.load-more {
    display: block; text-align: center; margin-top: 1rem;
}
.load-more a {
    display: inline-block; padding: 0.5rem 2rem;
    background: #f59e0b; color: #000; border-radius: 0.5rem;
    font-weight: 600; text-decoration: none; transition: 0.2s;
}
.load-more a:hover { background: #e68a00; }

/* ========== 小说卡片 ========== */
.novel-card .card-info { display: block !important; padding: 0.5rem 0.25rem 0 0.25rem; }
.novel-card .card-title {
    display: block !important;
    font-size: 0.82rem; font-weight: 500; line-height: 1.4;
    color: #e2e8f0;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden;
}
.novel-card .card-meta {
    color: #94a3b8; font-size: 0.7rem; margin-top: 4px;
}

/* ========== 广告角标 ========== */
.ad-badge {
    position: absolute; top: 0.25rem; right: 0.25rem;
    background: #1e293b; color: #94a3b8; font-size: 0.7rem;
    padding: 0.1rem 0.4rem; border-radius: 0.3rem;
}

/* ========== 响应式 ========== */
@media (max-width: 900px) {
    .video-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 500px) {
    .video-grid { grid-template-columns: repeat(2, 1fr); gap: 0.5rem; }
    .container { padding: 0 0.5rem; }
}
</style>

<!-- ===== 分类导航标签 ===== -->
<div class="category-nav">
    <?php foreach ($categories as $cat): ?>
    <a href="videos_card.php?tab=category&cid=<?= $cat['id'] ?>" class="cat-tag"><?= htmlspecialchars($cat['name']) ?></a>
    <?php endforeach; ?>
</div>

<!-- ===== 热门推荐（5个视频 + 1个广告） ===== -->
<?php if (!empty($hotVideos)): ?>
<div class="theme-section hot">
    <h2>🔥 热门推荐</h2>
    <div class="video-grid">
        <?php foreach ($hotVideos as $index => $v): ?>
            <?php if ($index === 1): // 第二个位置插入广告 ?>
            <a href="/vip.php" target="_blank" class="scroll-card" style="position:relative;">
                <img src="/uploads/ads/native_ad_1.gif" alt="广告" style="width:100%; aspect-ratio:16/10; object-fit:cover; border-radius:0.6rem;">
                <span class="ad-badge">广告</span>
                <div class="card-info">
                    <span class="card-title" style="color:#f59e0b;">🔥 点击解锁独家内容</span>
                </div>
            </a>
            <?php endif; ?>
            <a href="video.php?id=<?= $v["id"] ?>" class="scroll-card">
                <img src="<?= htmlspecialchars(getAnimeCover($v["cover"], $v["title"])) ?>" alt="">
                <div class="card-info"><span class="card-title"><?= htmlspecialchars($v["title"]) ?></span></div>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ===== 分类视频（每个分类5个视频 + 1个广告） ===== -->
<?php foreach ($categoryVideos as $catData): ?>
<div class="theme-section category">
    <h2>📂 <?= htmlspecialchars($catData["category"]) ?></h2>
    <div class="video-grid">
        <?php foreach ($catData["videos"] as $index => $v): ?>
            <?php if ($index === 1): ?>
            <a href="/vip.php" target="_blank" class="scroll-card" style="position:relative;">
                <img src="/uploads/ads/native_ad_1.gif" alt="广告" style="width:100%; aspect-ratio:16/10; object-fit:cover; border-radius:0.6rem;">
                <span class="ad-badge">广告</span>
                <div class="card-info">
                    <span class="card-title" style="color:#f59e0b;">🔥 点击解锁独家内容</span>
                </div>
            </a>
            <?php endif; ?>
            <a href="video.php?id=<?= $v["id"] ?>" class="scroll-card">
                <img src="<?= htmlspecialchars(getAnimeCover($v["cover"], $v["title"])) ?>" alt="">
                <div class="card-info">
                    <?php if (!empty($v["actress"])): ?><span style="color:#f97316;font-size:0.8rem;font-weight:700;"><?= htmlspecialchars($v["actress"]) ?> · </span><?php endif; ?>
                    <span class="card-title"><?= htmlspecialchars($v["title"]) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="load-more">
        <a href="videos_card.php?tab=category&cid=<?= $catData['cid'] ?>">更多 <?= htmlspecialchars($catData['category']) ?> →</a>
    </div>
</div>
<?php endforeach; ?>

<!-- ===== 主题视频 ===== -->
<?php foreach ($themeVideos as $themeData): ?>
<div class="theme-section">
    <h2>🎯 <?= htmlspecialchars($themeData["theme"]) ?></h2>
    <div class="video-grid">
        <?php foreach ($themeData["videos"] as $v): ?>
        <a href="video.php?id=<?= $v["id"] ?>" class="scroll-card">
            <img src="<?= htmlspecialchars(getAnimeCover($v["cover"], $v["title"])) ?>" alt="">
            <div class="card-info">
                <?php if (!empty($v["actress"])): ?><span style="color:#f97316;font-size:0.8rem;font-weight:700;"><?= htmlspecialchars($v["actress"]) ?> · </span><?php endif; ?>
                <span class="card-title"><?= htmlspecialchars($v["title"]) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<!-- ===== 最新图集 ===== -->
<div class="theme-section">
    <h2>📷 最新图集</h2>
    <div class="video-grid">
        <?php foreach ($galleries as $g): ?>
        <a href="gallery_detail.php?id=<?= $g["id"] ?>" class="scroll-card">
            <img src="<?= htmlspecialchars(getAnimeCover($g["cover"], $g["title"])) ?>" alt="">
            <div class="card-info"><span class="card-title"><?= htmlspecialchars($g["title"]) ?></span></div>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="load-more">
        <a href="gallery.php">更多图集 →</a>
    </div>
</div>

<!-- ===== 热门小说 ===== -->
<div class="theme-section">
    <h2>📖 热门小说</h2>
    <div class="video-grid">
        <?php foreach ($novels as $n): ?>
        <a href="novel_detail.php?id=<?= $n["id"] ?>" class="scroll-card novel-card">
            <img src="<?= htmlspecialchars(getNovelCover($n["cover"], $n["title"])) ?>" alt="">
            <div class="card-info">
                <div class="card-title"><?= htmlspecialchars($n["title"]) ?></div>
                <div class="card-meta">👁️ <?= number_format($n["views"]) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="load-more">
        <a href="novels.php">更多小说 →</a>
    </div>
</div>

<?php require_once __DIR__ . "/inc/popup_ad.php"; ?>
<script>
// 推广停留5秒有效计数
(function() {
    var refCode = getCookie('promoter_code');
    if (refCode) {
        setTimeout(function() {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/ajax_record_promotion.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.send('ref=' + encodeURIComponent(refCode));
        }, 5000);
    }
    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? decodeURIComponent(match[2]) : null;
    }
})();
</script>
<?php require_once __DIR__ . "/inc/front_footer.php"; ?>