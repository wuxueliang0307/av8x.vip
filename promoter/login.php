<?php
session_start();
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/inc/GoogleAuthenticator.php';

$error = '';
$step = $_GET['step'] ?? 'login'; // login | verify

// 如果已登录直接跳转
if (isset($_SESSION['promoter_id']) && $step !== 'verify') {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($step === 'login') {
        // 第一步：验证推广码和密码
        if ($code && $password) {
            $stmt = $pdo->prepare("SELECT * FROM promoters WHERE code = ? AND status = 1");
            $stmt->execute([$code]);
            $promoter = $stmt->fetch();

            // 密码验证（兼容 md5 和 password_hash）
            $passwordValid = false;
            if ($promoter) {
                // 如果密码以 $2y$ 开头，说明是 password_hash 加密
                if (strpos($promoter['password'], '$2y$') === 0) {
                    $passwordValid = password_verify($password, $promoter['password']);
                } else {
                    // 否则使用 md5（兼容旧数据）
                    $passwordValid = (md5($password) === $promoter['password']);
                }
            }

            if ($promoter && $passwordValid) {
                // ===== 检查审核状态 =====
                if ($promoter['review_status'] == 0) {
                    $error = '⏳ 账号正在审核中，请等待管理员批准。';
                } elseif ($promoter['review_status'] == 2) {
                    $error = '❌ 账号已被拒绝，请联系管理员。';
                } else {
                    // 审核已通过 (review_status == 1)
                    if (!empty($promoter['google_secret'])) {
                        // 已绑定 Google 验证器，进入第二步
                        $_SESSION['promoter_temp'] = [
                            'id' => $promoter['id'],
                            'name' => $promoter['name'],
                            'code' => $promoter['code'],
                            'commission' => $promoter['commission'],
                            'google_secret' => $promoter['google_secret']
                        ];
                        header('Location: login.php?step=verify');
                        exit;
                    } else {
                        // 未绑定验证器，直接登录
                        $_SESSION['promoter_id'] = $promoter['id'];
                        $_SESSION['promoter_name'] = $promoter['name'];
                        $_SESSION['promoter_code'] = $promoter['code'];
                        $_SESSION['promoter_commission'] = $promoter['commission'];
                        header('Location: index.php');
                        exit;
                    }
                }
            } else {
                $error = '推广码或密码错误';
            }
        }
    } elseif ($step === 'verify') {
        // 第二步：验证 Google 验证码
        $googleCode = trim($_POST['google_code'] ?? '');
        $temp = $_SESSION['promoter_temp'] ?? null;

        if ($temp && $googleCode) {
            $ga = new GoogleAuthenticator();
            if ($ga->verifyCode($temp['google_secret'], $googleCode)) {
                $_SESSION['promoter_id'] = $temp['id'];
                $_SESSION['promoter_name'] = $temp['name'];
                $_SESSION['promoter_code'] = $temp['code'];
                $_SESSION['promoter_commission'] = $temp['commission'];
                unset($_SESSION['promoter_temp']);
                header('Location: index.php');
                exit;
            } else {
                $error = 'Google 验证码错误';
            }
        } else {
            $error = '请输入验证码';
        }
    }
}

// 如果是 verify 步骤但没有临时会话，跳回登录
if ($step === 'verify' && !isset($_SESSION['promoter_temp'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $step === 'verify' ? '两步验证' : '推广员登录' ?> - AV8X</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f1f5f9; font-family: -apple-system, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-box { background: #fff; padding: 40px; border-radius: 16px; width: 400px; max-width: 90%; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .login-box h2 { color: #1e293b; text-align: center; margin-bottom: 24px; font-size: 1.5rem; }
        .form-group { margin-bottom: 16px; }
        .form-group label { color: #64748b; font-size: 0.85rem; display: block; margin-bottom: 6px; }
        .form-group input { width: 100%; padding: 10px 14px; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; color: #1e293b; font-size: 1rem; text-align: center; letter-spacing: 2px; }
        .form-group input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.1); }
        .btn-login { width: 100%; padding: 12px; background: #2563eb; color: #fff; border: none; border-radius: 8px; font-size: 1rem; cursor: pointer; font-weight: 600; }
        .btn-login:hover { background: #1d4ed8; }
        .error { background: #fef2f2; color: #dc2626; padding: 10px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; text-align: center; border: 1px solid #fecaca; }
        .info { background: #eff6ff; color: #1d4ed8; padding: 10px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; text-align: center; border: 1px solid #bfdbfe; }
        .back-link { display: block; text-align: center; margin-top: 16px; color: #64748b; text-decoration: none; font-size: 0.85rem; }
        .back-link:hover { color: #334155; }
        .note { margin-top: 12px; font-size: 0.8rem; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <div class="login-box">
        <?php if ($step === 'verify'): ?>
            <h2>🔐 两步验证</h2>
            <div class="info">请输入 Google Authenticator 生成的 6 位验证码</div>
            <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="post">
                <div class="form-group">
                    <label>验证码</label>
                    <input type="text" name="google_code" placeholder="000000" required autofocus maxlength="6" pattern="[0-9]{6}" inputmode="numeric">
                </div>
                <button type="submit" class="btn-login">验证并登录</button>
            </form>
            <a href="login.php" class="back-link">← 返回登录</a>
        <?php else: ?>
            <h2>🔑 推广员登录</h2>
            <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="post">
                <div class="form-group">
                    <label>推广码</label>
                    <input type="text" name="code" placeholder="请输入推广码" required autofocus>
                </div>
                <div class="form-group">
                    <label>密码</label>
                    <input type="password" name="password" placeholder="请输入密码" required>
                </div>
                <button type="submit" class="btn-login">登 录</button>
            </form>
            <div class="note">新账号需管理员审核通过后方可登录</div>
            <a href="/" class="back-link">← 返回网站首页</a>
        <?php endif; ?>
    </div>
</body>
</html>