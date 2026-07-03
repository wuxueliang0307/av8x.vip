<?php
$page_title = '数据概览';
require __DIR__ . '/header.php';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ads WHERE advertiser_id = ?");
$stmt->execute([$advertiser["id"]]);
$adCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ads WHERE advertiser_id = ? AND status = 'active'");
$stmt->execute([$advertiser["id"]]);
$activeCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(spent), 0) FROM ads WHERE advertiser_id = ?");
$stmt->execute([$advertiser["id"]]);
$totalSpent = $stmt->fetchColumn();
?>

<div class="page-header">
    <h2>数据概览</h2>
    <p>欢迎回来，<?= htmlspecialchars($advertiser['username']) ?>！</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-wallet"></i></div>
        <div class="stat-content">
            <h3>¥<?= number_format($advertiser["balance"], 2) ?></h3>
            <p>账户余额</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-play-circle"></i></div>
        <div class="stat-content">
            <h3><?= $activeCount ?></h3>
            <p>投放中</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-chart-bar"></i></div>
        <div class="stat-content">
            <h3>¥<?= number_format($totalSpent, 2) ?></h3>
            <p>累计消费</p>
        </div>
    </div>
</div>

<div class="quick-actions">
    <a href="create_ad.php" class="quick-action"><i class="fas fa-plus-circle"></i><h4>创建广告</h4></a>
    <a href="ads.php" class="quick-action"><i class="fas fa-bullhorn"></i><h4>我的广告</h4></a>
    <a href="materials.php" class="quick-action"><i class="fas fa-images"></i><h4>素材库</h4></a>
    <a href="recharge.php" class="quick-action"><i class="fas fa-wallet"></i><h4>充值中心</h4></a>
</div>

<div class="card">
    <div class="card-header"><h3><i class="fas fa-bolt"></i> 快捷操作</h3></div>
    <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px;">
        <a href="create_ad.php" class="btn btn-primary"><i class="fas fa-plus-circle"></i> 创建广告</a>
        <a href="ads.php" class="btn btn-primary"><i class="fas fa-bullhorn"></i> 广告管理</a>
        <a href="materials.php" class="btn btn-primary"><i class="fas fa-images"></i> 素材库</a>
        <a href="recharge.php" class="btn btn-primary"><i class="fas fa-wallet"></i> 充值中心</a>
        <a href="finance.php" class="btn btn-primary"><i class="fas fa-chart-pie"></i> 消费明细</a>
        <a href="support.php" class="btn btn-primary"><i class="fas fa-headset"></i> 联系客服</a>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>