<?php
$page_title = '仪表盘';
require 'header.php';

$videoCount = $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
$galleryCount = $pdo->query("SELECT COUNT(*) FROM galleries")->fetchColumn();
$novelCount = $pdo->query("SELECT COUNT(*) FROM novel_books")->fetchColumn();
$articleCount = $pdo->query("SELECT COUNT(*) FROM seo_articles")->fetchColumn();
$todayVisits = $pdo->query("SELECT COUNT(*) FROM visit_logs WHERE FROM_UNIXTIME(addtime, '%Y-%m-%d') = CURDATE()")->fetchColumn();
$todayClicks = $pdo->query("SELECT COUNT(*) FROM ad_clicks WHERE FROM_UNIXTIME(addtime, '%Y-%m-%d') = CURDATE()")->fetchColumn();
$pendingAds = $pdo->query("SELECT COUNT(*) FROM ads WHERE review_status = 'pending'")->fetchColumn();
?>

<style>
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 25px; }
.stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); display: flex; align-items: center; gap: 15px; }
.stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
.stat-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
.stat-icon.green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
.stat-icon.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
.stat-icon.purple { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
.stat-content h3 { font-size: 26px; color: #333; }
.stat-content p { color: #666; font-size: 13px; }
@media (max-width: 768px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="page-header" style="margin-bottom:25px;">
    <h2 style="font-size:22px;color:#333;">数据概览</h2>
    <p style="color:#666;font-size:14px;">欢迎回来，<?= htmlspecialchars($_SESSION['admin_username'] ?? '管理员') ?>！</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-video"></i></div>
        <div class="stat-content"><h3><?= number_format($videoCount) ?></h3><p>视频总数</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-camera"></i></div>
        <div class="stat-content"><h3><?= number_format($galleryCount) ?></h3><p>图集总数</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-book"></i></div>
        <div class="stat-content"><h3><?= number_format($novelCount) ?></h3><p>小说总数</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-newspaper"></i></div>
        <div class="stat-content"><h3><?= number_format($articleCount) ?></h3><p>SEO文章</p></div>
    </div>
</div>

<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-eye"></i></div>
        <div class="stat-content"><h3><?= number_format($todayVisits) ?></h3><p>今日访问</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-mouse-pointer"></i></div>
        <div class="stat-content"><h3><?= number_format($todayClicks) ?></h3><p>今日广告点击</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
        <div class="stat-content"><h3><?= number_format($pendingAds) ?></h3><p>待审核广告</p></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3><i class="fas fa-bolt"></i> 快捷操作</h3></div>
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap:15px;">
        <a href="videos.php" class="btn btn-primary"><i class="fas fa-video"></i> 视频管理</a>
        <a href="galleries.php" class="btn btn-primary"><i class="fas fa-camera"></i> 图集管理</a>
        <a href="novel_books.php" class="btn btn-primary"><i class="fas fa-book"></i> 小说管理</a>
        <a href="ads_review.php" class="btn btn-primary"><i class="fas fa-check-circle"></i> 广告审核</a>
        <a href="settings.php" class="btn btn-primary"><i class="fas fa-cog"></i> 系统设置</a>
    </div>
</div>

<?php require 'footer.php'; ?>
