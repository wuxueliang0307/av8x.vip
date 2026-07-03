<?php

$book_id = intval($_GET['book_id'] ?? 0);
if (!$book_id) die('参数错误');
$page_title = '章节管理';
require 'header.php';

$stmt = $pdo->prepare("SELECT title FROM novel_books WHERE id=?");
$stmt->execute([$book_id]);
$book = $stmt->fetch();
if (!$book) die('书籍不存在');

// 批量导入章节（格式：标题|内容，每行一个）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batch_chapters'])) {
    $lines = explode("\n", trim($_POST['batch_chapters']));
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;
        $parts = explode('|', $line, 2);
        $title = trim($parts[0]);
        $content = isset($parts[1]) ? trim($parts[1]) : '';
        if ($title) {
            $stmt = $pdo->prepare("SELECT IFNULL(MAX(sort),0)+1 FROM novel_chapters WHERE book_id=?");
            $stmt->execute([$book_id]);
            $sort = $stmt->fetchColumn();
            $pdo->prepare("INSERT INTO novel_chapters (book_id, title, content, sort) VALUES (?, ?, ?, ?)")->execute([$book_id, $title, $content, $sort]);
        }
    }
    header("Location: novel_chapters.php?book_id=$book_id");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = trim($_POST['title']);
        $content = $_POST['content'];
        $sort = intval($_POST['sort'] ?? 0);
        if ($sort <= 0) {
            $stmt = $pdo->prepare("SELECT IFNULL(MAX(sort),0)+1 FROM novel_chapters WHERE book_id=?");
            $stmt->execute([$book_id]);
            $sort = $stmt->fetchColumn();
        }
        $pdo->prepare("INSERT INTO novel_chapters (book_id, title, content, sort) VALUES (?, ?, ?, ?)")->execute([$book_id, $title, $content, $sort]);
        header("Location: novel_chapters.php?book_id=$book_id");
        exit;
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $title = trim($_POST['title']);
        $content = $_POST['content'];
        $sort = intval($_POST['sort']);
        $pdo->prepare("UPDATE novel_chapters SET title=?, content=?, sort=? WHERE id=? AND book_id=?")->execute([$title, $content, $sort, $id, $book_id]);
        header("Location: novel_chapters.php?book_id=$book_id");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM novel_chapters WHERE id=? AND book_id=?")->execute([$id, $book_id]);
    header("Location: novel_chapters.php?book_id=$book_id");
    exit;
}

$chapters = $pdo->prepare("SELECT * FROM novel_chapters WHERE book_id=? ORDER BY sort ASC, id ASC");
$chapters->execute([$book_id]);
$chapters = $chapters->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM novel_chapters WHERE id=? AND book_id=?");
    $stmt->execute([$_GET['edit'], $book_id]);
    $edit = $stmt->fetch();
}
?>
<style>.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;}.modal-content{background:#fff;border-radius:16px;width:800px;max-width:90%;padding:24px;}</style>
<div class="bg-white rounded-xl shadow p-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-bold">书籍：<?= htmlspecialchars($book['title']) ?></h2>
        <div><button class="bg-blue-600 text-white px-4 py-2 rounded mr-2" onclick="openModal()">+ 添加章节</button><button class="bg-green-600 text-white px-4 py-2 rounded" onclick="openBatchModal()">批量导入</button></div>
    </div>
    <table class="data-table"><thead><tr><th>ID</th><th>标题</th><th>排序</th><th>操作</th></tr></thead><tbody>
        <?php foreach($chapters as $ch):?>
        <tr>
            <td><?=$ch['id']?></td>
            <td><?=htmlspecialchars($ch['title'])?></td>
            <td><?=$ch['sort']?></td>
            <td><a href="?edit=<?=$ch['id']?>&book_id=<?=$book_id?>" class="text-blue-600 mr-2">编辑</a><a href="?delete=<?=$ch['id']?>&book_id=<?=$book_id?>" onclick="return confirm('确定删除？')" class="text-red-600">删除</a></td>
        </tr>
        <?php endforeach;?>
    </tbody></table>
    <div class="mt-4"><a href="novel_books.php" class="text-blue-600">返回书籍列表</a></div>
</div>
<div id="modal" class="modal"><div class="modal-content"><h3><?=isset($_GET['edit'])?'编辑章节':'添加章节'?></h3><form method="POST"><input type="hidden" name="action" value="<?=isset($_GET['edit'])?'edit':'add'?>"><?php if(isset($_GET['edit'])):?><input type="hidden" name="id" value="<?=$edit['id']?>"><?php endif;?><div class="form-group"><label>标题</label><input type="text" name="title" class="form-control" required value="<?=htmlspecialchars($edit['title']??'')?>"></div><div class="form-group"><label>内容</label><textarea name="content" rows="10" class="form-control"><?=htmlspecialchars($edit['content']??'')?></textarea></div><div class="form-group"><label>排序</label><input type="number" name="sort" class="form-control" value="<?=$edit['sort']??0?>"></div><button type="submit" class="btn-primary">保存</button><button type="button" onclick="closeModal()" class="bg-gray-300 px-4 py-2 rounded ml-2">取消</button></form></div></div>
<div id="batchModal" class="modal"><div class="modal-content"><h3>批量导入章节（每行格式：标题|内容）</h3><form method="POST"><textarea name="batch_chapters" rows="15" class="form-control" placeholder="第一章|章节内容...&#10;第二章|章节内容..."></textarea><button type="submit" class="btn-primary mt-2">批量导入</button><button type="button" onclick="closeBatchModal()" class="bg-gray-300 px-4 py-2 rounded ml-2">取消</button></form></div></div>
<script>
function openModal(){document.getElementById('modal').style.display='flex';}
function closeModal(){document.getElementById('modal').style.display='none';}
function openBatchModal(){document.getElementById('batchModal').style.display='flex';}
function closeBatchModal(){document.getElementById('batchModal').style.display='none';}
<?php if(isset($_GET['edit'])) echo 'openModal();';?>
</script>
<?php require 'footer.php'; ?>

