<?php
session_start();
require_once 'config.php';

$page_title = '图集 - AVSVA';
require_once __DIR__ . '/inc/front_header.php';

$selectedCid = isset($_GET['cid']) ? intval($_GET['cid']) : 0;
$selectedTagId = isset($_GET['tag']) ? intval($_GET['tag']) : 0;

// 获取所有图集分类（category_type='gallery'）
$allCategories = $pdo->query("SELECT id, name FROM categories WHERE category_type = 'gallery' ORDER BY sort, id")->fetchAll();

// 获取所有标签分组（按自定义顺序）
$tagGroupsOrder = ['年龄', '职业', '剧情', '吃瓜', '身材', '多人', '姿势', '反应', '服装', '足控', '场景', '特殊', '品牌'];
$allTagsByGroup = [];
foreach ($tagGroupsOrder as $groupName) {
    $stmt = $pdo->prepare("SELECT id, name FROM tags WHERE group_name = ? AND status = 1 ORDER BY sort");
    $stmt->execute([$groupName]);
    $tags = $stmt->fetchAll();
    if (!empty($tags)) {
        $allTagsByGroup[$groupName] = $tags;
    }
}

// 构建查询条件
$whereClauses = [];
$params = [];

if ($selectedCid) {
    $whereClauses[] = "g.cid = ?";
    $params[] = $selectedCid;
}
if ($selectedTagId) {
    $whereClauses[] = "FIND_IN_SET(?, g.tags)";
    $params[] = $selectedTagId;
}
$whereSql = empty($whereClauses) ? '' : 'WHERE ' . implode(' AND ', $whereClauses);

// 获取所有符合条件的图集
$sql = "
    SELECT g.id, g.title, g.cover, g.description, g.views, g.cid, c.name as cat_name
    FROM galleries g
    LEFT JOIN categories c ON g.cid = c.id
    $whereSql
    ORDER BY g.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allGalleries = $stmt->fetchAll();

// 按分类分组（每组最多取6个）
$categoryGalleries = [];
foreach ($allCategories as $cat) {
    $catId = $cat['id'];
    $items = array_filter($allGalleries, function($g) use ($catId) {
        return $g['cid'] == $catId;
    });
    if (!empty($items)) {
        $categoryGalleries[$catId] = [
            'cat_name' => $cat['name'],
            'galleries' => array_slice($items, 0, 6)
        ];
    }
}
?>
<!-- 顶部：分类导航 + 更多按钮 -->
<div class="container mx-auto px-4 mb-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-3">
            <?php foreach ($allCategories as $cat): ?>
            <a href="?cid=<?= $cat['id'] ?>" class="px-4 py-2 rounded-full bg-gray-700 hover:bg-gray-600 text-gray-200 text-base font-medium transition <?= ($selectedCid == $cat['id']) ? 'bg-blue-600 text-white' : '' ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>
        <button id="toggleTagsBtn" class="px-4 py-2 rounded-full bg-gray-700 hover:bg-gray-600 text-gray-200 text-sm transition">更多 ▼</button>
    </div>
    <?php if ($selectedCid || $selectedTagId): ?>
    <div class="text-center mt-3">
        <a href="gallery.php" class="text-sm text-blue-400 hover:underline">清除筛选，显示全部图集</a>
    </div>
    <?php endif; ?>
</div>

<!-- 标签分组区域（默认隐藏） -->
<div id="tagsContainer" class="container mx-auto px-4 mb-4 hidden">
    <?php foreach ($allTagsByGroup as $groupName => $tags): ?>
    <div class="mb-4">
        <div class="text-sm font-bold text-gray-400 mb-2"><?= htmlspecialchars($groupName) ?></div>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($tags as $tag): ?>
            <a href="?tag=<?= $tag['id'] ?>" class="px-3 py-1 rounded-full bg-gray-800 hover:bg-gray-700 text-gray-300 text-sm transition <?= ($selectedTagId == $tag['id']) ? 'bg-blue-600 text-white' : '' ?>">
                <?= htmlspecialchars($tag['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if (empty($categoryGalleries)): ?>
    <div class="text-center text-gray-400 py-10">暂无图集</div>
<?php else: ?>
    <?php foreach ($categoryGalleries as $cid => $data): ?>
        <div class="container mx-auto px-4 py-4" id="cat-<?= $cid ?>">
            <div class="flex justify-between items-center mb-3">
                <h2 class="text-xl font-bold text-blue-400 border-l-4 border-blue-500 pl-3"><?= htmlspecialchars($data['cat_name']) ?></h2>
                <a href="?cid=<?= $cid ?>" class="text-sm text-gray-400 hover:text-blue-400 transition">更多 &gt;&gt;</a>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <?php foreach ($data['galleries'] as $g): ?>
                <a href="gallery_detail.php?id=<?= $g['id'] ?>" class="dark-card overflow-hidden block hover:shadow-lg transition">
                    <div class="aspect-square bg-gray-800">
                        <img src="<?= htmlspecialchars($g['cover'] ?: '/uploads/default_cover.png') ?>" class="w-full h-full object-cover" alt="<?= htmlspecialchars($g['title']) ?>">
                    </div>
                    <div class="p-2">
                        <div class="text-sm font-medium truncate"><?= htmlspecialchars($g['title']) ?></div>
                        <div class="text-xs text-gray-400 mt-1">👁️ <?= number_format($g['views']) ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<script>
    const toggleBtn = document.getElementById('toggleTagsBtn');
    const tagsContainer = document.getElementById('tagsContainer');
    toggleBtn.addEventListener('click', function() {
        const isHidden = tagsContainer.classList.contains('hidden');
        if (isHidden) {
            tagsContainer.classList.remove('hidden');
            toggleBtn.innerHTML = '更多 ▲';
        } else {
            tagsContainer.classList.add('hidden');
            toggleBtn.innerHTML = '更多 ▼';
        }
    });
</script>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>