<?php
session_start();
require_once __DIR__ . "/config.php";
$page_title = "用户注册 - av8x";
$error = '';
$success_flag = false;

// 生成算术验证码
if (!isset($_SESSION['captcha_answer'])) {
    $a = rand(1, 20);
    $b = rand(1, 20);
    $_SESSION['captcha_answer'] = $a + $b;
    $_SESSION['captcha_question'] = "$a + $b = ?";
}

// 处理注册请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? $_POST['repassword'] ?? '';
    $captcha  = trim($_POST['captcha'] ?? '');
    $email_code = trim($_POST['email_code'] ?? '');
    $sms_code   = trim($_POST['sms_code'] ?? '');
    $is_ajax  = isset($_POST['ajax']) && $_POST['ajax'] == '1';

    // ===== 1. 用户名验证 =====
    if (empty($username)) {
        $error = '请输入用户名';
    } elseif (strlen($username) < 3 || strlen($username) > 20) {
        $error = '用户名长度需在3-20位之间';
    }
    // ===== 2. 密码验证 =====
    elseif (empty($password)) {
        $error = '请输入密码';
    } elseif (strlen($password) < 6) {
        $error = '密码至少6位';
    } elseif ($password !== $confirm) {
        $error = '两次密码不一致';
    }
    // ===== 3. 算术验证码 =====
    elseif ($captcha != ($_SESSION['captcha_answer'] ?? '')) {
        $error = '算术验证码错误';
    }
    // ===== 4. 邮箱和手机至少填一个 =====
    elseif (empty($email) && empty($phone)) {
        $error = '请至少填写邮箱或手机号码';
    }
    // ===== 5. 邮箱格式验证 =====
    elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '邮箱格式不正确';
    }
    // ===== 6. 手机格式验证 =====
    elseif (!empty($phone) && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
        $error = '手机号格式不正确';
    }
    // ===== 7. 邮箱验证码验证（如果填写了邮箱） =====
    elseif (!empty($email)) {
        $code_expire = $_SESSION['email_code_expire'] ?? 0;
        $saved_code = $_SESSION['email_code'] ?? '';
        $saved_addr = $_SESSION['email_code_addr'] ?? '';
        if (empty($email_code)) {
            $error = '请输入邮箱验证码';
        } elseif (time() > $code_expire) {
            $error = '邮箱验证码已过期，请重新获取';
        } elseif ($email_code !== $saved_code) {
            $error = '邮箱验证码错误';
        } elseif ($email !== $saved_addr) {
            $error = '邮箱与发送对象不一致，请重新获取验证码';
        }
    }
    // ===== 8. 手机验证码验证（如果填写了手机） =====
    elseif (!empty($phone)) {
        $code_expire = $_SESSION['sms_code_expire'] ?? 0;
        $saved_code = $_SESSION['sms_code'] ?? '';
        $saved_addr = $_SESSION['sms_code_addr'] ?? '';
        if (empty($sms_code)) {
            $error = '请输入手机验证码';
        } elseif (time() > $code_expire) {
            $error = '手机验证码已过期，请重新获取';
        } elseif ($sms_code !== $saved_code) {
            $error = '手机验证码错误';
        } elseif ($phone !== $saved_addr) {
            $error = '手机号与发送对象不一致，请重新获取验证码';
        }
    }

    // ===== 无错误则注册 =====
    if (empty($error)) {
        // 检查用户名是否已存在
        $stmt = $pdo->prepare("SELECT id FROM website_users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = '用户名已被占用';
        } else {
            // 插入普通用户
            $phone_value = !empty($phone) ? $phone : null;
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO website_users (username, password, mobile, status, addtime) VALUES (?, ?, ?, 1, ?)");
            $stmt->execute([$username, $hash, $phone_value, time()]);
            $user_id = $pdo->lastInsertId();

            // ===== 🚀 推广员绑定逻辑 =====
            $ref_code = $_GET['ref'] ?? $_COOKIE['promoter_code'] ?? '';
            if (!empty($ref_code)) {
                $stmt = $pdo->prepare("SELECT id FROM promoters WHERE code = ? AND status = 1");
                $stmt->execute([$ref_code]);
                $parent = $stmt->fetch();
                if ($parent) {
                    do {
                        $promoter_code = strtoupper(substr(md5(uniqid($user_id . mt_rand(), true)), 0, 8));
                        $stmt = $pdo->prepare("SELECT id FROM promoters WHERE code = ?");
                        $stmt->execute([$promoter_code]);
                    } while ($stmt->fetch());

                    $stmt = $pdo->prepare("INSERT INTO promoters (name, code, password, parent_id, status, addtime) VALUES (?, ?, ?, ?, 1, UNIX_TIMESTAMP())");
                    $stmt->execute([$username, $promoter_code, $hash, $parent['id']]);
                }
            }

            // 自动登录
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_username'] = $username;

            // 清除验证码
            unset($_SESSION['captcha_answer'], $_SESSION['captcha_question']);
            unset($_SESSION['email_code'], $_SESSION['email_code_expire'], $_SESSION['email_code_addr']);
            unset($_SESSION['sms_code'], $_SESSION['sms_code_expire'], $_SESSION['sms_code_addr']);

            $success_flag = true;
            
            if ($is_ajax) {
                echo json_encode(['success' => true]);
                exit;
            }
            
            $redirect_url = 'home.php';
            ?>
            <!DOCTYPE html>
            <html lang="zh-CN">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>注册成功 - AV8X</title>
                <style>
                    * { margin: 0; padding: 0; box-sizing: border-box; }
                    body {
                        background: #0f0f13;
                        color: #e0e0e0;
                        font-family: system-ui, -apple-system, sans-serif;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        min-height: 100vh;
                        padding: 1rem;
                    }
                    .success-box {
                        background: #1a1a24;
                        border-radius: 1.5rem;
                        padding: 3rem 2.5rem;
                        max-width: 480px;
                        width: 100%;
                        text-align: center;
                        border: 1px solid #2a2a35;
                        box-shadow: 0 20px 60px rgba(0,0,0,0.5);
                    }
                    .success-box .icon { font-size: 4.5rem; margin-bottom: 1rem; animation: bounce 1s ease; }
                    @keyframes bounce {
                        0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
                        40% { transform: translateY(-20px); }
                        60% { transform: translateY(-10px); }
                    }
                    .success-box h1 { font-size: 1.8rem; color: #34d399; margin-bottom: 0.5rem; }
                    .success-box p { color: #94a3b8; font-size: 0.95rem; line-height: 1.7; margin-bottom: 1.5rem; }
                    .success-box .countdown { color: #f59e0b; font-weight: bold; font-size: 1.2rem; }
                    .success-box .btn-home {
                        display: inline-block; background: #3b82f6; color: #fff; padding: 0.7rem 2.5rem;
                        border-radius: 0.6rem; text-decoration: none; font-weight: 600; transition: background 0.2s;
                    }
                    .success-box .btn-home:hover { background: #2563eb; }
                    .success-box .links { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #2a2a35; display: flex; gap: 1.5rem; justify-content: center; }
                    .success-box .links a { color: #64748b; text-decoration: none; font-size: 0.85rem; transition: color 0.2s; }
                    .success-box .links a:hover { color: #94a3b8; }
                </style>
            </head>
            <body>
                <div class="success-box">
                    <div class="icon">✅</div>
                    <h1>🎉 注册成功！</h1>
                    <p>欢迎 <strong style="color:#f59e0b;"><?= htmlspecialchars($username) ?></strong> 加入 AV8X！<br>
                    <?php if (!empty($ref_code)): ?>
                    您已自动成为推广员，推广码：<strong style="color:#f59e0b;"><?= $promoter_code ?? '' ?></strong><br>
                    <?php endif; ?>
                    你的账号已创建完成，即将跳转...</p>
                    <p><span class="countdown" id="countdown">2</span> 秒后自动跳转</p>
                    <br>
                    <a href="<?= $redirect_url ?>" class="btn-home">立即前往</a>
                    <div class="links">
                        <a href="profile.php">个人中心</a>
                        <a href="vip.php">VIP会员</a>
                        <a href="home.php">首页</a>
                    </div>
                </div>
                <script>
                    let seconds = 2;
                    const countdownEl = document.getElementById('countdown');
                    const timer = setInterval(() => {
                        seconds--;
                        if (seconds <= 0) {
                            clearInterval(timer);
                            window.location.href = '<?= $redirect_url ?>';
                        } else {
                            countdownEl.textContent = seconds;
                        }
                    }, 1000);
                </script>
            </body>
            </html>
            <?php
            exit;
        }
    }

    if ($is_ajax && !$success_flag) {
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }
}

// 重新生成算术验证码（如果尚未设置）
if (!isset($_SESSION['captcha_answer'])) {
    $a = rand(1, 20);
    $b = rand(1, 20);
    $_SESSION['captcha_answer'] = $a + $b;
    $_SESSION['captcha_question'] = "$a + $b = ?";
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
        body { background: #f3f4f6; font-family: system-ui, sans-serif; }
        .auth-box {
            max-width: 400px; margin: 80px auto; background: #ffffff;
            border: 1px solid #e5e7eb; border-radius: 1rem; padding: 2rem;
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
        .btn-secondary {
            background: #6b7280; color: #fff; padding: 0.4rem 0.8rem; border: none;
            border-radius: 0.3rem; font-size: 0.8rem; cursor: pointer; white-space: nowrap;
        }
        .btn-secondary:hover { background: #4b5563; }
        .btn-secondary:disabled { opacity: 0.6; cursor: not-allowed; }
        .error { color: #dc2626; background: #fee2e2; padding: 0.75rem; border-radius: 0.5rem; margin-bottom: 1rem; }
        .captcha-box { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; }
        .captcha-box span { background: #f3f4f6; padding: 0.5rem 1rem; border-radius: 0.5rem; font-weight: 700; }
        .code-row { display: flex; gap: 0.5rem; align-items: center; }
        .code-row .form-control { flex: 1; }
        .text-link { color: #2563eb; text-decoration: none; }
        .text-link:hover { text-decoration: underline; }
        .divider { text-align: center; margin: 1rem 0 0.5rem; color: #9ca3af; font-size: 0.8rem; position: relative; }
        .divider::before { content: ''; position: absolute; left: 0; top: 50%; width: 45%; height: 1px; background: #e5e7eb; }
        .divider::after { content: ''; position: absolute; right: 0; top: 50%; width: 45%; height: 1px; background: #e5e7eb; }
        .optional { color: #9ca3af; font-size: 0.75rem; font-weight: normal; }
    </style>
</head>
<body>
    <div class="auth-box">
        <h2>📝 用户注册</h2>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" id="registerForm">
            <div class="form-group">
                <label for="reg_username">用户名</label>
                <input type="text" name="username" id="reg_username" class="form-control" required maxlength="20" autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>

            <!-- 邮箱注册 -->
            <div class="form-group">
                <label for="reg_email">邮箱地址 <span class="optional">（与手机二选一）</span></label>
                <input type="email" name="email" id="reg_email" class="form-control" autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="reg_email_code">邮箱验证码</label>
                <div class="code-row">
                    <input type="text" name="email_code" id="reg_email_code" class="form-control" placeholder="6位数字" maxlength="6" autocomplete="one-time-code">
                    <button type="button" class="btn-secondary" id="sendEmailCodeBtn" onclick="sendEmailCode()">获取验证码</button>
                </div>
            </div>

            <div class="divider">或</div>

            <!-- 手机注册 -->
            <div class="form-group">
                <label for="reg_phone">手机号码 <span class="optional">（与邮箱二选一）</span></label>
                <input type="text" name="phone" id="reg_phone" class="form-control" placeholder="11位手机号" maxlength="11" autocomplete="tel-national" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="reg_sms_code">手机验证码</label>
                <div class="code-row">
                    <input type="text" name="sms_code" id="reg_sms_code" class="form-control" placeholder="6位数字" maxlength="6" autocomplete="one-time-code">
                    <button type="button" class="btn-secondary" id="sendSmsCodeBtn" onclick="sendSmsCode()">获取验证码</button>
                </div>
            </div>

            <!-- 密码 -->
            <div class="form-group">
                <label for="reg_password">密码</label>
                <input type="password" name="password" id="reg_password" class="form-control" required minlength="6" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="reg_confirm">确认密码</label>
                <input type="password" name="confirm" id="reg_confirm" class="form-control" required autocomplete="new-password">
            </div>

            <!-- 算术验证码 -->
            <div class="captcha-box">
                <span><?= $_SESSION['captcha_question'] ?></span>
                <label for="reg_captcha" class="sr-only" style="display:none;">验证码答案</label>
                <input type="text" name="captcha" id="reg_captcha" class="form-control" placeholder="答案" required autocomplete="off">
            </div>

            <button type="submit" class="btn">注册</button>
        </form>
        <p style="margin-top: 1rem; color: #6b7280; font-size: 0.875rem;">
            已有账号？<a href="login.php" class="text-link">立即登录</a>
        </p>
    </div>

    <script>
        // ===== 邮箱验证码 =====
        let emailCountdown = 0;
        let emailTimer = null;

        function sendEmailCode() {
            const email = document.getElementById('reg_email').value;
            if (!email || !email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                alert('请输入有效的邮箱地址');
                return;
            }
            if (emailCountdown > 0) return;

            const btn = document.getElementById('sendEmailCodeBtn');
            btn.disabled = true;
            btn.textContent = '发送中...';

            fetch('/send_email_code.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'email=' + encodeURIComponent(email)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message || '验证码已发送，请检查邮箱');
                    emailCountdown = 60;
                    btn.textContent = emailCountdown + 's';
                    emailTimer = setInterval(() => {
                        emailCountdown--;
                        if (emailCountdown <= 0) {
                            clearInterval(emailTimer);
                            btn.textContent = '重新获取';
                            btn.disabled = false;
                        } else {
                            btn.textContent = emailCountdown + 's';
                        }
                    }, 1000);
                } else {
                    alert('发送失败：' + (data.error || '未知错误'));
                    btn.disabled = false;
                    btn.textContent = '获取验证码';
                }
            })
            .catch(err => {
                alert('请求失败，请稍后重试');
                btn.disabled = false;
                btn.textContent = '获取验证码';
            });
        }

        // ===== 短信验证码 =====
        let smsCountdown = 0;
        let smsTimer = null;

        function sendSmsCode() {
            const phone = document.getElementById('reg_phone').value;
            if (!phone || !phone.match(/^1[3-9]\d{9}$/)) {
                alert('请输入有效的11位手机号码');
                return;
            }
            if (smsCountdown > 0) return;

            const btn = document.getElementById('sendSmsCodeBtn');
            btn.disabled = true;
            btn.textContent = '发送中...';

            fetch('/send_sms_code.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'phone=' + encodeURIComponent(phone)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message || '验证码已发送到您的手机');
                    smsCountdown = 60;
                    btn.textContent = smsCountdown + 's';
                    smsTimer = setInterval(() => {
                        smsCountdown--;
                        if (smsCountdown <= 0) {
                            clearInterval(smsTimer);
                            btn.textContent = '重新获取';
                            btn.disabled = false;
                        } else {
                            btn.textContent = smsCountdown + 's';
                        }
                    }, 1000);
                } else {
                    alert('发送失败：' + (data.error || '未知错误'));
                    btn.disabled = false;
                    btn.textContent = '获取验证码';
                }
            })
            .catch(err => {
                alert('请求失败，请稍后重试');
                btn.disabled = false;
                btn.textContent = '获取验证码';
            });
        }

        // ===== 表单提交检查 =====
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const email = document.getElementById('reg_email').value;
            const phone = document.getElementById('reg_phone').value;
            const emailCode = document.getElementById('reg_email_code').value;
            const smsCode = document.getElementById('reg_sms_code').value;

            if (!email && !phone) {
                e.preventDefault();
                alert('请至少填写邮箱或手机号码');
                return;
            }
            if (email && !emailCode) {
                e.preventDefault();
                alert('请输入邮箱验证码');
                return;
            }
            if (phone && !smsCode) {
                e.preventDefault();
                alert('请输入手机验证码');
                return;
            }
        });
    </script>
</body>
</html>