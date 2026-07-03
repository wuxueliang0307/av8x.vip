<?php
$page_title = '详细数据';
require __DIR__ . '/header.php';

// 分页
$page = max(1, intval($_GET['page'] ?? 1));
$perpage = 50;
$offset = ($page - 1) * $perpage;

// 选项卡
$tab = $_GET['tab'] ?? 'visits';

// 筛选
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$device = $_GET['device'] ?? '';
$country = $_GET['country'] ?? '';

$where = [];
$params = [];

if ($search) {
    if ($tab == 'visits') {
        $where[] = "(ip LIKE ? OR page LIKE ? OR country LIKE ? OR city LIKE ?)";
        $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
    } elseif ($tab == 'clicks') {
        $where[] = "(ad_title LIKE ? OR ip LIKE ? OR ad_type LIKE ?)";
        $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
    } elseif ($tab == 'views') {
        $where[] = "(video_title LIKE ? OR ip LIKE ?)";
        $params = array_merge($params, ["%$search%", "%$search%"]);
    }
}
if ($date_from) { $where[] = "addtime >= ?"; $params[] = strtotime($date_from); }
if ($date_to) { $where[] = "addtime <= ?"; $params[] = strtotime($date_to . ' 23:59:59'); }
if ($device) { $where[] = "device_type = ?"; $params[] = $device; }
if ($country) { $where[] = "country LIKE ?"; $params[] = "%$country%"; }

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

if ($tab == 'clicks') $table = 'ad_clicks';
elseif ($tab == 'views') $table = 'video_views';
else { $tab = 'visits'; $table = 'visit_logs'; }

$stmt = $pdo->prepare("SELECT COUNT(*) FROM $table $where_sql");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $perpage);

$stmt = $pdo->prepare("SELECT * FROM $table $where_sql ORDER BY id DESC LIMIT $offset, $perpage");
$stmt->execute($params);
$records = $stmt->fetchAll();

$today_start = strtotime('today');
$today_total = $pdo->query("SELECT COUNT(*) FROM $table WHERE addtime >= $today_start")->fetchColumn();

$devices = $pdo->query("SELECT DISTINCT device_type FROM $table WHERE device_type IS NOT NULL AND device_type != '' ORDER BY device_type")->fetchAll(PDO::FETCH_COLUMN);
$countries = $pdo->query("SELECT DISTINCT country FROM $table WHERE country IS NOT NULL AND country != '' ORDER BY country")->fetchAll(PDO::FETCH_COLUMN);

