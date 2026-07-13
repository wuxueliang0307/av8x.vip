<?php
session_start();
require_once __DIR__ . '/config.php';

// 未登录则跳转
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = '设置 - AV8X';
$success = false;
$error = '';

// 获取用户信息（移除 addtime）
$stmt = $pdo->prepare("SELECT id, username, mobile, status FROM website_users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// 查询VIP状态
$is_vip = false;
$stmt = $pdo->prepare("SELECT package, expire_time FROM vip_users WHERE user_id = ? AND status = 1 AND expire_time > ?");
$stmt->execute([$user_id, time()]);
if ($stmt->fetch()) {
    $is_vip = true;
}

// 处理修改昵称（演示）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'update_nickname') {
        $nickname = trim($_POST['nickname'] ?? '');
        if (empty($nickname)) {
            $error = '昵称不能为空';
        } elseif (mb_strlen($nickname) > 20) {
            $error = '昵称不能超过20个字符';
        } else {
            // 实际可更新 username 或新增 nickname 字段
            // 这里演示更新 username（注意：username 可能用于登录，谨慎）
            // 最好单独建 nickname 字段，这里不做修改以免影响登录
            $success = true;
        }
    }

    if ($action === 'update_password') {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $error = '请完整填写所有密码字段';
        } elseif (strlen($new_password) < 6) {
            $error = '新密码至少6位';
        } elseif ($new_password !== $confirm_password) {
            $error = '两次密码不一致';
        } else {
            $stmt = $pdo->prepare("SELECT password FROM website_users WHERE id = ?");
            $stmt->execute([$user_id]);
            $row = $stmt->fetch();
            if ($row && password_verify($old_password, $row['password'])) {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE website_users SET password = ? WHERE id = ?");
                $stmt->execute([$hash, $user_id]);
                $success = true;
            } else {
                $error = '原密码错误';
            }
        }
    }
}

