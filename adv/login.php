<?php
session_start();
require_once dirname(__DIR__) . "/config.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM advertisers WHERE username = ? AND status = 1");
        $stmt->execute([$username]);
        $advertiser = $stmt->fetch();

        if ($advertiser) {
            // 兼容：明文、MD5、password_hash
            $valid = false;
            if ($password === $advertiser["password"]) {
                $valid = true;
            } elseif (md5($password) === $advertiser["password"]) {
                $valid = true;
            } elseif (password_verify($password, $advertiser["password"])) {
                $valid = true;
            }

            if ($valid) {
                // 检查是否已绑定 Google 验证器
                if (!empty($advertiser["google_secret"])) {
                    // 需要两步验证，暂存信息并跳转
                    $_SESSION["advertiser_temp_id"]       = $advertiser["id"];
                    $_SESSION["advertiser_temp_username"] = $advertiser["username"];
                    $_SESSION["advertiser_temp_balance"]  = $advertiser["balance"];
                    header("Location: login_verify.php");
                    exit;
                } else {
                    // 直接登录
                    $_SESSION["advertiser_id"]       = $advertiser["id"];
                    $_SESSION["advertiser_username"] = $advertiser["username"];
                    $_SESSION["advertiser_balance"]  = $advertiser["balance"];
                    header("Location: index.php");
                    exit;
                }
            }
        }
        $error = "用户名或密码错误";
    } else {
        $error = "请输入用户名和密码";
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>广告主登录 - AVSVA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); font-family: "Segoe UI", sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-box { background: #fff; padding: 40px; border-radius: 16px; width: 420px; max-width: 90%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .login-box .logo { text-align: center; margin-bottom: 24px; }
        .login-box .logo i { font-size: 48px; color: #667eea; }
        .login-box h2 { color: #1e293b; text-align: center; margin-bottom: 8px; font-size: 1.5rem; }
        .login-box .subtitle { color: #64748b; text-align: center; margin-bottom: 24px; font-size: 0.9rem; }
        .form-group { margin-bottom: 18px; }
        .form-group label { color: #333; font-size: 0.85rem; display: block; margin-bottom: 6px; font-weight: 500; }
        .form-group input { width: 100%; padding: 12px 14px; background: #f8f9fa; border: 2px solid #e2e8f0; border-radius: 8px; color: #1e293b; font-size: 1rem; transition: all 0.3s; }
        .form-group input:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .btn-login { width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; border-radius: 8px; font-size: 1rem; cursor: pointer; font-weight: 600; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(102,126,234,0.4); }
        .error { background: #fff3cd; color: #856404; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; text-align: center; border: 1px solid #ffc107; }
        .register-link { display: block; text-align: center; margin-top: 16px; color: #667eea; text-decoration: none; font-size: 0.9rem; font-weight: 500; }
        .register-link:hover { color: #764ba2; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="logo"><i class="fas fa-ad"></i></div>
        <h2>广告主登录</h2>
        <p class="subtitle">AVSVA 广告投放平台</p>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group"><label>用户名</label><input type="text" name="username" placeholder="请输入用户名" required autofocus></div>
            <div class="form-group"><label>密码</label><input type="password" name="password" placeholder="请输入密码" required></div>
            <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt"></i> 登 录</button>
        </form>
        <a href="register.php" class="register-link">还没有账号？立即注册 →</a>
    </div>
</body>
</html>