<?php
$page_title = '数据分析';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

// 获取汇总数据
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(impressions), 0) AS total_impressions,
        COALESCE(SUM(clicks), 0) AS total_clicks,
        COALESCE(SUM(amount), 0) AS total_spent
    FROM ad_consumption 
    WHERE advertiser_id = ?
");
$stmt->execute([$advertiser["id"]]);
$summary = $stmt->fetch();

$totalImpressions = (int)$summary['total_impressions'];
$totalClicks = (int)$summary['total_clicks'];
$totalSpent = (float)$summary['total_spent'];

$ctr = $totalImpressions > 0 ? round(($totalClicks / $totalImpressions) * 100, 2) : 0;
$cpc = $totalClicks > 0 ? round($totalSpent / $totalClicks, 2) : 0;

// 近30天趋势
$stmt = $pdo->prepare("
    SELECT 
        date,
        SUM(impressions) AS impressions,
        SUM(clicks) AS clicks
    FROM ad_consumption 
    WHERE advertiser_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY date
    ORDER BY date ASC
");
$stmt->execute([$advertiser["id"]]);
$trendData = $stmt->fetchAll();

// 广告效果排行
$stmt = $pdo->prepare("
    SELECT 
        a.id,
        a.title,
        COALESCE(SUM(ac.impressions), 0) AS impressions,
        COALESCE(SUM(ac.clicks), 0) AS clicks,
        COALESCE(SUM(ac.amount), 0) AS spent
    FROM ads a
    LEFT JOIN ad_consumption ac ON a.id = ac.ad_id
    WHERE a.advertiser_id = ?
    GROUP BY a.id, a.title
    ORDER BY spent DESC
    LIMIT 10
");
$stmt->execute([$advertiser["id"]]);
$adPerformance = $stmt->fetchAll();

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>数据分析</h2>
    <p>全面的广告数据统计与分析</p>
</div>

<!-- 统计卡片 -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-eye"></i></div>
        <div class="stat-content">
            <h3><?= number_format($totalImpressions) ?></h3>
            <p>总曝光量</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-mouse-pointer"></i></div>
        <div class="stat-content">
            <h3><?= number_format($totalClicks) ?></h3>
            <p>总点击量</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-percentage"></i></div>
        <div class="stat-content">
            <h3><?= $ctr ?>%</h3>
            <p>点击率 (CTR)</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-content">
            <h3>¥<?= number_format($cpc, 2) ?></h3>
            <p>平均点击成本 (CPC)</p>
        </div>
    </div>
</div>

<!-- 趋势图 + 关键指标 -->
<div class="two-col">
    <div class="card">
        <div class="card-header"><h3><i class="fas fa-chart-line"></i> 近30天趋势</h3></div>
        <div class="chart-container">
            <canvas id="trendChart" style="max-height: 300px;"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3><i class="fas fa-chart-bar"></i> 关键指标</h3></div>
        <ul class="info-list">
            <li><span class="label">总消费</span><span class="value">¥<?= number_format($totalSpent, 2) ?></span></li>
            <li><span class="label">CPM</span><span class="value">¥<?= $totalImpressions > 0 ? number_format(($totalSpent / $totalImpressions) * 1000, 2) : '0.00' ?></span></li>
            <li><span class="label">CPC</span><span class="value">¥<?= number_format($cpc, 2) ?></span></li>
        </ul>
    </div>
</div>

<!-- 广告效果排行 -->
<div class="card">
    <div class="card-header"><h3><i class="fas fa-trophy"></i> 广告效果排行</h3></div>
    <div class="data-table">
        <table>
            <thead>
                <tr>
                    <th>广告名称</th>
                    <th>曝光量</th>
                    <th>点击量</th>
                    <th>点击率</th>
                    <th>消费</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($adPerformance)): ?>
                    <tr><td colspan="5" class="empty-state">暂无数据</td></tr>
                <?php else: ?>
                    <?php foreach ($adPerformance as $ad): 
                        $adCtr = $ad['impressions'] > 0 ? round(($ad['clicks'] / $ad['impressions']) * 100, 2) : 0;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($ad['title']) ?></strong></td>
                        <td><?= number_format($ad['impressions']) ?></td>
                        <td><?= number_format($ad['clicks']) ?></td>
                        <td><?= $adCtr ?>%</td>
                        <td>¥<?= number_format($ad['spent'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .chart-container { position: relative; height: 300px; }
    .info-list { list-style: none; padding: 0; }
    .info-list li { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
    .info-list li:last-child { border-bottom: none; }
    .info-list .label { color: #666; }
    .info-list .value { font-weight: 600; color: #333; }
    @media (max-width: 768px) { .two-col { grid-template-columns: 1fr; } }
</style>

<script>
// 渲染趋势图
var ctx = document.getElementById('trendChart').getContext('2d');
var trendData = <?= json_encode($trendData) ?>;
var labels = trendData.map(function(item) { return item.date.substring(5); }); // MM-DD
var impressionsData = trendData.map(function(item) { return item.impressions; });
var clicksData = trendData.map(function(item) { return item.clicks; });

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [
            {
                label: '曝光量',
                data: impressionsData,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                fill: true,
                tension: 0.4
            },
            {
                label: '点击量',
                data: clicksData,
                borderColor: '#38ef7d',
                backgroundColor: 'rgba(56, 239, 125, 0.1)',
                fill: true,
                tension: 0.4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { color: '#666' } } },
        scales: {
            x: { ticks: { color: '#999' } },
            y: { beginAtZero: true, ticks: { color: '#999' } }
        }
    }
});
</script>

<?php require __DIR__ . '/footer.php'; ?>