<?php
session_start();
require_once "config.php";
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
                // 登录成功跳转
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

require_once __DIR__ . "/inc/front_header.php";
?>
<style>
    .auth-box {
        max-width: 400px;
        margin: 60px auto;
        background: #1a1a24;
        border: 1px solid #2a2a35;
        border-radius: 1rem;
        padding: 2rem;
    }
    .auth-box h2 { color: #f59e0b; margin-bottom: 1.5rem; }
    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; margin-bottom: 0.3rem; color: #94a3b8; }
    .form-control {
        width: 100%; padding: 0.6rem; background: #0f0f13;
        border: 1px solid #334155; border-radius: 0.5rem;
        color: #fff; font-size: 0.9rem;
    }
    .btn {
        background: #f59e0b; color: #000; padding: 0.6rem 1.2rem;
        border: none; border-radius: 0.5rem; font-weight: 600;
        cursor: pointer; width: 100%; font-size: 1rem;
    }
    .btn:hover { background: #e68a00; }
    .error { color: #ef4444; margin-bottom: 1rem; }
</style>
<div class="container">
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
            <button type="submit" class="btn">登录</button>
        </form>
        <p class="text-gray-400 mt-4 text-sm">没有账号？ <a href="register.php" class="text-blue-500 hover:underline">立即注册</a></p>
    </div>
</div>
<?php require_once __DIR__ . "/inc/front_footer.php"; ?>