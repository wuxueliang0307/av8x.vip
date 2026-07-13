<?php
$page_title = '创建广告';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

$msg = "";
$error = "";

// 处理表单提交
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title     = trim($_POST["title"] ?? "");
    $link_url  = trim($_POST["link_url"] ?? "");
    $image_url = trim($_POST["image_url"] ?? "");
    $budget    = floatval($_POST["budget"] ?? 0);
    $type      = $_POST["type"] ?? "banner";
    $cid         = intval($_POST["cid"] ?? 0);
    $gallery_cid = intval($_POST["gallery_cid"] ?? 0);
    $novel_cid   = intval($_POST["novel_cid"] ?? 0);
    $themes      = trim($_POST["themes"] ?? "");

    if ($title && $link_url && $budget > 0) {
        $stmt = $pdo->prepare("INSERT INTO ads (advertiser_id, title, link_url, image_url, budget, type, cid, gallery_cid, novel_cid, themes, status, review_status, addtime) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'pending', UNIX_TIMESTAMP())");
        $stmt->execute([$advertiser["id"], $title, $link_url, $image_url, $budget, $type, $cid, $gallery_cid, $novel_cid, $themes]);
        $msg = '<div class="alert alert-success">✅ 广告已提交，等待审核</div>';
    } else {
        $error = '<div class="alert alert-error">❌ 请填写完整信息</div>';
    }
}

// 获取素材库（本广告主）
$materials = $pdo->prepare("SELECT id, url, name FROM ad_materials WHERE advertiser_id = ? ORDER BY id DESC LIMIT 200");
$materials->execute([$advertiser["id"]]);
$materials = $materials->fetchAll();

