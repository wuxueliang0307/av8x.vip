<?php

// ==================== AJAX 上传接口 ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['ajax_upload'])) {
    if (empty($_SESSION['admin_logged_in'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => '未登录']);
        exit;
    }
    $file = $_FILES['ajax_upload'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => '文件大小超过 upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE  => '文件大小超过表单 MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL    => '文件只有部分被上传',
            UPLOAD_ERR_NO_FILE    => '没有文件被上传',
            UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败',
            UPLOAD_ERR_EXTENSION  => '扩展导致上传中止'
        ];
        $msg = $errors[$file['error']] ?? '未知错误';
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $msg]);
        exit;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => '不支持的格式']);
        exit;
    }
    $dir = '/www/wwwroot/av8x.vip/uploads/ads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = uniqid('ad_') . '.' . $ext;
    $dest = $dir . '/' . $filename;
    
    // 直接读取临时文件并写入，绕过 move_uploaded_file
    $data = file_get_contents($file['tmp_name']);
    if ($data !== false && file_put_contents($dest, $data) !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'url' => '/uploads/ads/' . $filename]);
        exit;
    }
    
    // 失败诊断
    $error = '写入失败 - ';
    if (!file_exists($file['tmp_name'])) {
        $error .= '临时文件丢失；';
    } elseif ($data === false) {
        $error .= '无法读取临时文件；';
    } elseif (!is_dir($dir)) {
        $error .= '目标目录不存在；';
    } elseif (!is_writable($dir)) {
        $error .= '目标目录不可写；';
    } else {
        $error .= '未知错误';
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $error]);
    exit;
}

// ==================== 正常页面逻辑 ====================
$page_title = '广告管理';
require 'header.php';

$filter_type = $_GET['filter_type'] ?? '';
if (!in_array($filter_type, ['', 'banner', 'icon', 'text', 'native', 'popup', 'wall', 'player_banner'])) {
    $filter_type = '';
}

if ($filter_type) {
    $stmt = $pdo->prepare("SELECT * FROM ads WHERE type = ? ORDER BY sort ASC, id DESC");
    $stmt->execute([$filter_type]);
    $ads = $stmt->fetchAll();
} else {
    $ads = $pdo->query("SELECT * FROM ads ORDER BY sort ASC, id DESC")->fetchAll();
}

