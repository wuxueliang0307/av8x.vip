<?php
session_start();
require __DIR__ . '/config.php';
logVisit();

$keyword = trim($_GET['keyword'] ?? '');
$type    = $_GET['type'] ?? 'video';  // video, image, novel
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 12;
$offset  = ($page - 1) * $perPage;
$results = [];
$total   = 0;
$table   = '';
$idField = 'id';
$titleField = 'title';
$coverField = 'cover';
$linkPrefix = '';

if ($keyword !== '') {
    try {
        // 根据类型选择查询的表
        switch ($type) {
            case 'video':
                $table = 'videos';
                $linkPrefix = 'video.php?id=';
                break;
            case 'image':
                $table = 'images';
                $linkPrefix = 'image.php?id=';
                break;
            case 'novel':
                $table = 'novel_books';
                $linkPrefix = 'novel.php?id=';
                break;
            default:
                $table = 'videos';
                $linkPrefix = 'video.php?id=';
        }
        
        // 总记录数
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE title LIKE ? OR tags LIKE ?");
        $stmt->execute(['%'.$keyword.'%', '%'.$keyword.'%']);
        $total = (int)$stmt->fetchColumn();
        
        // 分页查询
        $stmt = $pdo->prepare("SELECT id, title, cover, actress FROM $table WHERE title LIKE ? OR tags LIKE ? ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute(['%'.$keyword.'%', '%'.$keyword.'%']);
        $results = $stmt->fetchAll();
    } catch (Exception $e) {
        $results = [];
        $total = 0;
    }
}

require_once __DIR__ . '/inc/front_header.php';
?>
<div class="container mx-auto px-4 py-6">
    <!-- 搜索表单 -->
    <div class="dark-card p-4 mb-6">
        <form method="get" class="flex flex-col md:flex-row gap-3">
            <div class="flex-1">
                <input type="text" name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="输入关键词搜索视频、图集或小说..." class="w-full px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg text-white focus:outline-none focus:border-blue-500">
            </div>
            <div class="flex gap-2">
                <select name="type" class="bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white">
                    <option value="video" <?= $type == 'video' ? 'selected' : '' ?>>视频</option>
                    <option value="image" <?= $type == 'image' ? 'selected' : '' ?>>图库</option>
                    <option value="novel" <?= $type == 'novel' ? 'selected' : '' ?>>小说</option>
                </select>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg transition">搜索</button>
            </div>
        </form>
    </div>

    <?php if ($keyword !== ''): ?>
        <div class="text-gray-300 mb-4">找到 <span class="text-blue-400 font-bold"><?= $total ?></span> 个结果</div>
        
        <?php if (empty($results)): ?>
            <div class="text-center text-gray-400 py-10">😥 没有找到相关结果，请尝试其他关键词</div>
        <?php else: ?>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
                <?php foreach ($results as $item): ?>
                    <a href="<?= $linkPrefix . $item['id'] ?>" class="dark-card overflow-hidden block hover:shadow-lg transition">
                        <div class="aspect-video bg-gray-800">
                            <img src="<?= htmlspecialchars($item['cover'] ?: '/assets/images/placeholder.jpg') ?>" class="w-full h-full object-cover" alt="<?= htmlspecialchars($item['title']) ?>">
                        </div>
                        <div class="p-3">
                            <div class="text-sm font-medium truncate"><?= htmlspecialchars($item['title']) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total > $perPage): ?>
                <div class="pagination mt-8">
                    <?php
                    $totalPages = ceil($total / $perPage);
                    for ($i = 1; $i <= $totalPages; $i++):
                    ?>
                        <a href="?keyword=<?= urlencode($keyword) ?>&type=<?= $type ?>&page=<?= $i ?>" class="px-3 py-1 rounded <?= $i == $page ? 'bg-blue-600 text-white' : 'bg-gray-700 hover:bg-gray-600' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    <?php else: ?>
        <div class="text-center text-gray-400 py-20">🔍 输入关键词，搜索视频、图集或小说内容</div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>