// 分类和主题数据
$videoCats   = $pdo->query("SELECT id, name FROM categories WHERE category_type='video' ORDER BY sort")->fetchAll();
$galleryCats = $pdo->query("SELECT id, name FROM categories WHERE category_type='gallery' ORDER BY sort")->fetchAll();
$novelCats   = $pdo->query("SELECT id, name FROM categories WHERE category_type='novel' ORDER BY sort")->fetchAll();
$themeList   = $pdo->query("SELECT name FROM themes WHERE status=1 ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN);

// 广告位列表
$adSlots = [
    ["type" => "banner",        "icon" => "fa-home",              "title" => "首页横幅",         "desc" => "首页顶部滚动横幅广告"],
    ["type" => "icon",          "icon" => "fa-th",                "title" => "首页图标",         "desc" => "首页图标导航区广告"],
    ["type" => "text",          "icon" => "fa-font",              "title" => "首页文字链",       "desc" => "首页文字广告区"],
    ["type" => "banner",        "icon" => "fa-video",             "title" => "视频页侧边栏",     "desc" => "视频播放页左右侧栏"],
    ["type" => "popup",         "icon" => "fa-window-restore",    "title" => "视频播放弹窗",     "desc" => "视频播放15秒后弹出"],
    ["type" => "native",        "icon" => "fa-rectangle-list",    "title" => "视频分类原生广告", "desc" => "视频分类页第4个位置"],
    ["type" => "banner",        "icon" => "fa-image",             "title" => "图集详情页",       "desc" => "图集详情页底部横幅"],
    ["type" => "banner",        "icon" => "fa-book",              "title" => "小说详情页",       "desc" => "小说详情页底部横幅"],
    ["type" => "player_banner", "icon" => "fa-image",             "title" => "播放器下方横幅",   "desc" => "视频播放器正下方窄条动图"],
    ["type" => "wall",          "icon" => "fa-layer-group",       "title" => "广告墙",           "desc" => "验证后全屏轮播广告"],
];

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>创建广告</h2>
    <p>快速创建新的广告投放计划</p>
</div>

<?= $msg ?><?= $error ?>

<div class="card">
    <form method="post" id="adForm">

        <!-- 基本信息 -->
        <div class="form-grid">
            <div class="form-group">
                <label>广告标题 *</label>
                <input type="text" name="title" required placeholder="请输入广告标题">
            </div>
            <div class="form-group">
                <label>跳转链接 *</label>
                <input type="url" name="link_url" required placeholder="https://">
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>预算金额 (元) *</label>
                <input type="number" name="budget" min="1" step="0.01" required placeholder="最低 ¥100">
            </div>
            <div class="form-group">
                <label>广告位 *</label>
                <input type="hidden" name="type" id="typeInput" value="banner">
                <div id="selectedSlot" style="padding:10px;background:#f0f2ff;border-radius:6px;color:#667eea;font-size:14px;">
                    请在下方面选择广告位
                </div>
            </div>
        </div>

        <!-- 广告图片 -->
        <div class="form-grid">
            <div class="form-group">
                <label>广告图片 URL</label>
                <div style="display:flex; gap:10px; align-items:center;">
                    <input type="text" name="image_url" id="imageUrl" class="form-control" placeholder="输入图片链接或上传">
                    <button type="button" class="btn btn-primary" onclick="document.getElementById('imageUpload').click()"><i class="fas fa-upload"></i> 上传</button>
                </div>
                <input type="file" id="imageUpload" accept="image/*" style="display:none;" onchange="uploadAdImage(this)">
                <div id="uploadProgress" style="margin-top:4px;"></div>
            </div>
            <div class="form-group">
                <label>从素材库选择</label>
                <select id="materialSelect" onchange="useMaterial(this.value)" class="form-control">
                    <option value="">-- 选择已有素材 --</option>
                    <?php foreach ($materials as $m): ?>
                    <option value="<?= htmlspecialchars($m['url']) ?>"><?= htmlspecialchars($m['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- 广告位卡片选择 -->
        <h4 style="margin-top:20px; margin-bottom:10px; color:#333;"><i class="fas fa-map-pin"></i> 选择广告位置</h4>
        <div class="slot-grid" id="slotGrid">
            <?php foreach ($adSlots as $slot): ?>
            <div class="slot-card" data-type="<?= $slot["type"] ?>" onclick="selectSlot(this, '<?= $slot["type"] ?>', '<?= $slot["title"] ?>')">
                <i class="fas <?= $slot["icon"] ?>"></i>
                <div class="slot-title"><?= $slot["title"] ?></div>
                <div class="slot-desc"><?= $slot["desc"] ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- 分类与主题定向 -->
        <h4 style="margin-top:20px; margin-bottom:10px; color:#333;"><i class="fas fa-tags"></i> 分类与主题</h4>
        <div class="form-grid-3">
            <div class="form-group">
                <label>📺 视频分类</label>
                <select name="cid">
                    <option value="0">不限</option>
                    <?php foreach ($videoCats as $c): ?>
                    <option value="<?= $c["id"] ?>"><?= htmlspecialchars($c["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>📷 图集分类</label>
                <select name="gallery_cid">
                    <option value="0">不限</option>
                    <?php foreach ($galleryCats as $c): ?>
                    <option value="<?= $c["id"] ?>"><?= htmlspecialchars($c["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>📖 小说分类</label>
                <select name="novel_cid">
                    <option value="0">不限</option>
                    <?php foreach ($novelCats as $c): ?>
                    <option value="<?= $c["id"] ?>"><?= htmlspecialchars($c["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group" style="margin-top:15px;">
            <label>🎯 绑定主题（可多选）</label>
            <div class="theme-tags" id="themeTags">
                <?php foreach ($themeList as $t): ?>
                <span class="theme-tag" data-theme="<?= htmlspecialchars($t) ?>" onclick="this.classList.toggle('selected')"><?= htmlspecialchars($t) ?></span>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="themes" id="themesInput">
        </div>

        <div style="margin-top:25px;">
            <button type="submit" class="btn btn-primary btn-lg" onclick="collectThemes()"><i class="fas fa-paper-plane"></i> 提交审核</button>
            <a href="ads.php" class="btn btn-secondary btn-lg"><i class="fas fa-times"></i> 取消</a>
        </div>

    </form>
</div>

<script>
// 广告位选择
function selectSlot(el, type, title) {
    document.querySelectorAll(".slot-card").forEach(c => c.classList.remove("selected"));
    el.classList.add("selected");
    document.getElementById("typeInput").value = type;
    document.getElementById("selectedSlot").innerHTML = '<i class="fas fa-check-circle"></i> 已选择：' + title;
}
// 主题收集
function collectThemes() {
    var selected = [];
    document.querySelectorAll(".theme-tag.selected").forEach(t => selected.push(t.getAttribute("data-theme")));
    document.getElementById("themesInput").value = selected.join(",");
}
// 图片 AJAX 上传
function uploadAdImage(input) {
    var file = input.files[0];
    if (!file) return;
    var formData = new FormData();
    formData.append('file', file);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'upload.php', true);
    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            var pct = Math.round(e.loaded / e.total * 100);
            document.getElementById('uploadProgress').innerHTML = '上传中 ' + pct + '%';
        }
    };
    xhr.onload = function() {
        if (xhr.status === 200) {
            try {
                var res = JSON.parse(xhr.responseText);
                if (res.success) {
                    document.getElementById('imageUrl').value = res.url;
                    document.getElementById('uploadProgress').innerHTML = '<span style="color:green">上传成功</span>';
                    location.reload(); // 刷新以更新素材列表
                } else {
                    document.getElementById('uploadProgress').innerHTML = '<span style="color:red">' + (res.error || '失败') + '</span>';
                }
            } catch(e) {}
        }
    };
    xhr.send(formData);
}
function useMaterial(url) {
    if (url) document.getElementById('imageUrl').value = url;
}
</script>

<style>
/* 简化版保留必要样式，其他继承 admin.css */
.slot-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 20px; }
.slot-card {
    border: 2px solid #e8e8e8; border-radius: 12px; padding: 16px; cursor: pointer; text-align: center; transition: all 0.3s;
}
.slot-card:hover { border-color: #667eea; }
.slot-card.selected { border-color: #667eea; background: #f0f2ff; }
.slot-card i { font-size: 28px; color: #667eea; margin-bottom: 8px; }
.slot-card .slot-title { font-size: 14px; font-weight: 600; margin-bottom: 4px; }
.slot-card .slot-desc { font-size: 11px; color: #888; }
.theme-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.theme-tag {
    padding: 6px 14px; border-radius: 20px; border: 1px solid #ddd; cursor: pointer; font-size: 13px;
    background: #f8f9fa; transition: all 0.2s; user-select: none;
}
.theme-tag:hover { border-color: #667eea; }
.theme-tag.selected { background: #667eea; color: white; border-color: #667eea; }
</style>

<?php require __DIR__ . '/footer.php'; ?>