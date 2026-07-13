<?php
session_start();
$page_title = '服务条款 - AV8X';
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
        <h1>服务条款</h1>
        <div class="content">
            <h2>1. 接受条款</h2>
            <p>使用本网站即表示您同意遵守以下所有条款。</p>
            <h2>2. 用户注册</h2>
            <p>您必须年满18周岁才能注册和使用本站服务。您需对自己的账号安全负责。</p>
            <h2>3. 内容使用</h2>
            <p>本站提供的内容仅供个人娱乐和学习，不得用于商业用途。</p>
            <h2>4. 禁止行为</h2>
            <p>禁止利用本站进行任何违法、侵权或骚扰他人的行为。</p>
            <h2>5. 终止服务</h2>
            <p>我们保留在不通知的情况下，终止违反本条款的用户账号的权利。</p>
            <h2>6. 法律适用</h2>
            <p>本条款受中华人民共和国法律管辖。</p>
            <a href="about.php" class="back-link">← 返回关于我们</a>
        </div>
    </div>
    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>