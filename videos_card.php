<?php
session_start();
require_once __DIR__ . '/config.php';
logVisit();

$tab = $_GET['tab'] ?? 'category'; // category 或 tag
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 24;                     // 每页卡片总数（含广告）
$videoPerPage = $perPage - 1;      // 实际取视频数（广告占1位）
$offset = ($page - 1) * $videoPerPage;

$cid = isset($_GET['cid']) ? intval($_GET['cid']) : 0;

// 获取所有视频分类
$categories = $pdo->query("SELECT * FROM categories WHERE category_type = 'video' ORDER BY sort ASC")->fetchAll();

// 获取所有主题/标签（从 theme 字段）
$themes = [];
$themeRows = $pdo->query("SELECT DISTINCT theme FROM videos WHERE theme IS NOT NULL AND theme != ''")->fetchAll(PDO::FETCH_COLUMN);
foreach ($themeRows as $row) {
    $parts = explode(',', $row);
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '') $themes[$p] = ($themes[$p] ?? 0) + 1;
    }
}
arsort($themes);

// ========== 分类处理 ==========
if ($tab === 'category') {
    // 情况1：未指定 cid → 预览模式，每个分类显示 5 个视频 + 1 个广告
    if ($cid === 0) {
        $categoryData = [];
        foreach ($categories as $cat) {
            $stmt = $pdo->prepare("SELECT v.id, v.title, v.cover, v.views, v.actress, v.cid, c.name as cat_name FROM videos v LEFT JOIN categories c ON v.cid = c.id WHERE v.cid = ? ORDER BY v.id DESC LIMIT 5");
            $stmt->execute([$cat['id']]);
            $videos = $stmt->fetchAll();
            if (!empty($videos)) {
                $categoryData[$cat['id']] = [
                    'name' => $cat['name'],
                    'videos' => $videos,
                    'total' => count($videos),
                ];
            }
        }
    }
    // 情况2：指定了 cid → 分页详情，每页 23 个视频 + 1 个广告
    else {
        // 检查分类是否存在
        $catName = '';
        foreach ($categories as $cat) {
            if ($cat['id'] == $cid) {
                $catName = $cat['name'];
                break;
            }
        }
        if ($catName === '') {
            header('Location: videos_card.php?tab=category');
            exit;
        }

        $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE cid = ?");
        $totalStmt->execute([$cid]);
        $totalVideos = $totalStmt->fetchColumn();
        $totalPages = ceil($totalVideos / $videoPerPage);

        $stmt = $pdo->prepare("SELECT v.id, v.title, v.cover, v.views, v.actress, v.cid, c.name as cat_name FROM videos v LEFT JOIN categories c ON v.cid = c.id WHERE v.cid = ? ORDER BY v.id DESC LIMIT ? OFFSET ?");
        $stmt->execute([$cid, $videoPerPage, $offset]);
        $videos = $stmt->fetchAll();

        $categoryData = [
            $cid => [
                'name' => $catName,
                'videos' => $videos,
                'total' => $totalVideos,
                'page' => $page,
                'totalPages' => $totalPages,
            ]
        ];
    }
}

