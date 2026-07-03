<?php
$page_title = '下级推广员';
require __DIR__ . '/header.php';

$promoter_id = $promoter['id'];
$promoter_code = $promoter['code'];

// 获取直接下级
$subPromoters = $pdo->query("SELECT * FROM promoters WHERE parent_id = $promoter_id AND status=1 ORDER BY id ASC")->fetchAll();

// 日期筛选
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$date_condition = '';
$date_params = [];
if ($date_from) {
    $date_condition .= " AND addtime >= ?";
    $date_params[] = strtotime($date_from);
}
if ($date_to) {
    $date_condition .= " AND addtime <= ?";
    $date_params[] = strtotime($date_to . ' 23:59:59');
}

// 计算每个下级的统计数据
foreach ($subPromoters as &$sub) {
    $code = $sub['code'];
    // 访问量
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM visit_logs WHERE (share_code = ? OR promoter_code = ?) $date_condition");
    $stmt->execute(array_merge([$code, $code], $date_params));
    $sub['visits'] = $stmt->fetchColumn();
    // 广告点击
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ad_clicks WHERE (share_code = ? OR promoter_code = ?) $date_condition");
    $stmt->execute(array_merge([$code, $code], $date_params));
    $sub['clicks'] = $stmt->fetchColumn();
    // 视频观看
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM video_views WHERE promoter_code = ? $date_condition");
    $stmt->execute(array_merge([$code], $date_params));
    $sub['views'] = $stmt->fetchColumn();
}

// 导出CSV
if (isset($_GET['export_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sub_promoters_'.date('Ymd').'.csv"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM
    fputcsv($output, ['ID', '名称', '推广码', '访问量', '广告点击', '视频观看']);
    foreach ($subPromoters as $s) {
        fputcsv($output, [$s['id'], $s['name'], $s['code'], $s['visits'], $s['clicks'], $s['views']]);
    }
    fclose($output);
    exit;
}
?>

<style>
    .data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.06); margin-bottom: 20px; }
    .data-table th, .data-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; text-align: left; }
    .data-table th { background: #f8fafc; color: #64748b; font-weight: 600; }
    .filter-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 16px; }
    .btn { background: #2563eb; color: #fff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.9rem; border: none; cursor: pointer; }
    .btn-green { background: #16a34a; }
    .btn:hover { opacity: 0.9; }
</style>

<div class="filter-box">
    <form method="get" class="flex flex-wrap gap-3 items-end">
        <div><label class="block text-sm text-gray-500 mb-1">开始日期</label><input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" class="form-control"></div>
        <div><label class="block text-sm text-gray-500 mb-1">结束日期</label><input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" class="form-control"></div>
        <button type="submit" class="btn">🔍 筛选</button>
        <a href="sub_promoters.php?export_csv=1<?= $date_from ? "&date_from=$date_from" : '' ?><?= $date_to ? "&date_to=$date_to" : '' ?>" class="btn btn-green">📥 导出CSV</a>
    </form>
</div>

<?php if (empty($subPromoters)): ?>
    <div class="bg-white rounded-xl shadow p-6 text-center text-gray-500">暂无下级推广员</div>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>名称</th>
                <th>推广码</th>
                <th>访问量</th>
                <th>广告点击</th>
                <th>视频观看</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subPromoters as $s): ?>
            <tr>
                <td><?= $s['id'] ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= htmlspecialchars($s['code']) ?></td>
                <td><?= number_format($s['visits']) ?></td>
                <td><?= number_format($s['clicks']) ?></td>
                <td><?= number_format($s['views']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>