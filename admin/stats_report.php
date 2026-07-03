<?php
session_start();
require_once __DIR__ . '/../config.php';

// 简单权限检查
if (empty($_SESSION['admin_user'])) {
    header('Location: login.php');
    exit;
}

$page_title = '数据统计报表';

// 时间范围筛选
$range = $_GET['range'] ?? 'today';
switch ($range) {
    case 'today':
        $time_start = strtotime('today');
        break;
    case 'yesterday':
        $time_start = strtotime('yesterday');
        $time_end = strtotime('today');
        break;
    case '7days':
        $time_start = strtotime('-7 days');
        break;
    case '30days':
        $time_start = strtotime('-30 days');
        break;
    case 'all':
    default:
        $time_start = 0;
        break;
}
$time_condition = $time_start > 0 ? "AND addtime >= $time_start" : "";

// ========== 概览数据 ==========
// 今日访问
$today_start = strtotime('today');
$today_visits = $pdo->query("SELECT COUNT(*) FROM visit_logs WHERE addtime >= $today_start")->fetchColumn();
$today_clicks = $pdo->query("SELECT COUNT(*) FROM ad_clicks WHERE addtime >= $today_start")->fetchColumn();
$today_views = $pdo->query("SELECT COUNT(*) FROM video_views WHERE addtime >= $today_start")->fetchColumn();

// 总数据
$total_visits = $pdo->query("SELECT COUNT(*) FROM visit_logs")->fetchColumn();
$total_clicks = $pdo->query("SELECT COUNT(*) FROM ad_clicks")->fetchColumn();
$total_views = $pdo->query("SELECT COUNT(*) FROM video_views")->fetchColumn();

// ========== 每日趋势（最近30天） ==========
$daily_stats = $pdo->query("
    SELECT 
        FROM_UNIXTIME(addtime, '%Y-%m-%d') as date,
        COUNT(*) as count
    FROM visit_logs 
    WHERE addtime >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 30 DAY))
    GROUP BY date 
    ORDER BY date ASC
")->fetchAll();

