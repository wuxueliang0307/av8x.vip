<?php
$page_title = '广告审核';
require 'header.php';

// 审核操作
if (isset($_GET['approve'])) {
    $pdo->prepare("UPDATE ads SET review_status = 'approved' WHERE id = ?")->execute([intval($_GET['approve'])]);
    echo '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">广告已通过审核</div>';
}
if (isset($_GET['reject'])) {
    $pdo->prepare("UPDATE ads SET review_status = 'rejected', review_reason = '管理员拒绝' WHERE id = ?")->execute([intval($_GET['reject'])]);
    echo '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">广告已拒绝</div>';
}

// 获取待审核广告
$pendingAds = $pdo->query("SELECT a.*, ad.username as advertiser_name FROM ads a LEFT JOIN advertisers ad ON a.advertiser_id = ad.id WHERE a.review_status = 'pending' ORDER BY a.id DESC")->fetchAll();

// 获取已审核广告
$reviewedAds = $pdo->query("SELECT a.*, ad.username as advertiser_name FROM ads a LEFT JOIN advertisers ad ON a.advertiser_id = ad.id WHERE a.review_status != 'pending' ORDER BY a.id DESC LIMIT 20")->fetchAll();
?>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">📋 广告审核</h2>

    <!-- 待审核 -->
    <div class="mb-8">
        <h3 class="text-lg font-semibold mb-3 text-orange-600">⏳ 待审核 (<?= count($pendingAds) ?>)</h3>
        <?php if (empty($pendingAds)): ?>
            <div class="text-gray-400 text-center py-8">暂无待审核广告</div>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>ID</th><th>广告主</th><th>标题</th><th>类型</th><th>预算</th><th>定向</th><th>提交时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($pendingAds as $ad): ?>
            <tr>
                <td><?= $ad['id'] ?></td>
                <td><?= htmlspecialchars($ad['advertiser_name'] ?? '-') ?></td>
                <td><?= htmlspecialchars($ad['title']) ?></td>
                <td><span class="badge"><?= htmlspecialchars($ad['type']) ?></span></td>
                <td>¥<?= number_format($ad['budget'], 2) ?></td>
                <td class="text-xs">
                    <?php if ($ad['cid']): ?>视频:<?= $ad['cid'] ?><?php endif; ?>
                    <?php if ($ad['gallery_cid']): ?> 图集:<?= $ad['gallery_cid'] ?><?php endif; ?>
                    <?php if ($ad['novel_cid']): ?> 小说:<?= $ad['novel_cid'] ?><?php endif; ?>
                    <?php if ($ad['themes']): ?> 主题:<?= htmlspecialchars($ad['themes']) ?><?php endif; ?>
                </td>
                <td><?= date('Y-m-d H:i', $ad['addtime']) ?></td>
                <td>
                    <a href="?approve=<?= $ad['id'] ?>" class="btn-primary btn-sm" onclick="return confirm('确认通过？')">✅ 通过</a>
                    <a href="?reject=<?= $ad['id'] ?>" class="bg-red-500 text-white px-3 py-1 rounded text-sm" onclick="return confirm('确认拒绝？')">❌ 拒绝</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- 已审核 -->
    <div>
        <h3 class="text-lg font-semibold mb-3 text-gray-600">📝 审核记录</h3>
        <?php if (empty($reviewedAds)): ?>
            <div class="text-gray-400 text-center py-8">暂无审核记录</div>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>ID</th><th>标题</th><th>类型</th><th>状态</th><th>提交时间</th></tr></thead>
            <tbody>
            <?php foreach ($reviewedAds as $ad): ?>
            <tr>
                <td><?= $ad['id'] ?></td>
                <td><?= htmlspecialchars($ad['title']) ?></td>
                <td><span class="badge"><?= htmlspecialchars($ad['type']) ?></span></td>
                <td><span class="badge badge-<?= $ad['review_status'] === 'approved' ? 'active' : 'rejected' ?>"><?= $ad['review_status'] === 'approved' ? '✅ 已通过' : '❌ 已拒绝' ?></span></td>
                <td><?= date('Y-m-d H:i', $ad['addtime']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<style>
.badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 12px; background: #e2e8f0; }
.badge-active { background: #d4edda; color: #155724; }
.badge-rejected { background: #f8d7da; color: #721c24; }
.btn-sm { padding: 4px 10px; font-size: 12px; }
</style>

<?php require 'footer.php'; ?>
