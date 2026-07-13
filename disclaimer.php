<?php
session_start();
$page_title = '免责声明 - AV8X';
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
        <h1>免责声明</h1>
        <div class="content">
            <h2>1. 内容来源</h2>
            <p>本站部分资源来源于网络，我们仅提供导航和推荐，不存储任何版权内容。</p>
            <h2>2. 链接责任</h2>
            <p>我们推荐的第三方网站内容由其各自所有者负责，我们不对其内容的合法性、完整性或准确性承担任何责任。</p>
            <h2>3. 用户行为</h2>
            <p>用户应自行判断所访问内容的合法性，并遵守当地法律法规。</p>
            <h2>4. 免责范围</h2>
            <p>我们不对因使用本站推荐内容而导致的任何直接或间接损失负责。</p>
            <h2>5. 变更通知</h2>
            <p>本免责声明可能随时更新，请定期查看。</p>
            <a href="about.php" class="back-link">← 返回关于我们</a>
        </div>
    </div>
    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>