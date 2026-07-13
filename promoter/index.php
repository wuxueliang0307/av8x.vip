<?php
$page_title = '仪表盘';
require __DIR__ . '/header.php';

// 确保 $promoter 和 $pdo 已定义（header.php 应该负责加载）
if (!isset($promoter) || !isset($pdo)) {
    die('系统错误：无法获取推广员信息或数据库连接');
}

$code = $promoter['code'];

// 统计
$stmt = $pdo->prepare("SELECT COUNT(*) FROM visit_logs WHERE share_code = ? OR promoter_code = ?");
$stmt->execute([$code, $code]);
$visitCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(ROUND(AVG(stay_seconds)), 0) FROM visit_logs WHERE (share_code = ? OR promoter_code = ?) AND stay_seconds > 0");
$stmt->execute([$code, $code]);
$avgStaySeconds = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ad_clicks WHERE share_code = ? OR promoter_code = ?");
$stmt->execute([$code, $code]);
$clickCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM video_views WHERE promoter_code = ?");
$stmt->execute([$code]);
$viewCount = $stmt->fetchColumn();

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

// 累计佣金
$stmt = $pdo->prepare("SELECT total_commission FROM promoters WHERE id = ?");
$stmt->execute([$promoter['id']]);
$totalCommission = floatval($stmt->fetchColumn());

// 今日佣金 = 今日点击量 × 基础佣金 × 佣金比例
$baseCommission = floatval($pdo->query("SELECT `value` FROM site_settings WHERE `key`='ad_click_commission'")->fetchColumn() ?: 0.01);
$todayCommission = round($todayClicks * $baseCommission * ($promoter['commission'] / 100), 2);

// 谷歌验证和 Telegram 绑定状态
$stmt = $pdo->prepare("SELECT google_secret, telegram_chat_id, telegram_verified FROM promoters WHERE id = ?");
$stmt->execute([$promoter['id']]);
$row = $stmt->fetch();
$hasGoogle = !empty($row['google_secret']);
$hasTelegram = !empty($row['telegram_chat_id']) && !empty($row['telegram_verified']);

function formatDuration($seconds) {
    if ($seconds < 60) return $seconds . '秒';
    if ($seconds < 3600) return round($seconds / 60, 1) . '分钟';
    return round($seconds / 3600, 1) . '小时';
}

$shareUrl = "https://www.av8x.vip/?ref=" . $code;
?>

<style>
    .data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.06); }
    .data-table th, .data-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; text-align: left; }
    .data-table th { background: #f8fafc; color: #64748b; font-weight: 600; font-size: 0.9rem; }
    .data-table td { color: #334155; font-size: 0.9rem; }
    .data-table tr:last-child td { border-bottom: none; }
    .data-table .highlight { font-weight: 700; color: #2563eb; font-size: 1.1rem; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; background: #e2e8f0; color: #334155; font-size: 0.8rem; margin-left: 6px; }
    .section-title { font-size: 1.1rem; font-weight: 600; margin: 24px 0 12px; color: #1e293b; }
    .share-url { display: flex; gap: 8px; margin-bottom: 24px; }
    .share-url input { flex: 1; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; font-size: 0.9rem; }
    .btn-copy { background: #2563eb; color: #fff; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
</style>

<table class="data-table">
    <thead>
        <tr>
            <th>指标</th>
            <th>数值</th>
            <th>说明</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>总访问量</td>
            <td><span class="highlight"><?= number_format($visitCount) ?></span> <span class="badge">今日 +<?= $todayVisits ?></span></td>
            <td>用户通过你的推广链接进入网站的总次数</td>
        </tr>
        <tr>
            <td>广告点击</td>
            <td><span class="highlight"><?= number_format($clickCount) ?></span> <span class="badge">今日 +<?= $todayClicks ?></span></td>
            <td>用户点击广告的总次数</td>
        </tr>
        <tr>
            <td>视频观看次数</td>
            <td><span class="highlight"><?= number_format($viewCount) ?></span></td>
            <td>用户观看视频的总次数</td>
        </tr>
        <tr>
            <td>平均停留时长</td>
            <td><span class="highlight"><?= formatDuration($avgStaySeconds) ?></span></td>
            <td>用户访问后平均停留时间</td>
        </tr>
        <tr>
            <td>总视频观看时长</td>
            <td><span class="highlight"><?= formatDuration($totalWatchSeconds) ?></span></td>
            <td>所有用户累计观看视频的总时长</td>
        </tr>
        <tr>
            <td>累计佣金</td>
            <td><span class="highlight">¥<?= number_format($totalCommission, 2) ?></span></td>
            <td>所有广告点击为你带来的总收入</td>
        </tr>
        <tr>
            <td>今日佣金</td>
            <td><span class="highlight">¥<?= number_format($todayCommission, 2) ?></span> <span class="badge">今日新增</span></td>
            <td>今日广告点击产生的佣金</td>
        </tr>
    </tbody>
</table>

<div class="section-title">🔗 我的推广链接</div>
<div class="share-url">
    <input type="text" id="shareUrl" value="<?= htmlspecialchars($shareUrl) ?>" readonly>
    <button class="btn-copy" onclick="copyUrl()">📋 复制链接</button>
</div>

<div class="section-title">👤 我的信息</div>
<table class="data-table">
    <thead><tr><th>项目</th><th>内容</th></tr></thead>
    <tbody>
        <tr><td>推广码</td><td><strong><?= htmlspecialchars($code) ?></strong></td></tr>
        <tr><td>名称</td><td><?= htmlspecialchars($promoter['name']) ?></td></tr>
        <tr><td>佣金比例</td><td><?= htmlspecialchars($promoter['commission']) ?>%</td></tr>
        <tr><td>Google 验证</td><td><?= $hasGoogle ? '✅ 已绑定' : '❌ 未绑定' ?></td></tr>
        <tr><td>Telegram 通知</td><td><?= $hasTelegram ? '✅ 已绑定' : '❌ 未绑定' ?></td></tr>
    </tbody>
</table>

<script>
function copyUrl() {
    var input = document.getElementById('shareUrl');
    input.select();
    document.execCommand('copy');
    alert('推广链接已复制！');
}
</script>

<?php require __DIR__ . '/footer.php'; ?>