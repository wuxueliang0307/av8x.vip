<?php
session_start();
require_once __DIR__ . '/config.php';
$page_title = '小说列表 - AVSVA';
require_once __DIR__ . '/inc/front_header.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$total = $pdo->query("SELECT COUNT(*) FROM novel_books")->fetchColumn();
$totalPages = ceil($total / $perPage);

// 查询时包含 cover 字段
$stmt = $pdo->prepare("SELECT id, title, author, cover, summary, views FROM novel_books ORDER BY id DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$novels = $stmt->fetchAll();

// 复用 home.php 的动漫封面函数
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
    .novel-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        padding: 20px 0;
    }
    .novel-card {
        background: #1a1a24;
        border: 1px solid #2a2a35;
        border-radius: 0.5rem;
        overflow: hidden;
        text-decoration: none;
        transition: 0.2s;
    }
    .novel-card:hover {
        border-color: #3b82f6;
        transform: scale(1.02);
    }
    .novel-card img {
        width: 100%;
        aspect-ratio: 16/10;
        object-fit: cover;
    }
    .novel-card .card-info {
        padding: 0.5rem 0.6rem;
    }
    .novel-card .card-title {
        font-size: 0.85rem;
        font-weight: 700;
        color: #ffffff;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.3;
    }
    .novel-card .card-meta {
        color: #64748b;
        font-size: 0.7rem;
        margin-top: 4px;
    }
    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #e5e7eb;
        margin-bottom: 10px;
        border-bottom: 2px solid #2a2a35;
        padding-bottom: 10px;
    }
    .pagination {
        text-align: center;
        margin: 20px 0;
    }
    .pagination a {
        display: inline-block;
        padding: 6px 12px;
        background: #1a1a24;
        color: #e5e7eb;
        text-decoration: none;
        border-radius: 4px;
        margin: 0 2px;
    }
    .pagination a.active {
        background: #3b82f6;
    }
    @media (max-width: 1024px) {
        .novel-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 768px) {
        .novel-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 480px) {
        .novel-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="container mx-auto px-4 py-4">
    <div class="page-title">📖 全部小说 (共 <?= $total ?> 本)</div>
    <div class="novel-grid">
        <?php foreach ($novels as $n): ?>
        <a href="novel_detail.php?id=<?= $n['id'] ?>" class="novel-card">
            <img src="<?= htmlspecialchars(getNovelCover($n['cover'], $n['title'])) ?>" alt="<?= htmlspecialchars($n['title']) ?>">
            <div class="card-info">
                <div class="card-title"><?= htmlspecialchars($n['title']) ?></div>
                <div class="card-meta">✍️ <?= htmlspecialchars($n['author'] ?: '佚名') ?> · 👁️ <?= number_format($n['views']) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
        <?php if (empty($novels)): ?>
        <div style="grid-column:1/-1;text-align:center;color:#666;padding:40px;">暂无小说</div>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>
