<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$allowed_targets = ['home.php','index.php','video.php','videos_card.php','category.php','gallery.php','gallery_detail.php','novels.php','novel_list.php','novel_detail.php','novel_chapter.php','rank.php','search.php','articles.php'];
$next = $_GET['next'] ?? 'home.php';
if (!in_array($next, $allowed_targets)) $next = 'home.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_code = strtoupper(trim($_POST['code'] ?? ''));
    $correct_code = $_SESSION['captcha_code'] ?? '';
    if (!empty($correct_code) && $user_code === $correct_code) {
        $_SESSION['site_verified'] = true;
        unset($_SESSION['captcha_code']);
        header('Location: adwall.php?next=' . urlencode($next));
        exit;
    } else { $error = '验证码错误'; unset($_SESSION['captcha_code']); }
}
if (empty($_SESSION['captcha_code'])) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    // ⭐ 改为 4 位验证码
    for ($i = 0; $i < 4; $i++) $code .= $chars[random_int(0, strlen($chars) - 1)];
    $_SESSION['captcha_code'] = $code;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0,user-scalable=yes">
<title>访问验证 - AV8X</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh}
.box{background:rgba(20,25,40,0.95);border-radius:24px;padding:40px 30px;border:1px solid rgba(255,255,255,0.1);box-shadow:0 30px 80px rgba(0,0,0,0.6);width:95%;max-width:440px;text-align:center}
.box h2{color:#f59e0b;font-size:22px;margin-bottom:8px}
.box .sub{color:#94a3b8;font-size:13px;margin-bottom:24px}
.code-box{background:rgba(0,0,0,0.4);border-radius:16px;padding:20px;margin-bottom:20px;border:1px dashed rgba(255,255,255,0.15)}
.code-box .label{color:#64748b;font-size:12px;margin-bottom:8px;text-transform:uppercase;letter-spacing:2px}
.code-box .code{font-size:42px;font-weight:900;color:#38bdf8;letter-spacing:8px;font-family:'Courier New',monospace}
input{width:100%;padding:14px;font-size:24px;text-align:center;background:rgba(0,0,0,0.5);border:2px solid #334155;color:#fff;border-radius:14px;outline:none;transition:0.2s;letter-spacing:8px;font-weight:700;margin-bottom:16px}
input:focus{border-color:#f59e0b;box-shadow:0 0 20px rgba(245,158,11,0.15)}
button{width:100%;padding:14px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#000;font-weight:800;border:none;border-radius:14px;cursor:pointer;font-size:18px;transition:0.2s}
button:hover{transform:scale(1.02)}
.err{color:#ef4444;margin-top:12px;font-size:14px}
</style>
</head>
<body>
<div class="box">
<h2>🔐 访问验证</h2>
<p class="sub">请输入验证码以继续访问</p>
<div class="code-box">
<div class="label">验证码</div>
<div class="code"><?=htmlspecialchars($_SESSION['captcha_code'])?></div>
</div>
<form method="post">
<input type="text" name="code" placeholder="输入验证码" autocomplete="off" required autofocus maxlength="4">
<button type="submit">验证并继续</button>
<?php if($error): ?><div class="err"><?=htmlspecialchars($error)?></div><?php endif; ?>
</form>
</div>
</body>
</html>