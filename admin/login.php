<?php
session_start();
require __DIR__ . "/../config.php";
require_once __DIR__ . '/../inc/GoogleAuthenticator.php';

$ga = new GoogleAuthenticator();
$error = '';
$step = 'login'; // login | verify

// 获取所有管理员（但不指定特定用户名，允许所有管理员登录）
$stmt = $pdo->prepare("SELECT * FROM admin_user WHERE username = ? AND status = 1 LIMIT 1");

// 步骤1：用户名密码验证
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password'])) {
        // 验证成功，检查 Google 密钥
        if (!empty($admin['google_secret'])) {
            // 已绑定，需要验证 Google 验证码
            $_SESSION['admin_temp'] = $admin['id'];
            $step = 'verify';
        } else {
            // 未绑定，直接登录（跳过 2FA）
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_role'] = $admin['role'];
            header('Location: index.php');
            exit;
        }
    } else {
        $error = "用户名或密码错误";
    }
}

// 步骤2：Google 验证码验证
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['google_code'])) {
    $adminId = $_SESSION['admin_temp'] ?? 0;
    $stmt = $pdo->prepare("SELECT * FROM admin_user WHERE id = ?");
    $stmt->execute([$adminId]);
    $admin = $stmt->fetch();
    
    if ($admin && $ga->verifyCode($admin['google_secret'], trim($_POST['google_code']))) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_role'] = $admin['role'];
        unset($_SESSION['admin_temp']);
        header('Location: index.php');
        exit;
    } else {
        $error = "验证码错误，请重试";
        $step = 'verify';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录 - ASVA 后台</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<div class="bg-white p-8 rounded-lg shadow-md w-96">
    <h2 class="text-2xl font-bold mb-6 text-center">ASVA 管理后台</h2>
    
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($step === 'login'): ?>
    <!-- 步骤1：账号密码 -->
    <form method="post">
        <input type="text" name="username" placeholder="用户名" class="w-full p-3 border rounded mb-3" required>
        <input type="password" name="password" placeholder="密码" class="w-full p-3 border rounded mb-4" required>
        <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded font-bold">登录</button>
    </form>
    
    <?php else: ?>
    <!-- Google验证 -->
    <div class="text-center">
        <p class="mb-4 text-gray-600">🔐 请输入Google验证码</p>
        <form method="post">
            <input type="text" name="google_code" placeholder="6位验证码" class="w-full p-3 border rounded mb-4 text-center text-2xl tracking-widest" required autofocus>
            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded font-bold">验证登录</button>
        </form>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
