<?php
session_start();
require_once "config.php";
$page_title = "用户注册 - av8x";
$error = '';
$success_flag = false;

// 生成普通页面的验证码（如果不存在）
if (!isset($_SESSION['captcha_answer'])) {
    $a = rand(1, 20);
    $b = rand(1, 20);
    $_SESSION['captcha_answer'] = $a + $b;
    $_SESSION['captcha_question'] = "$a + $b = ?";
}

// 处理注册请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $mobile   = trim($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? $_POST['repassword'] ?? '';
    $captcha  = trim($_POST['captcha'] ?? '');
    $is_ajax  = isset($_POST['ajax']) && $_POST['ajax'] == '1';

    // 基本验证
    if (empty($username) || empty($password)) {
        $error = '用户名和密码不能为空';
    } elseif ($password !== $confirm) {
        $error = '两次密码不一致';
    } elseif (strlen($username) < 3 || strlen($username) > 20) {
        $error = '用户名长度需在3-20位之间';
    } elseif (strlen($password) < 6) {
        $error = '密码至少6位';
    } elseif (!empty($mobile) && !preg_match('/^1[3-9]\d{9}$/', $mobile)) {
        $error = '手机号格式不正确';
    } elseif ($is_ajax) {
        // AJAX 请求：使用 session 中的字母验证码
        $correct = $_SESSION['reg_captcha_code'] ?? '';
        if (strtoupper($captcha) !== strtoupper($correct)) {
            $error = '验证码错误';
        }
    } else {
        // 普通页面提交：使用算术验证码
        if ($captcha != ($_SESSION['captcha_answer'] ?? '')) {
            $error = '验证码错误';
        }
    }

    // 无错误则注册
    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT id FROM website_users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = '用户名已被占用';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO website_users (username, password, mobile, status, addtime) VALUES (?, ?, ?, 1, ?)");
            $stmt->execute([$username, $hash, $mobile ?: null, time()]);

            $user_id = $pdo->lastInsertId();
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_username'] = $username;

            // 清除验证码
            unset($_SESSION['reg_captcha_code'], $_SESSION['captcha_answer'], $_SESSION['captcha_question']);

            $success_flag = true;

            if ($is_ajax) {
                echo json_encode(['success' => true]);
                exit;
            }
            header('Location: home.php');
            exit;
        }
    }

    if ($is_ajax && !$success_flag) {
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }
}

// 重新生成算术验证码（如果被清除）
if (!isset($_SESSION['captcha_answer'])) {
    $a = rand(1, 20);
    $b = rand(1, 20);
    $_SESSION['captcha_answer'] = $a + $b;
    $_SESSION['captcha_question'] = "$a + $b = ?";
}

require_once __DIR__ . "/inc/front_header.php";
?>

<style>
    .auth-box {
        max-width: 400px;
        margin: 60px auto;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 1rem;
        padding: 2rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .auth-box h2 { color: #1f2937; margin-bottom: 1.5rem; }
    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; margin-bottom: 0.3rem; color: #4b5563; }
    .form-control {
        width: 100%; padding: 0.6rem; background: #fff; border: 1px solid #d1d5db;
        border-radius: 0.5rem; color: #1f2937; font-size: 0.9rem; outline: none;
    }
    .form-control:focus { border-color: #3b82f6; }
    .btn {
        background: #2563eb; color: #fff; padding: 0.6rem 1.2rem; border: none;
        border-radius: 0.5rem; font-weight: 600; cursor: pointer; width: 100%; font-size: 1rem;
    }
    .btn:hover { background: #1d4ed8; }
    .error { color: #dc2626; background: #fee2e2; padding: 0.75rem; border-radius: 0.5rem; margin-bottom: 1rem; }
    .success { color: #059669; background: #d1fae5; padding: 0.75rem; border-radius: 0.5rem; margin-bottom: 1rem; }
    .captcha-box { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; }
    .captcha-box span { background: #f3f4f6; padding: 0.5rem 1rem; border-radius: 0.5rem; font-weight: 700; }
    .text-link { color: #2563eb; text-decoration: none; }
    .text-link:hover { text-decoration: underline; }
</style>

<div class="container">
    <div class="auth-box">
        <h2>📝 用户注册</h2>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" class="form-control" required maxlength="20" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>手机号码</label>
                <input type="text" name="mobile" class="form-control" placeholder="选填" maxlength="11" value="<?= htmlspecialchars($_POST['mobile'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <div class="form-group">
                <label>确认密码</label>
                <input type="password" name="confirm" class="form-control" required>
            </div>
            <div class="captcha-box">
                <span><?= $_SESSION['captcha_question'] ?></span>
                <input type="text" name="captcha" class="form-control" placeholder="答案" required>
            </div>
            <button type="submit" class="btn">注册</button>
        </form>
        <p style="margin-top: 1rem; color: #6b7280; font-size: 0.875rem;">
            已有账号？<a href="login.php" class="text-link">立即登录</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . "/inc/front_footer.php"; ?>