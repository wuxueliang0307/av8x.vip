<?php

// ========== 快速登录校验（用于 AJAX） ==========
function checkAdmin() {
    if (empty($_SESSION['admin_logged_in'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => '未登录']);
        exit;
    }
}

// ========== AJAX：视频上传 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['video_file'])) {
    checkAdmin();
    $uploadDir = '/www/wwwroot/av8x.vip/uploads/videos/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $file = $_FILES['video_file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['mp4','webm','ogg','mov','avi','mkv','flv','wmv'];
    if (!in_array($ext, $allowed)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => '不支持格式: '.$ext]);
        exit;
    }
    $newName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $uploadDir . $newName;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'url' => '/uploads/videos/'.$newName]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => '移动文件失败']);
    }
    exit;
}

// ========== AJAX：封面上传 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['cover_file'])) {
    checkAdmin();
    $uploadDir = '/www/wwwroot/av8x.vip/uploads/covers/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $file = $_FILES['cover_file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];
    if (!in_array($ext, $allowed)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => '不支持格式: '.$ext]);
        exit;
    }
    $newName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $uploadDir . $newName;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'url' => '/uploads/covers/'.$newName]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => '移动文件失败']);
    }
    exit;
}

// ========== AJAX：浏览服务器文件 ==========
if (isset($_GET['action']) && $_GET['action'] === 'browse_files') {
    checkAdmin();
    $type = $_GET['type'] ?? 'video';
    $base = '/www/wwwroot/av8x.vip/uploads/';
    $subdir = ($type === 'cover') ? 'covers/' : 'videos/';
    $dir = $base . $subdir;
    $files = [];
    if (is_dir($dir)) {
        $iterator = new DirectoryIterator($dir);
        foreach ($iterator as $fileinfo) {
            if ($fileinfo->isFile()) {
                $ext = strtolower($fileinfo->getExtension());
                $allowedExts = ($type === 'cover')
                    ? ['jpg','jpeg','png','gif','webp']
                    : ['mp4','webm','ogg','mov','avi','mkv','flv','wmv'];
                if (in_array($ext, $allowedExts)) {
                    $files[] = $fileinfo->getFilename();
                }
            }
        }
    }
    sort($files);
    foreach ($files as $f) {
        $path = '/uploads/' . $subdir . $f;
        echo '<div class="file-item" data-path="' . htmlspecialchars($path) . '">' . htmlspecialchars($f) . '</div>';
    }
    exit;
}

// ========== AJAX：行内保存 ==========
if (isset($_GET['action']) && $_GET['action'] === 'save_row') {
    checkAdmin();
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || empty($data['id'])) {
        echo json_encode(['success' => false, 'error' => '缺少参数']);
        exit;
    }
    $id = intval($data['id']);
    $title = trim($data['title'] ?? '');
    $cover = trim($data['cover'] ?? '');
    $video_url = trim($data['video_url'] ?? '');
    $cid = intval($data['cid'] ?? 0);
    $show_on_index = !empty($data['show_on_index']) ? 1 : 0;
    $is_hot = !empty($data['is_hot']) ? 1 : 0;
    $theme = trim($data['theme'] ?? '');
    $actress = trim($data['actress'] ?? '');
    $tags = trim($data['tags'] ?? '');

    function ensureItems($pdo, $table, $values) {
        $names = array_filter(array_map('trim', explode(',', $values)));
        foreach ($names as $name) {
            if (empty($name)) continue;
            if ($table === 'tags') {
                $stmt = $pdo->prepare("SELECT id FROM $table WHERE name = ? AND content_type='video'");
            } else {
                $stmt = $pdo->prepare("SELECT id FROM $table WHERE name = ?");
            }
            $stmt->execute([$name]);
            if (!$stmt->fetch()) {
                if ($table === 'tags') {
                    $stmt = $pdo->prepare("INSERT INTO $table (name, content_type, status, sort, addtime) VALUES (?, 'video', 1, 0, UNIX_TIMESTAMP())");
                } else {
                    $stmt = $pdo->prepare("INSERT INTO $table (name, status, sort, addtime) VALUES (?, 1, 0, UNIX_TIMESTAMP())");
                }
                $stmt->execute([$name]);
            }
        }
        return implode(',', $names);
    }
    $theme = ensureItems($pdo, 'themes', $theme);
    $actress = ensureItems($pdo, 'actresses', $actress);
    $tags = ensureItems($pdo, 'tags', $tags);

    $stmt = $pdo->prepare("UPDATE videos SET title=?, cover=?, video_url=?, cid=?, tags=?, theme=?, actress=?, show_on_index=?, is_hot=? WHERE id=?");
    $stmt->execute([$title, $cover, $video_url, $cid, $tags, $theme, $actress, $show_on_index, $is_hot, $id]);

    echo json_encode(['success' => true]);
    exit;
}

