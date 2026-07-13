<?php
/**
 * 发送验证码
 * 支持短信（短信宝）或邮箱（SMTP）
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/mail_smtp.php';   // 引入 SMTP 函数
require_once __DIR__ . '/smsbao.php';      // 短信宝封装（可独立）

/**
 * 发送验证码（统一入口）
 * @param string $account 邮箱或手机号
 * @param string $type 类型：register/login/reset
 * @return array ['success' => bool, 'message' => string]
 */
function sendVerificationCode($account, $type = 'register') {
    global $pdo;

    // 检查60秒内是否已发送
    $stmt = $pdo->prepare("SELECT id FROM verification_codes WHERE account = ? AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)");
    $stmt->execute([$account]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => '发送过于频繁，请60秒后再试'];
    }

    // 生成6位数字验证码
    $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    // 存入数据库（先删除旧的验证码，防止堆积）
    $stmt = $pdo->prepare("DELETE FROM verification_codes WHERE account = ? AND type = ?");
    $stmt->execute([$account, $type]);

    $stmt = $pdo->prepare("INSERT INTO verification_codes (account, code, type, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$account, $code, $type, $expires]);

    // 判断是手机号还是邮箱
    if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
        // 发送邮件
        $subject = "【AV8X】您的验证码";
        $body = "<h2>AV8X 验证码</h2>
                <p>您的验证码是：<strong style='font-size:24px;color:#f59e0b;'>{$code}</strong></p>
                <p>验证码有效期为5分钟，请尽快使用。</p>
                <p>如果非本人操作，请忽略此邮件。</p>";
        $result = sendEmailSMTP($account, $subject, $body);
        if ($result['success']) {
            return ['success' => true, 'message' => '验证码已发送至邮箱'];
        } else {
            return ['success' => false, 'message' => '邮件发送失败：' . $result['message']];
        }
    } elseif (preg_match('/^1[3-9]\d{9}$/', $account)) {
        // 发送短信（短信宝）
        if (sendSMS($account, $code)) {
            return ['success' => true, 'message' => '验证码已发送至手机'];
        } else {
            return ['success' => false, 'message' => '短信发送失败，请稍后重试'];
        }
    } else {
        return ['success' => false, 'message' => '账号格式不正确'];
    }
}

/**
 * 验证验证码是否正确
 * @param string $account 邮箱或手机号
 * @param string $code 用户输入的验证码
 * @param string $type 类型：register/login/reset
 * @return bool
 */
function verifyCode($account, $code, $type = 'register') {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM verification_codes WHERE account = ? AND code = ? AND type = ? AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
    $stmt->execute([$account, $code, $type]);
    if ($stmt->fetch()) {
        // 验证通过后删除该验证码（一次性使用）
        $stmt = $pdo->prepare("DELETE FROM verification_codes WHERE account = ? AND code = ? AND type = ?");
        $stmt->execute([$account, $code, $type]);
        return true;
    }
    return false;
}

/**
 * 短信宝发送短信
 * @param string $phone 手机号
 * @param string $code  验证码
 * @return bool
 */
function sendSMS($phone, $code) {
    $user = 'cuqixinxi';
    // 官方示例要求密码用 MD5 加密！
    $pass = md5('170a7def1ab14e099e99a0136ac63082');
    $content = "您的验证码是：{$code}，5分钟内有效。如非本人操作，请忽略。【AV8X】";
    $url = "http://api.smsbao.com/sms?u={$user}&p={$pass}&m={$phone}&c=" . rawurlencode($content);

    $result = @file_get_contents($url);
    if ($result === false) {
        return false;
    }
    return trim($result) === '0';
}