<?php
session_start();
require_once __DIR__ . "/config.php";
logVisit();

$page_title = "视频列表 - AV8X";
require_once __DIR__ . "/inc/front_header.php";

// 获取所有视频分类
$categories = $pdo->query("SELECT id, name FROM categories WHERE category_type='video' AND status=1 ORDER BY sort, id")->fetchAll();

$cid = isset($_GET['cid']) ? intval($_GET['cid']) : 0;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// 封面处理函数（与 home.php 一致）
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

/* 广告角标 */
.ad-badge {
    position: absolute; top: 0.25rem; right: 0.25rem;
    background: #1e293b; color: #94a3b8; font-size: 0.7rem;
    padding: 0.1rem 0.4rem; border-radius: 0.3rem;
}

/* 分页 */
.pagination { margin-top: 20px; display: flex; gap: 6px; align-items: center; justify-content: center; }
.pagination a, .pagination span { padding: 6px 12px; border: 1px solid #2a2a35; border-radius: 4px; text-decoration: none; color: #d1d5db; font-size: 13px; background: #1a1a24; }
.pagination a:hover { background: #2563eb; color: #fff; border-color: #2563eb; }
.pagination .active { background: #2563eb; color: #fff; border-color: #2563eb; }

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
    <a href="videos_card.php?cid=<?= $cat['id'] ?>" class="cat-tag <?= ($cid == $cat['id']) ? 'active' : '' ?>">
        <?= htmlspecialchars($cat['name']) ?>
    </a>
    <?php endforeach; ?>
</div>

<?php if ($cid === 0): ?>
    <!-- 未指定分类：预览模式，每个分类显示5个视频 + 1个广告 -->
    <?php
    foreach ($categories as $cat) {
        $stmt = $pdo->prepare("SELECT v.id, v.title, v.cover, v.views, v.actress FROM videos v WHERE v.cid = ? ORDER BY v.show_on_index DESC, v.id DESC LIMIT 5");
        $stmt->execute([$cat['id']]);
        $videos = $stmt->fetchAll();
        if (empty($videos)) continue;
    ?>
        <div class="theme-section category">
            <h2>📂 <?= htmlspecialchars($cat['name']) ?></h2>
            <div class="video-grid">
                <?php foreach ($videos as $index => $v): ?>
                    <?php if ($index === 1): ?>
                        <a href="/vip.php" target="_blank" class="scroll-card" style="position:relative;">
                            <img src="/uploads/ads/native_ad_1.gif" alt="广告" style="width:100%; aspect-ratio:16/10; object-fit:cover; border-radius:0.6rem;">
                            <span class="ad-badge">广告</span>
                            <div class="card-info">
                                <span class="card-title" style="color:#f59e0b;">🔥 点击解锁独家内容</span>
                            </div>
                        </a>
                    <?php endif; ?>
                    <a href="video.php?id=<?= $v['id'] ?>" class="scroll-card">
                        <img src="<?= htmlspecialchars(getAnimeCover($v['cover'], $v['title'])) ?>" alt="">
                        <div class="card-info">
                            <?php if (!empty($v['actress'])): ?>
                                <span style="color:#f97316;font-size:0.8rem;font-weight:700;"><?= htmlspecialchars($v['actress']) ?> · </span>
                            <?php endif; ?>
                            <span class="card-title"><?= htmlspecialchars($v['title']) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="load-more">
                <a href="videos_card.php?cid=<?= $cat['id'] ?>">更多 <?= htmlspecialchars($cat['name']) ?> →</a>
            </div>
        </div>
    <?php } ?>
<?php else: ?>
    <!-- 指定了分类：分页视图，每页23个视频 + 1个广告 -->
    <?php
    // 校验分类是否存在
    $catName = '';
    foreach ($categories as $cat) {
        if ($cat['id'] == $cid) {
            $catName = $cat['name'];
            break;
        }
    }
    if ($catName === '') {
        echo '<p class="text-gray-400">分类不存在</p>';
    } else {
        $videoPerPage = 23;  // 实际视频数
        $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE cid = ?");
        $totalStmt->execute([$cid]);
        $totalVideos = $totalStmt->fetchColumn();
        $totalPages = ceil($totalVideos / $videoPerPage);

        $offset = ($page - 1) * $videoPerPage;
        $stmt = $pdo->prepare("SELECT v.id, v.title, v.cover, v.views, v.actress FROM videos v WHERE v.cid = ? ORDER BY v.id DESC LIMIT ? OFFSET ?");
        $stmt->execute([$cid, $videoPerPage, $offset]);
        $videos = $stmt->fetchAll();
    ?>
        <div class="theme-section category">
            <h2>📂 <?= htmlspecialchars($catName) ?> <small style="font-size:0.8rem; color:#64748b;">(共 <?= $totalVideos ?> 部)</small></h2>
            <div class="video-grid">
                <?php foreach ($videos as $index => $v): ?>
                    <?php if ($index === 1): ?>
                        <a href="/vip.php" target="_blank" class="scroll-card" style="position:relative;">
                            <img src="/uploads/ads/native_ad_1.gif" alt="广告" style="width:100%; aspect-ratio:16/10; object-fit:cover; border-radius:0.6rem;">
                            <span class="ad-badge">广告</span>
                            <div class="card-info">
                                <span class="card-title" style="color:#f59e0b;">🔥 点击解锁独家内容</span>
                            </div>
                        </a>
                    <?php endif; ?>
                    <a href="video.php?id=<?= $v['id'] ?>" class="scroll-card">
                        <img src="<?= htmlspecialchars(getAnimeCover($v['cover'], $v['title'])) ?>" alt="">
                        <div class="card-info">
                            <?php if (!empty($v['actress'])): ?>
                                <span style="color:#f97316;font-size:0.8rem;font-weight:700;"><?= htmlspecialchars($v['actress']) ?> · </span>
                            <?php endif; ?>
                            <span class="card-title"><?= htmlspecialchars($v['title']) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?cid=<?= $cid ?>&page=<?= $page - 1 ?>">‹ 上一页</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?cid=<?= $cid ?>&page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?cid=<?= $cid ?>&page=<?= $page + 1 ?>">下一页 ›</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php } ?>
<?php endif; ?>

<?php require_once __DIR__ . "/inc/front_footer.php"; ?>