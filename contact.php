<?php
session_start();
$page_title = '联系我们 - AV8X';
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
        .contact-card {
            background: #1e293b;
            border-radius: 1rem;
            padding: 2rem;
            margin-bottom: 1.8rem;
            border-left: 4px solid #60a5fa;
        }
        .contact-card h2 {
            color: #60a5fa;
            font-size: 1.4rem;
            margin-bottom: 1rem;
        }
        .contact-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.6rem 0;
            border-bottom: 1px solid #2d3a4f;
        }
        .contact-item:last-child {
            border-bottom: none;
        }
        .contact-item i {
            width: 2rem;
            font-size: 1.4rem;
            color: #f59e0b;
            text-align: center;
        }
        .contact-item .label {
            color: #94a3b8;
            font-weight: 500;
            min-width: 80px;
        }
        .contact-item .value {
            color: #e2e8f0;
            word-break: break-all;
        }
        .contact-item .value a {
            color: #60a5fa;
            text-decoration: none;
        }
        .contact-item .value a:hover {
            text-decoration: underline;
        }
        .info-text {
            background: #1e293b;
            border-radius: 1rem;
            padding: 1.8rem;
            border-left: 4px solid #f59e0b;
            color: #cbd5e1;
        }
        .info-text h2 {
            color: #f59e0b;
            font-size: 1.3rem;
            margin-bottom: 0.8rem;
        }
        .info-text p {
            margin-bottom: 0.6rem;
        }
        .btn-back {
            display: inline-block;
            margin-top: 1.2rem;
            color: #60a5fa;
            text-decoration: none;
        }
        .btn-back:hover {
            text-decoration: underline;
        }
        .footer-links {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1.2rem;
            padding: 1rem 0;
            border-top: 1px solid #334155;
            margin-top: 1.5rem;
        }
        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s;
        }
        .footer-links a:hover {
            color: #f59e0b;
        }
        @media (max-width: 600px) {
            .container { padding: 0 1rem; }
            .contact-item { flex-wrap: wrap; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>联系我们</h1>
            <div class="sub">📬 有任何想法、建议或反馈？欢迎随时找到我们</div>
        </div>

        <div class="contact-card">
            <h2><i class="fas fa-address-card" style="color:#f59e0b;"></i> 联系方式</h2>
            <div class="contact-item">
                <i class="fas fa-envelope"></i>
                <span class="label">E-mail：</span>
                <span class="value"><a href="mailto:avsva@av8x.vip">avsva@av8x.vip</a></span>
            </div>
            <div class="contact-item">
                <i class="fab fa-telegram-plane"></i>
                <span class="label">Telegram：</span>
                <span class="value"><a href="https://t.me/av8x_vip_admin" target="_blank">@av8x_vip_admin</a></span>
            </div>
            <div class="contact-item">
                <i class="fab fa-weixin"></i>
                <span class="label">微信：</span>
                <span class="value">AV8X_Service（请备注来意）</span>
            </div>
        </div>

        <div class="info-text">
            <h2><i class="fas fa-comment-dots"></i> 我们想听到你的声音</h2>
            <p>你觉得我们的推荐不够准确？发现某个资源失效了？或者你希望我们收录某个你特别喜欢的类型？</p>
            <p>无论是赞美、批评还是建议，我们都非常欢迎。你的每一条反馈都能帮助我们变得更好，让 AV8X 成为更符合你期待的资源站。</p>
            <p><strong>网站所有者：</strong> 如果你拥有一个优质的网站，希望被收录到我们的推荐清单中，也请发邮件联系我们。我们会进行严格审核，只有真正高质量的内容才能通过。</p>
            <p>我们承诺，所有联系信息都会严格保密，绝不会被用于任何营销或第三方用途。</p>
            <a href="about.php" class="btn-back"><i class="fas fa-arrow-left"></i> 回到关于我们</a>
        </div>

        <div class="footer-links">
            <a href="about.php">关于我们</a>
            <a href="contact.php">联系我们</a>
            <a href="privacy.php">隐私政策</a>
            <a href="disclaimer.php">免责声明</a>
            <a href="terms.php">服务条款</a>
        </div>
    </div>

    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>