// ========== 广告点击排行 ==========
$ad_ranking = $pdo->query("
    SELECT ad_id, ad_title, ad_type, COUNT(*) as click_count
    FROM ad_clicks 
    WHERE ad_id IS NOT NULL $time_condition
    GROUP BY ad_id, ad_title, ad_type
    ORDER BY click_count DESC
    LIMIT 20
")->fetchAll();

// ========== 视频观看排行 ==========
$video_ranking = $pdo->query("
    SELECT video_id, video_title, COUNT(*) as view_count
    FROM video_views 
    WHERE video_id IS NOT NULL $time_condition
    GROUP BY video_id, video_title
    ORDER BY view_count DESC
    LIMIT 20
")->fetchAll();

// ========== 设备统计 ==========
$device_stats = $pdo->query("
    SELECT device_type, COUNT(*) as count
    FROM visit_logs $time_condition
    GROUP BY device_type
    ORDER BY count DESC
")->fetchAll();

// ========== 国家/地区统计 ==========
$country_stats = $pdo->query("
    SELECT country, COUNT(*) as count
    FROM visit_logs $time_condition
    GROUP BY country
    ORDER BY count DESC
    LIMIT 10
")->fetchAll();

// ========== 每小时访问分布 ==========
$hourly_stats = $pdo->query("
    SELECT HOUR(FROM_UNIXTIME(addtime)) as hour, COUNT(*) as count
    FROM visit_logs 
    WHERE addtime >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 7 DAY))
    GROUP BY hour
    ORDER BY hour ASC
")->fetchAll();

// ========== 推广统计 ==========
$share_stats = $pdo->query("
    SELECT share_code, COUNT(*) as count
    FROM visit_logs 
    WHERE share_code IS NOT NULL AND share_code != '' $time_condition
    GROUP BY share_code
    ORDER BY count DESC
    LIMIT 20
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #0f172a; color: #e2e8f0; font-family: system-ui, sans-serif; }
        .stat-card { background: #1e293b; border-radius: 12px; padding: 20px; border: 1px solid #334155; }
        .stat-value { font-size: 2rem; font-weight: 700; }
        .stat-label { color: #94a3b8; font-size: 0.95rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #334155; }
        th { background: #1e293b; color: #94a3b8; font-size: 0.85rem; text-transform: uppercase; }
        tr:hover { background: rgba(59,130,246,0.05); }
        .tab-btn { padding: 8px 16px; border-radius: 8px; cursor: pointer; transition: all 0.2s; }
        .tab-btn.active { background: #3b82f6; color: white; }
        .tab-btn:not(.active) { background: #334155; color: #94a3b8; }
        .tab-btn:not(.active):hover { background: #475569; }
    </style>
</head>
<body>
<div class="min-h-screen flex">
    <!-- 侧边栏 -->
    <div class="w-64 bg-gray-900 min-h-screen p-4">
        <h1 class="text-xl font-bold text-blue-400 mb-6">AVSVA 管理</h1>
        <nav class="space-y-2">
            <a href="index.php" class="block px-4 py-2 rounded-lg hover:bg-gray-800 transition">🏠 仪表盘</a>
            <a href="videos.php" class="block px-4 py-2 rounded-lg hover:bg-gray-800 transition">🎬 视频管理</a>
            <a href="galleries.php" class="block px-4 py-2 rounded-lg hover:bg-gray-800 transition">🖼️ 图集管理</a>
            <a href="novels.php" class="block px-4 py-2 rounded-lg hover:bg-gray-800 transition">📖 小说管理</a>
            <a href="ads.php" class="block px-4 py-2 rounded-lg hover:bg-gray-800 transition">📢 广告管理</a>
            <a href="stats_report.php" class="block px-4 py-2 rounded-lg bg-blue-600 text-white transition">📊 数据报表</a>
            <a href="settings.php" class="block px-4 py-2 rounded-lg hover:bg-gray-800 transition">⚙️ 系统设置</a>
        </nav>
    </div>

    <!-- 主内容 -->
    <div class="flex-1 p-6 overflow-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">📊 数据统计报表</h1>
            <div class="flex gap-2">
                <?php 
                $ranges = ['today'=>'今日','yesterday'=>'昨日','7days'=>'近7天','30days'=>'近30天','all'=>'全部'];
                foreach ($ranges as $k => $v): 
                ?>
                <a href="?range=<?= $k ?>" class="tab-btn <?= $range == $k ? 'active' : '' ?>"><?= $v ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 概览卡片 -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            <div class="stat-card">
                <div class="stat-label">📅 今日访问</div>
                <div class="stat-value text-blue-400"><?= number_format($today_visits) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">👆 今日点击</div>
                <div class="stat-value text-green-400"><?= number_format($today_clicks) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">▶️ 今日观看</div>
                <div class="stat-value text-yellow-400"><?= number_format($today_views) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">📊 总访问</div>
                <div class="stat-value text-purple-400"><?= number_format($total_visits) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">📢 总点击</div>
                <div class="stat-value text-pink-400"><?= number_format($total_clicks) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">🎬 总观看</div>
                <div class="stat-value text-orange-400"><?= number_format($total_views) ?></div>
            </div>
        </div>

        <!-- 每日趋势图 -->
        <div class="stat-card mb-6">
            <h2 class="text-lg font-bold mb-4">📈 每日访问趋势（近30天）</h2>
            <canvas id="dailyChart" height="80"></canvas>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- 广告点击排行 -->
            <div class="stat-card">
                <h2 class="text-lg font-bold mb-4">📢 广告点击排行 TOP20</h2>
                <div class="overflow-auto max-h-96">
                    <table>
                        <thead>
                            <tr>
                                <th>排名</th>
                                <th>广告名称</th>
                                <th>类型</th>
                                <th>点击次数</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ad_ranking)): ?>
                            <tr><td colspan="4" class="text-center text-gray-500">暂无数据</td></tr>
                            <?php else: ?>
                            <?php foreach ($ad_ranking as $i => $ad): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($ad['ad_title'] ?: '未知') ?></td>
                                <td><span class="px-2 py-1 rounded text-xs bg-gray-700"><?= htmlspecialchars($ad['ad_type'] ?? '-') ?></span></td>
                                <td class="font-bold text-blue-400"><?= number_format($ad['click_count']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 视频观看排行 -->
            <div class="stat-card">
                <h2 class="text-lg font-bold mb-4">🎬 视频观看排行 TOP20</h2>
                <div class="overflow-auto max-h-96">
                    <table>
                        <thead>
                            <tr>
                                <th>排名</th>
                                <th>视频名称</th>
                                <th>观看次数</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($video_ranking)): ?>
                            <tr><td colspan="3" class="text-center text-gray-500">暂无数据</td></tr>
                            <?php else: ?>
                            <?php foreach ($video_ranking as $i => $v): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($v['video_title'] ?: '未知') ?></td>
                                <td class="font-bold text-yellow-400"><?= number_format($v['view_count']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- 设备统计 -->
            <div class="stat-card">
                <h2 class="text-lg font-bold mb-4">📱 设备分布</h2>
                <canvas id="deviceChart" height="200"></canvas>
            </div>

            <!-- 国家分布 -->
            <div class="stat-card">
                <h2 class="text-lg font-bold mb-4">🌍 国家/地区 TOP10</h2>
                <table>
                    <thead><tr><th>国家</th><th>访问</th></tr></thead>
                    <tbody>
                        <?php foreach ($country_stats as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['country'] ?: '未知') ?></td>
                            <td><?= number_format($c['count']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- 每小时分布 -->
            <div class="stat-card">
                <h2 class="text-lg font-bold mb-4">🕐 时段分布（近7天）</h2>
                <canvas id="hourlyChart" height="200"></canvas>
            </div>
        </div>

        <!-- 推广统计 -->
        <?php if (!empty($share_stats)): ?>
        <div class="stat-card mb-6">
            <h2 class="text-lg font-bold mb-4">🔗 推广来源统计</h2>
            <table>
                <thead><tr><th>推广码</th><th>带来访问</th></tr></thead>
                <tbody>
                    <?php foreach ($share_stats as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['share_code']) ?></td>
                        <td class="font-bold text-green-400"><?= number_format($s['count']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// 每日趋势图
var dailyCtx = document.getElementById('dailyChart').getContext('2d');
new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: [<?= implode(',', array_map(function($d){return "'".$d['date']."'";}, $daily_stats)) ?>],
        datasets: [{
            label: '访问量',
            data: [<?= implode(',', array_map(function($d){return $d['count'];}, $daily_stats)) ?>],
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59,130,246,0.1)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { labels: { color: '#94a3b8' } } },
        scales: {
            x: { ticks: { color: '#64748b', maxTicksLimit: 15 } },
            y: { ticks: { color: '#64748b' }, beginAtZero: true }
        }
    }
});

// 设备分布图
var deviceCtx = document.getElementById('deviceChart').getContext('2d');
new Chart(deviceCtx, {
    type: 'doughnut',
    data: {
        labels: [<?= implode(',', array_map(function($d){return "'".($d['device_type']?:'未知')."'";}, $device_stats)) ?>],
        datasets: [{
            data: [<?= implode(',', array_map(function($d){return $d['count'];}, $device_stats)) ?>],
            backgroundColor: ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { labels: { color: '#94a3b8' } } }
    }
});

// 时段分布图
var hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
new Chart(hourlyCtx, {
    type: 'bar',
    data: {
        labels: [<?= implode(',', array_map(function($d){return "'".$d['hour']."时'";}, $hourly_stats)) ?>],
        datasets: [{
            label: '访问量',
            data: [<?= implode(',', array_map(function($d){return $d['count'];}, $hourly_stats)) ?>],
            backgroundColor: '#8b5cf6'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { labels: { color: '#94a3b8' } } },
        scales: {
            x: { ticks: { color: '#64748b' } },
            y: { ticks: { color: '#64748b' }, beginAtZero: true }
        }
    }
});
</script>
</body>
</html>
