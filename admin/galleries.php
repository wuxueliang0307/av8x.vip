<?php
$page_title = '图集管理';
require 'header.php';

// 只获取图库分类
$categories = $pdo->query("SELECT id, name FROM categories WHERE category_type = 'gallery' ORDER BY sort, id")->fetchAll();
// 主题（通用）
$fixedThemes = $pdo->query("SELECT name FROM themes WHERE status=1 ORDER BY sort, id")->fetchAll(PDO::FETCH_COLUMN);
// 标签分组（保留原分组逻辑，批量操作仍用分组）
$tagGroups = $pdo->query("SELECT DISTINCT group_name FROM tags WHERE content_type='gallery' AND status=1 AND group_name IS NOT NULL AND group_name != '' ORDER BY sort, group_name")->fetchAll();
$tagsByGroup = [];
foreach ($tagGroups as $group) {
    $stmt = $pdo->prepare("SELECT id, name FROM tags WHERE group_name = ? AND content_type='gallery' AND status=1 ORDER BY sort");
    $stmt->execute([$group['group_name']]);
    $tagsByGroup[$group['group_name']] = $stmt->fetchAll();
}
// 扁平标签名称列表（弹窗用）
$tagNames = $pdo->query("SELECT name FROM tags WHERE content_type='gallery' AND status=1 ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN);

// ========== 快速创建图集（多图上传） ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_create'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $cid = intval($_POST['cid'] ?? 0);
    $theme = isset($_POST['theme']) && is_array($_POST['theme']) ? implode(',', $_POST['theme']) : '';
    $tags = isset($_POST['tags']) && is_array($_POST['tags']) ? implode(',', $_POST['tags']) : '';
    $coverIndex = intval($_POST['cover_index'] ?? 0);
    $error = null;

    if (empty($title)) {
        $error = "图集标题不能为空";
    } elseif (empty($_FILES['images']['tmp_name'][0])) {
        $error = "请至少选择一张图片";
    } else {
        $uploadDir = dirname(__DIR__) . '/uploads/gallery';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        $imageUrls = [];
        $count = 0;
        foreach ($_FILES['images']['tmp_name'] as $idx => $tmpName) {
            if ($_FILES['images']['error'][$idx] !== UPLOAD_ERR_OK) continue;
            $ext = strtolower(pathinfo($_FILES['images']['name'][$idx], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) continue;
            $newName = uniqid('img_') . '.' . $ext;
            if (move_uploaded_file($tmpName, $uploadDir . '/' . $newName)) {
                $imageUrls[] = '/uploads/gallery/' . $newName;
                $count++;
                if ($count >= 100) break;
            }
        }
        if (empty($imageUrls)) {
            $error = "没有有效图片被上传";
        } else {
            $coverUrl = $imageUrls[$coverIndex] ?? ($imageUrls[0] ?? '');
            $stmt = $pdo->prepare("INSERT INTO galleries (title, description, cover, cid, theme, tags, addtime) VALUES (?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
            $stmt->execute([$title, $description, $coverUrl, $cid, $theme, $tags]);
            $gid = $pdo->lastInsertId();
            foreach ($imageUrls as $sort => $url) {
                $pdo->prepare("INSERT INTO gallery_images (gid, image_url, sort) VALUES (?, ?, ?)")->execute([$gid, $url, $sort]);
            }
            $success = "图集创建成功，共上传 " . count($imageUrls) . " 张图片";
        }
    }
}

// ========== ZIP 批量导入 ==========
if (isset($_POST['batch_import_zip']) && !empty($_FILES['zip_file']['tmp_name'])) {
    $zip = new ZipArchive;
    if ($zip->open($_FILES['zip_file']['tmp_name']) === TRUE) {
        $uploadDir = dirname(__DIR__) . '/uploads/gallery';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $count = 0;
        $folders = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            $parts = explode('/', $filename);
            if (count($parts) >= 2) {
                $folder = $parts[0];
                $file = end($parts);
                if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file)) {
                    $folders[$folder][] = ['index' => $i, 'name' => $file, 'path' => $filename];
                }
            }
        }
        foreach ($folders as $folder => $files) {
            $imageUrls = [];
            foreach ($files as $f) {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                $newName = uniqid('img_') . '.' . $ext;
                copy('zip://' . $_FILES['zip_file']['tmp_name'] . '#' . $f['path'], $uploadDir . '/' . $newName);
                $imageUrls[] = '/uploads/gallery/' . $newName;
            }
            if (count($imageUrls) >= 2) {
                $stmt = $pdo->prepare("INSERT INTO galleries (title, cover, cid, theme, tags, addtime) VALUES (?, ?, 0, '', '', UNIX_TIMESTAMP())");
                $stmt->execute([$folder, $imageUrls[0]]);
                $gid = $pdo->lastInsertId();
                foreach ($imageUrls as $sort => $url) {
                    $pdo->prepare("INSERT INTO gallery_images (gid, image_url, sort) VALUES (?, ?, ?)")->execute([$gid, $url, $sort]);
                }
                $count++;
            }
        }
        $zip->close();
        header("Location: galleries.php?msg=" . urlencode("成功导入 $count 个图集"));
        exit;
    }
}

