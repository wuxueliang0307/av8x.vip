<?php
session_start();
$page_title = '隐私政策 - AV8X';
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
        body { background: #0f0f13; color: #e0e0e0; font-family: system-ui, sans-serif; padding-bottom: 75px; line-height: 1.7; }
        .container { max-width: 800px; margin: 2rem auto; padding: 0 1.5rem; }
        h1 { color: #f59e0b; border-bottom: 2px solid #334155; padding-bottom: 1rem; }
        .content { background: #1e293b; border-radius: 1rem; padding: 2rem; margin-top: 1.5rem; }
        .content h2 { color: #60a5fa; margin: 1.2rem 0 0.5rem; }
        .content p { color: #cbd5e1; margin-bottom: 0.6rem; }
        .back-link { display: inline-block; margin-top: 1.5rem; color: #60a5fa; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>隐私政策</h1>
        <div class="content">
            <p>最后更新日期：2026年7月7日</p>
            <h2>1. 信息收集</h2>
            <p>我们收集您主动提供的信息，如注册时填写的用户名、邮箱等。</p>
            <h2>2. 信息使用</h2>
            <p>我们仅使用您的信息来提供和改进服务，不会出售给第三方。</p>
            <h2>3. 信息保护</h2>
            <p>我们采取合理的安全措施保护您的数据，但互联网传输无法保证100%安全。</p>
            <h2>4. Cookie</h2>
            <p>我们使用Cookie来记住您的登录状态和偏好设置。</p>
            <h2>5. 联系方式</h2>
            <p>如有隐私相关问题，请通过 <a href="contact.php" style="color:#f59e0b;">联系我们</a> 页面与我们联系。</p>
            <a href="about.php" class="back-link">← 返回关于我们</a>
        </div>
    </div>
    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>