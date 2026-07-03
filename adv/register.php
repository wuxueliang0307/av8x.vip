<?php
session_start();
require_once dirname(__DIR__) . "/config.php";

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $company  = trim($_POST['company'] ?? '');

    if (empty($username) || empty($password)) {
        $error = '用户名和密码不能为空';
    } else {
        // 检查是否已存在（包括普通用户表，避免冲突）
        $stmt = $pdo->prepare("SELECT id FROM advertisers WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = '该用户名已被注册';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO advertisers (username, password, email, company, balance, status, addtime) VALUES (?, ?, ?, ?, 0, 1, UNIX_TIMESTAMP())");
            if ($stmt->execute([$username, $hashed, $email, $company])) {
                $success = '注册成功！请登录。';
            } else {
                $error = '注册失败，请重试。';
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
    <title>广告主注册 - AVSVA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); font-family: "Segoe UI", sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .register-box { background: #fff; padding: 40px; border-radius: 16px; width: 420px; max-width: 90%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .register-box .logo { text-align: center; margin-bottom: 24px; }
        .register-box .logo i { font-size: 48px; color: #667eea; }
        .register-box h2 { color: #1e293b; text-align: center; margin-bottom: 8px; font-size: 1.5rem; }
        .register-box .subtitle { color: #64748b; text-align: center; margin-bottom: 24px; font-size: 0.9rem; }
        .form-group { margin-bottom: 18px; }
        .form-group label { color: #333; font-size: 0.85rem; display: block; margin-bottom: 6px; font-weight: 500; }
        .form-group input { width: 100%; padding: 12px 14px; background: #f8f9fa; border: 2px solid #e2e8f0; border-radius: 8px; color: #1e293b; font-size: 1rem; transition: all 0.3s; }
        .form-group input:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .btn-register { width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; border-radius: 8px; font-size: 1rem; cursor: pointer; font-weight: 600; }
        .btn-register:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(102,126,234,0.4); }
        .error { background: #fff3cd; color: #856404; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; text-align: center; border: 1px solid #ffc107; }
        .success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; text-align: center; border: 1px solid #c3e6cb; }
        .login-link { display: block; text-align: center; margin-top: 16px; color: #667eea; text-decoration: none; font-size: 0.9rem; font-weight: 500; }
        .login-link:hover { color: #764ba2; }
    </style>
</head>
<body>
    <div class="register-box">
        <div class="logo"><i class="fas fa-user-plus"></i></div>
        <h2>广告主注册</h2>
        <p class="subtitle">加入 AVSVA 广告投放平台</p>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group"><label>用户名 *</label><input type="text" name="username" placeholder="设置登录用户名" required autofocus></div>
            <div class="form-group"><label>密码 *</label><input type="password" name="password" placeholder="至少6位" required></div>
            <div class="form-group"><label>邮箱</label><input type="email" name="email" placeholder="选填"></div>
            <div class="form-group"><label>公司/组织</label><input type="text" name="company" placeholder="选填"></div>
            <button type="submit" class="btn-register"><i class="fas fa-user-plus"></i> 注册广告主</button>
        </form>
        <a href="login.php" class="login-link">已有账号？立即登录 →</a>
    </div>
</body>
</html>