// 添加/编辑
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_FILES['ajax_upload'])) {
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $link_url = trim($_POST['link_url'] ?? '');
    $type = $_POST['type'] ?? 'banner';
    $image_url = trim($_POST['image_url'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;
    $sort = intval($_POST['sort'] ?? 0);
    $cid = intval($_POST['cid'] ?? 0);
    
    // 兼容传统文件上传
    if (!empty($_FILES['image_file']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $dir = '/www/wwwroot/av8x.vip/uploads/ads';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $filename = uniqid('ad_') . '.' . $ext;
            $dest = $dir . '/' . $filename;
            $data = file_get_contents($_FILES['image_file']['tmp_name']);
            if ($data !== false && file_put_contents($dest, $data) !== false) {
                $image_url = '/uploads/ads/' . $filename;
            }
        }
    }
    
    if ($id) {
        $pdo->prepare("UPDATE ads SET title=?, image_url=?, link_url=?, type=?, status=?, sort=?, cid=? WHERE id=?")
            ->execute([$title, $image_url, $link_url, $type, $status, $sort, $cid, $id]);
    } else {
        $pdo->prepare("INSERT INTO ads (title, image_url, link_url, type, status, sort, cid, addtime) VALUES (?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())")
            ->execute([$title, $image_url, $link_url, $type, $status, $sort, $cid]);
    }
    ob_clean();
    header("Location: ads.php" . ($filter_type ? "?filter_type=$filter_type" : ""));
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM ads WHERE id=?")->execute([$id]);
    ob_clean();
    header("Location: ads.php" . ($filter_type ? "?filter_type=$filter_type" : ""));
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM ads WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}

$videoCats = $pdo->query("SELECT id, name FROM categories WHERE id IN (34,35,36,37,38) ORDER BY id")->fetchAll();
?>
<style>
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1000;}
.modal-content{background:#fff;border-radius:16px;width:600px;max-width:90%;padding:24px;}
.form-group{margin-bottom:1rem}
.form-group label{font-weight:600;display:block;margin-bottom:4px}
.form-control{width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.btn-primary{background:#2563eb;color:#fff;padding:8px 20px;border-radius:6px;border:none;cursor:pointer;font-weight:600}
.upload-row{display:flex;gap:8px;align-items:center}
.upload-row input[type="text"]{flex:1}
</style>

<div class="bg-white rounded-xl shadow p-6">
    <div class="flex flex-wrap justify-between items-center mb-4">
        <form method="get" class="flex gap-2">
            <select name="filter_type" class="border rounded px-2 py-1 text-sm">
                <option value="">全部广告</option>
                <option value="banner" <?= $filter_type=='banner'?'selected':'' ?>>横幅广告</option>
                <option value="icon" <?= $filter_type=='icon'?'selected':'' ?>>图标广告</option>
                <option value="text" <?= $filter_type=='text'?'selected':'' ?>>文字广告</option>
                <option value="native" <?= $filter_type=='native'?'selected':'' ?>>原生广告</option>
                <option value="popup" <?= $filter_type=='popup'?'selected':'' ?>>弹窗广告</option>
                <option value="wall" <?= $filter_type=='wall'?'selected':'' ?>>墙广告</option>
                <option value="player_banner" <?= $filter_type=='player_banner'?'selected':'' ?>>播放器下方广告</option>
            </select>
            <button type="submit" class="bg-blue-500 text-white px-3 py-1 rounded text-sm">筛选</button>
            <?php if ($filter_type): ?>
            <a href="ads.php" class="bg-gray-500 text-white px-3 py-1 rounded text-sm">清除筛选</a>
            <?php endif; ?>
        </form>
        <button class="bg-blue-600 text-white px-4 py-2 rounded" onclick="openModal()">+ 添加广告</button>
    </div>

    <table class="data-table">
        <thead><tr><th>ID</th><th>图片</th><th>标题</th><th>链接</th><th>类型</th><th>排序</th><th>启用</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach($ads as $ad):?>
        <tr>
            <td><?= $ad['id'] ?></td>
            <td><img src="<?= htmlspecialchars($ad['image_url'] ?: '/uploads/default_cover.png') ?>" class="w-12 h-12 object-cover rounded"></td>
            <td><?= htmlspecialchars($ad['title']) ?></td>
            <td><?= htmlspecialchars($ad['link_url']) ?></td>
            <td><?= $ad['type'] ?></td>
            <td><?= $ad['sort'] ?></td>
            <td><?= $ad['status'] ? '✅启用' : '❌禁用' ?></td>
            <td><a href="?edit=<?= $ad['id'] ?>&filter_type=<?= $filter_type ?>" class="text-blue-600 mr-2">编辑</a><a href="?delete=<?= $ad['id'] ?>&filter_type=<?= $filter_type ?>" onclick="return confirm('确定删除？')" class="text-red-600">删除</a></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
</div>

<div id="modal" class="modal"><div class="modal-content"><h3><?= isset($_GET['edit']) ? '编辑广告' : '添加广告' ?></h3><form method="POST" enctype="multipart/form-data"><input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>"><div class="form-group"><label>标题</label><input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($edit['title'] ?? '') ?>"></div>
<div class="form-group">
    <label>图片文件</label>
    <div class="upload-row">
        <input type="text" name="image_url" id="imageUrl" class="form-control" value="<?= htmlspecialchars($edit['image_url'] ?? '') ?>" placeholder="上传后自动填入">
        <button type="button" class="btn-primary" onclick="document.getElementById('imageUpload').click()">📤 上传</button>
    </div>
    <input type="file" id="imageUpload" accept="image/*" style="display:none" onchange="uploadAdImage(this)">
    <div id="uploadProgress" style="margin-top:4px;"></div>
</div>
<div class="form-group"><label>链接地址</label><input type="text" name="link_url" class="form-control" value="<?= htmlspecialchars($edit['link_url'] ?? '') ?>"></div>
<div class="form-group"><label>类型</label><select name="type" id="adType" class="form-control"><option value="banner">横幅广告</option><option value="icon">图标广告</option><option value="text">文字广告</option><option value="native">原生广告</option><option value="popup">弹窗广告</option><option value="wall">墙广告</option><option value="player_banner">播放器下方广告</option></select></div>
<div class="form-group" id="cidGroup" style="display: none;">
    <label>关联分类（仅原生广告）</label>
    <select name="cid" class="form-control">
        <option value="0">全部分类（不限制）</option>
        <?php foreach ($videoCats as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= ($edit['cid'] ?? 0) == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group"><label>排序（数字越小越靠前）</label><input type="number" name="sort" class="form-control" value="<?= $edit['sort'] ?? 0 ?>"></div>
<div class="form-group"><label><input type="checkbox" name="status" value="1" <?= ($edit['status'] ?? 1) ? 'checked' : '' ?>> 启用</label></div>
<button type="submit" class="btn-primary">保存</button><button type="button" onclick="closeModal()" class="bg-gray-300 px-4 py-2 rounded ml-2">取消</button></form></div></div>

<script>
function openModal() { document.getElementById('modal').style.display = 'flex'; }
function closeModal() { document.getElementById('modal').style.display = 'none'; }
<?php if (isset($_GET['edit'])) echo 'openModal();'; ?>

const typeSelect = document.getElementById('adType');
const cidGroup = document.getElementById('cidGroup');
function toggleCidGroup() {
    cidGroup.style.display = typeSelect.value === 'native' ? 'block' : 'none';
}
typeSelect.addEventListener('change', toggleCidGroup);
toggleCidGroup();

function uploadAdImage(input) {
    var file = input.files[0];
    if (!file) return;
    var formData = new FormData();
    formData.append('ajax_upload', file);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'ads.php', true);
    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            var percent = Math.round((e.loaded / e.total) * 100);
            document.getElementById('uploadProgress').innerHTML = '上传中 ' + percent + '%';
        }
    };
    xhr.onload = function() {
        if (xhr.status === 200) {
            try {
                var res = JSON.parse(xhr.responseText);
                if (res.success) {
                    document.getElementById('imageUrl').value = res.url;
                    document.getElementById('uploadProgress').innerHTML = '<span style="color:green">上传成功</span>';
                } else {
                    document.getElementById('uploadProgress').innerHTML = '<span style="color:red">' + (res.error || '上传失败') + '</span>';
                }
            } catch(e) {
                document.getElementById('uploadProgress').innerHTML = '<span style="color:red">返回错误</span>';
            }
        }
    };
    xhr.send(formData);
}
</script>
<?php require 'footer.php'; ?>