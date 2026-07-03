<?php
session_start();
require_once dirname(__DIR__) . "/config.php";

if (empty($_SESSION["advertiser_temp_id"])) {
    header("Location: login.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $code = trim($_POST["code"] ?? "");
    if (empty($code)) {
        $error = "请输入验证码";
    } else {
        $stmt = $pdo->prepare("SELECT google_secret FROM advertisers WHERE id = ?");
        $stmt->execute([$_SESSION["advertiser_temp_id"]]);
        $secret = $stmt->fetchColumn();

        require_once dirname(__DIR__) . "/inc/GoogleAuthenticator.php";
        $ga = new GoogleAuthenticator();
        if ($ga->verifyCode($secret, $code)) {
            $_SESSION["advertiser_id"] = $_SESSION["advertiser_temp_id"];
            $_SESSION["advertiser_username"] = $_SESSION["advertiser_temp_username"];
            $_SESSION["advertiser_balance"] = $_SESSION["advertiser_temp_balance"];
            unset($_SESSION["advertiser_temp_id"], $_SESSION["advertiser_temp_username"], $_SESSION["advertiser_temp_balance"]);
            header("Location: index.php");
            exit;
        } else {
            $error = "验证码错误";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>两步验证 - AVSVA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); font-family: "Segoe UI", sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .verify-box { background: #fff; padding: 40px; border-radius: 16px; width: 420px; max-width: 90%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); text-align: center; }
        .verify-box .logo { font-size: 48px; color: #667eea; margin-bottom: 24px; }
        .verify-box h2 { color: #1e293b; margin-bottom: 8px; }
        .verify-box p { color: #64748b; font-size: 0.9rem; margin-bottom: 24px; }
        .form-group { margin-bottom: 18px; text-align: left; }
        .form-group input { width: 100%; padding: 12px 14px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1.2rem; text-align: center; letter-spacing: 4px; }
        .btn-verify { width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn-verify:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(102,126,234,0.4); }
        .error { background: #fff3cd; color: #856404; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="verify-box">
        <div class="logo"><i class="fas fa-shield-alt"></i></div>
        <h2>两步验证</h2>
        <p>请输入 Google Authenticator 生成的 6 位验证码</p>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group"><input type="text" name="code" placeholder="000000" required autofocus maxlength="6" pattern="[0-9]{6}" inputmode="numeric"></div>
            <button type="submit" class="btn-verify">验证并登录</button>
        </form>
    </div>
</body>
</html>