// ========== AJAX：动态新增选项（主题/演员/标签） ==========
if (isset($_GET['action']) && $_GET['action'] === 'add_item') {
    checkAdmin();
    header('Content-Type: application/json');
    $table = $_GET['table'] ?? '';
    $allowedTables = ['themes', 'actresses', 'tags'];
    if (!in_array($table, $allowedTables)) {
        echo json_encode(['success' => false, 'error' => '非法表名']);
        exit;
    }
    $name = trim($_POST['name'] ?? '');
    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => '名称不能为空']);
        exit;
    }
    if ($table === 'tags') {
        $stmt = $pdo->prepare("SELECT id FROM $table WHERE name = ? AND content_type='video'");
    } else {
        $stmt = $pdo->prepare("SELECT id FROM $table WHERE name = ?");
    }
    $stmt->execute([$name]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => '已存在']);
        exit;
    }
    if ($table === 'tags') {
        $stmt = $pdo->prepare("INSERT INTO $table (name, content_type, status, sort, addtime) VALUES (?, 'video', 1, 0, UNIX_TIMESTAMP())");
    } else {
        $stmt = $pdo->prepare("INSERT INTO $table (name, status, sort, addtime) VALUES (?, 1, 0, UNIX_TIMESTAMP())");
    }
    $stmt->execute([$name]);
    $newId = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'id' => $newId, 'name' => $name]);
    exit;
}

// ========== 以下是正常的页面逻辑（require header 后才输出 HTML） ==========
$page_title = "视频管理";
require "header.php";

// ----- 分页配置 -----
$perPage = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;

// ----- 批量操作 -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batch_action'])) {
    $ids = isset($_POST['video_ids']) ? array_map('intval', $_POST['video_ids']) : [];
    $action = $_POST['batch_action'];
    if (!empty($ids)) {
        switch ($action) {
            case 'set_category':
                $cid = intval($_POST['batch_cid']);
                $stmt = $pdo->prepare("UPDATE videos SET cid=? WHERE id IN (" . implode(',', $ids) . ")");
                $stmt->execute([$cid]);
                break;
            case 'set_theme':
                $theme = trim($_POST['batch_theme']);
                $stmt = $pdo->prepare("UPDATE videos SET theme=? WHERE id IN (" . implode(',', $ids) . ")");
                $stmt->execute([$theme]);
                break;
            case 'set_tags':
                $tags = trim($_POST['batch_tags']);
                $stmt = $pdo->prepare("UPDATE videos SET tags=? WHERE id IN (" . implode(',', $ids) . ")");
                $stmt->execute([$tags]);
                break;
            case 'set_hot':
                $val = intval($_POST['batch_hot'] ?? 1);
                $stmt = $pdo->prepare("UPDATE videos SET is_hot=? WHERE id IN (" . implode(',', $ids) . ")");
                $stmt->execute([$val]);
                break;
            case 'set_index':
                $val = intval($_POST['batch_index'] ?? 1);
                $stmt = $pdo->prepare("UPDATE videos SET show_on_index=? WHERE id IN (" . implode(',', $ids) . ")");
                $stmt->execute([$val]);
                break;
        }
        header("Location: videos.php?page=" . $page . "&msg=batch_done");
        exit;
    }
}

