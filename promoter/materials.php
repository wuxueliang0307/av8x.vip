<?php
$page_title = '素材管理';
require __DIR__ . '/header.php';

$promoter_id = $promoter['id'];

$upload_error = '';
$upload_success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    if (!empty($_FILES['material_file']['tmp_name'])) {
        $file = $_FILES['material_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
        if (!in_array($ext, $allowed)) {
            $upload_error = '不支持的图片格式';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $upload_error = '图片不能超过5MB';
        } else {
            $dir = dirname(__DIR__) . '/uploads/promoter_materials';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $fname = uniqid('mat_') . '.' . $ext;
            $dest = $dir . '/' . $fname;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $description = trim($_POST['description'] ?? '');
                $stmt = $pdo->prepare("INSERT INTO promoter_materials (promoter_id, file_name, file_path, file_type, description, upload_time) VALUES (?, ?, ?, 'image', ?, UNIX_TIMESTAMP())");
                $stmt->execute([$promoter_id, $file['name'], '/uploads/promoter_materials/' . $fname, $description]);
                $upload_success = true;
            } else {
                $upload_error = '文件保存失败';
            }
        }
    } else {
        $upload_error = '请选择图片';
    }
}

if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("SELECT file_path FROM promoter_materials WHERE id = ? AND promoter_id = ?");
    $stmt->execute([$del_id, $promoter_id]);
    $mat = $stmt->fetch();
    if ($mat) {
        $file_path = dirname(__DIR__) . $mat['file_path'];
        if (file_exists($file_path)) unlink($file_path);
        $pdo->prepare("DELETE FROM promoter_materials WHERE id = ? AND promoter_id = ?")->execute([$del_id, $promoter_id]);
    }
    header('Location: materials.php');
    exit;
}

$materials = $pdo->prepare("SELECT * FROM promoter_materials WHERE promoter_id = ? ORDER BY upload_time DESC");
$materials->execute([$promoter_id]);
$materials = $materials->fetchAll();
?>

<style>
    .upload-box { background:#f8fafc; border:2px dashed #d1d5db; border-radius:12px; padding:24px; margin-bottom:24px; text-align:center; }
    .material-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:16px; }
    .material-item { background:#fff; border-radius:8px; overflow:hidden; border:1px solid #e2e8f0; }
    .material-item img { width:100%; height:120px; object-fit:cover; }
    .material-item .info { padding:8px 10px; }
    .material-item .info .name { font-size:0.8rem; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .material-item .info .meta { font-size:0.7rem; color:#94a3b8; }
    .material-item .actions { display:flex; gap:6px; padding:0 10px 8px; }
    .btn-sm { padding:2px 8px; border-radius:4px; border:1px solid #d1d5db; background:#fff; cursor:pointer; font-size:0.7rem; }
    .btn-danger { background:#fee2e2; color:#dc2626; border-color:#fecaca; }
    .alert { padding:10px 14px; border-radius:8px; margin:12px 0; }
    .alert-success { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
    .alert-error { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }
</style>

<div class="section-card">
    <h3>📤 上传私有素材</h3>
    <?php if ($upload_error): ?><div class="alert alert-error"><?= htmlspecialchars($upload_error) ?></div><?php endif; ?>
    <?php if ($upload_success): ?><div class="alert alert-success">✅ 素材上传成功</div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="upload-box">
        <div><label>选择图片 (jpg, png, gif, webp, ≤5MB)</label><br><input type="file" name="material_file" accept="image/*" required></div>
        <div><input type="text" name="description" placeholder="素材描述（选填）" style="margin:8px 0;padding:6px 12px;border:1px solid #d1d5db;border-radius:6px;"></div>
        <button type="submit" name="upload" value="1" class="btn-primary">上传素材</button>
    </form>
</div>

<div class="section-card">
    <h3>📂 我的私有素材库 (<?= count($materials) ?>)</h3>
    <?php if (empty($materials)): ?>
        <div class="text-gray-500 text-center py-4">暂无素材</div>
    <?php else: ?>
    <div class="material-grid">
        <?php foreach ($materials as $mat): ?>
        <div class="material-item">
            <img src="<?= htmlspecialchars($mat['file_path']) ?>" alt="">
            <div class="info">
                <div class="name" title="<?= htmlspecialchars($mat['file_name']) ?>"><?= htmlspecialchars($mat['file_name']) ?></div>
                <div class="meta"><?= date('Y-m-d', $mat['upload_time']) ?></div>
                <?php if ($mat['description']): ?><div class="meta"><?= htmlspecialchars($mat['description']) ?></div><?php endif; ?>
            </div>
            <div class="actions">
                <button class="btn-sm" onclick="copyToClipboard('<?= htmlspecialchars($mat['file_path']) ?>')">📋 复制链接</button>
                <a href="?delete=<?= $mat['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('确定删除？')">删除</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function copyToClipboard(text) {
    if (navigator.clipboard) navigator.clipboard.writeText(text).then(() => alert('已复制'));
    else { var ta=document.createElement('textarea'); ta.value=text; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); alert('已复制'); }
}
</script>

<?php require __DIR__ . '/footer.php'; ?>