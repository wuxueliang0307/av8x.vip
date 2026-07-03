<?php
$page_title = '标签管理';
require 'header.php';

$type = $_GET['type'] ?? 'video';
if (!in_array($type, ['video', 'gallery', 'novel'])) $type = 'video';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name']);
    $group_name = trim($_POST['group_name'] ?? '');
    $sort = intval($_POST['sort'] ?? 0);
    if ($id) {
        $pdo->prepare("UPDATE tags SET name=?, group_name=?, sort=? WHERE id=? AND content_type=?")->execute([$name, $group_name, $sort, $id, $type]);
    } else {
        $pdo->prepare("INSERT INTO tags (name, group_name, sort, content_type) VALUES (?, ?, ?, ?)")->execute([$name, $group_name, $sort, $type]);
    }
    header("Location: tags.php?type=$type");
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM tags WHERE id=? AND content_type=?")->execute([$id, $type]);
    header("Location: tags.php?type=$type");
    exit;
}

$items = $pdo->prepare("SELECT * FROM tags WHERE content_type = ? ORDER BY sort, id");
$items->execute([$type]);
$items = $items->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tags WHERE id=? AND content_type=?");
    $stmt->execute([$_GET['edit'], $type]);
    $edit = $stmt->fetch();
}
?>
<style>.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;}.modal-content{background:#fff;border-radius:16px;width:500px;padding:24px;}</style>
<div class="bg-white rounded-xl shadow p-6">
    <div class="flex gap-2 mb-4 border-b pb-2">
        <a href="?type=video" class="px-3 py-1 rounded <?= $type=='video' ? 'bg-blue-600 text-white' : 'bg-gray-200' ?>">视频标签</a>
        <a href="?type=gallery" class="px-3 py-1 rounded <?= $type=='gallery' ? 'bg-blue-600 text-white' : 'bg-gray-200' ?>">图库标签</a>
        <a href="?type=novel" class="px-3 py-1 rounded <?= $type=='novel' ? 'bg-blue-600 text-white' : 'bg-gray-200' ?>">小说标签</a>
    </div>
    <button class="bg-blue-600 text-white px-4 py-2 rounded mb-4" onclick="openModal()">+ 添加<?= $type=='video'?'视频':($type=='gallery'?'图库':'小说')?>标签</button>
    <table class="data-table">
        <thead><tr><th>ID</th><th>名称</th><th>分组</th><th>排序</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach($items as $c):?>
        <tr>
            <td><?=$c['id']?></td>
            <td><?=htmlspecialchars($c['name'])?></td>
            <td><?=htmlspecialchars($c['group_name'])?></td>
            <td><?=$c['sort']?></td>
            <td><a href="?edit=<?=$c['id']?>&type=<?=$type?>" class="text-blue-600 mr-2">编辑</a><a href="?delete=<?=$c['id']?>&type=<?=$type?>" onclick="return confirm('确定删除？')" class="text-red-600">删除</a></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    <td>
</div>
<div id="modal" class="modal"><div class="modal-content"><h3><?=isset($_GET['edit'])?'编辑':'添加'?></h3><form method="POST"><input type="hidden" name="id" value="<?=$edit['id']??''?>"><div class="form-group"><label>名称</label><input type="text" name="name" class="form-control" required value="<?=htmlspecialchars($edit['name']??'')?>"></div><div class="form-group"><label>分组（可选）</label><input type="text" name="group_name" class="form-control" value="<?=htmlspecialchars($edit['group_name']??'')?>"></div><div class="form-group"><label>排序</label><input type="number" name="sort" class="form-control" value="<?=$edit['sort']??0?>"></div><button type="submit" class="btn-primary">保存</button><button type="button" onclick="closeModal()" class="bg-gray-300 px-4 py-2 rounded ml-2">取消</button></form></div></div>
<script>function openModal(){document.getElementById('modal').style.display='flex';}function closeModal(){document.getElementById('modal').style.display='none';}<?php if(isset($_GET['edit'])) echo 'openModal();';?></script>
<?php require 'footer.php'; ?>