function ft($ts) { return $ts > 0 ? date('Y-m-d H:i:s', $ts) : '-'; }
function ua($ua) {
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
    .tab-link { padding: 8px 16px; border-radius: 8px 8px 0 0; text-decoration: none; font-weight: 600; font-size: 15px; display: inline-block; }
    .tab-link.active { background: #fff; color: #2563eb; border: 1px solid #e2e8f0; border-bottom: 2px solid #2563eb; }
    .tab-link:not(.active) { background: #f1f5f9; color: #64748b; border: 1px solid transparent; }
    .tab-link:not(.active):hover { background: #e2e8f0; }
    .filter-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 0 12px 12px 12px; padding: 16px; margin-bottom: 16px; }
    .table-box { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: auto; max-height: 55vh; }
    .table-box table { width: 100%; border-collapse: collapse; font-size: 15px; }
    .table-box th { background: #f8fafc; color: #64748b; padding: 10px 8px; text-align: left; position: sticky; top: 0; z-index: 1; white-space: nowrap; font-weight: 600; }
    .table-box td { padding: 8px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .table-box tr:hover td { background: #f8fafc; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 14px; background: #e2e8f0; color: #334155; }
    .page-link { display: inline-block; padding: 6px 12px; background: #f1f5f9; border-radius: 6px; color: #334155; text-decoration: none; margin: 0 2px; font-size: 16px; }
    .page-link:hover, .page-link.active { background: #2563eb; color: #fff; }
    .page-link.disabled { color: #cbd5e1; pointer-events: none; }
    input, select { background: #fff; border: 1px solid #e2e8f0; padding: 7px 10px; border-radius: 6px; font-size: 16px; }
    input:focus, select:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,0.1); }
</style>

<!-- 概览卡片 -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
    <div class="bg-white rounded-xl shadow p-4 border">
        <div class="text-xs text-gray-500">📋 总记录</div>
        <div class="text-xl font-bold text-blue-600"><?= number_format($total) ?></div>
    </div>
    <div class="bg-white rounded-xl shadow p-4 border">
        <div class="text-xs text-gray-500">📅 今日新增</div>
        <div class="text-xl font-bold text-green-600"><?= number_format($today_total) ?></div>
    </div>
    <div class="bg-white rounded-xl shadow p-4 border">
        <div class="text-xs text-gray-500">📄 当前页/总页</div>
        <div class="text-xl font-bold text-yellow-600"><?= $page ?>/<?= max(1,$total_pages) ?></div>
    </div>
    <div class="bg-white rounded-xl shadow p-4 border">
        <div class="text-xs text-gray-500">📊 每页条数</div>
        <div class="text-xl font-bold text-purple-600"><?= $perpage ?></div>
    </div>
</div>

<!-- 选项卡 -->
<div style="margin-bottom:-1px;">
    <a href="?tab=visits&<?= $qs ?>" class="tab-link <?= $tab=='visits'?'active':'' ?>">👥 访问记录</a>
    <a href="?tab=clicks&<?= $qs ?>" class="tab-link <?= $tab=='clicks'?'active':'' ?>">👆 广告点击</a>
    <a href="?tab=views&<?= $qs ?>" class="tab-link <?= $tab=='views'?'active':'' ?>">▶️ 视频观看</a>
</div>

<!-- 筛选 -->
<div class="filter-box">
    <form method="get" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="tab" value="<?= $tab ?>">
        <div><label class="text-xs text-gray-500 block mb-1">🔍 搜索</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="IP/页面/关键词..."></div>
        <div><label class="text-xs text-gray-500 block mb-1">📅 开始</label><input type="date" name="date_from" value="<?= $date_from ?>"></div>
        <div><label class="text-xs text-gray-500 block mb-1">📅 结束</label><input type="date" name="date_to" value="<?= $date_to ?>"></div>
        <div><label class="text-xs text-gray-500 block mb-1">📱 设备</label>
            <select name="device"><option value="">全部</option>
                <?php foreach ($devices as $d): ?><option value="<?= htmlspecialchars($d) ?>" <?= $device==$d?'selected':'' ?>><?= htmlspecialchars($d) ?></option><?php endforeach; ?>
            </select></div>
        <div><label class="text-xs text-gray-500 block mb-1">🌍 国家</label>
            <select name="country"><option value="">全部</option>
                <?php foreach ($countries as $c): ?><option value="<?= htmlspecialchars($c) ?>" <?= $country==$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
            </select></div>
        <div><button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">🔍 筛选</button>
            <a href="?tab=<?= $tab ?>" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm hover:bg-gray-300 ml-2 inline-block">🔄 重置</a></div>
    </form>
</div>

<!-- 数据表格 -->
<div class="table-box">
    <?php if ($tab == 'visits'): ?>
    <table><thead><tr>
        <th>ID</th><th>时间</th><th>IP</th><th>地区</th><th>设备</th><th>访问页面</th><th>入口页</th><th>停留</th><th>Referer</th><th>推广码</th><th>UA</th>
    </tr></thead><tbody>
        <?php foreach ($records as $r): ?>
        <tr>
            <td class="text-gray-400"><?= $r['id'] ?></td>
            <td class="whitespace-nowrap"><?= ft($r['addtime']) ?></td>
            <td class="font-mono text-blue-600"><?= htmlspecialchars($r['ip']) ?></td>
            <td><?= htmlspecialchars(implode(' ', array_filter([$r['country'],$r['region'],$r['city']]))) ?></td>
            <td><span class="badge"><?= htmlspecialchars($r['device_type'] ?? '-') ?></span></td>
            <td class="max-w-[140px] truncate" title="<?= htmlspecialchars($r['page']) ?>"><?= htmlspecialchars($r['page'] ?? '-') ?></td>
            <td class="max-w-[120px] truncate" title="<?= htmlspecialchars($r['entry_page']) ?>"><?= htmlspecialchars($r['entry_page'] ?? '-') ?></td>
            <td class="text-center"><?= $r['stay_seconds'] ?></td>
            <td class="max-w-[140px] truncate text-gray-400" title="<?= htmlspecialchars($r['referer']) ?>"><?= htmlspecialchars(substr($r['referer'] ?? '', 0, 35)) ?></td>
            <td><?= htmlspecialchars($r['share_code'] ?? '-') ?></td>
            <td class="max-w-[150px] truncate text-gray-400" title="<?= htmlspecialchars($r['user_agent']) ?>"><?= ua($r['user_agent'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody></table>

    <?php elseif ($tab == 'clicks'): ?>
    <table><thead><tr>
        <th>ID</th><th>时间</th><th>广告ID</th><th>广告名称</th><th>类型</th><th>位置</th><th>IP</th><th>地区</th><th>设备</th><th>推广码</th>
    </tr></thead><tbody>
        <?php foreach ($records as $r): ?>
        <tr>
            <td class="text-gray-400"><?= $r['id'] ?></td>
            <td class="whitespace-nowrap"><?= ft($r['addtime']) ?></td>
            <td><?= $r['ad_id'] ?></td>
            <td class="max-w-[140px] truncate"><?= htmlspecialchars($r['ad_title'] ?? '-') ?></td>
            <td><span class="badge" style="background:#dbeafe;color:#1d4ed8"><?= htmlspecialchars($r['ad_type'] ?? '-') ?></span></td>
            <td><?= htmlspecialchars($r['position'] ?? '-') ?></td>
            <td class="font-mono text-blue-600"><?= htmlspecialchars($r['ip']) ?></td>
            <td><?= htmlspecialchars(implode(' ', array_filter([$r['country'],$r['city']]))) ?></td>
            <td><span class="badge"><?= htmlspecialchars($r['device_type'] ?? '-') ?></span></td>
            <td><?= htmlspecialchars($r['share_code'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody></table>

    <?php else: ?>
    <table><thead><tr>
        <th>ID</th><th>时间</th><th>视频ID</th><th>视频名称</th><th>IP</th><th>地区</th><th>设备</th>
    </tr></thead><tbody>
        <?php foreach ($records as $r): ?>
        <tr>
            <td class="text-gray-400"><?= $r['id'] ?></td>
            <td class="whitespace-nowrap"><?= ft($r['addtime']) ?></td>
            <td><?= $r['video_id'] ?></td>
            <td class="max-w-[180px] truncate"><?= htmlspecialchars($r['video_title'] ?? '-') ?></td>
            <td class="font-mono text-blue-600"><?= htmlspecialchars($r['ip']) ?></td>
            <td><?= htmlspecialchars(implode(' ', array_filter([$r['country'],$r['city']]))) ?></td>
            <td><span class="badge"><?= htmlspecialchars($r['device_type'] ?? '-') ?></span></td>
        </tr>
        <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>

    <?php if (empty($records)): ?>
    <div class="text-center text-gray-400 py-10">暂无数据</div>
    <?php endif; ?>
</div>

<!-- 分页 -->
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
