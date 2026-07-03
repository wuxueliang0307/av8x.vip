<?php
session_start(); // [新增] 确保会话可用
$page_title = '广告主管理';
require 'header.php';

// ========== [新增] 快捷登录处理 ==========
if (isset($_GET['action']) && $_GET['action'] === 'login_as' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    // 确保管理员已登录（header.php 中通常已有 session）
    if (!isset($_SESSION['admin_id'])) {
        die('请先以管理员身份登录');
    }
    // 查询广告主信息
    $stmt = $pdo->prepare("SELECT * FROM advertisers WHERE id = ?");
    $stmt->execute([$id]);
    $advertiser = $stmt->fetch();
    if ($advertiser) {
        // 检查账号状态
        if ($advertiser['status'] != 1) {
            die('该广告主已被禁用，无法登录');
        }
        // 设置广告主会话变量（与 /adv/config.php 中的 advertiserAuth() 一致）
        $_SESSION['advertiser_id']       = $advertiser['id'];
        $_SESSION['advertiser_username'] = $advertiser['username'];
        $_SESSION['advertiser_balance']  = $advertiser['balance'];  // ← 避免 Undefined key

        // 重定向到广告主后台首页（根据实际路径修改）
        header('Location: /adv/index.php');
        exit;
    } else {
        die('广告主不存在');
    }
}
// =========================================

// 处理添加/编辑（原样不变）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = intval($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $company  = trim($_POST['company'] ?? '');
    $balance  = floatval($_POST['balance'] ?? 0);
    $status   = intval($_POST['status'] ?? 1);
    $action   = $_POST['action'] ?? '';

    if ($action === 'delete' && $id > 0) {
        $pdo->prepare("DELETE FROM advertisers WHERE id = ?")->execute([$id]);
        header('Location: advertisers.php');
        exit;
    }

    if (empty($username)) {
        $error = '用户名不能为空';
    } else {
        if ($id > 0) {
            // 编辑
            $sql = "UPDATE advertisers SET username=?, email=?, company=?, balance=?, status=? WHERE id=?";
            $params = [$username, $email, $company, $balance, $status, $id];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE advertisers SET password=? WHERE id=?")->execute([$hashed, $id]);
            }
        } else {
            // 新增，密码必填
            if (empty($password)) {
                $error = '密码不能为空';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO advertisers (username, password, email, company, balance, status, addtime) VALUES (?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
                $stmt->execute([$username, $hashed, $email, $company, $balance, $status]);
            }
        }
        if (!isset($error)) {
            header('Location: advertisers.php');
            exit;
        }
    }
}

// 获取编辑数据
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM advertisers WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $edit = $stmt->fetch();
}

// 列表
$advertisers = $pdo->query("SELECT * FROM advertisers ORDER BY id DESC")->fetchAll();
?>

<style>
.form-group { margin-bottom: 1rem; }
.form-group label { font-weight: 600; display: block; margin-bottom: 4px; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
.btn-primary { background: #2563eb; color: #fff; border: none; padding: 8px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; }
.btn-danger { background: #dc2626; color: #fff; padding: 4px 10px; border-radius: 4px; font-size: 12px; text-decoration: none; }
.btn-sm { background: #6b7280; color: #fff; border: none; padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; }
/* [新增] 登录按钮样式 */
.btn-login { background: #10b981; color: #fff; border: none; padding: 4px 12px; border-radius: 4px; font-size: 12px; text-decoration: none; display: inline-block; }
.btn-login:hover { background: #059669; }
.data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
.data-table th, .data-table td { padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
.data-table th { background: #f9fafb; font-weight: 600; }
.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.3); align-items: center; justify-content: center; z-index: 2000; }
.modal.show { display: flex; }
.modal-box { background: #fff; border-radius: 12px; padding: 24px; width: 500px; max-width: 90%; }
</style>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">👥 广告主管理</h2>

    <button class="btn-primary mb-4" onclick="openModal()">+ 添加广告主</button>

    <?php if (isset($error)): ?><div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <table class="data-table">
        <thead><tr><th>ID</th><th>用户名</th><th>邮箱</th><th>公司</th><th>余额</th><th>状态</th><th>注册时间</th><th>操作</th></tr></thead>
        <tbody>
            <?php foreach ($advertisers as $a): ?>
            <tr>
                <td><?= $a['id'] ?></td>
                <td><?= htmlspecialchars($a['username']) ?></td>
                <td><?= htmlspecialchars($a['email'] ?? '-') ?></td>
                <td><?= htmlspecialchars($a['company'] ?? '-') ?></td>
                <td>¥<?= number_format($a['balance'], 2) ?></td>
                <td><?= $a['status'] ? '✅ 正常' : '❌ 禁用' ?></td>
                <td><?= date('Y-m-d', $a['addtime']) ?></td>
                <td>
                    <!-- [新增] 快捷登录按钮 -->
                    <a href="?action=login_as&id=<?= $a['id'] ?>" class="btn-login" target="_blank">🔑 登录后台</a>
                    <a href="?edit=<?= $a['id'] ?>" class="btn-sm">编辑</a>
                    <form method="post" style="display:inline" onsubmit="return confirm('确定删除？')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                        <button type="submit" class="btn-danger">删除</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- 添加/编辑模态框 -->
<div class="modal <?= isset($edit) || isset($error) ? 'show' : '' ?>" id="advertiserModal">
    <div class="modal-box">
        <h3 class="text-lg font-bold mb-4"><?= $edit ? '编辑广告主' : '添加广告主' ?></h3>
        <form method="post">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <div class="form-group"><label>用户名 *</label><input type="text" name="username" class="form-control" value="<?= htmlspecialchars($edit['username'] ?? '') ?>" required></div>
            <div class="form-group"><label>密码 <?= $edit ? '' : '*' ?></label><input type="password" name="password" class="form-control" placeholder="<?= $edit ? '留空则不修改' : '' ?>" <?= $edit ? '' : 'required' ?>></div>
            <div class="form-group"><label>邮箱</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit['email'] ?? '') ?>"></div>
            <div class="form-group"><label>公司</label><input type="text" name="company" class="form-control" value="<?= htmlspecialchars($edit['company'] ?? '') ?>"></div>
            <div class="form-group"><label>余额</label><input type="number" name="balance" class="form-control" value="<?= $edit['balance'] ?? 0 ?>" step="0.01"></div>
            <div class="form-group"><label>状态</label><select name="status" class="form-control">
                <option value="1" <?= ($edit['status'] ?? 1) == 1 ? 'selected' : '' ?>>正常</option>
                <option value="0" <?= ($edit['status'] ?? 1) == 0 ? 'selected' : '' ?>>禁用</option>
            </select></div>
            <div class="flex gap-2 mt-4">
                <button type="submit" class="btn-primary">保存</button>
                <button type="button" class="btn-sm" onclick="closeModal()">取消</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() { document.getElementById('advertiserModal').classList.add('show'); }
function closeModal() { document.getElementById('advertiserModal').classList.remove('show'); }
</script>

<?php require 'footer.php'; ?>