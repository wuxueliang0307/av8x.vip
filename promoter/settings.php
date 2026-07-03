<?php
$page_title = '设置';
require __DIR__ . '/header.php';

$msg = '';
$error = '';

// 获取当前推广员完整数据
$stmt = $pdo->prepare("SELECT * FROM promoters WHERE id = ?");
$stmt->execute([$promoter['id']]);
$currentData = $stmt->fetch();
$hasGoogle   = !empty($currentData['google_secret']);
$hasTelegram = !empty($currentData['telegram_chat_id']) && $currentData['telegram_verified'];

// 生成新密钥（用于绑定）
$newSecret = '';
if (!$hasGoogle) {
    require_once dirname(__DIR__) . '/inc/GoogleAuthenticator.php';
    $ga = new GoogleAuthenticator();
    $newSecret = $ga->createSecret();
}

// ========== 修改密码 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $oldPassword = trim($_POST['old_password'] ?? '');
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare("SELECT password FROM promoters WHERE id = ?");
    $stmt->execute([$promoter['id']]);
    $currentHash = $stmt->fetchColumn();

    if (md5($oldPassword) !== $currentHash) {
        $error = '旧密码不正确';
    } elseif (strlen($newPassword) < 6) {
        $error = '新密码不能少于6位';
    } elseif ($newPassword !== $confirmPassword) {
        $error = '两次输入的新密码不一致';
    } else {
        $pdo->prepare("UPDATE promoters SET password = ? WHERE id = ?")->execute([md5($newPassword), $promoter['id']]);
        $msg = '密码修改成功';
    }
}

// ========== 绑定 Google 验证器 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bind_google'])) {
    $secret = trim($_POST['google_secret'] ?? '');
    $googleCode = trim($_POST['google_code'] ?? '');

    if ($secret && $googleCode) {
        require_once dirname(__DIR__) . '/inc/GoogleAuthenticator.php';
        $ga = new GoogleAuthenticator();
        if ($ga->verifyCode($secret, $googleCode)) {
            $pdo->prepare("UPDATE promoters SET google_secret = ? WHERE id = ?")->execute([$secret, $promoter['id']]);
            $msg = 'Google 验证器绑定成功！';
            $hasGoogle = true;
        } else {
            $error = '验证码错误，请重试';
        }
    }
}

// ========== 解绑 Google 验证器 ==========
if (isset($_POST['unbind_google'])) {
    $pdo->prepare("UPDATE promoters SET google_secret = NULL WHERE id = ?")->execute([$promoter['id']]);
    $msg = 'Google 验证器已解绑';
    $hasGoogle = false;
}

