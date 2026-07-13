<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../config.php';

$page_title = '公共素材管理';
include 'header.php';

// ========== 平台列表 ==========
$platformList = [
    '抖音', '快手', '微信', '陌陌', '探探', '今日头条', '微博',
    'Soul', '知乎', '百度贴吧', '搜狐号', '小红书', '哔哩哔哩', 'QQ',
    '支付宝生活号', '网易号', '企鹅号', '百家号', '大鱼号', '一点资讯',
    '趣头条', '美拍', '秒拍', '微视', '全民K歌', '虎牙', '斗鱼'
];

$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// 上传处理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $title = trim($_POST['title'] ?? '');
    $platform = trim($_POST['platform'] ?? '');
    $category = trim($_POST['category'] ?? '通用');
    
    if (empty($_FILES['media_file']['tmp_name'])) {
        $error = '请选择文件';
    } elseif (empty($title)) {
        $error = '请输入素材标题';
    } else {
        $ext = strtolower(pathinfo($_FILES['media_file']['name'], PATHINFO_EXTENSION));
        // 支持图片 + 视频
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
        $videoExts = ['mp4', 'webm', 'mov', 'avi', 'mkv', 'flv', 'wmv', 'm4v'];
        
        if (!in_array($ext, array_merge($imageExts, $videoExts))) {
            $error = '文件格式不支持（支持：jpg,png,gif,webp,mp4,webm,mov）';
        } elseif ($_FILES['media_file']['size'] > 50 * 1024 * 1024) {
            $error = '文件不能超过50MB';
        } else {
            // 判断文件类型
            $file_type = in_array($ext, $videoExts) ? 'video' : 'image';
            
            $dir = dirname(__DIR__) . '/uploads/public_materials';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $fname = uniqid('pub_') . '.' . $ext;
            move_uploaded_file($_FILES['media_file']['tmp_name'], $dir . '/' . $fname);
            $file_path = '/uploads/public_materials/' . $fname;
            
            $stmt = $pdo->prepare("INSERT INTO public_materials (title, file_path, file_type, category, platform, uploaded_by, addtime) VALUES (?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
            $stmt->execute([$title, $file_path, $file_type, $category, $platform, $_SESSION['admin_id']]);
            $success = '上传成功！';
        }
    }
}

// 删除
if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare("SELECT file_path FROM public_materials WHERE id = ?");
    $stmt->execute([$id]);
    $mat = $stmt->fetch();
    if ($mat) {
        $file_path = dirname(__DIR__) . $mat['file_path'];
        if (file_exists($file_path)) unlink($file_path);
        $pdo->prepare("DELETE FROM public_materials WHERE id = ?")->execute([$id]);
    }
    header('Location: public_materials.php');
    exit;
}

// 切换状态
if ($action === 'toggle' && $id) {
    $pdo->prepare("UPDATE public_materials SET status = 1 - status WHERE id = ?")->execute([$id]);
    header('Location: public_materials.php');
    exit;
}

// 获取列表
$materials = $pdo->query("SELECT * FROM public_materials ORDER BY addtime DESC")->fetchAll();
?>

