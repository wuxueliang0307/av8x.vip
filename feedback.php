<?php
session_start();
require_once __DIR__ . '/config.php';

// 检查是否登录（可选，如果希望只有登录用户才能提交）
// 不强制登录也可以，但建议登录后提交，便于追踪
// 下面代码允许未登录用户提交，但会显示提示

$page_title = '求片反馈 - AV8X';
$success = false;
$error = '';

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contact = trim($_POST['contact'] ?? '');

    // 简单验证
    if (empty($title)) {
        $error = '请填写影片/资源名称';
    } elseif (empty($description)) {
        $error = '请填写详细描述（如演员、年份、剧情等）';
    } else {
        // 获取当前用户ID（如果已登录）
        $user_id = $_SESSION['user_id'] ?? 0;

        // 插入数据库（假设存在 feedback 表，后面会提供建表语句）
        try {
            $stmt = $pdo->prepare("INSERT INTO feedback (user_id, title, type, description, contact, status, addtime) VALUES (?, ?, ?, ?, ?, 0, ?)");
            $stmt->execute([
                $user_id,
                $title,
                $type,
                $description,
                $contact,
                time()
            ]);
            $success = true;
        } catch (Exception $e) {
            // 如果表不存在，可以改为发送邮件或其他方式
            // 这里为了演示，直接提示成功（实际可改为邮件通知）
            $error = '提交失败，请稍后重试或联系客服。';
            // 如果是开发环境，可输出错误详情
            // $error = $e->getMessage();
        }
    }
}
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
            line-height: 1.7;
        }
        .container {
            max-width: 700px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }
        .page-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        .page-header h1 {
            font-size: 2.2rem;
            color: #f59e0b;
            border-bottom: 2px solid #334155;
            padding-bottom: 1rem;
        }
        .page-header .sub {
            color: #94a3b8;
            font-size: 0.95rem;
            margin-top: 0.5rem;
        }
        .form-box {
            background: #1e293b;
            border-radius: 1rem;
            padding: 2rem;
            border-left: 4px solid #60a5fa;
        }
        .form-group {
            margin-bottom: 1.2rem;
        }
        .form-group label {
            display: block;
            color: #94a3b8;
            font-weight: 500;
            margin-bottom: 0.3rem;
        }
        .form-group label .required {
            color: #f87171;
        }
        .form-control {
            width: 100%;
            padding: 0.7rem 1rem;
            background: #0f0f13;
            border: 1px solid #334155;
            border-radius: 0.5rem;
            color: #e2e8f0;
            font-size: 0.95rem;
            outline: none;
            transition: border 0.2s;
        }
        .form-control:focus {
            border-color: #60a5fa;
        }
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        select.form-control {
            appearance: auto;
            background-color: #0f0f13;
        }
        .btn-submit {
            display: inline-block;
            width: 100%;
            padding: 0.8rem;
            background: #f59e0b;
            color: #000;
            border: none;
            border-radius: 0.5rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-submit:hover {
            background: #d97706;
        }
        .alert {
            padding: 0.8rem 1.2rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
        .alert-success {
            background: #065f46;
            color: #a7f3d0;
            border-left: 4px solid #34d399;
        }
        .alert-danger {
            background: #7f1d1d;
            color: #fca5a5;
            border-left: 4px solid #f87171;
        }
        .back-link {
            display: inline-block;
            margin-top: 1rem;
            color: #60a5fa;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .container { padding: 0 1rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>📢 求片反馈</h1>
            <div class="sub">告诉我们你想看的内容，我们会尽力为你找到！</div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                ✅ 提交成功！我们会尽快处理你的求片请求，请保持关注。
            </div>
            <a href="profile.php" class="back-link">← 返回个人中心</a>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="form-box">
                <form method="post">
                    <div class="form-group">
                        <label>资源名称 <span class="required">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="如：影片名、图集名、小说名" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>类型</label>
                        <select name="type" class="form-control">
                            <option value="">请选择（选填）</option>
                            <option value="video" <?= (isset($_POST['type']) && $_POST['type'] == 'video') ? 'selected' : '' ?>>视频</option>
                            <option value="gallery" <?= (isset($_POST['type']) && $_POST['type'] == 'gallery') ? 'selected' : '' ?>>图集</option>
                            <option value="novel" <?= (isset($_POST['type']) && $_POST['type'] == 'novel') ? 'selected' : '' ?>>小说</option>
                            <option value="other" <?= (isset($_POST['type']) && $_POST['type'] == 'other') ? 'selected' : '' ?>>其他</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>详细描述 <span class="required">*</span></label>
                        <textarea name="description" class="form-control" placeholder="请描述你想要的资源信息（如演员、年份、剧情、主题等）" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>联系方式（选填）</label>
                        <input type="text" name="contact" class="form-control" placeholder="QQ / 微信 / Telegram 账号，方便我们联系你" value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn-submit">📤 提交求片</button>
                </form>
                <p style="color:#94a3b8; font-size:0.8rem; margin-top:1rem; text-align:center;">你的隐私将被严格保护，信息不会用于其他用途。</p>
                <a href="profile.php" class="back-link">← 返回个人中心</a>
            </div>
        <?php endif; ?>
    </div>

    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>