// ========== CSV 批量导入 ==========
if (isset($_POST['batch_import']) && !empty($_FILES['csv_file']['tmp_name'])) {
    $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
    $count = 0;
    while (($row = fgetcsv($handle)) !== false) {
        $title = trim($row[0] ?? '');
        $cover = trim($row[1] ?? '');
        if ($title) {
            $pdo->prepare("INSERT INTO galleries (title, cover, cid, theme, tags, addtime) VALUES (?, ?, 0, '', '', UNIX_TIMESTAMP())")->execute([$title, $cover]);
            $count++;
        }
    }
    fclose($handle);
    header("Location: galleries.php?msg=" . urlencode("成功导入 $count 个图集"));
    exit;
}

// ========== 单个添加/编辑 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['single'])) {
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $cover = trim($_POST['cover'] ?? '');
    $cid = intval($_POST['cid'] ?? 0);
    $theme = isset($_POST['theme']) && is_array($_POST['theme']) ? implode(',', $_POST['theme']) : '';
    $tags = isset($_POST['tags']) && is_array($_POST['tags']) ? implode(',', $_POST['tags']) : '';
    
    if (!empty($_FILES['cover_file']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $dir = dirname(__DIR__) . '/uploads/gallery';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = uniqid('gallery_') . '.' . $ext;
            move_uploaded_file($_FILES['cover_file']['tmp_name'], $dir . '/' . $name);
            $cover = '/uploads/gallery/' . $name;
        }
    }
    
    if ($id) {
        $pdo->prepare("UPDATE galleries SET title=?, description=?, cover=?, cid=?, theme=?, tags=? WHERE id=?")->execute([$title, $description, $cover, $cid, $theme, $tags, $id]);
    } else {
        $pdo->prepare("INSERT INTO galleries (title, description, cover, cid, theme, tags, addtime) VALUES (?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())")->execute([$title, $description, $cover, $cid, $theme, $tags]);
        $id = $pdo->lastInsertId();
    }
    header("Location: galleries.php");
    exit;
}