// ========== 标签/主题处理 ==========
$tagData = [];
if ($tab === 'tag') {
    $tagName = $_GET['tag'] ?? '';
    if ($tagName !== '') {
        $offset = ($page - 1) * $perPage;
        $stmt = $pdo->prepare("SELECT v.id, v.title, v.cover, v.views, v.actress, v.cid, c.name as cat_name FROM videos v LEFT JOIN categories c ON v.cid = c.id WHERE v.theme LIKE ? ORDER BY v.id DESC LIMIT ? OFFSET ?");
        $stmt->execute(['%' . $tagName . '%', $perPage, $offset]);
        $videos = $stmt->fetchAll();
        $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE theme LIKE ?");
        $totalStmt->execute(['%' . $tagName . '%']);
        $totalVideos = $totalStmt->fetchColumn();
        $totalPages = ceil($totalVideos / $perPage);
        $tagData = [
            'name' => $tagName,
            'videos' => $videos,
            'total' => $totalVideos,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    }
}

$page_title = '视频列表 - AVSVA';
require_once __DIR__ . '/inc/front_header.php';
?>

<style>
.video-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
.video-card, .ad-card { background: #1a1a24; border: 1px solid #2a2a35; border-radius: 10px; overflow: hidden; transition: transform 0.2s; text-decoration: none; color: #e0e0e0; }
.video-card:hover, .ad-card:hover { transform: translateY(-3px); border-color: #3b82f6; }
.video-card img, .ad-card img { width: 100%; aspect-ratio: 16/10; object-fit: cover; }
.video-card .card-body, .ad-card .card-body { padding: 10px; }
.video-card .card-actress { color: #f59e0b; font-size: 0.7rem; font-weight: 700; margin-bottom: 2px; }
.video-card .card-title, .ad-card .card-title { font-size: 0.85rem; font-weight: 600; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.video-card .card-meta, .ad-card .card-meta { color: #64748b; font-size: 0.7rem; margin-top: 6px; }
.ad-card .ad-badge { position: absolute; top: 0.25rem; right: 0.25rem; background: #1e293b; color: #94a3b8; font-size: 0.7rem; padding: 0.1rem 0.4rem; border-radius: 0.3rem; }
.tab-nav { display: flex; gap: 0; margin-bottom: 20px; border-bottom: 2px solid #1e293b; }
.tab-nav a { padding: 10px 24px; color: #94a3b8; text-decoration: none; font-size: 0.95rem; font-weight: 600; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: 0.2s; }
.tab-nav a:hover { color: #e5e7eb; }
.tab-nav a.active { color: #3b82f6; border-bottom-color: #3b82f6; }
.category-section { margin-bottom: 36px; }
.category-title { font-size: 1.3rem; font-weight: 700; color: #e5e7eb; margin-bottom: 14px; padding-left: 12px; border-left: 4px solid #3b82f6; }
.category-title small { font-size: 0.8rem; color: #64748b; font-weight: 400; margin-left: 8px; }
.category-more { display: inline-block; margin-top: 8px; color: #3b82f6; font-size: 0.85rem; text-decoration: none; }
.category-more:hover { text-decoration: underline; }
@media (max-width: 1024px) { .video-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 768px) { .video-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 480px) { .video-grid { grid-template-columns: 1fr; } }
.pagination { margin-top: 20px; display: flex; gap: 6px; align-items: center; justify-content: center; }
.pagination a, .pagination span { padding: 6px 12px; border: 1px solid #2a2a35; border-radius: 4px; text-decoration: none; color: #d1d5db; font-size: 13px; background: #1a1a24; }
.pagination a:hover { background: #2563eb; color: #fff; border-color: #2563eb; }
.pagination .active { background: #2563eb; color: #fff; border-color: #2563eb; }
</style>

<div class="container mx-auto px-4 py-4">
    <h2 class="text-2xl font-bold mb-4" style="color:#e5e7eb;">🎬 视频列表</h2>
    
    <div class="tab-nav">
        <a href="?tab=category" class="<?= $tab === 'category' ? 'active' : '' ?>">📂 按分类浏览</a>
        <a href="?tab=tag&tag=热门推荐" class="<?= $tab === 'tag' ? 'active' : '' ?>">🎯 按主题浏览</a>
    </div>

    <?php if ($tab === 'category'): ?>
        <?php foreach ($categoryData as $catId => $cat): ?>
            <div class="category-section">
                <div class="category-title">
                    📂 <?= htmlspecialchars($cat['name']) ?>
                    <?php if (isset($cat['total'])): ?>
                        <small>(共 <?= $cat['total'] ?> 部)</small>
                    <?php endif; ?>
                </div>
                <div class="video-grid">
                    <?php
                    $index = 0;
                    foreach ($cat['videos'] as $v):
                        // 第二位插入广告（预览模式与分页模式统一）
                        if ($index === 1): ?>
                            <a href="/vip.php" target="_blank" class="ad-card" style="position:relative;">
                                <img src="/uploads/ads/native_ad_1.gif" alt="广告" loading="lazy">
                                <span class="ad-badge">广告</span>
                                <div class="card-body">
                                    <span class="card-title" style="color:#f59e0b;">🔥 点击解锁独家内容</span>
                                </div>
                            </a>
                        <?php endif; ?>
                        <a href="video.php?id=<?= $v['id'] ?>" class="video-card">
                            <img src="<?= htmlspecialchars($v['cover'] ?: '/uploads/default_cover.png') ?>" alt="<?= htmlspecialchars($v['title']) ?>" loading="lazy">
                            <div class="card-body">
                                <?php if (!empty($v['actress'])): ?>
                                    <div class="card-actress"><?= htmlspecialchars($v['actress']) ?></div>
                                <?php endif; ?>
                                <div class="card-title"><?= htmlspecialchars($v['title']) ?></div>
                                <div class="card-meta">👁️ <?= number_format($v['views']) ?> · <?= htmlspecialchars($v['cat_name'] ?? '') ?></div>
                            </div>
                        </a>
                    <?php $index++; endforeach; ?>
                </div>

                <?php if ($cid === 0): // 预览模式：显示更多链接 ?>
                    <a href="?tab=category&cid=<?= $catId ?>" class="category-more">更多 <?= htmlspecialchars($cat['name']) ?> →</a>
                <?php elseif (isset($cat['totalPages']) && $cat['totalPages'] > 1): // 分页模式 ?>
                    <div class="pagination">
                        <?php if ($cat['page'] > 1): ?>
                            <a href="?tab=category&cid=<?= $cid ?>&page=<?= $cat['page'] - 1 ?>">‹ 上一页</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $cat['totalPages']; $i++): ?>
                            <a href="?tab=category&cid=<?= $cid ?>&page=<?= $i ?>" class="<?= $i === $cat['page'] ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($cat['page'] < $cat['totalPages']): ?>
                            <a href="?tab=category&cid=<?= $cid ?>&page=<?= $cat['page'] + 1 ?>">下一页 ›</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

    <?php elseif ($tab === 'tag'): ?>
        <?php if (!empty($tagData['videos'])): ?>
            <div class="category-section">
                <div class="category-title">🎯 <?= htmlspecialchars($tagData['name']) ?> <small>(共 <?= $tagData['total'] ?> 部)</small></div>
                <div class="video-grid">
                    <?php foreach ($tagData['videos'] as $v): ?>
                        <a href="video.php?id=<?= $v['id'] ?>" class="video-card">
                            <img src="<?= htmlspecialchars($v['cover'] ?: '/uploads/default_cover.png') ?>" alt="<?= htmlspecialchars($v['title']) ?>" loading="lazy">
                            <div class="card-body">
                                <?php if (!empty($v['actress'])): ?>
                                    <div class="card-actress"><?= htmlspecialchars($v['actress']) ?></div>
                                <?php endif; ?>
                                <div class="card-title"><?= htmlspecialchars($v['title']) ?></div>
                                <div class="card-meta">👁️ <?= number_format($v['views']) ?> · <?= htmlspecialchars($v['cat_name'] ?? '') ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($tagData['totalPages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($tagData['page'] > 1): ?>
                            <a href="?tab=tag&tag=<?= urlencode($tagData['name']) ?>&page=<?= $tagData['page'] - 1 ?>">‹ 上一页</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $tagData['totalPages']; $i++): ?>
                            <a href="?tab=tag&tag=<?= urlencode($tagData['name']) ?>&page=<?= $i ?>" class="<?= $i === $tagData['page'] ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($tagData['page'] < $tagData['totalPages']): ?>
                            <a href="?tab=tag&tag=<?= urlencode($tagData['name']) ?>&page=<?= $tagData['page'] + 1 ?>">下一页 ›</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="text-gray-400">暂无该主题的视频。</p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/inc/front_footer.php'; ?>