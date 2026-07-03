<?php
$page_title = '小说管理';
require 'header.php';

// 只获取小说分类
$categories = $pdo->query("SELECT id, name FROM categories WHERE category_type = 'novel' ORDER BY sort")->fetchAll();
// 主题（通用）
$fixedThemes = $pdo->query("SELECT name FROM themes WHERE status=1 ORDER BY sort, id")->fetchAll(PDO::FETCH_COLUMN);
// 标签分组（保留原分组逻辑）
$tagGroups = $pdo->query("SELECT DISTINCT group_name FROM tags WHERE content_type='novel' AND status=1 AND group_name IS NOT NULL AND group_name != '' ORDER BY sort, group_name")->fetchAll();
$tagsByGroup = [];
foreach ($tagGroups as $group) {
    $stmt = $pdo->prepare("SELECT id, name FROM tags WHERE group_name = ? AND content_type='novel' AND status=1 ORDER BY sort");
    $stmt->execute([$group['group_name']]);
    $tagsByGroup[$group['group_name']] = $stmt->fetchAll();
}
// 扁平标签名称列表（弹窗用）
$tagNames = $pdo->query("SELECT name FROM tags WHERE content_type='novel' AND status=1 ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN);

// CSV 批量导入
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["csv_file"]) && $_FILES["csv_file"]["error"] === UPLOAD_ERR_OK && isset($_POST["batch_import"])) {
    $handle = fopen($_FILES["csv_file"]["tmp_name"], "r");
    fgetcsv($handle);
    $count = 0;
    while (($row = fgetcsv($handle)) !== false) {
        $title = trim($row[0] ?? "");
        $author = trim($row[1] ?? "");
        $summary = trim($row[2] ?? "");
        $cover = trim($row[3] ?? "");
        $cid = intval($row[4] ?? 0);
        $theme = trim($row[5] ?? "");
        $tags = trim($row[6] ?? "");
        if ($title) {
            $pdo->prepare("INSERT INTO novel_books (title, author, summary, cover, cid, theme, tags, addtime) VALUES (?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())")->execute([$title, $author, $summary, $cover, $cid, $theme, $tags]);
            require_once __DIR__ . "/../inc/telegram.php";
            notifyNewNovel($title, $pdo->lastInsertId());
            $count++;
        }
    }
    fclose($handle);
    $message = "成功导入 $count 本小说";
    header("Location: novel_books.php?msg=" . urlencode($message));
    exit;
}

// 单个添加/编辑
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['single'])) {
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $summary = trim($_POST['summary'] ?? '');
    $cover = trim($_POST['cover'] ?? '');
    $cid = intval($_POST['cid'] ?? 0);
    $theme = isset($_POST['theme']) && is_array($_POST['theme']) ? implode(',', $_POST['theme']) : '';
    $tags = isset($_POST['tags']) && is_array($_POST['tags']) ? implode(',', $_POST['tags']) : '';
    
    if (!empty($_FILES['cover_file']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $dir = dirname(__DIR__) . '/uploads/novels';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = uniqid('book_') . '.' . $ext;
            move_uploaded_file($_FILES['cover_file']['tmp_name'], $dir . '/' . $name);
            $cover = '/uploads/novels/' . $name;
        }
    }
    
    if ($id) {
        $pdo->prepare("UPDATE novel_books SET title=?, author=?, summary=?, cover=?, cid=?, theme=?, tags=? WHERE id=?")->execute([$title, $author, $summary, $cover, $cid, $theme, $tags, $id]);
    } else {
        require_once __DIR__ . "/../inc/telegram.php";
        $pdo->prepare("INSERT INTO novel_books (title, author, summary, cover, cid, theme, tags, addtime) VALUES (?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())")->execute([$title, $author, $summary, $cover, $cid, $theme, $tags]);
        $id = $pdo->lastInsertId();
        notifyNewNovel($title, $id);
    }
    header("Location: novel_books.php");
    exit;
}

