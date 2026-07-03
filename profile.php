<?php
session_start();
require_once 'config.php';
$user = getCurrentUser();
if (!$user) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// 修改密码
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (empty($old) || empty($new) || empty($confirm)) {
        $error = '请填写完整信息';
    } elseif ($new !== $confirm) {
        $error = '两次密码输入不一致';
    } elseif (strlen($new) < 6) {
        $error = '新密码至少6位';
    } else {
        // 验证旧密码
        $stmt = $pdo->prepare("SELECT password FROM website_users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $dbUser = $stmt->fetch();
        if (!password_verify($old, $dbUser['password'])) {
            $error = '原密码错误';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE website_users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed, $user['id']])) {
                $message = '密码修改成功';
            } else {
                $error = '密码修改失败';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>个人中心 - AVSVA</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: #fff; padding: 40px 35px; border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.1); max-width: 500px; width: 90%; }
        .card h2 { text-align: center; margin-bottom: 10px; color: #1a1a2e; font-weight: 600; font-size: 26px; }
        .card .logo { display: block; text-align: center; font-size: 28px; font-weight: 700; color: #e60012; margin-bottom: 10px; text-decoration: none; }
        .info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .info-box p { margin: 6px 0; font-size: 15px; color: #333; }
        .info-box strong { color: #e60012; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-weight: 500; color: #333; margin-bottom: 5px; font-size: 14px; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px; transition: 0.2s; }
        .form-group input:focus { outline: none; border-color: #e60012; box-shadow: 0 0 0 3px rgba(230,0,18,0.1); }
        .btn { width: 100%; padding: 12px; background: #e60012; color: #fff; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn:hover { background: #cc0010; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .message { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .error { background: #ffe6e6; color: #b30000; border: 1px solid #ffcccc; }
        .success { background: #e6ffe6; color: #006600; border: 1px solid #b3ffb3; }
        .actions { margin-top: 20px; display: flex; gap: 10px; }
        .actions a { flex: 1; text-align: center; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: 500; }
        .actions .logout { background: #dc3545; color: #fff; }
        .actions .logout:hover { background: #c82333; }
        .actions .home { background: #e60012; color: #fff; }
        .actions .home:hover { background: #cc0010; }
        @media (max-width: 480px) { .card { padding: 30px 20px; } .actions { flex-direction: column; } }
    </style>
</head>
<body>
<div class="card">
    <a href="/" class="logo">AVSVA</a>
    <h2>个人中心</h2>
    <div class="info-box">
        <p>👤 <strong>用户名：</strong><?= htmlspecialchars($user['username']) ?></p>
        <p>📅 <strong>注册时间：</strong><?= date('Y-m-d H:i', $user['register_time'] ?? time()) ?></p>
        <p>🔒 <strong>状态：</strong><?= $user['status'] == 1 ? '正常' : '已禁用' ?></p>
    </div>

    <?php if ($message): ?><div class="message success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label>原密码</label>
            <input type="password" name="old_password" placeholder="输入当前密码">
        </div>
        <div class="form-group">
            <label>新密码</label>
            <input type="password" name="new_password" placeholder="至少6位">
        </div>
        <div class="form-group">
            <label>确认新密码</label>
            <input type="password" name="confirm_password" placeholder="再次输入">
        </div>
        <button type="submit" name="change_password" class="btn">修改密码</button>
    </form>
    <div class="actions">
        <a href="index.php" class="home">🏠 首页</a>
        <a href="logout.php" class="logout">🚪 退出</a>
    </div>
</div>
</body>
</html>
