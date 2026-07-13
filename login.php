<?php
session_start();
require_once __DIR__ . "/config.php";
$page_title = "用户登录 - av8x";
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = '请输入用户名和密码';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password, status FROM website_users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] == 1) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_username'] = $user['username'];
                $next = $_GET['next'] ?? 'home.php';
                header("Location: $next");
                exit;
            } else {
                $error = '账号已被禁用';
            }
        } else {
            $error = '用户名或密码错误';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/assets/mobile-fix.css">
    <style>
        body {
            background: #f3f4f6;
            font-family: system-ui, sans-serif;
        }
        .auth-box {
            max-width: 400px;
            margin: 80px auto;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .auth-box h2 {
            color: #1f2937;
            margin-bottom: 1.5rem;
        }
        .form-group { margin-bottom: 1rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.3rem;
            color: #4b5563;
        }
        .form-control {
            width: 100%;
            padding: 0.6rem;
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            color: #1f2937;
            font-size: 0.9rem;
            outline: none;
        }
        .form-control:focus {
            border-color: #3b82f6;
        }
        .btn {
            background: #2563eb;
            color: #fff;
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
            transition: background 0.2s;
        }
        .btn:hover { background: #1d4ed8; }
        .error {
            color: #dc2626;
            background: #fee2e2;
            padding: 0.75rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
        .text-link {
            color: #2563eb;
            text-decoration: none;
        }
        .text-link:hover { text-decoration: underline; }
        .forgot-password {
            display: block;
            text-align: right;
            margin-top: -0.5rem;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="auth-box">
        <h2>🔑 用户登录</h2>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <a href="forgot_password.php" class="forgot-password text-link">忘记密码？</a>
            <button type="submit" class="btn">登录</button>
        </form>
        <p style="margin-top: 1rem; color: #6b7280; font-size: 0.875rem;">
            没有账号？<a href="register.php" class="text-link">立即注册</a>
        </p>
    </div>
</body>
</html>