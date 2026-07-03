<?php
$page_title = '详细数据';
require __DIR__ . '/header.php';
$share_code = $promoter['code'];

$page = max(1, intval($_GET['page'] ?? 1));
$perpage = 50;
$offset = ($page - 1) * $perpage;

$tab = $_GET['tab'] ?? 'visits';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$device = $_GET['device'] ?? '';
$country = $_GET['country'] ?? '';

if ($tab == 'views') {
    $where = "WHERE promoter_code = ?";
    $params = [$share_code];
} else {
    $where = "WHERE (share_code = ? OR promoter_code = ?)";
    $params = [$share_code, $share_code];
}

// 按ID精确搜索
if ($search && is_numeric($search)) {
    $where .= " AND id = ?";
    $params[] = intval($search);
} elseif ($search) {
    if ($tab == 'visits') {
        $where .= " AND (ip LIKE ? OR page LIKE ? OR country LIKE ? OR city LIKE ?)";
        array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
    } elseif ($tab == 'clicks') {
        $where .= " AND (ad_title LIKE ? OR ip LIKE ? OR ad_type LIKE ?)";
        array_push($params, "%$search%", "%$search%", "%$search%");
    } elseif ($tab == 'views') {
        $where .= " AND (video_title LIKE ? OR ip LIKE ?)";
        array_push($params, "%$search%", "%$search%");
    }
}
if ($date_from) { $where .= " AND addtime >= ?"; $params[] = strtotime($date_from); }
if ($date_to) { $where .= " AND addtime <= ?"; $params[] = strtotime($date_to . ' 23:59:59'); }
if ($device) { $where .= " AND device_type = ?"; $params[] = $device; }
if ($country) { $where .= " AND country LIKE ?"; $params[] = "%$country%"; }

$table = 'visit_logs';
if ($tab == 'clicks') $table = 'ad_clicks';
elseif ($tab == 'views') $table = 'video_views';

// 导出CSV
if (isset($_GET['export_csv'])) {
    $stmt = $pdo->prepare("SELECT * FROM $table $where ORDER BY id DESC");
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$tab.'_'.date('Ymd').'.csv"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    if ($records) {
        $headers = array_keys($records[0]);
        fputcsv($output, $headers);
        foreach ($records as $row) {
            fputcsv($output, $row);
        }
    }
    fclose($output);
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM $table $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $perpage);

$stmt = $pdo->prepare("SELECT * FROM $table $where ORDER BY id DESC LIMIT $offset, $perpage");
$stmt->execute($params);
$records = $stmt->fetchAll();

$today_start = strtotime('today');
if ($tab == 'views') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE promoter_code = ? AND addtime >= ?");
    $stmt->execute([$share_code, $today_start]);
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE (share_code = ? OR promoter_code = ?) AND addtime >= ?");
    $stmt->execute([$share_code, $share_code, $today_start]);
}
$today_total = $stmt->fetchColumn();

$devices = $pdo->query("SELECT DISTINCT device_type FROM $table WHERE device_type IS NOT NULL AND device_type != '' ORDER BY device_type")->fetchAll(PDO::FETCH_COLUMN);
$countries = $pdo->query("SELECT DISTINCT country FROM $table WHERE country IS NOT NULL AND country != '' ORDER BY country")->fetchAll(PDO::FETCH_COLUMN);

function formatDuration($seconds) {
    $seconds = intval($seconds);
    if ($seconds <= 0) return '-';
    if ($seconds < 60) return $seconds . '秒';
    $mins = floor($seconds / 60);
    $secs = $seconds % 60;
    if ($mins < 60) return $mins . '分' . ($secs > 0 ? $secs . '秒' : '');
    $hours = floor($mins / 60);
    $mins = $mins % 60;
    return $hours . '小时' . $mins . '分';
}

function ft2($ts) { return $ts > 0 ? date('Y-m-d H:i:s', $ts) : '-'; }
function ua2($ua) {
    if (strpos($ua, 'iPhone') !== false) return '📱 iPhone';
    if (strpos($ua, 'Android') !== false) return '📱 Android';
    if (strpos($ua, 'Windows') !== false) return '💻 Windows';
    if (strpos($ua, 'Mac') !== false) return '💻 Mac';
    return mb_substr($ua, 0, 40);
}

$qp = array_filter(['search'=>$search,'date_from'=>$date_from,'date_to'=>$date_to,'device'=>$device,'country'=>$country]);
$qs = http_build_query($qp);
?>