// ----- 单条新增/编辑（顶部表单） -----
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["title"]) && !isset($_POST['batch_action'])) {
    $id = intval($_POST["id"] ?? 0);
    $title = trim($_POST["title"]);
    $cover = trim($_POST["cover"] ?? "");
    $video_url = trim($_POST["video_url"] ?? "");
    $cid = intval($_POST["cid"] ?? 0);
    $tags = trim($_POST["tags"] ?? "");
    $theme = trim($_POST["theme"] ?? "");
    $actress = trim($_POST["actress"] ?? "");
    $detail_images = trim($_POST["detail_images"] ?? "");
    $show_on_index = isset($_POST["show_on_index"]) ? 1 : 0;
    $is_hot = isset($_POST["is_hot"]) ? 1 : 0;

    if ($title) {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE videos SET title=?, cover=?, video_url=?, cid=?, tags=?, theme=?, actress=?, detail_images=?, show_on_index=?, is_hot=? WHERE id=?");
            $stmt->execute([$title, $cover, $video_url, $cid, $tags, $theme, $actress, $detail_images, $show_on_index, $is_hot, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO videos (title, cover, video_url, cid, tags, theme, actress, detail_images, show_on_index, is_hot, addtime) VALUES (?,?,?,?,?,?,?,?,?,?,UNIX_TIMESTAMP())");
            $stmt->execute([$title, $cover, $video_url, $cid, $tags, $theme, $actress, $detail_images, $show_on_index, $is_hot]);
        }
        header("Location: videos.php");
        exit;
    }
}

if (isset($_GET["delete"])) {
    $pdo->prepare("DELETE FROM videos WHERE id=?")->execute([intval($_GET["delete"])]);
    header("Location: videos.php?page=" . $page);
    exit;
}

// ----- 编辑数据加载（顶部表单用） -----
$edit = [];
if (isset($_GET["edit"])) {
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE id=?");
    $stmt->execute([intval($_GET["edit"])]);
    $edit = $stmt->fetch() ?: [];
}
$edit["id"] = $edit["id"] ?? 0;
$edit["title"] = $edit["title"] ?? "";
$edit["cover"] = $edit["cover"] ?? "";
$edit["video_url"] = $edit["video_url"] ?? "";
$edit["cid"] = $edit["cid"] ?? 0;
$edit["tags"] = $edit["tags"] ?? "";
$edit["theme"] = $edit["theme"] ?? "";
$edit["actress"] = $edit["actress"] ?? "";
$edit["detail_images"] = $edit["detail_images"] ?? "";
$edit["show_on_index"] = $edit["show_on_index"] ?? 1;
$edit["is_hot"] = $edit["is_hot"] ?? 0;

// ----- 数据列表 -----
$categories = $pdo->query("SELECT id, name FROM categories WHERE id IN (34,35,36,37,38) ORDER BY id")->fetchAll();
$tagList = $pdo->query("SELECT id, name FROM tags WHERE content_type='video' AND status=1 ORDER BY sort")->fetchAll();
$fixedThemes = $pdo->query("SELECT name FROM themes WHERE status=1 ORDER BY sort, id")->fetchAll(PDO::FETCH_COLUMN);
$actressList = $pdo->query("SELECT name FROM actresses WHERE status=1 ORDER BY sort, id")->fetchAll(PDO::FETCH_COLUMN);

$totalStmt = $pdo->query("SELECT COUNT(*) FROM videos");
$totalVideos = $totalStmt->fetchColumn();
$totalPages = ceil($totalVideos / $perPage);

$stmt = $pdo->prepare("SELECT v.*, c.name as cat_name FROM videos v LEFT JOIN categories c ON v.cid = c.id ORDER BY v.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute();
$videos = $stmt->fetchAll();

$catName = "选择分类";
if ($edit["cid"] > 0) {
    foreach ($categories as $c) {
        if ($c["id"] == $edit["cid"]) { $catName = $c["name"]; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
<meta charset="UTF-8">
<title>视频管理</title>
<style>
/* ... 样式保持不变，与之前完整版相同 ... */
.form-group{margin-bottom:1rem}.form-group label{font-weight:600;display:block;margin-bottom:4px}
.form-control{width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.btn-primary{background:#2563eb;color:#fff;border:none;padding:8px 20px;border-radius:6px;cursor:pointer;font-weight:600}
.btn-sm{background:#6b7280;color:#fff;border:none;padding:4px 12px;border-radius:4px;cursor:pointer;font-size:12px}
.btn-danger{background:#dc2626;color:#fff;padding:4px 10px;border-radius:4px;font-size:12px;text-decoration:none}
.btn-success{background:#059669;color:#fff;padding:4px 12px;border-radius:4px;font-size:12px;border:none;cursor:pointer}
.btn-warning{background:#d97706;color:#fff;padding:4px 12px;border-radius:4px;font-size:12px;border:none;cursor:pointer}
.sel-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:#fff;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;font-size:14px}
.sel-btn:hover{border-color:#2563eb}
.sel-btn .arrow{font-size:10px;color:#9ca3af}
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.3);z-index:2000;align-items:center;justify-content:center}
.modal-overlay.show{display:flex}
.modal-box{background:#fff;border-radius:12px;padding:20px;max-width:600px;width:90%;max-height:80vh;overflow-y:auto}
.modal-box h3{margin-bottom:12px;font-size:16px}
.modal-grid{display:flex;flex-wrap:wrap;gap:8px}
.modal-item{padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer;background:#f3f4f6;border:1px solid transparent}
.modal-item:hover{background:#e5e7eb}
.modal-item.selected{background:#2563eb;color:#fff;border-color:#2563eb}
.modal-item.multi.selected{background:#059669;color:#fff}
.modal-actions{margin-top:16px;display:flex;gap:8px;justify-content:flex-end}
.upload-row{display:flex;gap:8px;align-items:center}
.upload-row input{flex:1}
.preview{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.preview img{width:80px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb}
.thumb{width:80px;height:60px;object-fit:cover;border-radius:4px}
.batch-bar{background:#f9fafb;padding:10px;margin-bottom:10px;border-radius:8px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.batch-bar select,.batch-bar input{height:36px;border:1px solid #d1d5db;border-radius:6px;padding:0 8px;font-size:14px}
.file-list{max-height:300px;overflow-y:auto;border:1px solid #e5e7eb;border-radius:8px;padding:8px}
.file-list .file-item{padding:6px;cursor:pointer;border-bottom:1px solid #f3f4f6}
.file-list .file-item:hover{background:#eff6ff}
.data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
.data-table th, .data-table td { padding: 8px 6px; border: 1px solid #e5e7eb; font-size: 13px; vertical-align: middle; }
.edit-row td { padding: 6px 4px; }
.edit-row input[type="text"], .edit-row select {
    width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 4px; box-sizing: border-box;
}
.edit-row .small-btn { padding: 4px 10px; font-size: 13px; }
.pagination { margin-top: 20px; display: flex; gap: 6px; align-items: center; }
.pagination a, .pagination span { padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px; }
.pagination a:hover { background: #eff6ff; }
.pagination .active { background: #2563eb; color: #fff; border-color: #2563eb; }
</style>
</head>
<body>
<div class="bg-white rounded-xl shadow p-6">
<h2 class="text-2xl font-bold mb-4">🎬 视频管理</h2>

<!-- 批量操作栏 -->
<form method="post" class="batch-bar" id="batchForm">
    <input type="hidden" name="page" value="<?=$page?>">
    <label><input type="checkbox" id="selectAll"> 全选本页</label>
    <select name="batch_action" id="batchAction">
        <option value="">-- 批量操作 --</option>
        <option value="set_category">设为分类</option>
        <option value="set_theme">设置主题</option>
        <option value="set_tags">设置标签</option>
        <option value="set_hot">设为热门/取消热门</option>
        <option value="set_index">设置首页推荐</option>
    </select>
    <div id="batchParam" style="display:none; display:flex; gap:8px; align-items:center;">
        <select name="batch_cid" id="batchCid" style="display:none;">
            <?php foreach($categories as $c): ?>
            <option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="batch_theme" id="batchTheme" placeholder="主题,逗号分隔" style="display:none;">
        <input type="text" name="batch_tags" id="batchTags" placeholder="标签,逗号分隔" style="display:none;">
        <select name="batch_hot" id="batchHot" style="display:none;">
            <option value="1">热门</option>
            <option value="0">取消热门</option>
        </select>
        <select name="batch_index" id="batchIndex" style="display:none;">
            <option value="1">显示</option>
            <option value="0">隐藏</option>
        </select>
    </div>
    <button type="submit" class="btn-primary" onclick="return confirmBatch()">执行</button>
</form>

<!-- 顶部新增/编辑表单 -->
<form method="post" enctype="multipart/form-data" class="bg-gray-50 p-4 rounded-lg mb-6" id="editForm">
    <input type="hidden" name="id" value="<?=$edit["id"]?>">
    <input type="hidden" name="cid" id="cidInput" value="<?=$edit["cid"]?>">
    <input type="hidden" name="theme" id="themeInput" value="<?=htmlspecialchars($edit["theme"])?>">
    <input type="hidden" name="tags" id="tagsInput" value="<?=htmlspecialchars($edit["tags"])?>">
    <input type="hidden" name="actress" id="actressInput" value="<?=htmlspecialchars($edit["actress"])?>">

    <div class="form-group"><label>视频标题 *</label><input type="text" name="title" class="form-control" value="<?=htmlspecialchars($edit["title"])?>" required></div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="form-group">
            <label>视频文件</label>
            <div class="upload-row">
                <input type="text" name="video_url" id="videoUrl" class="form-control" value="<?=htmlspecialchars($edit["video_url"])?>">
                <button type="button" class="btn-primary" onclick="document.getElementById('videoUpload').click()">📤 上传</button>
                <button type="button" class="btn-warning" onclick="openFileBrowser('video')">📂 浏览</button>
            </div>
            <input type="file" id="videoUpload" accept="video/*" style="display:none" onchange="uploadFile(this, 'video')">
            <div id="videoProgress" style="margin-top:4px;"></div>
        </div>
        <div class="form-group">
            <label>封面图</label>
            <div class="upload-row">
                <input type="text" name="cover" id="coverUrl" class="form-control" value="<?=htmlspecialchars($edit["cover"])?>">
                <button type="button" class="btn-primary" onclick="document.getElementById('coverUpload').click()">📤 上传</button>
                <button type="button" class="btn-warning" onclick="openFileBrowser('cover')">📂 浏览</button>
            </div>
            <input type="file" id="coverUpload" accept="image/*" style="display:none" onchange="uploadFile(this, 'cover')">
            <div id="coverProgress" style="margin-top:4px;"></div>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-4">
        <div class="form-group"><label>分类</label><div class="sel-btn" onclick="openModal('cat')"><span id="catLabel"><?=htmlspecialchars($catName)?></span><span class="arrow">▼</span></div></div>
        <div class="form-group"><label>演员（多选）</label><div class="sel-btn" onclick="openModal('actress')"><span id="actressLabel"><?=htmlspecialchars($edit["actress"] ?: "选择演员")?></span><span class="arrow">▼</span></div></div>
        <div class="form-group"><label>主题（多选）</label><div class="sel-btn" onclick="openModal('theme')"><span id="themeLabel"><?=htmlspecialchars($edit["theme"] ?: "选择主题")?></span><span class="arrow">▼</span></div></div>
        <div class="form-group"><label>标签（多选）</label><div class="sel-btn" onclick="openModal('tag')"><span id="tagLabel"><?=htmlspecialchars($edit["tags"] ?: "选择标签")?></span><span class="arrow">▼</span></div></div>
    </div>
    <div class="form-group mt-2">
        <label><input type="checkbox" name="show_on_index" value="1" <?= ($edit["show_on_index"] == 1) ? "checked" : "" ?>> 推送到落地页</label>
        <label style="margin-left:20px;"><input type="checkbox" name="is_hot" value="1" <?= ($edit["is_hot"] == 1) ? "checked" : "" ?>> 🔥 热门推荐</label>
    </div>
    <button type="submit" class="btn-primary mt-4"><?=$edit["id"]?"更新":"发布"?>视频</button>
</form>

<!-- 模态框（标签/主题/演员/分类选择） -->
<div class="modal-overlay" id="modalOverlay" onclick="closeModal()">
    <div class="modal-box" onclick="event.stopPropagation()">
        <h3 id="modalTitle"></h3>
        <div class="modal-grid" id="modalGrid"></div>
        <div style="display:flex; gap:8px; margin-top:12px;">
            <input type="text" id="newItemInput" placeholder="输入新名称" style="flex:1">
            <button type="button" class="btn-primary" onclick="addNewItem()">添加并选择</button>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn-sm" onclick="closeModal()">取消</button>
            <button type="button" class="btn-primary" onclick="confirmModal()">确定</button>
        </div>
    </div>
</div>

<!-- 文件浏览器模态框 -->
<div class="modal-overlay" id="fileBrowserOverlay" onclick="closeFileBrowser()">
    <div class="modal-box" onclick="event.stopPropagation()">
        <h3>📂 选择服务器文件</h3>
        <div class="file-list" id="fileList">加载中...</div>
        <div class="modal-actions">
            <button type="button" class="btn-sm" onclick="closeFileBrowser()">取消</button>
            <button type="button" class="btn-primary" onclick="selectFileFromBrowser()">使用选中</button>
        </div>
    </div>
</div>

<!-- 视频列表 -->
<form id="listForm">
<table class="data-table mt-6">
<thead><tr><th style="width:30px"><input type="checkbox" class="video-check" data-id="all" onchange="toggleAll(this)"></th><th>封面</th><th>标题</th><th>分类</th><th>主题</th><th>演员</th><th>标签</th><th>落地页</th><th>热门</th><th style="width:100px">操作</th></tr></thead>
<tbody>
<?php foreach($videos as $v): ?>
<tr id="row-<?=$v['id']?>" data-video-id="<?=$v['id']?>">
    <td><input type="checkbox" class="video-check" name="video_ids[]" value="<?=$v['id']?>"></td>
    <td class="cell-cover"><?php if($v["cover"]): ?><img src="<?=htmlspecialchars($v["cover"])?>" class="thumb"><?php endif; ?></td>
    <td class="cell-title"><?=htmlspecialchars($v["title"])?></td>
    <td class="cell-cat"><?=htmlspecialchars($v["cat_name"]??"-")?></td>
    <td class="cell-theme"><?=htmlspecialchars($v["theme"]??"-")?></td>
    <td class="cell-actress"><?=htmlspecialchars($v["actress"]??"-")?></td>
    <td class="cell-tags"><?=htmlspecialchars($v["tags"]??"-")?></td>
    <td class="cell-index"><?=($v["show_on_index"]??1)?"✅":""?></td>
    <td class="cell-hot"><?=($v["is_hot"]??0)?"🔥":""?></td>
    <td>
        <a href="javascript:void(0)" onclick="editRow(<?=$v['id']?>)" class="btn-sm">✏️</a>
        <a href="?delete=<?=$v['id']?>&page=<?=$page?>" onclick="return confirm('确定删除？')" class="btn-danger">删</a>
    </td>
</tr>
<?php endforeach; ?>
<?php if (empty($videos)): ?>
<tr><td colspan="10" style="text-align:center; color:#999;">暂无视频</td></tr>
<?php endif; ?>
</tbody>
</table>
</form>

<!-- 分页 -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=<?=$page-1?>">上一页</a>
    <?php endif; ?>
    <?php
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($i = $start; $i <= $end; $i++):
    ?>
        <?php if ($i == $page): ?>
            <span class="active"><?=$i?></span>
        <?php else: ?>
            <a href="?page=<?=$i?>"><?=$i?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?>
        <a href="?page=<?=$page+1?>">下一页</a>
    <?php endif; ?>
</div>
<?php endif; ?>
</div>

<script>
// ==================== 全局数据 ====================
var catData = <?=json_encode(array_values(array_map(function($c){return ["name"=>$c["name"],"id"=>$c["id"]];},$categories)))?>;
var themeData = <?=json_encode($fixedThemes)?>;
var actressData = <?=json_encode($actressList)?>;
var tagData = <?=json_encode(array_column($tagList, 'name'))?>;

// ==================== 上传功能 ====================
function uploadFile(input, type) {
    var file = input.files[0];
    if(!file) return;
    var formData = new FormData();
    formData.append(type === 'video' ? 'video_file' : 'cover_file', file);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'videos.php', true);
    var progressId = type === 'video' ? 'videoProgress' : 'coverProgress';
    var urlInputId = type === 'video' ? 'videoUrl' : 'coverUrl';
    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            var percent = Math.round((e.loaded / e.total) * 100);
            document.getElementById(progressId).innerHTML = '上传中 ' + percent + '%';
        }
    };
    xhr.onload = function() {
        if (xhr.status === 200) {
            try {
                var res = JSON.parse(xhr.responseText);
                if (res.success) {
                    document.getElementById(urlInputId).value = res.url;
                    document.getElementById(progressId).innerHTML = '<span style="color:green">上传成功</span>';
                } else {
                    document.getElementById(progressId).innerHTML = '<span style="color:red">' + (res.error || '上传失败') + '</span>';
                }
            } catch(e) {
                document.getElementById(progressId).innerHTML = '<span style="color:red">返回错误</span>';
            }
        }
    };
    xhr.send(formData);
}

// ==================== 文件浏览器 ====================
var fileBrowserType = 'video';
var selectedFilePath = '';
function openFileBrowser(type) {
    fileBrowserType = type;
    document.getElementById('fileBrowserOverlay').classList.add('show');
    document.getElementById('fileList').innerHTML = '加载中...';
    var xhr = new XMLHttpRequest();
    xhr.open('GET', 'videos.php?action=browse_files&type=' + type, true);
    xhr.onload = function() {
        if (xhr.status === 200) {
            document.getElementById('fileList').innerHTML = xhr.responseText;
            var items = document.querySelectorAll('#fileList .file-item');
            items.forEach(function(item) {
                item.addEventListener('click', function() {
                    items.forEach(i => i.style.background = '');
                    this.style.background = '#eff6ff';
                    selectedFilePath = this.getAttribute('data-path');
                });
            });
        }
    };
    xhr.send();
}
function closeFileBrowser() {
    document.getElementById('fileBrowserOverlay').classList.remove('show');
}
function selectFileFromBrowser() {
    if (selectedFilePath) {
        var urlInputId = fileBrowserType === 'video' ? 'videoUrl' : 'coverUrl';
        document.getElementById(urlInputId).value = selectedFilePath;
    }
    closeFileBrowser();
}

// ==================== 行内编辑 ====================
var editingRowId = null;
function editRow(id) {
    if (editingRowId) cancelEdit(editingRowId);
    editingRowId = id;

    var row = document.getElementById('row-' + id);
    var title = row.querySelector('.cell-title').innerText;
    var cover = row.querySelector('.cell-cover img') ? row.querySelector('.cell-cover img').getAttribute('src') : '';
    var catText = row.querySelector('.cell-cat').innerText;
    var themeText = row.querySelector('.cell-theme').innerText;
    var actressText = row.querySelector('.cell-actress').innerText;
    var tagsText = row.querySelector('.cell-tags').innerText;
    var showIndex = row.querySelector('.cell-index').innerText.trim() === '✅';
    var isHot = row.querySelector('.cell-hot').innerText.trim() === '🔥';

    var html = `
        <td><input type="checkbox" class="video-check" value="${id}" disabled></td>
        <td><input type="text" name="cover" value="${escapeHtml(cover)}" style="width:120px"></td>
        <td><input type="text" name="title" value="${escapeHtml(title)}" style="width:200px"></td>
        <td><select name="cid" style="width:100px">${catData.map(c => `<option value="${c.id}" ${c.name===catText?'selected':''}>${c.name}</option>`).join('')}</select></td>
        <td>
            <div style="display:flex; gap:4px;">
                <input type="text" name="theme" value="${escapeHtml(themeText)}" id="theme-input-${id}" style="flex:1; min-width:120px;">
                <button type="button" class="small-btn" onclick="openModalFor('theme', 'theme-input-${id}')">选</button>
            </div>
        </td>
        <td>
            <div style="display:flex; gap:4px;">
                <input type="text" name="actress" value="${escapeHtml(actressText)}" id="actress-input-${id}" style="flex:1; min-width:120px;">
                <button type="button" class="small-btn" onclick="openModalFor('actress', 'actress-input-${id}')">选</button>
            </div>
        </td>
        <td>
            <div style="display:flex; gap:4px;">
                <input type="text" name="tags" value="${escapeHtml(tagsText)}" id="tags-input-${id}" style="flex:1; min-width:120px;">
                <button type="button" class="small-btn" onclick="openModalFor('tag', 'tags-input-${id}')">选</button>
            </div>
        </td>
        <td><input type="checkbox" name="show_on_index" ${showIndex?'checked':''}></td>
        <td><input type="checkbox" name="is_hot" ${isHot?'checked':''}></td>
        <td>
            <button class="btn-success small-btn" onclick="saveRow(${id})">💾</button>
            <button class="btn-sm small-btn" onclick="cancelEdit(${id})">取消</button>
        </td>
    `;
    row.innerHTML = html;
}

function cancelEdit(id) {
    location.reload();
}

function saveRow(id) {
    var row = document.getElementById('row-' + id);
    var title = row.querySelector('input[name="title"]').value;
    var cover = row.querySelector('input[name="cover"]').value;
    var cid = row.querySelector('select[name="cid"]').value;
    var theme = row.querySelector('input[name="theme"]').value;
    var actress = row.querySelector('input[name="actress"]').value;
    var tags = row.querySelector('input[name="tags"]').value;
    var show_on_index = row.querySelector('input[name="show_on_index"]').checked ? 1 : 0;
    var is_hot = row.querySelector('input[name="is_hot"]').checked ? 1 : 0;

    var payload = {
        id: id,
        title: title,
        cover: cover,
        video_url: '',
        cid: parseInt(cid),
        theme: theme,
        actress: actress,
        tags: tags,
        show_on_index: show_on_index,
        is_hot: is_hot
    };

    fetch('videos.php?action=save_row', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('保存失败: ' + (data.error || '未知错误'));
        }
    })
    .catch(err => alert('网络错误: ' + err.message));
}

// ==================== 模态框（支持新增） ====================
var modalType = "";
var targetInputId = "";
function openModalFor(type, inputId) {
    modalType = type;
    targetInputId = inputId;
    document.getElementById('modalTitle').innerText = 
        type==='theme' ? '选择主题' : (type==='actress' ? '选择演员' : '选择标签');
    document.getElementById('newItemInput').value = '';

    var data = type==='theme' ? themeData : (type==='actress' ? actressData : tagData);
    var grid = document.getElementById('modalGrid');
    grid.innerHTML = '';
    var currentVal = document.getElementById(inputId).value;
    var currentNames = currentVal.split(',').map(s => s.trim()).filter(Boolean);

    data.forEach(function(name) {
        var el = document.createElement('div');
        el.className = 'modal-item multi' + (currentNames.indexOf(name)>=0 ? ' selected' : '');
        el.textContent = name;
        el.onclick = function() { this.classList.toggle('selected'); };
        grid.appendChild(el);
    });
    document.getElementById('modalOverlay').classList.add('show');
}

function closeModal() {
    document.getElementById('modalOverlay').classList.remove('show');
}

function confirmModal() {
    var grid = document.getElementById('modalGrid');
    var selected = [];
    grid.querySelectorAll('.modal-item.selected').forEach(function(el) {
        selected.push(el.textContent);
    });
    if (targetInputId) {
        document.getElementById(targetInputId).value = selected.join(',');
    }
    closeModal();
}

function addNewItem() {
    var newName = document.getElementById('newItemInput').value.trim();
    if (!newName) return alert('请输入名称');
    var tableMap = { theme: 'themes', actress: 'actresses', tag: 'tags' };
    var table = tableMap[modalType];
    if (!table) return;

    var formData = new FormData();
    formData.append('name', newName);

    fetch('videos.php?action=add_item&table=' + table, {
        method: 'POST',
        body: formData
    })
    .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(data => {
        if (data.success) {
            if (modalType === 'theme') themeData.push(newName);
            else if (modalType === 'actress') actressData.push(newName);
            else tagData.push(newName);
            openModalFor(modalType, targetInputId);
            var items = document.querySelectorAll('#modalGrid .modal-item');
            items.forEach(function(item) {
                if (item.textContent === newName) item.classList.add('selected');
            });
        } else {
            alert('添加失败: ' + (data.error || '未知错误'));
        }
    })
    .catch(err => alert('网络错误: ' + err.message));
}

// ==================== 批量操作 ====================
function toggleAll(source) {
    var checkboxes = document.querySelectorAll('.video-check');
    for (var i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = source.checked;
    }
}
function confirmBatch() {
    var action = document.getElementById('batchAction').value;
    if (!action) { alert('请选择批量操作'); return false; }
    var checked = document.querySelectorAll('input[name="video_ids[]"]:checked');
    if (checked.length === 0) { alert('请至少选择一个视频'); return false; }
    var batchForm = document.getElementById('batchForm');
    var existing = batchForm.querySelectorAll('input[name="video_ids[]"]');
    existing.forEach(function(el) { el.remove(); });
    checked.forEach(function(cb) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'video_ids[]';
        input.value = cb.value;
        batchForm.appendChild(input);
    });
    return true;
}
document.getElementById('batchAction').addEventListener('change', function() {
    var v = this.value;
    document.getElementById('batchCid').style.display = (v === 'set_category') ? '' : 'none';
    document.getElementById('batchTheme').style.display = (v === 'set_theme') ? '' : 'none';
    document.getElementById('batchTags').style.display = (v === 'set_tags') ? '' : 'none';
    document.getElementById('batchHot').style.display = (v === 'set_hot') ? '' : 'none';
    document.getElementById('batchIndex').style.display = (v === 'set_index') ? '' : 'none';
    if (v) {
        document.getElementById('batchParam').style.display = 'flex';
    } else {
        document.getElementById('batchParam').style.display = 'none';
    }
});

// 工具函数
function escapeHtml(text) {
    return text.replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}
</script>
</body>
</html>
<?php require "footer.php"; ?>