// 批量删除
if (isset($_POST['batch_delete']) && isset($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("DELETE FROM novel_chapters WHERE book_id IN ($placeholders)")->execute($ids);
    $pdo->prepare("DELETE FROM novel_books WHERE id IN ($placeholders)")->execute($ids);
    header("Location: novel_books.php");
    exit;
}

// 批量编辑分类
if (isset($_POST['batch_edit_cat']) && isset($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $newCid = intval($_POST['batch_cid']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE novel_books SET cid = ? WHERE id IN ($placeholders)")->execute(array_merge([$newCid], $ids));
    header("Location: novel_books.php");
    exit;
}

// 批量编辑标签（名称数组）
if (isset($_POST['batch_edit_tags']) && isset($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $newTags = isset($_POST['batch_tags']) && is_array($_POST['batch_tags']) ? implode(',', $_POST['batch_tags']) : '';
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE novel_books SET tags = ? WHERE id IN ($placeholders)")->execute(array_merge([$newTags], $ids));
    header("Location: novel_books.php");
    exit;
}

// 删除单个
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM novel_chapters WHERE book_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM novel_books WHERE id=?")->execute([$id]);
    header("Location: novel_books.php");
    exit;
}

$books = $pdo->query("SELECT b.*, (SELECT COUNT(*) FROM novel_chapters WHERE book_id=b.id) as chapter_count FROM novel_books b ORDER BY b.id DESC")->fetchAll();
$edit = null;
$selectedTheme = [];
$selectedTags = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM novel_books WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
    if ($edit) {
        $selectedTheme = $edit['theme'] ? explode(',', $edit['theme']) : [];
        $selectedTags = $edit['tags'] ? explode(',', $edit['tags']) : [];
    }
}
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
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:1001}
.modal-content{background:#fff;border-radius:16px;width:700px;max-width:90%;padding:24px;max-height:80vh;overflow-y:auto}
.batch-section { background: #f3f4f6; border-radius: 0.75rem; padding: 1rem; margin-bottom: 1.5rem; }
.batch-bar { position: sticky; bottom: 0; background: white; padding: 0.75rem; border-top: 1px solid #ccc; margin-top: 1rem; display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; }
.data-table th,.data-table td{padding:0.5rem}
</style>

<div class="bg-white rounded-xl shadow p-6">
    <?php if (isset($_GET['msg'])): ?><div class="mb-4 p-3 bg-green-100 text-green-700 rounded"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>
    
    <!-- CSV 批量导入 -->
    <div class="batch-section mb-6">
        <h3 class="text-lg font-semibold mb-2">📄 CSV 批量导入小说</h3>
        <form method="POST" enctype="multipart/form-data" class="flex gap-3 items-end">
            <div><label class="block text-sm">CSV文件</label><input type="file" name="csv_file" accept=".csv" required class="border rounded p-1"></div>
            <button type="submit" name="batch_import" value="1" class="bg-green-600 text-white px-3 py-1 rounded">批量导入CSV</button>
        </form>
    </div>
    
    <div class="flex justify-between items-center mb-4">
        <button class="bg-blue-600 text-white px-4 py-2 rounded" onclick="openEditModal()">+ 添加小说</button>
    </div>
    
    <form method="post" id="batchForm">
    <table class="data-table">
        <thead>
            <tr><th><input type="checkbox" id="selectAll"></th><th>ID</th><th>封面</th><th>书名</th><th>作者</th><th>章节数</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php foreach($books as $b):?>
        <tr>
            <td class="w-10"><input type="checkbox" name="ids[]" value="<?= $b['id'] ?>"></td>
            <td><?= $b['id'] ?></td>
            <td><?php if($b['cover']):?><img src="<?=htmlspecialchars($b['cover'])?>" class="w-12 h-12 object-cover rounded"><?php endif;?></td>
            <td><?= htmlspecialchars($b['title']) ?></td>
            <td><?= htmlspecialchars($b['author']) ?></td>
            <td><?= $b['chapter_count'] ?></td>
            <td><a href="novel_chapters.php?book_id=<?=$b['id']?>" class="text-green-600 mr-2">管理章节</a>
                <a href="?edit=<?=$b['id']?>" class="text-blue-600 mr-2">编辑</a>
                <a href="?delete=<?=$b['id']?>" onclick="return confirm('确定删除？')" class="text-red-600">删除</a>
            </td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <div class="batch-bar">
        <span class="text-sm font-medium">批量操作：</span>
        <button type="submit" name="batch_delete" class="bg-red-600 text-white px-3 py-1 rounded" onclick="return confirm('确定删除选中的小说及所有章节？')">批量删除</button>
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
        <h3><?=isset($_GET['edit'])?'编辑小说':'添加小说'?></h3>
        <form method="POST" enctype="multipart/form-data" id="singleForm">
            <input type="hidden" name="single" value="1">
            <input type="hidden" name="id" value="<?=$edit['id']??''?>">
            <div class="form-group"><label>书名</label><input type="text" name="title" class="form-control" required value="<?=htmlspecialchars($edit['title']??'')?>"></div>
            <div class="form-group"><label>作者</label><input type="text" name="author" class="form-control" value="<?=htmlspecialchars($edit['author']??'')?>"></div>
            <div class="form-group"><label>简介</label><textarea name="summary" rows="3" class="form-control"><?=htmlspecialchars($edit['summary']??'')?></textarea></div>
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
var catData = <?=json_encode(array_values(array_map(function($c){return ['name'=>$c['name'],'id'=>$c['id']];},$categories)))?>;
var themeData = <?=json_encode(array_values(array_map(function($t){return ['name'=>$t];},$fixedThemes)))?>;
var tagData = <?=json_encode(array_values(array_map(function($t){return ['name'=>$t];},$tagNames)))?>;
var titles = {cat:'选择分类', theme:'选择主题（多选）', tag:'选择标签（多选）'};
var modalType = '';
var idMap = {cat:"cidInput", theme:"themeInput", tag:"tagsInput"};
var labelMap = {cat:"catLabel", theme:"themeLabel", tag:"tagLabel"};
var displayMap = {theme:"themeDisplay", tag:"tagDisplay"};
var tempSelection = [];

function getData(t) {
    return t==='cat'?catData:(t==='theme'?themeData:tagData);
}

function openModal(t) {
    modalType = t;
    var d = getData(t);
    var multi = (t==='theme'||t==='tag');
    if (multi) {
        var input = document.getElementById(idMap[t]);
        tempSelection = input.value ? input.value.split(',').map(function(s){return s.trim();}).filter(Boolean) : [];
    } else {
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

function openEditModal() { document.getElementById('editModal').style.display='flex'; }
function closeEditModal() { document.getElementById('editModal').style.display='none'; }
<?php if(isset($_GET['edit'])) echo 'openEditModal();'; ?>

document.getElementById('selectAll')?.addEventListener('change', function(e) {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = e.target.checked);
});
</script>
<?php require 'footer.php'; ?>