<style>
    .stats-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
    .stats-card { background: #fff; border-radius: 12px; padding: 16px 20px; border: 1px solid #e2e8f0; box-shadow: 0 1px 2px rgba(0,0,0,0.04); display: flex; align-items: center; justify-content: space-between; }
    .stats-card .card-label { font-size: 0.8rem; color: #64748b; }
    .stats-card .card-value { font-size: 1.5rem; font-weight: 700; color: #1e293b; }
    .tabs { display: flex; margin-bottom: -1px; }
    .tab-link { padding: 10px 20px; background: #f8fafc; color: #64748b; text-decoration: none; font-weight: 600; border-radius: 8px 8px 0 0; border: 1px solid #e2e8f0; border-bottom: none; font-size: 0.9rem; }
    .tab-link.active { background: #fff; color: #2563eb; border-bottom: 2px solid #2563eb; }
    .filter-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 0 12px 12px 12px; padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
    .filter-box form { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; }
    .filter-box label { font-size: 0.8rem; color: #64748b; display: block; margin-bottom: 4px; }
    .filter-box input, .filter-box select { background: #fff; border: 1px solid #e2e8f0; padding: 8px 12px; border-radius: 6px; color: #1e293b; font-size: 0.9rem; }
    .filter-box input:focus, .filter-box select:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.1); }
    .filter-box button, .filter-box .btn { background: #2563eb; color: #fff; padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; font-size: 0.9rem; }
    .filter-box .btn-reset { background: #e2e8f0; color: #334155; }
    .table-box { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: auto; max-height: 60vh; box-shadow: 0 1px 4px rgba(0,0,0,0.06); }
    .table-box table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    .table-box th { background: #f8fafc; color: #64748b; padding: 10px 12px; text-align: left; position: sticky; top: 0; z-index: 1; white-space: nowrap; font-weight: 600; border-bottom: 1px solid #e2e8f0; }
    .table-box td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #334155; }
    .table-box tr:hover td { background: #f8fafc; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; background: #e2e8f0; color: #334155; }
    .page-link { display: inline-block; padding: 6px 12px; background: #f1f5f9; border-radius: 6px; color: #334155; text-decoration: none; margin: 0 2px; font-size: 0.9rem; border: 1px solid transparent; }
    .page-link:hover, .page-link.active { background: #2563eb; color: #fff; border-color: #2563eb; }
    .page-link.disabled { color: #cbd5e1; pointer-events: none; }
    @media (max-width: 768px) { .stats-cards { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="stats-cards">
    <div class="stats-card">
        <span class="card-label">📋 总记录</span>
        <span class="card-value" style="color:#2563eb;"><?= number_format($total) ?></span>
    </div>
    <div class="stats-card">
        <span class="card-label">📅 今日新增</span>
        <span class="card-value" style="color:#16a34a;"><?= number_format($today_total) ?></span>
    </div>
    <div class="stats-card">
        <span class="card-label">📄 当前页/总页</span>
        <span class="card-value" style="color:#d97706;"><?= $page ?>/<?= max(1,$total_pages) ?></span>
    </div>
    <div class="stats-card">
        <span class="card-label">📊 每页条数</span>
        <span class="card-value" style="color:#7c3aed;"><?= $perpage ?></span>
    </div>
</div>

<div class="tabs">
    <a href="?tab=visits&<?= $qs ?>" class="tab-link <?= $tab=='visits'?'active':'' ?>">👥 访问记录</a>
    <a href="?tab=clicks&<?= $qs ?>" class="tab-link <?= $tab=='clicks'?'active':'' ?>">👆 广告点击</a>
    <a href="?tab=views&<?= $qs ?>" class="tab-link <?= $tab=='views'?'active':'' ?>">▶️ 视频观看</a>
</div>

<div class="filter-box">
    <form method="get">
        <input type="hidden" name="tab" value="<?= $tab ?>">
        <div><label>🔍 搜索(ID/IP)</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="数字ID或关键词"></div>
        <div><label>📅 开始</label><input type="date" name="date_from" value="<?= $date_from ?>"></div>
        <div><label>📅 结束</label><input type="date" name="date_to" value="<?= $date_to ?>"></div>
        <div><label>📱 设备</label><select name="device"><option value="">全部</option>
            <?php foreach ($devices as $d): ?><option value="<?= htmlspecialchars($d) ?>" <?= $device==$d?'selected':'' ?>><?= htmlspecialchars($d) ?></option><?php endforeach; ?>
        </select></div>
        <div><label>🌍 国家</label><select name="country"><option value="">全部</option>
            <?php foreach ($countries as $c): ?><option value="<?= htmlspecialchars($c) ?>" <?= $country==$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
        </select></div>
        <div><button type="submit">🔍 筛选</button>
            <a href="?tab=<?= $tab ?>" class="btn btn-reset">🔄 重置</a>
            <a href="?tab=<?= $tab ?>&<?= $qs ?>&export_csv=1" class="btn" style="background:#16a34a;">📥 导出CSV</a></div>
    </form>
</div>

<div class="table-box">
    <?php if ($tab == 'visits'): ?>
    <table><thead><tr>
        <th>ID</th><th>时间</th><th>IP</th><th>地区</th><th>设备</th><th>访问页面</th><th>入口页</th><th>停留</th><th>Referer</th><th>UA</th>
    </tr></thead><tbody>
        <?php foreach ($records as $r): ?>
        <tr>
            <td class="text-gray-500"><?= $r['id'] ?></td>
            <td class="whitespace-nowrap"><?= ft2($r['addtime']) ?></td>
            <td class="font-mono text-blue-400"><?= htmlspecialchars($r['ip']) ?></td>
            <td><?= htmlspecialchars(implode(' ', array_filter([$r['country'],$r['region'],$r['city']]))) ?></td>
            <td><span class="badge"><?= htmlspecialchars($r['device_type'] ?? '-') ?></span></td>
            <td class="max-w-[140px] truncate" title="<?= htmlspecialchars($r['page']) ?>"><?= htmlspecialchars($r['page'] ?? '-') ?></td>
            <td class="max-w-[120px] truncate" title="<?= htmlspecialchars($r['entry_page']) ?>"><?= htmlspecialchars($r['entry_page'] ?? '-') ?></td>
            <td class="text-center"><?= formatDuration($r['stay_seconds']) ?></td>
            <td class="max-w-[140px] truncate text-gray-500" title="<?= htmlspecialchars($r['referer']) ?>"><?= htmlspecialchars(substr($r['referer'] ?? '', 0, 35)) ?></td>
            <td class="max-w-[150px] truncate text-gray-500" title="<?= htmlspecialchars($r['user_agent']) ?>"><?= ua2($r['user_agent'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody></table>

    <?php elseif ($tab == 'clicks'): ?>
    <table><thead><tr>
        <th>ID</th><th>时间</th><th>广告ID</th><th>广告名称</th><th>类型</th><th>位置</th><th>IP</th><th>地区</th><th>设备</th>
    </tr></thead><tbody>
        <?php foreach ($records as $r): ?>
        <tr>
            <td class="text-gray-500"><?= $r['id'] ?></td>
            <td class="whitespace-nowrap"><?= ft2($r['addtime']) ?></td>
            <td><?= $r['ad_id'] ?></td>
            <td class="max-w-[140px] truncate"><?= htmlspecialchars($r['ad_title'] ?? '-') ?></td>
            <td><span class="badge" style="background:#dbeafe;color:#1d4ed8"><?= htmlspecialchars($r['ad_type'] ?? '-') ?></span></td>
            <td><?= htmlspecialchars($r['position'] ?? '-') ?></td>
            <td class="font-mono" style="color:#3b82f6"><?= htmlspecialchars($r['ip']) ?></td>
            <td><?= htmlspecialchars(implode(' ', array_filter([$r['country'],$r['city']]))) ?></td>
            <td><span class="badge"><?= htmlspecialchars($r['device_type'] ?? '-') ?></span></td>
        </tr>
        <?php endforeach; ?>
    </tbody></table>

    <?php else: ?>
    <table><thead><tr>
        <th>ID</th><th>时间</th><th>视频ID</th><th>视频名称</th><th>IP</th><th>地区</th><th>设备</th><th>观看时长</th>
    </tr></thead><tbody>
        <?php foreach ($records as $r): 
            $watchDuration = ($r['viewed_at'] > 0 && $r['addtime'] > 0) ? ($r['viewed_at'] - $r['addtime']) : 0;
        ?>
        <tr>
            <td class="text-gray-500"><?= $r['id'] ?></td>
            <td class="whitespace-nowrap"><?= ft2($r['addtime']) ?></td>
            <td><?= $r['video_id'] ?></td>
            <td class="max-w-[180px] truncate"><?= htmlspecialchars($r['video_title'] ?? '-') ?></td>
            <td class="font-mono" style="color:#3b82f6"><?= htmlspecialchars($r['ip']) ?></td>
            <td><?= htmlspecialchars(implode(' ', array_filter([$r['country'],$r['city']]))) ?></td>
            <td><span class="badge"><?= htmlspecialchars($r['device_type'] ?? '-') ?></span></td>
            <td><?= formatDuration($watchDuration) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
    <?php if (empty($records)): ?>
    <div class="text-center py-10" style="color:#94a3b8">暂无数据</div>
    <?php endif; ?>
</div>

<?php if ($total_pages > 1): ?>
<div class="flex flex-wrap gap-1 mt-4 justify-center">
    <?php $pq = $_GET; unset($pq['page']); $base = '?' . http_build_query($pq); ?>
    <a href="<?= $base ?>&page=1" class="page-link <?= $page==1?'disabled':'' ?>">首页</a>
    <a href="<?= $base ?>&page=<?= $page-1 ?>" class="page-link <?= $page<=1?'disabled':'' ?>">‹</a>
    <?php
    $start = max(1, $page - 3);
    $end = min($total_pages, $page + 3);
    if ($start > 1) echo '<span class="page-link disabled">...</span>';
    for ($i = $start; $i <= $end; $i++):
    ?>
    <a href="<?= $base ?>&page=<?= $i ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor;
    if ($end < $total_pages) echo '<span class="page-link disabled">...</span>';
    ?>
    <a href="<?= $base ?>&page=<?= $page+1 ?>" class="page-link <?= $page>=$total_pages?'disabled':'' ?>">›</a>
    <a href="<?= $base ?>&page=<?= $total_pages ?>" class="page-link <?= $page==$total_pages?'disabled':'' ?>">末页</a>
</div>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>