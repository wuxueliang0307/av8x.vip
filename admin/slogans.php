<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../config.php';

$page_title = '推广文案管理';
include 'header.php';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// ========== 处理操作 ==========
if ($action === 'add' || $action === 'edit') {
    $error = '';
    $success = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $platform = trim($_POST['platform'] ?? '');
        $slogan = trim($_POST['slogan'] ?? '');
        $status = intval($_POST['status'] ?? 1);
        $sort = intval($_POST['sort'] ?? 0);

        if (empty($platform)) {
            $error = '平台名称不能为空';
        } elseif (empty($slogan)) {
            $error = '文案内容不能为空';
        } else {
            if ($action === 'edit' && $id) {
                $stmt = $pdo->prepare("UPDATE promotion_slogans SET platform = ?, slogan = ?, status = ?, sort = ? WHERE id = ?");
                $stmt->execute([$platform, $slogan, $status, $sort, $id]);
                $success = '文案更新成功！';
            } else {
                $stmt = $pdo->prepare("INSERT INTO promotion_slogans (platform, slogan, status, sort, addtime) VALUES (?, ?, ?, ?, UNIX_TIMESTAMP())");
                $stmt->execute([$platform, $slogan, $status, $sort]);
                $success = '文案添加成功！';
                // 重定向到列表页
                header('Location: slogans.php');
                exit;
            }
        }
    }

    // 编辑时加载数据
    $editData = null;
    if ($action === 'edit' && $id) {
        $stmt = $pdo->prepare("SELECT * FROM promotion_slogans WHERE id = ?");
        $stmt->execute([$id]);
        $editData = $stmt->fetch();
        if (!$editData) {
            header('Location: slogans.php');
            exit;
        }
    }
    $platform = $editData['platform'] ?? '';
    $slogan = $editData['slogan'] ?? '';
    $status = $editData['status'] ?? 1;
    $sort = $editData['sort'] ?? 0;
    ?>
    <div class="section-card">
        <h3><?= $action === 'edit' ? '✏️ 编辑文案' : '➕ 添加文案' ?></h3>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <form method="post">
            <div style="margin-bottom:10px;">
                <label>平台名称</label>
                <input type="text" name="platform" value="<?= htmlspecialchars($platform) ?>" placeholder="例如：抖音、微信" required style="padding:6px 12px;border:1px solid #ccc;border-radius:4px;width:100%;max-width:300px;">
            </div>
            <div style="margin-bottom:10px;">
                <label>文案内容</label>
                <textarea name="slogan" rows="4" style="padding:6px 12px;border:1px solid #ccc;border-radius:4px;width:100%;max-width:600px;" required><?= htmlspecialchars($slogan) ?></textarea>
            </div>
            <div style="margin-bottom:10px;">
                <label>状态</label>
                <select name="status" style="padding:6px 12px;border:1px solid #ccc;border-radius:4px;">
                    <option value="1" <?= $status == 1 ? 'selected' : '' ?>>启用</option>
                    <option value="0" <?= $status == 0 ? 'selected' : '' ?>>禁用</option>
                </select>
            </div>
            <div style="margin-bottom:10px;">
                <label>排序（数字越小越靠前）</label>
                <input type="number" name="sort" value="<?= $sort ?>" style="padding:6px 12px;border:1px solid #ccc;border-radius:4px;width:100px;">
            </div>
            <button type="submit" class="btn-primary">保存</button>
            <a href="slogans.php" class="btn-sm" style="margin-left:10px;">取消</a>
        </form>
    </div>
    <?php
    include 'footer.php';
    exit;
}

// ========== 删除 ==========
if ($action === 'delete' && $id) {
    $pdo->prepare("DELETE FROM promotion_slogans WHERE id = ?")->execute([$id]);
    header('Location: slogans.php');
    exit;
}

// ========== 切换状态 ==========
if ($action === 'toggle' && $id) {
    $pdo->prepare("UPDATE promotion_slogans SET status = 1 - status WHERE id = ?")->execute([$id]);
    header('Location: slogans.php');
    exit;
}

// ========== 获取列表 ==========
$slogans = $pdo->query("SELECT * FROM promotion_slogans ORDER BY sort ASC, addtime DESC")->fetchAll();

// 分组显示
$grouped = [];
foreach ($slogans as $s) {
    $grouped[$s['platform']][] = $s;
}
?>

<style>
    .section-card { background:#fff; border-radius:12px; padding:24px; margin-bottom:24px; border:1px solid #e2e8f0; }
    .btn-primary { background:#2563eb; color:#fff; border:none; padding:8px 20px; border-radius:6px; cursor:pointer; }
    .btn-sm { padding:4px 10px; border-radius:4px; border:1px solid #d1d5db; background:#fff; cursor:pointer; font-size:0.8rem; }
    .btn-danger { background:#dc2626; color:#fff; border:none; padding:4px 10px; border-radius:4px; cursor:pointer; font-size:0.8rem; }
    .btn-warning { background:#eab308; color:#000; border:none; padding:4px 10px; border-radius:4px; cursor:pointer; font-size:0.8rem; }
    .status-badge { padding:2px 10px; border-radius:20px; font-size:0.75rem; }
    .status-active { background:#d4edda; color:#155724; }
    .status-inactive { background:#f8d7da; color:#721c24; }
    table { width:100%; border-collapse:collapse; }
    th, td { padding:8px 12px; border-bottom:1px solid #f1f5f9; text-align:left; }
    th { background:#f8fafc; }
    .platform-header { background:#e2e8f0; font-weight:bold; }
    .alert { padding:10px 14px; border-radius:8px; margin-bottom:16px; }
    .alert-success { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
    .alert-error { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }
</style>

<div class="section-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h3>📋 所有推广文案</h3>
        <a href="?action=add" class="btn-primary">➕ 添加文案</a>
    </div>

    <?php if (empty($slogans)): ?>
        <div class="text-gray-500 text-center py-4">暂无文案，请添加</div>
    <?php else: ?>
        <?php foreach ($grouped as $platform => $items): ?>
            <div style="margin-top:20px;">
                <div style="background:#f1f5f9; padding:6px 12px; border-radius:6px; font-weight:bold; color:#1e293b;">📱 <?= htmlspecialchars($platform) ?></div>
                <table>
                    <thead>
                        <tr>
                            <th style="width:50px;">ID</th>
                            <th>文案内容</th>
                            <th style="width:80px;">状态</th>
                            <th style="width:80px;">排序</th>
                            <th style="width:160px;">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $s): ?>
                        <tr>
                            <td><?= $s['id'] ?></td>
                            <td><?= htmlspecialchars(mb_substr($s['slogan'], 0, 80)) ?><?= mb_strlen($s['slogan']) > 80 ? '...' : '' ?></td>
                            <td><span class="status-badge <?= $s['status'] ? 'status-active' : 'status-inactive' ?>"><?= $s['status'] ? '启用' : '禁用' ?></span></td>
                            <td><?= $s['sort'] ?></td>
                            <td>
                                <a href="?action=edit&id=<?= $s['id'] ?>" class="btn-sm">✏️ 编辑</a>
                                <a href="?action=toggle&id=<?= $s['id'] ?>" class="btn-sm <?= $s['status'] ? 'btn-warning' : 'btn-primary' ?>"><?= $s['status'] ? '禁用' : '启用' ?></a>
                                <a href="?action=delete&id=<?= $s['id'] ?>" class="btn-danger" onclick="return confirm('确定删除该文案吗？')">🗑️</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>