<?php
$page_title = '推广员管理';
require 'header.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS promoters (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    code VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    commission DECIMAL(5,2) DEFAULT 30.00,
    parent_id INT UNSIGNED NULL,
    total_commission DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status TINYINT DEFAULT 1,
    addtime INT UNSIGNED DEFAULT 0,
    INDEX idx_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$msg = '';

// 添加/编辑推广员
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name']);
    $code = trim($_POST['code']) ?: 'PRO' . strtoupper(substr(md5(uniqid()), 0, 8));
    $commission = floatval($_POST['commission'] ?? 30);
    $password = trim($_POST['password'] ?? '');
    $parent_id = intval($_POST['parent_id'] ?? 0) ?: null;
    $total_commission = floatval($_POST['total_commission'] ?? 0);

    if ($name) {
        if ($id > 0) {
            // 编辑
            $sql = "UPDATE promoters SET name=?, code=?, commission=?, parent_id=?, total_commission=?";
            $params = [$name, $code, $commission, $parent_id, $total_commission];
            if (!empty($password)) {
                $sql .= ", password=?";
                $params[] = md5($password);
            }
            $sql .= " WHERE id=?";
            $params[] = $id;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $msg = '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">推广员已更新</div>';
        } else {
            // 新增
            $passwordHash = !empty($password) ? md5($password) : md5('123456');
            $stmt = $pdo->prepare("INSERT INTO promoters (name, code, password, commission, parent_id, total_commission, addtime) VALUES (?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
            try {
                $stmt->execute([$name, $code, $passwordHash, $commission, $parent_id, $total_commission]);
                $msg = '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">推广员已添加</div>';
            } catch (Exception $e) {
                $msg = '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">推广码重复，请换一个</div>';
            }
        }
    }
}

if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE promoters SET status = 1 - status WHERE id = ?")->execute([intval($_GET['toggle'])]);
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM promoters WHERE id = ?")->execute([intval($_GET['delete'])]);
}

// 获取所有推广员（用于上级选择）
$allPromoters = $pdo->query("SELECT id, name, code FROM promoters WHERE status=1 ORDER BY id")->fetchAll();

$promoters = $pdo->query("SELECT p.*, 
    (SELECT name FROM promoters WHERE id = p.parent_id) as parent_name,
    (SELECT COUNT(*) FROM visit_logs WHERE share_code = p.code OR promoter_code = p.code) as visits,
    (SELECT COUNT(*) FROM ad_clicks WHERE share_code = p.code OR promoter_code = p.code) as clicks
    FROM promoters p ORDER BY p.id DESC")->fetchAll();

// 编辑时获取当前数据
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM promoters WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $edit = $stmt->fetch();
}
?>

<div class="bg-white rounded-xl shadow p-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-2xl font-bold">👥 推广员管理</h2>
        <a href="/promoter/login.php" target="_blank" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">🔗 推广员登录页</a>
    </div>
    <?= $msg ?>

    <!-- 添加/编辑表单 -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
        <h3 class="text-lg font-semibold mb-3"><?= $edit ? '编辑推广员' : '添加推广员' ?></h3>
        <form method="post" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <div class="form-group">
                <label class="block text-sm font-medium">名称 *</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($edit['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="block text-sm font-medium">推广码</label>
                <input type="text" name="code" class="form-control" value="<?= htmlspecialchars($edit['code'] ?? '') ?>" placeholder="留空自动生成">
            </div>
            <div class="form-group">
                <label class="block text-sm font-medium">佣金比例(%)</label>
                <input type="number" step="0.01" name="commission" class="form-control" value="<?= $edit['commission'] ?? 30 ?>">
            </div>
            <div class="form-group">
                <label class="block text-sm font-medium">累计佣金(元)</label>
                <input type="number" step="0.01" name="total_commission" class="form-control" value="<?= $edit['total_commission'] ?? 0 ?>">
            </div>
            <div class="form-group">
                <label class="block text-sm font-medium">上级推广员</label>
                <select name="parent_id" class="form-control">
                    <option value="">无上级</option>
                    <?php foreach ($allPromoters as $p): ?>
                        <?php if ($edit && $p['id'] == $edit['id']) continue; ?>
                        <option value="<?= $p['id'] ?>" <?= ($edit['parent_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="block text-sm font-medium">密码 <?= $edit ? '(留空不修改)' : '(默认123456)' ?></label>
                <input type="text" name="password" class="form-control" placeholder="<?= $edit ? '不修改则留空' : '默认123456' ?>">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary"><?= $edit ? '更新' : '添加' ?></button>
                <?php if ($edit): ?>
                    <a href="promoters.php" class="btn-sm bg-gray-300 text-gray-700 px-3 py-2 rounded">取消</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- 推广员列表 -->
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>名称</th>
                <th>推广码</th>
                <th>上级</th>
                <th>佣金比例</th>
                <th>累计佣金</th>
                <th>状态</th>
                <th>访问</th>
                <th>点击</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($promoters as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['name']) ?></td>
                <td><?= htmlspecialchars($p['code']) ?></td>
                <td><?= htmlspecialchars($p['parent_name'] ?? '-') ?></td>
                <td><?= $p['commission'] ?>%</td>
                <td>¥<?= number_format($p['total_commission'], 2) ?></td>
                <td><?= $p['status'] ? '✅' : '❌' ?></td>
                <td><?= $p['visits'] ?></td>
                <td><?= $p['clicks'] ?></td>
                <td>
                    <a href="promoter_detail.php?id=<?= $p['id'] ?>" class="text-blue-600">详情</a>
                    <a href="?edit=<?= $p['id'] ?>" class="text-yellow-600">编辑</a>
                    <a href="?toggle=<?= $p['id'] ?>" class="text-green-600"><?= $p['status'] ? '禁用' : '启用' ?></a>
                    <a href="?delete=<?= $p['id'] ?>" onclick="return confirm('确定删除？')" class="text-red-600">删除</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'footer.php'; ?>