// ========== 发送 Telegram 验证码 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_telegram_code'])) {
    $chatId = trim($_POST['telegram_chat_id'] ?? '');
    if ($chatId && is_numeric($chatId)) {
        $code = rand(100000, 999999);
        $pdo->prepare("UPDATE promoters SET telegram_verify_code = ?, telegram_chat_id = ? WHERE id = ?")->execute([$code, $chatId, $promoter['id']]);

        $botToken = '8807185978:AAFbh3duptaVk5CVpD62wzZMxoaO0X210aE';
        $text = "🔐 AVSVA 安全验证\n推广员：{$promoter['name']}\n验证码：<b>{$code}</b>\n请在安全设置页面输入此验证码完成绑定。";
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => "https://api.telegram.org/bot{$botToken}/sendMessage",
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
    $chatId = trim($_POST['telegram_chat_id'] ?? '');
    $verifyCode = trim($_POST['telegram_verify_code'] ?? '');

    if ($chatId && $verifyCode) {
        $stmt = $pdo->prepare("SELECT telegram_verify_code FROM promoters WHERE id = ?");
        $stmt->execute([$promoter['id']]);
        $correctCode = $stmt->fetchColumn();

        if ($verifyCode === $correctCode) {
            $pdo->prepare("UPDATE promoters SET telegram_chat_id = ?, telegram_verified = 1 WHERE id = ?")->execute([$chatId, $promoter['id']]);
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
    $pdo->prepare("UPDATE promoters SET telegram_chat_id = NULL, telegram_verified = 0 WHERE id = ?")->execute([$promoter['id']]);
    $msg = 'Telegram 已解绑';
    $hasTelegram = false;
}
?>

<style>
    .section-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.04); }
    .section-card h3 { font-size: 1.1rem; font-weight: 600; margin-bottom: 16px; color: #1e293b; display: flex; align-items: center; gap: 6px; }
    .info-table { width: 100%; border-collapse: collapse; }
    .info-table th, .info-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; text-align: left; }
    .info-table th { background: #f8fafc; color: #64748b; font-weight: 600; width: 150px; }
    .info-table td { color: #334155; }
    .form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.9rem; transition: 0.2s; }
    .form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.1); }
    .btn-primary { background: #2563eb; color: #fff; border: none; padding: 8px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.9rem; display: inline-block; text-align: center; }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-danger { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; padding: 8px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.9rem; }
    .btn-danger:hover { background: #fecaca; }
    .btn-secondary { background: #4b5563; color: #fff; padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.9rem; }
    .btn-secondary:hover { background: #374151; }
    .flex-row { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
    .qr-box { background: #f9fafb; padding: 20px; border-radius: 10px; text-align: center; margin-bottom: 16px; }
    .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem; }
    .alert-success { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
    .alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
</style>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- 我的信息 -->
<div class="section-card">
    <h3>👤 我的信息</h3>
    <table class="info-table">
        <tr><th>推广码</th><td><strong><?= htmlspecialchars($promoter['code']) ?></strong></td></tr>
        <tr><th>名称</th><td><?= htmlspecialchars($promoter['name']) ?></td></tr>
        <tr><th>佣金比例</th><td><?= htmlspecialchars($promoter['commission']) ?>%</td></tr>
        <tr><th>Google 验证</th><td><?= $hasGoogle ? '✅ 已绑定' : '❌ 未绑定' ?></td></tr>
        <tr><th>Telegram 通知</th><td><?= $hasTelegram ? '✅ 已绑定' : '❌ 未绑定' ?></td></tr>
    </table>
</div>

<!-- 修改密码 -->
<div class="section-card">
    <h3>🔒 修改密码</h3>
    <form method="post">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">旧密码</label>
                <input type="password" name="old_password" class="form-control" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">新密码</label>
                <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="至少6位">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">确认新密码</label>
                <input type="password" name="confirm_password" class="form-control" required minlength="6">
            </div>
        </div>
        <button type="submit" name="change_password" value="1" class="btn-primary mt-4">修改密码</button>
    </form>
</div>

<!-- Google 两步验证 -->
<div class="section-card">
    <h3>📱 Google 两步验证</h3>
    <?php if ($hasGoogle): ?>
        <div class="alert alert-success">✅ 已绑定。每次登录需要输入 6 位验证码。</div>
        <form method="post" onsubmit="return confirm('确定要解绑吗？')">
            <button type="submit" name="unbind_google" value="1" class="btn-danger">解绑 Google 验证器</button>
        </form>
    <?php else: ?>
        <div class="qr-box">
            <p class="mb-2 text-sm text-gray-600">使用 Google Authenticator 扫描二维码</p>
            <div id="qrcode" style="width:180px;height:180px;margin:0 auto;"></div>
            <p class="mt-2 text-xs text-gray-500">或手动输入密钥：<code class="bg-gray-200 px-2 py-1 rounded"><?= $newSecret ?></code></p>
        </div>
        <form method="post">
            <input type="hidden" name="google_secret" value="<?= $newSecret ?>">
            <div class="form-group mb-3">
                <label class="block text-sm font-medium mb-1">验证码</label>
                <input type="text" name="google_code" class="form-control" required maxlength="6" pattern="[0-9]{6}" placeholder="输入 6 位验证码">
            </div>
            <button type="submit" name="bind_google" value="1" class="btn-primary">绑定 Google 验证器</button>
        </form>
        <script src="/assets/js/qrcode.min.js"></script>
        <script>
        var url = "otpauth://totp/AVSVA:<?= htmlspecialchars($promoter['code']) ?>?secret=<?= $newSecret ?>&issuer=AVSVA";
        new QRCode(document.getElementById("qrcode"), { text: url, width: 180, height: 180, correctLevel: QRCode.CorrectLevel.M });
        </script>
    <?php endif; ?>
</div>

<!-- Telegram 绑定 -->
<div class="section-card">
    <h3>✈️ Telegram 通知绑定</h3>
    <?php if ($hasTelegram): ?>
        <div class="alert alert-success">✅ 已绑定 Telegram（Chat ID: <?= htmlspecialchars($currentData['telegram_chat_id']) ?>）。你将收到推广数据通知。</div>
        <form method="post" onsubmit="return confirm('确定要解绑吗？')">
            <button type="submit" name="unbind_telegram" value="1" class="btn-danger">解绑 Telegram</button>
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
            <a href="https://t.me/avsva_support_bot" target="_blank" class="btn-primary" style="margin-top:10px;">
                ✈️ 打开机器人获取 Chat ID
            </a>
        </div>
        <!-- 发送验证码表单 -->
        <form method="post" style="margin-bottom:15px;">
            <div class="form-group mb-3">
                <label class="block text-sm font-medium mb-1">Telegram Chat ID</label>
                <input type="text" name="telegram_chat_id" class="form-control" required placeholder="从机器人处获取">
            </div>
            <button type="submit" name="send_telegram_code" value="1" class="btn-secondary">
                📩 获取验证码
            </button>
        </form>
        <!-- 绑定表单 -->
        <form method="post">
            <input type="hidden" name="telegram_chat_id" id="hiddenChatId" value="">
            <div class="form-group mb-3">
                <label class="block text-sm font-medium mb-1">验证码</label>
                <input type="text" name="telegram_verify_code" class="form-control" required maxlength="6" pattern="[0-9]{6}" placeholder="输入收到的 6 位验证码">
            </div>
            <button type="submit" name="bind_telegram" value="1" class="btn-primary">绑定 Telegram</button>
        </form>
        <script>
        document.querySelector('input[name="telegram_chat_id"]').addEventListener('input', function() {
            document.getElementById('hiddenChatId').value = this.value;
        });
        </script>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>