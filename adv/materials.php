<?php
$page_title = '素材库';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

$msg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["file"])) {
    $file = $_FILES["file"];
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $allowed = ["jpg", "jpeg", "png", "gif", "webp", "mp4", "webm"];
    if (in_array($ext, $allowed) && $file["size"] < 10 * 1024 * 1024) {
        $dir = dirname(__DIR__) . "/uploads/ads/";
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $name = "ad_" . time() . "_" . rand(100, 999) . "." . $ext;
        if (move_uploaded_file($file["tmp_name"], $dir . $name)) {
            $url = "/uploads/ads/" . $name;
            $stmt = $pdo->prepare("INSERT INTO ad_materials (advertiser_id, name, url, type, size, addtime) VALUES (?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
            $stmt->execute([$advertiser["id"], $file["name"], $url, $ext, $file["size"]]);
            $msg = '<div class="alert alert-success">素材上传成功</div>';
        }
    } else {
        $msg = '<div class="alert alert-error">格式不支持或文件过大(最大10MB)</div>';
    }
}

$materials = $pdo->prepare("SELECT * FROM ad_materials WHERE advertiser_id = ? ORDER BY id DESC LIMIT 50");
$materials->execute([$advertiser["id"]]);
$materials = $materials->fetchAll();

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>素材库</h2>
    <p>管理您的广告素材</p>
</div>

<?= $msg ?>

<div class="card">
    <div class="card-header"><h3><i class="fas fa-upload"></i> 上传素材</h3></div>
    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label>选择文件 (图片/视频, 最大10MB)</label>
            <input type="file" name="file" accept="image/*,video/*" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> 上传</button>
    </form>
</div>

<div class="card">
    <div class="card-header"><h3><i class="fas fa-images"></i> 素材列表</h3></div>
    <?php if (empty($materials)): ?>
        <div class="empty-state"><i class="fas fa-images" style="font-size:64px;opacity:0.3;display:block;margin-bottom:20px;"></i><h3>暂无素材</h3></div>
    <?php else: ?>
        <div class="materials-grid">
            <?php foreach ($materials as $m): ?>
                <div class="material-item">
                    <?php if (in_array($m["type"], ["jpg","jpeg","png","gif","webp"])): ?>
                        <img src="<?= htmlspecialchars($m["url"]) ?>" alt="">
                    <?php else: ?>
                        <video src="<?= htmlspecialchars($m["url"]) ?>"></video>
                    <?php endif; ?>
                    <div class="material-info">
                        <span class="badge"><?= $m["type"] ?></span>
                        <span><?= round($m["size"]/1024, 1) ?>KB</span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
/* 素材库专用样式（不影响全局） */
.materials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 16px;
}
.material-item {
    background: #f8f9fa;
    border: 1px solid #e8e8e8;
    border-radius: 12px;
    overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
}
.material-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.material-item img,
.material-item video {
    width: 100%;
    height: 140px;
    object-fit: cover;
    display: block;
}
.material-info {
    padding: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    color: #666;
}
</style>

<?php require __DIR__ . '/footer.php'; ?>