<style>
    .upload-box { background:#f8fafc; border:2px dashed #d1d5db; border-radius:12px; padding:24px; margin-bottom:24px; }
    table { width:100%; border-collapse:collapse; }
    th, td { padding:10px 12px; border-bottom:1px solid #f1f5f9; text-align:left; }
    th { background:#f8fafc; }
    .btn-sm { padding:4px 10px; border-radius:4px; border:none; cursor:pointer; font-size:0.8rem; }
    .btn-primary { background:#2563eb; color:#fff; }
    .btn-danger { background:#dc2626; color:#fff; }
    .btn-warning { background:#eab308; color:#000; }
    .status-badge { padding:2px 10px; border-radius:20px; font-size:0.75rem; }
    .status-active { background:#d4edda; color:#155724; }
    .status-inactive { background:#f8d7da; color:#721c24; }
    .alert { padding:10px 14px; border-radius:8px; margin:12px 0; }
    .alert-success { background:#dcfce7; color:#166534; }
    .alert-error { background:#fef2f2; color:#dc2626; }
    .platform-tag { display:inline-block; padding:1px 8px; border-radius:12px; background:#e0e7ff; color:#1e40af; font-size:0.7rem; }
    .type-tag { display:inline-block; padding:1px 8px; border-radius:12px; font-size:0.7rem; }
    .type-image { background:#d1fae5; color:#065f46; }
    .type-video { background:#fef3c7; color:#92400e; }
    .preview-media { width:80px; height:60px; object-fit:cover; border-radius:4px; }
    .preview-video { width:80px; height:60px; object-fit:cover; border-radius:4px; background:#000; }
</style>

<div class="section-card">
    <h3>📤 上传公共素材（图片/短视频）</h3>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="upload-box">
        <div style="margin-bottom:10px;">
            <label>素材标题</label><br>
            <input type="text" name="title" placeholder="例如：春节活动视频" required style="width:100%;max-width:300px;padding:6px;border:1px solid #ccc;border-radius:4px;">
        </div>
        <div style="margin-bottom:10px;">
            <label>推广平台</label><br>
            <select name="platform" style="padding:6px 12px;border:1px solid #ccc;border-radius:4px;">
                <option value="">-- 不限平台 --</option>
                <?php foreach ($platformList as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="margin-bottom:10px;">
            <label>分类（选填）</label><br>
            <input type="text" name="category" placeholder="通用/节日/活动等" style="width:100%;max-width:300px;padding:6px;border:1px solid #ccc;border-radius:4px;">
        </div>
        <div style="margin-bottom:10px;">
            <label>文件（图片/短视频，≤50MB）</label><br>
            <span style="font-size:0.8rem;color:#6b7280;">支持：jpg, png, gif, webp, mp4, webm, mov, avi</span><br>
            <input type="file" name="media_file" accept="image/*,video/*" required>
        </div>
        <button type="submit" name="upload" value="1" class="btn-primary" style="padding:8px 20px;border-radius:6px;border:none;cursor:pointer;">上传</button>
    </form>
</div>

<div class="section-card">
    <h3>📂 公共素材库</h3>
    <?php if (empty($materials)): ?>
        <div class="text-gray-500 text-center py-4">暂无公共素材</div>
    <?php else: ?>
    <table>
        <thead><tr><th>ID</th><th>标题</th><th>预览</th><th>类型</th><th>平台</th><th>分类</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
        <tbody>
            <?php foreach ($materials as $m): ?>
            <tr>
                <td><?= $m['id'] ?></td>
                <td><?= htmlspecialchars($m['title']) ?></td>
                <td>
                    <?php if (($m['file_type'] ?? 'image') === 'video'): ?>
                        <video class="preview-video" muted>
                            <source src="<?= htmlspecialchars($m['file_path']) ?>" type="video/mp4">
                        </video>
                    <?php else: ?>
                        <img src="<?= htmlspecialchars($m['file_path']) ?>" class="preview-media">
                    <?php endif; ?>
                </td>
                <td><span class="type-tag <?= ($m['file_type'] ?? 'image') === 'video' ? 'type-video' : 'type-image' ?>"><?= ($m['file_type'] ?? 'image') === 'video' ? '🎬 视频' : '🖼️ 图片' ?></span></td>
                <td><?= $m['platform'] ? '<span class="platform-tag">'.htmlspecialchars($m['platform']).'</span>' : '-' ?></td>
                <td><?= htmlspecialchars($m['category'] ?? '-') ?></td>
                <td><span class="status-badge <?= $m['status'] ? 'status-active' : 'status-inactive' ?>"><?= $m['status'] ? '启用' : '禁用' ?></span></td>
                <td><?= date('Y-m-d H:i', $m['addtime']) ?></td>
                <td>
                    <a href="?action=toggle&id=<?= $m['id'] ?>" class="btn-sm <?= $m['status'] ? 'btn-warning' : 'btn-primary' ?>"><?= $m['status'] ? '禁用' : '启用' ?></a>
                    <a href="?action=delete&id=<?= $m['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('确定删除？')">删除</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>