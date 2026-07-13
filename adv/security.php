<?php
$page_title = '安全设置';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

$msg = '';
$error = '';

// 获取当前广告主完整数据
$stmt = $pdo->prepare("SELECT * FROM advertisers WHERE id = ?");
$stmt->execute([$advertiser['id']]);
$currentData = $stmt->fetch();
$hasGoogle   = !empty($currentData['google_secret']);
$hasTelegram = !empty($currentData['telegram_chat_id']) && $currentData['telegram_verified'];

// 生成 Google 密钥（如需绑定）
$newSecret = '';
if (!$hasGoogle) {
    require_once dirname(__DIR__) . '/inc/GoogleAuthenticator.php';
    $ga = new GoogleAuthenticator();
    $newSecret = $ga->createSecret();
}

// ========== 修改密码 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $oldPassword     = trim($_POST['old_password'] ?? '');
    $newPassword     = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare("SELECT password FROM advertisers WHERE id = ?");
    $stmt->execute([$advertiser['id']]);
    $hash = $stmt->fetchColumn();

    $validOld = false;
    if ($oldPassword === $hash) $validOld = true;
    elseif (md5($oldPassword) === $hash) $validOld = true;
    elseif (password_verify($oldPassword, $hash)) $validOld = true;

    if (!$validOld) {
        $error = '旧密码不正确';
    } elseif (strlen($newPassword) < 6) {
        $error = '新密码不能少于6位';
    } elseif ($newPassword !== $confirmPassword) {
        $error = '两次输入的新密码不一致';
    } else {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE advertisers SET password = ? WHERE id = ?")->execute([$newHash, $advertiser['id']]);
        $msg = '密码修改成功';
    }
}

// ========== 绑定 Google 验证器 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bind_google'])) {
    $secret     = trim($_POST['google_secret'] ?? '');
    $googleCode = trim($_POST['google_code'] ?? '');

    if ($secret && $googleCode) {
        require_once dirname(__DIR__) . '/inc/GoogleAuthenticator.php';
        $ga = new GoogleAuthenticator();
        if ($ga->verifyCode($secret, $googleCode)) {
            $pdo->prepare("UPDATE advertisers SET google_secret = ? WHERE id = ?")->execute([$secret, $advertiser['id']]);
            $msg = 'Google 验证器绑定成功！';
            $hasGoogle = true;
        } else {
            $error = '验证码错误，请重试';
        }
    }
}

// ========== 解绑 Google 验证器 ==========
if (isset($_POST['unbind_google'])) {
    $pdo->prepare("UPDATE advertisers SET google_secret = NULL WHERE id = ?")->execute([$advertiser['id']]);
    $msg = 'Google 验证器已解绑';
    $hasGoogle = false;
}

// ========== 发送 Telegram 验证码 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_telegram_code'])) {
    $chatId = trim($_POST['telegram_chat_id'] ?? '');
    if ($chatId && is_numeric($chatId)) {
        $code = rand(100000, 999999);
        // 保存验证码和临时 Chat ID（还未绑定）
        $pdo->prepare("UPDATE advertisers SET telegram_verify_code = ?, telegram_chat_id = ? WHERE id = ?")
            ->execute([$code, $chatId, $advertiser['id']]);

        // 使用客服机器人发送验证码
        $botToken = '8807185978:AAFbh3duptaVk5CVpD62wzZMxoaO0X210aE';
        $text = "🔐 AVSVA 安全验证\n验证码：<b>{$code}</b>\n请在安全设置页面输入此验证码完成绑定。";
        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        $res = json_decode($response, true);
        if ($res['ok']) {
            $msg = '验证码已发送到您的 Telegram，请查收并输入。';
        } else {
            $error = '发送失败：' . ($res['description'] ?? '未知错误。请确认已打开机器人并发送过消息。');
        }
    } else {
        $error = '请输入有效的 Chat ID（纯数字）';
    }
}

// ========== 验证并绑定 Telegram ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bind_telegram'])) {
    $chatId     = trim($_POST['telegram_chat_id'] ?? '');
    $verifyCode = trim($_POST['telegram_verify_code'] ?? '');

    if ($chatId && $verifyCode) {
        $stmt = $pdo->prepare("SELECT telegram_verify_code FROM advertisers WHERE id = ?");
        $stmt->execute([$advertiser['id']]);
        $correctCode = $stmt->fetchColumn();

        if ($verifyCode === $correctCode) {
            $pdo->prepare("UPDATE advertisers SET telegram_chat_id = ?, telegram_verified = 1 WHERE id = ?")
                ->execute([$chatId, $advertiser['id']]);
            $msg = 'Telegram 绑定成功！';
            $hasTelegram = true;
        } else {
            $error = '验证码错误，请重试';
        }
    } else {
        $error = '请填写 Chat ID 和验证码';
    }
}

// ========== 解绑 Telegram ==========
if (isset($_POST['unbind_telegram'])) {
    $pdo->prepare("UPDATE advertisers SET telegram_chat_id = NULL, telegram_verified = 0 WHERE id = ?")->execute([$advertiser['id']]);
    $msg = 'Telegram 已解绑';
    $hasTelegram = false;
}

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>安全设置</h2>
    <p>保护您的账户安全</p>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- 修改密码 -->
