<?php
$page_title = '演员管理';
require 'header.php';

// 处理新增/编辑
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['name']) && trim($_POST['name']) !== '') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name']);
        if ($id > 0) {
            $pdo->prepare("UPDATE actresses SET name=? WHERE id=?")->execute([$name, $id]);
        } else {
            $pdo->prepare("INSERT INTO actresses (name, addtime) VALUES (?, UNIX_TIMESTAMP())")->execute([$name]);
        }
    } elseif (isset($_POST['batch_delete']) && !empty($_POST['ids'])) {
        $ids = implode(',', array_map('intval', $_POST['ids']));
        $pdo->exec("DELETE FROM actresses WHERE id IN ($ids)");
    }
    header('Location: actresses.php');
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM actresses WHERE id=?")->execute([intval($_GET['delete'])]);
    header('Location: actresses.php');
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM actresses WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $edit = $stmt->fetch();
}

$actresses = $pdo->query("SELECT * FROM actresses ORDER BY sort ASC, id ASC")->fetchAll();
?>
<style>
.form-group{margin-bottom:1rem}.form-group label{font-weight:600;display:block;margin-bottom:4px}
.form-control{width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.btn-primary{background:#2563eb;color:#fff;border:none;padding:8px 20px;border-radius:6px;cursor:pointer;font-weight:600}
.btn-danger{background:#dc2626;color:#fff;padding:4px 10px;border-radius:4px;font-size:12px;text-decoration:none}
table.data-table { width: 100%; border-collapse: collapse; }
.data-table th, .data-table td { padding: 8px; border-bottom: 1px solid #e5e7eb; text-align: left; }
.data-table th { background: #f9fafb; font-weight: 600; }
</style>

<div class="bg-white rounded-xl shadow p-6">
<h2 class="text-2xl font-bold mb-4">👩 演员管理</h2>

<form method="post" class="bg-gray-50 p-4 rounded-lg mb-6">
    <input type="hidden" name="id" value="<?=$edit['id']??''?>">
    <div class="form-group">
        <label><?=$edit ? '编辑演员' : '添加演员'?></label>
        <div class="flex gap-2">
            <input type="text" name="name" class="form-control" value="<?=htmlspecialchars($edit['name']??'')?>" placeholder="演员姓名" required>
            <button type="submit" class="btn-primary"><?=$edit ? '更新' : '添加'?></button>
            <?php if($edit): ?><a href="actresses.php" class="btn-primary" style="background:#6b7280">取消</a><?php endif; ?>
        </div>
    </div>
</form>

<form method="post" onsubmit="return confirm('确定删除选中的演员？')">
    <table class="data-table">
        <thead><tr><th><input type="checkbox" onclick="toggleAll(this)"></th><th>ID</th><th>演员姓名</th><th>排序</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
        <tbody>
            <?php foreach($actresses as $a): ?>
            <tr>
                <td><input type="checkbox" name="ids[]" value="<?=$a['id']?>"></td>
                <td><?=$a['id']?></td>
                <td><?=htmlspecialchars($a['name'])?></td>
                <td><?=$a['sort']?></td>
                <td><?=$a['status']?'启用':'停用'?></td>
                <td><?=date('m-d H:i',$a['addtime'])?></td>
                <td>
                    <a href="?edit=<?=$a['id']?>">✏️</a>
                    <a href="?delete=<?=$a['id']?>" onclick="return confirm('确定删除？')" class="btn-danger">删</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="mt-4">
        <button type="submit" name="batch_delete" class="btn-danger">批量删除</button>
    </div>
</form>
</div>
<script>function toggleAll(source){var checks=document.querySelectorAll('input[name="ids[]"]');checks.forEach(function(c){c.checked=source.checked});}</script>
<?php require 'footer.php'; ?>
