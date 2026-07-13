<?php
session_start();
require_once dirname(__DIR__) . '/config.php';

$ref = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$error = '';
$success = false;

// 验证推荐码是否存在
if ($ref) {
    $stmt = $pdo->prepare("SELECT id, name FROM promoters WHERE code = ? AND status = 1");
    $stmt->execute([$ref]);
    $parent = $stmt->fetch();
    if (!$parent) {
        $error = '无效的推广码，请联系邀请人。';
    }
} else {
    $error = '缺少推广码，请通过上级推广员的邀请链接访问。';
}

// 处理注册表单
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $parent) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (empty($username)) {
        $error = '请输入用户名';
    } elseif (empty($password) || strlen($password) < 6) {
        $error = '密码至少6位';
    } elseif ($password !== $confirm) {
        $error = '两次密码不一致';
    } else {
        // 检查用户名是否已存在
        $stmt = $pdo->prepare("SELECT id FROM promoters WHERE name = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = '用户名已被占用';
        } else {
            // 生成推广码（6位随机）
            $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            // 确保唯一
            $stmt = $pdo->prepare("SELECT id FROM promoters WHERE code = ?");
            while ($stmt->execute([$code]) && $stmt->fetch()) {
                $code = '';
                for ($i = 0; $i < 6; $i++) {
                    $code .= $chars[random_int(0, strlen($chars) - 1)];
                }
            }

            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO promoters (name, code, password, parent_id, status, addtime) VALUES (?, ?, ?, ?, 1, UNIX_TIMESTAMP())");
            $stmt->execute([$username, $code, $hashed, $parent['id']]);

            // 自动登录
            $_SESSION['promoter_id'] = $pdo->lastInsertId();
            $_SESSION['promoter_name'] = $username;
            $_SESSION['promoter_code'] = $code;
            $_SESSION['promoter_commission'] = 30; // 默认佣金比例

            $success = true;
            header('Location: index.php');
            exit;
        }
    }
}

$page_title = '注册成为推广员';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?= $page_title ?> - AV8X</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, 'Segoe UI', Roboto, 'PingFang SC', sans-serif;
            background: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .register-box {
            background: #fff;
            border-radius: 16px;
            padding: 32px 28px;
            max-width: 420px;
            width: 100%;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }
        .register-box h1 {
            font-size: 1.5rem;
            margin-bottom: 6px;
            color: #1e293b;
        }
        .register-box .sub {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 24px;
        }
        .register-box .form-group {
            margin-bottom: 16px;
        }
        .register-box label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 4px;
        }
        .register-box input[type="text"],
        .register-box input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        .register-box input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        .register-box .btn {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
        }
        .register-box .btn:hover {
            background: #5a6fd6;
        }
        .register-box .error {
            background: #fef2f2;
            color: #dc2626;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            border: 1px solid #fecaca;
        }
        .register-box .info {
            background: #eff6ff;
            color: #2563eb;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            border: 1px solid #bfdbfe;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
<div class="register-box">
    <h1>📢 成为推广员</h1>
    <p class="sub">注册后即可开始推广，赚取佣金</p>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($parent): ?>
        <div class="info">
            🔗 正在通过 <strong><?= htmlspecialchars($parent['name']) ?></strong> 的邀请注册
        </div>
        <form method="post">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>密码（至少6位）</label>
                <input type="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label>确认密码</label>
                <input type="password" name="confirm" required>
            </div>
            <button type="submit" class="btn">注册并登录</button>
        </form>
        <p style="margin-top: 16px; font-size: 0.8rem; color: #94a3b8; text-align:center;">
            已有账号？ <a href="login.php" style="color:#667eea;">去登录</a>
        </p>
    <?php else: ?>
        <div class="error"><?= htmlspecialchars($error ?: '无效的邀请链接，请联系推广员获取正确链接。') ?></div>
    <?php endif; ?>
</div>
</body>
</html>