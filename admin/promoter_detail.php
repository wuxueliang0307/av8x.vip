<?php
$page_title = '推广员详细数据';
require 'header.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo '参数错误'; require 'footer.php'; exit; }

$stmt = $pdo->prepare("SELECT * FROM promoters WHERE id = ?");
$stmt->execute([$id]);
$promoter = $stmt->fetch();
if (!$promoter) { echo '推广员不存在'; require 'footer.php'; exit; }

$code = $promoter['code'];

// 统计数据
$stmt = $pdo->prepare("SELECT COUNT(*) FROM visit_logs WHERE share_code = ? OR promoter_code = ?");
$stmt->execute([$code, $code]);
$visitCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ad_clicks WHERE share_code = ? OR promoter_code = ?");
$stmt->execute([$code, $code]);
$clickCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM video_views WHERE promoter_code = ?");
$stmt->execute([$code]);
$viewCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(ROUND(AVG(stay_seconds)), 0) FROM visit_logs WHERE (share_code = ? OR promoter_code = ?) AND stay_seconds > 0");
$stmt->execute([$code, $code]);
$avgStaySeconds = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(viewed_at - addtime), 0) FROM video_views WHERE promoter_code = ? AND viewed_at > addtime");
$stmt->execute([$code]);
$totalWatchSeconds = $stmt->fetchColumn();

// 今日数据
$stmt = $pdo->prepare("SELECT COUNT(*) FROM visit_logs WHERE (share_code = ? OR promoter_code = ?) AND FROM_UNIXTIME(addtime, '%Y-%m-%d') = CURDATE()");
$stmt->execute([$code, $code]);
$todayVisits = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ad_clicks WHERE (share_code = ? OR promoter_code = ?) AND FROM_UNIXTIME(addtime, '%Y-%m-%d') = CURDATE()");
$stmt->execute([$code, $code]);
$todayClicks = $stmt->fetchColumn();

$baseCommission = floatval($pdo->query("SELECT `value` FROM site_settings WHERE `key`='ad_click_commission'")->fetchColumn() ?: 0.01);
$todayCommission = round($todayClicks * $baseCommission * ($promoter['commission'] / 100), 2);

// 下级推广员
$subPromoters = $pdo->prepare("SELECT * FROM promoters WHERE parent_id = ? ORDER BY id");
$subPromoters->execute([$id]);
$subPromoters = $subPromoters->fetchAll();

function formatDuration($seconds) {
    if ($seconds < 60) return $seconds . '秒';
    if ($seconds < 3600) return round($seconds / 60, 1) . '分钟';
    return round($seconds / 3600, 1) . '小时';
}
?>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">推广员详情：<?= htmlspecialchars($promoter['name']) ?> (<?= htmlspecialchars($code) ?>)</h2>
    
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="p-4 bg-gray-50 rounded-lg">
            <div class="text-sm text-gray-600">总访问量</div>
            <div class="text-2xl font-bold text-blue-600"><?= number_format($visitCount) ?></div>
        </div>
        <div class="p-4 bg-gray-50 rounded-lg">
            <div class="text-sm text-gray-600">广告点击</div>
            <div class="text-2xl font-bold text-blue-600"><?= number_format($clickCount) ?></div>
        </div>
        <div class="p-4 bg-gray-50 rounded-lg">
            <div class="text-sm text-gray-600">视频观看</div>
            <div class="text-2xl font-bold text-blue-600"><?= number_format($viewCount) ?></div>
        </div>
        <div class="p-4 bg-gray-50 rounded-lg">
            <div class="text-sm text-gray-600">累计佣金</div>
            <div class="text-2xl font-bold text-green-600">¥<?= number_format($promoter['total_commission'], 2) ?></div>
        </div>
    </div>

    <table class="data-table mb-6">
        <tr><th>佣金比例</th><td><?= $promoter['commission'] ?>%</td><th>今日访问</th><td>+<?= $todayVisits ?></td></tr>
        <tr><th>今日点击</th><td>+<?= $todayClicks ?></td><th>今日佣金</th><td>¥<?= number_format($todayCommission, 2) ?></td></tr>
        <tr><th>平均停留时长</th><td><?= formatDuration($avgStaySeconds) ?></td><th>总观看时长</th><td><?= formatDuration($totalWatchSeconds) ?></td></tr>
        <tr><th>上级推广员</th><td><?= $promoter['parent_id'] ? htmlspecialchars($pdo->query("SELECT name FROM promoters WHERE id=".intval($promoter['parent_id']))->fetchColumn()) : '无' ?></td><th>状态</th><td><?= $promoter['status'] ? '正常' : '禁用' ?></td></tr>
    </table>

    <h3 class="text-lg font-semibold mb-3">下级推广员 (<?= count($subPromoters) ?>)</h3>
    <?php if ($subPromoters): ?>
    <table class="data-table">
        <thead>
            <tr><th>ID</th><th>名称</th><th>推广码</th><th>佣金比例</th><th>累计佣金</th></tr>
        </thead>
        <tbody>
            <?php foreach ($subPromoters as $sub): ?>
            <tr>
                <td><?= $sub['id'] ?></td>
                <td><?= htmlspecialchars($sub['name']) ?></td>
                <td><?= htmlspecialchars($sub['code']) ?></td>
                <td><?= $sub['commission'] ?>%</td>
                <td>¥<?= number_format($sub['total_commission'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="text-gray-500">暂无下级推广员</div>
    <?php endif; ?>
</div>
<?php require 'footer.php'; ?>