<div class="card">
    <div class="card-header"><h3><i class="fas fa-lock"></i> 修改密码</h3></div>
    <form method="post">
        <div class="form-grid">
            <div class="form-group"><label>旧密码</label><input type="password" name="old_password" class="form-control" required></div>
            <div class="form-group"><label>新密码</label><input type="password" name="new_password" class="form-control" required minlength="6" placeholder="至少6位"></div>
            <div class="form-group"><label>确认新密码</label><input type="password" name="confirm_password" class="form-control" required minlength="6"></div>
        </div>
        <button type="submit" name="change_password" value="1" class="btn btn-primary mt-3">修改密码</button>
    </form>
</div>

<!-- Google 两步验证 -->
<div class="card">
    <div class="card-header"><h3><i class="fas fa-qrcode"></i> Google 两步验证</h3></div>
    <?php if ($hasGoogle): ?>
        <div class="alert alert-success">✅ 已绑定。每次登录需要输入 6 位验证码。</div>
        <form method="post" onsubmit="return confirm('确定要解绑吗？')">
            <button type="submit" name="unbind_google" value="1" class="btn btn-danger">解绑 Google 验证器</button>
        </form>
    <?php else: ?>
        <div style="text-align:center; margin-bottom:15px;">
            <p class="text-sm text-gray-600">使用 Google Authenticator 扫描二维码</p>
            <div id="qrcode" style="width:180px; height:180px; margin:0 auto;"></div>
            <p class="mt-2 text-xs text-gray-500">或手动输入密钥：<code><?= $newSecret ?></code></p>
        </div>
        <form method="post">
            <input type="hidden" name="google_secret" value="<?= $newSecret ?>">
            <div class="form-group"><label>验证码</label><input type="text" name="google_code" class="form-control" required maxlength="6" pattern="[0-9]{6}" placeholder="输入 6 位验证码"></div>
            <button type="submit" name="bind_google" value="1" class="btn btn-primary">绑定 Google 验证器</button>
        </form>
        <script src="/assets/js/qrcode.min.js"></script>
        <script>
        new QRCode(document.getElementById("qrcode"), {
            text: "otpauth://totp/AVSVA:<?= htmlspecialchars($advertiser['username']) ?>?secret=<?= $newSecret ?>&issuer=AVSVA",
            width: 180, height: 180
        });
        </script>
    <?php endif; ?>
</div>

<!-- Telegram 绑定 -->
<div class="card">
    <div class="card-header"><h3><i class="fab fa-telegram"></i> Telegram 通知绑定</h3></div>
    <?php if ($hasTelegram): ?>
        <div class="alert alert-success">✅ 已绑定 Telegram（Chat ID: <?= htmlspecialchars($currentData['telegram_chat_id']) ?>）。</div>
        <form method="post" onsubmit="return confirm('确定要解绑吗？')">
            <button type="submit" name="unbind_telegram" value="1" class="btn btn-danger">解绑 Telegram</button>
        </form>
    <?php else: ?>
        <div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:15px;">
            <p><strong>📌 绑定步骤：</strong></p>
            <ol>
                <li>点击下方按钮打开机器人 <strong>@avsva_support_bot</strong></li>
                <li>在机器人对话框中点击 <strong>Start</strong> 或发送任意消息</li>
                <li>获取机器人回复的 Chat ID，填入下方输入框</li>
                <li>点击 <strong>获取验证码</strong></li>
                <li>输入收到的6位验证码，点击 <strong>绑定 Telegram</strong></li>
            </ol>
            <a href="https://t.me/avsva_support_bot" target="_blank" class="btn btn-primary" style="margin-top:10px;">
                <i class="fab fa-telegram"></i> 打开机器人获取 Chat ID
            </a>
        </div>
        <!-- 发送验证码表单（独立） -->
        <form method="post" style="margin-bottom:15px;">
            <div class="form-group">
                <label>你的 Telegram Chat ID</label>
                <input type="text" name="telegram_chat_id" class="form-control" required placeholder="从机器人处获取">
            </div>
            <button type="submit" name="send_telegram_code" value="1" class="btn btn-secondary">
                <i class="fas fa-paper-plane"></i> 获取验证码
            </button>
        </form>
        <!-- 绑定表单（独立） -->
        <form method="post">
            <input type="hidden" name="telegram_chat_id" id="hiddenChatId" value="">
            <div class="form-group">
                <label>验证码</label>
                <input type="text" name="telegram_verify_code" class="form-control" required maxlength="6" pattern="[0-9]{6}" placeholder="输入6位验证码">
            </div>
            <button type="submit" name="bind_telegram" value="1" class="btn btn-primary">绑定 Telegram</button>
        </form>
        <script>
        // 同步两个表单的 Chat ID
        document.querySelector('input[name="telegram_chat_id"]').addEventListener('input', function() {
            document.getElementById('hiddenChatId').value = this.value;
        });
        </script>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>