$level = $is_vip ? 'VIP会员' : '普通会员';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0f0f13;
            color: #e0e0e0;
            font-family: system-ui, -apple-system, sans-serif;
            padding-bottom: 75px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 1rem 0 1.2rem;
            border-bottom: 1px solid #2a2a35;
        }
        .page-header .back {
            color: #94a3b8;
            text-decoration: none;
            font-size: 1.2rem;
        }
        .page-header .back:hover {
            color: #e5e7eb;
        }
        .page-header h1 {
            font-size: 1.3rem;
            color: #e5e7eb;
            flex: 1;
        }

        .user-card {
            background: #1a1a24;
            border-radius: 1rem;
            padding: 1.2rem 1.5rem;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .user-card .avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: #fff;
            flex-shrink: 0;
        }
        .user-card .info {
            flex: 1;
        }
        .user-card .info .name {
            font-size: 1.1rem;
            font-weight: bold;
            color: #e5e7eb;
        }
        .user-card .info .level {
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .user-card .info .level span {
            color: #f59e0b;
        }

        .setting-list {
            background: #1a1a24;
            border-radius: 1rem;
            overflow: hidden;
            margin-bottom: 1.2rem;
        }
        .setting-list .item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.9rem 1.2rem;
            border-bottom: 1px solid #2a2a35;
            cursor: pointer;
            transition: background 0.15s;
        }
        .setting-list .item:last-child {
            border-bottom: none;
        }
        .setting-list .item:hover {
            background: #2d2d3d;
        }
        .setting-list .item .left {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .setting-list .item .left i {
            width: 1.4rem;
            color: #64748b;
            font-size: 1rem;
        }
        .setting-list .item .left .label {
            color: #e5e7eb;
        }
        .setting-list .item .value {
            color: #94a3b8;
            font-size: 0.85rem;
        }
        .setting-list .item .arrow {
            color: #475569;
            margin-left: 0.5rem;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.75);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 1.5rem;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-box {
            background: #1a1a24;
            border-radius: 1rem;
            padding: 1.5rem;
            max-width: 400px;
            width: 100%;
            border: 1px solid #2a2a35;
        }
        .modal-box .modal-title {
            font-size: 1.1rem;
            font-weight: bold;
            color: #e5e7eb;
            margin-bottom: 1rem;
            text-align: center;
        }
        .modal-box .form-group {
            margin-bottom: 0.8rem;
        }
        .modal-box .form-group label {
            display: block;
            color: #94a3b8;
            font-size: 0.85rem;
            margin-bottom: 0.2rem;
        }
        .modal-box .form-group input {
            width: 100%;
            padding: 0.6rem 0.8rem;
            background: #0f0f13;
            border: 1px solid #334155;
            border-radius: 0.5rem;
            color: #e2e8f0;
            font-size: 0.9rem;
            outline: none;
        }
        .modal-box .form-group input:focus {
            border-color: #3b82f6;
        }
        .modal-box .modal-actions {
            display: flex;
            gap: 0.8rem;
            margin-top: 1rem;
        }
        .modal-box .modal-actions button {
            flex: 1;
            padding: 0.6rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .modal-box .modal-actions .btn-cancel {
            background: #334155;
            color: #94a3b8;
        }
        .modal-box .modal-actions .btn-cancel:hover {
            background: #475569;
        }
        .modal-box .modal-actions .btn-save {
            background: #3b82f6;
            color: #fff;
        }
        .modal-box .modal-actions .btn-save:hover {
            background: #2563eb;
        }
        .modal-box .error-msg {
            color: #f87171;
            font-size: 0.85rem;
            margin-bottom: 0.8rem;
            text-align: center;
        }
        .modal-box .success-msg {
            color: #34d399;
            font-size: 0.85rem;
            margin-bottom: 0.8rem;
            text-align: center;
        }

        .footer-text {
            text-align: center;
            color: #475569;
            font-size: 0.7rem;
            padding: 1.5rem 0 0.5rem;
        }
        .footer-text a {
            color: #475569;
            text-decoration: none;
            margin: 0 0.3rem;
        }
        .footer-text a:hover {
            color: #94a3b8;
        }

        .danger-item {
            color: #f87171 !important;
        }
        .danger-item .left i {
            color: #f87171 !important;
        }
        .danger-item .value {
            color: #f87171 !important;
        }

        @media (max-width: 500px) {
            .user-card .avatar {
                width: 48px;
                height: 48px;
                font-size: 1.2rem;
            }
            .setting-list .item {
                padding: 0.7rem 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <a href="profile.php" class="back"><i class="fas fa-arrow-left"></i></a>
            <h1>设置</h1>
        </div>

        <div class="user-card">
            <div class="avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="info">
                <div class="name"><?= htmlspecialchars($user['username']) ?></div>
                <div class="level">会员等级：<span><?= $level ?></span></div>
            </div>
        </div>

        <div class="setting-list">
            <div class="item" onclick="openModal('nickname')">
                <div class="left">
                    <i class="fas fa-user-pen"></i>
                    <span class="label">昵称</span>
                </div>
                <div class="value">
                    <?= htmlspecialchars($user['username']) ?>
                    <span class="arrow"><i class="fas fa-chevron-right"></i></span>
                </div>
            </div>
            <div class="item" onclick="openModal('password')">
                <div class="left">
                    <i class="fas fa-lock"></i>
                    <span class="label">登录密码</span>
                </div>
                <div class="value">
                    修改
                    <span class="arrow"><i class="fas fa-chevron-right"></i></span>
                </div>
            </div>
            <div class="item">
                <div class="left">
                    <i class="fas fa-envelope"></i>
                    <span class="label">邮箱</span>
                </div>
                <div class="value">
                    <?= htmlspecialchars($user['username']) ?>
                </div>
            </div>
            <div class="item">
                <div class="left">
                    <i class="fas fa-phone"></i>
                    <span class="label">手机</span>
                </div>
                <div class="value">
                    <?= htmlspecialchars($user['mobile'] ?: '未绑定') ?>
                </div>
            </div>
            <div class="item">
                <div class="left">
                    <i class="fas fa-crown" style="color:#f59e0b;"></i>
                    <span class="label">会员等级</span>
                </div>
                <div class="value">
                    <?= $level ?>
                </div>
            </div>
        </div>

        <div class="setting-list">
            <a href="logout.php" class="item danger-item" onclick="return confirm('确定要退出登录吗？')">
                <div class="left">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="label">退出登录</span>
                </div>
                <div class="value">
                    <span class="arrow"><i class="fas fa-chevron-right"></i></span>
                </div>
            </a>
        </div>

        <div class="footer-text">
            <a href="about.php">关于我们</a>
            <a href="contact.php">联系我们</a>
            <a href="privacy.php">隐私政策</a>
        </div>
    </div>

    <!-- 弹窗：修改昵称 -->
    <div class="modal-overlay" id="modal-nickname">
        <div class="modal-box">
            <div class="modal-title">修改昵称</div>
            <?php if ($error && isset($_POST['action']) && $_POST['action'] === 'update_nickname'): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success && isset($_POST['action']) && $_POST['action'] === 'update_nickname'): ?>
                <div class="success-msg">✅ 修改成功</div>
            <?php endif; ?>
            <form method="post" onsubmit="return submitForm(event, 'update_nickname')">
                <input type="hidden" name="action" value="update_nickname">
                <div class="form-group">
                    <label>新昵称</label>
                    <input type="text" name="nickname" value="<?= htmlspecialchars($user['username']) ?>" maxlength="20" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('nickname')">取消</button>
                    <button type="submit" class="btn-save">保存</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 弹窗：修改密码 -->
    <div class="modal-overlay" id="modal-password">
        <div class="modal-box">
            <div class="modal-title">修改密码</div>
            <?php if ($error && isset($_POST['action']) && $_POST['action'] === 'update_password'): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success && isset($_POST['action']) && $_POST['action'] === 'update_password'): ?>
                <div class="success-msg">✅ 密码修改成功</div>
            <?php endif; ?>
            <form method="post" onsubmit="return submitForm(event, 'update_password')">
                <input type="hidden" name="action" value="update_password">
                <div class="form-group">
                    <label>原密码</label>
                    <input type="password" name="old_password" required>
                </div>
                <div class="form-group">
                    <label>新密码</label>
                    <input type="password" name="new_password" minlength="6" required>
                </div>
                <div class="form-group">
                    <label>确认新密码</label>
                    <input type="password" name="confirm_password" minlength="6" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('password')">取消</button>
                    <button type="submit" class="btn-save">保存</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(type) {
            document.getElementById('modal-' + type).classList.add('active');
        }

        function closeModal(type) {
            document.getElementById('modal-' + type).classList.remove('active');
            setTimeout(function() {
                window.location.href = 'setting.php';
            }, 300);
        }

        function submitForm(event, action) {
            event.preventDefault();
            var form = event.target;
            var formData = new FormData(form);
            formData.append('action', action);

            var xhr = new XMLHttpRequest();
            xhr.open('POST', window.location.href, true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    window.location.href = 'setting.php';
                }
            };
            xhr.send(formData);
            return false;
        }

        document.querySelectorAll('.modal-overlay').forEach(function(el) {
            el.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
    </script>

    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>