// 批量删除
if (isset($_POST['batch_delete']) && isset($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("DELETE FROM gallery_images WHERE gid IN ($placeholders)")->execute($ids);
    $pdo->prepare("DELETE FROM galleries WHERE id IN ($placeholders)")->execute($ids);
    header("Location: galleries.php");
    exit;
}

// 批量改分类
if (isset($_POST['batch_edit_cat']) && isset($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $newCid = intval($_POST['batch_cid']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE galleries SET cid = ? WHERE id IN ($placeholders)")->execute(array_merge([$newCid], $ids));
    header("Location: galleries.php");
    exit;
}

// 批量改标签（现在提交的是名称数组）
if (isset($_POST['batch_edit_tags']) && isset($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $newTags = isset($_POST['batch_tags']) && is_array($_POST['batch_tags']) ? implode(',', $_POST['batch_tags']) : '';
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE galleries SET tags = ? WHERE id IN ($placeholders)")->execute(array_merge([$newTags], $ids));
    header("Location: galleries.php");
    exit;
}

// 删除单个
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM gallery_images WHERE gid=?")->execute([$id]);
    $pdo->prepare("DELETE FROM galleries WHERE id=?")->execute([$id]);
    header("Location: galleries.php");
    exit;
}

$galleries = $pdo->query("SELECT g.*, (SELECT COUNT(*) FROM gallery_images WHERE gid=g.id) as img_count FROM galleries g ORDER BY g.id DESC")->fetchAll();
$edit = null;
$selectedTheme = [];
$selectedTags = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM galleries WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
    if ($edit) {
        $selectedTheme = $edit['theme'] ? explode(',', $edit['theme']) : [];
        $selectedTags = $edit['tags'] ? explode(',', $edit['tags']) : [];
    }
}
// 分类当前名称
$catName = '未分类';
if ($edit && $edit['cid']) {
    foreach ($categories as $cat) {
        if ($cat['id'] == $edit['cid']) { $catName = $cat['name']; break; }
    }
}
?>
<style>
.sel-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; cursor: pointer; background: #fff; min-width: 120px; justify-content: space-between; }
.sel-btn .arrow { font-size: 10px; color: #9ca3af; }
.selected-tags { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; }
.selected-tags span { display: inline-flex; align-items: center; background: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 12px; font-size: 12px; }
.selected-tags .x { margin-left: 4px; cursor: pointer; font-weight: bold; }
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.3);z-index:1000;align-items:center;justify-content:center}
.modal-overlay.show{display:flex}
.modal-box{background:#fff;border-radius:12px;padding:20px;max-width:500px;width:90%;max-height:70vh;overflow-y:auto}
.modal-box h3{margin-bottom:12px;font-size:16px}
.modal-grid{display:flex;flex-wrap:wrap;gap:8px}
.modal-item{padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer;background:#f3f4f6;border:1px solid transparent;transition:0.2s;user-select:none}
.modal-item:hover{background:#e5e7eb}
.modal-item.selected{background:#2563eb;color:#fff;border-color:#2563eb}
.modal-item.multi.selected{background:#059669;color:#fff}
.modal-actions{margin-top:16px;display:flex;gap:8px;justify-content:flex-end}
/* 原有样式保留 */
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1000}
.modal-content{background:#fff;border-radius:16px;width:700px;max-width:90%;padding:24px;max-height:80vh;overflow-y:auto}
.batch-section{background:#f3f4f6;border-radius:0.75rem;padding:1rem;margin-bottom:1.5rem}
.batch-bar{position:sticky;bottom:0;background:white;padding:0.75rem;border-top:1px solid #ccc;display:flex;flex-wrap:wrap;gap:1rem;align-items:center}
.data-table th,.data-table td{padding:0.5rem}
</style>

<div class="bg-white rounded-xl shadow p-6">
    <?php if (isset($_GET['msg'])): ?><div class="mb-4 p-3 bg-green-100 text-green-700 rounded"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>
    <?php if (isset($error)): ?><div class="mb-4 p-3 bg-red-100 text-red-700 rounded"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (isset($success)): ?><div class="mb-4 p-3 bg-green-100 text-green-700 rounded"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <!-- 快速创建 -->
    <div class="batch-section">
        <h3 class="text-lg font-semibold mb-2">📸 快速创建图集（多图上传）</h3>
        <form method="POST" enctype="multipart/form-data" id="quickForm">
            <input type="hidden" name="quick_create" value="1">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium">图集标题 *</label><input type="text" name="title" class="form-control" required></div>
                <div><label class="block text-sm font-medium">分类</label><select name="cid" class="form-control"><option value="0">未分类</option><?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-span-2"><label class="block text-sm font-medium">描述</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                <div><label class="block text-sm font-medium">标签（多选）</label>
                <?php foreach ($tagsByGroup as $groupName => $tags): ?>
                <div class="mb-2"><div class="text-xs font-bold"><?= $groupName ?></div><?php foreach ($tags as $tag): ?><label class="mr-2"><input type="checkbox" name="tags[]" value="<?= htmlspecialchars($tag['name']) ?>"> <?= htmlspecialchars($tag['name']) ?></label><?php endforeach; ?></div>
                <?php endforeach; ?>
                </div>
                <div><label class="block text-sm font-medium">选择图片（最多100张）</label><input type="file" name="images[]" accept="image/*" multiple class="form-control" onchange="updateCoverSelect(this)"></div>
                <div><label class="block text-sm font-medium">封面图片</label><select name="cover_index" id="coverSelect" class="form-control"><option value="0">请先选择图片</option></select></div>
            </div>
            <button type="submit" class="btn-primary mt-3">创建图集</button>
        </form>
    </div>

    <!-- ZIP 导入 -->
    <div class="batch-section">
        <h3 class="text-lg font-semibold mb-2">📦 ZIP 批量导入</h3>
        <form method="POST" enctype="multipart/form-data" class="flex gap-3 items-end">
            <div><label class="block text-sm">ZIP文件</label><input type="file" name="zip_file" accept=".zip" required class="border rounded p-1"></div>
            <button type="submit" name="batch_import_zip" value="1" class="bg-green-600 text-white px-3 py-1 rounded">导入ZIP</button>
        </form>
    </div>
    
    <!-- CSV 导入 -->
    <div class="batch-section">
        <h3 class="text-lg font-semibold mb-2">📄 CSV 批量导入</h3>
        <form method="POST" enctype="multipart/form-data" class="flex gap-3 items-end">
            <div><label class="block text-sm">CSV文件</label><input type="file" name="csv_file" accept=".csv" required class="border rounded p-1"></div>
            <button type="submit" name="batch_import" value="1" class="bg-green-600 text-white px-3 py-1 rounded">导入CSV</button>
        </form>
    </div>
    
    <div class="flex justify-between items-center mb-4">
        <button class="bg-blue-600 text-white px-4 py-2 rounded" onclick="openEditModal()">+ 添加图集（单个）</button>
    </div>
    
    <form method="post" id="batchForm">
    <table class="data-table">
        <thead>
            <tr><th><input type="checkbox" id="selectAll"></th><th>ID</th><th>封面</th><th>标题</th><th>图片数</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php foreach($galleries as $g):?>
        <tr>
            <td class="w-10"><input type="checkbox" name="ids[]" value="<?= $g['id'] ?>"></td>
            <td><?= $g['id'] ?></td>
            <td><?php if($g['cover']):?><img src="<?=htmlspecialchars($g['cover'])?>" class="w-12 h-12 object-cover rounded"><?php endif;?></td>
            <td><?= htmlspecialchars($g['title']) ?></td>
            <td><?= $g['img_count'] ?></td>
            <td><a href="gallery_images.php?gid=<?=$g['id']?>" class="text-green-600 mr-2">管理图片</a>
                <a href="?edit=<?=$g['id']?>" class="text-blue-600 mr-2">编辑</a>
                <a href="?delete=<?=$g['id']?>" onclick="return confirm('确定删除？')" class="text-red-600">删除</a>
            </td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <div class="batch-bar">
        <span class="text-sm font-medium">批量操作：</span>
        <button type="submit" name="batch_delete" class="bg-red-600 text-white px-3 py-1 rounded" onclick="return confirm('确定删除选中的图集及其所有图片？')">批量删除</button>
        <select name="batch_cid" class="border rounded px-2 py-1 text-sm">
            <option value="0">移动到分类...</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="batch_edit_cat" class="bg-blue-600 text-white px-3 py-1 rounded">批量改分类</button>
        <div>
            <?php foreach ($tagsByGroup as $groupName => $tags): ?>
            <div class="inline-block mr-2">
                <span class="text-xs text-gray-600"><?= $groupName ?>:</span>
                <select name="batch_tags[]" multiple class="text-sm border rounded px-1">
                    <option value="">(无)</option>
                    <?php foreach ($tags as $tag): ?>
                    <option value="<?= htmlspecialchars($tag['name']) ?>"><?= htmlspecialchars($tag['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" name="batch_edit_tags" class="bg-blue-600 text-white px-3 py-1 rounded">批量改标签</button>
    </div>
    </form>
</div>

<!-- 单个添加/编辑模态框 -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <h3><?=isset($_GET['edit'])?'编辑图集':'添加图集'?></h3>
        <form method="POST" enctype="multipart/form-data" id="singleForm">
            <input type="hidden" name="single" value="1">
            <input type="hidden" name="id" value="<?=$edit['id']??''?>">
            <div class="form-group"><label>标题</label><input type="text" name="title" class="form-control" required value="<?=htmlspecialchars($edit['title']??'')?>"></div>
            <div class="form-group"><label>描述</label><textarea name="description" rows="3" class="form-control"><?=htmlspecialchars($edit['description']??'')?></textarea></div>
            <div class="form-group"><label>封面图片</label><input type="file" name="cover_file" accept="image/*"></div>
            <div class="form-group"><label>或封面URL</label><input type="text" name="cover" class="form-control" value="<?=htmlspecialchars($edit['cover']??'')?>"></div>
            
            <div class="form-group"><label>分类</label><div class="sel-btn" onclick="openModal('cat')"><span id="catLabel"><?=htmlspecialchars($catName)?></span><span class="arrow">▼</span></div><input type="hidden" name="cid" id="cidInput" value="<?=$edit['cid']??0?>"></div>
            
            <div class="form-group"><label>主题（多选）</label><div class="sel-btn" onclick="openModal('theme')"><span id="themeLabel"><?=htmlspecialchars($edit['theme'] ?: '选择主题')?></span><span class="arrow">▼</span></div><div class="selected-tags" id="themeDisplay"><?php if($selectedTheme): foreach($selectedTheme as $t): if(trim($t)): ?><span><?=htmlspecialchars(trim($t))?> <b class="x" onclick="removeItem('theme','<?=htmlspecialchars(trim($t))?>')">&times;</b></span><?php endif; endforeach; endif; ?></div><input type="hidden" name="theme" id="themeInput" value="<?=htmlspecialchars($edit['theme']??'')?>"></div>
            
            <div class="form-group"><label>标签（多选）</label><div class="sel-btn" onclick="openModal('tag')"><span id="tagLabel"><?=htmlspecialchars($edit['tags'] ?: '选择标签')?></span><span class="arrow">▼</span></div><div class="selected-tags" id="tagDisplay"><?php if($selectedTags): foreach($selectedTags as $t): if(trim($t)): ?><span><?=htmlspecialchars(trim($t))?> <b class="x" onclick="removeItem('tag','<?=htmlspecialchars(trim($t))?>')">&times;</b></span><?php endif; endforeach; endif; ?></div><input type="hidden" name="tags" id="tagsInput" value="<?=htmlspecialchars($edit['tags']??'')?>"></div>
            
            <button type="submit" class="btn-primary">保存</button>
            <button type="button" onclick="closeEditModal()" class="bg-gray-300 px-4 py-2 rounded ml-2">取消</button>
        </form>
    </div>
</div>

<!-- 弹窗选择器 -->
<div class="modal-overlay" id="modalOverlay" onclick="closeModal()"><div class="modal-box" id="modalBox" onclick="event.stopPropagation()"><h3 id="modalTitle"></h3><div class="modal-grid" id="modalGrid"></div><div class="modal-actions"><button type="button" class="btn-sm" onclick="closeModal()">取消</button><button type="button" class="btn-primary" onclick="confirmModal()">确定</button></div></div></div>

<script>
// 数据注入
var catData = <?=json_encode(array_values(array_map(function($c){return ['name'=>$c['name'],'id'=>$c['id']];},$categories)))?>;
var themeData = <?=json_encode(array_values(array_map(function($t){return ['name'=>$t];},$fixedThemes)))?>;
var tagData = <?=json_encode(array_values(array_map(function($t){return ['name'=>$t];},$tagNames)))?>;
var titles = {cat:'选择分类', theme:'选择主题（多选）', tag:'选择标签（多选）'};
var modalType = '';
var idMap = {cat:"cidInput", theme:"themeInput", tag:"tagsInput"};
var labelMap = {cat:"catLabel", theme:"themeLabel", tag:"tagLabel"};
var displayMap = {theme:"themeDisplay", tag:"tagDisplay"};

// 临时存储多选值
var tempSelection = [];

function getData(t) {
    return t==='cat'?catData:(t==='theme'?themeData:tagData);
}

function openModal(t) {
    modalType = t;
    var d = getData(t);
    var multi = (t==='theme'||t==='tag');
    // 初始化临时选择
    if (multi) {
        var input = document.getElementById(idMap[t]);
        tempSelection = input.value ? input.value.split(',').map(function(s){return s.trim();}).filter(Boolean) : [];
    } else {
        // 单选：分类
        var inputVal = document.getElementById(idMap[t]).value;
        tempSelection = [catData.find(function(c){return c.id == inputVal;})?.name || ''];
    }
    document.getElementById('modalTitle').textContent = titles[t]||'';
    var grid = document.getElementById('modalGrid');
    grid.innerHTML = '';
    d.forEach(function(item){
        var div = document.createElement('div');
        div.className = 'modal-item' + (multi?' multi':'');
        div.textContent = item.name;
        if (tempSelection.indexOf(item.name) !== -1) {
            div.classList.add('selected');
        }
        div.onclick = function(){
            if (multi) {
                var idx = tempSelection.indexOf(item.name);
                if (idx === -1) tempSelection.push(item.name);
                else tempSelection.splice(idx,1);
            } else {
                tempSelection = [item.name];
            }
            renderSelection(grid, d, multi);
        };
        grid.appendChild(div);
    });
    document.getElementById('modalOverlay').classList.add('show');
}

function renderSelection(grid, data, multi) {
    var items = grid.querySelectorAll('.modal-item');
    items.forEach(function(item, i){
        if (multi) {
            item.classList.toggle('selected', tempSelection.indexOf(data[i].name) !== -1);
        } else {
            item.classList.toggle('selected', tempSelection[0] === data[i].name);
        }
    });
}

function confirmModal() {
    if (modalType === 'cat') {
        var selName = tempSelection[0] || '';
        var cat = catData.find(function(c){return c.name === selName;});
        document.getElementById('cidInput').value = cat ? cat.id : 0;
        document.getElementById('catLabel').textContent = selName || '未分类';
    } else {
        var names = tempSelection.filter(Boolean).join(',');
        document.getElementById(idMap[modalType]).value = names;
        document.getElementById(labelMap[modalType]).textContent = names || (modalType==='theme'?'选择主题':'选择标签');
        // 更新标签显示
        var display = document.getElementById(displayMap[modalType]);
        if (display) {
            display.innerHTML = '';
            tempSelection.filter(Boolean).forEach(function(name){
                var span = document.createElement('span');
                span.innerHTML = name + ' <b class="x" onclick="removeItem(\''+modalType+'\',\''+name.replace(/'/g,"\\'")+'\')">&times;</b>';
                display.appendChild(span);
            });
        }
    }
    closeModal();
}

function closeModal() {
    document.getElementById('modalOverlay').classList.remove('show');
}

function removeItem(type, name) {
    var input = document.getElementById(idMap[type]);
    var arr = input.value ? input.value.split(',').map(function(s){return s.trim();}).filter(Boolean) : [];
    var idx = arr.indexOf(name);
    if (idx !== -1) arr.splice(idx, 1);
    input.value = arr.join(',');
    document.getElementById(labelMap[type]).textContent = arr.join(',') || (type==='theme'?'选择主题':'选择标签');
    var display = document.getElementById(displayMap[type]);
    if (display) {
        var spans = display.querySelectorAll('span');
        for (var i=0; i<spans.length; i++) {
            if (spans[i].textContent.indexOf(name) !== -1) {
                spans[i].remove();
                break;
            }
        }
    }
}

// 编辑模态框控制
function openEditModal() { document.getElementById('editModal').style.display='flex'; }
function closeEditModal() { document.getElementById('editModal').style.display='none'; }
<?php if(isset($_GET['edit'])) echo 'openEditModal();'; ?>

document.getElementById('selectAll')?.addEventListener('change', function(e) {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = e.target.checked);
});

function updateCoverSelect(input) {
    var files = input.files;
    var select = document.getElementById('coverSelect');
    select.innerHTML = '';
    if (files.length === 0) {
        select.innerHTML = '<option value="0">请先选择图片</option>';
        return;
    }
    for (var i = 0; i < files.length; i++) {
        var option = document.createElement('option');
        option.value = i;
        option.textContent = files[i].name;
        select.appendChild(option);
    }
}
</script>
<?php require 'footer.php'; ?>
