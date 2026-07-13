<?php
session_start();
$page_title = '关于我们 - AV8X';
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
            max-width: 800px;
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
        .content-block {
            background: #1e293b;
            border-radius: 1rem;
            padding: 1.8rem;
            margin-bottom: 1.8rem;
            border-left: 4px solid #f59e0b;
        }
        .content-block h2 {
            color: #60a5fa;
            font-size: 1.4rem;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .content-block h2 i {
            color: #f59e0b;
        }
        .content-block p {
            color: #cbd5e1;
            margin-bottom: 0.8rem;
        }
        .content-block ul {
            list-style: none;
            padding-left: 0;
        }
        .content-block ul li {
            padding: 0.3rem 0 0.3rem 1.8rem;
            position: relative;
            color: #cbd5e1;
        }
        .content-block ul li::before {
            content: "✔";
            position: absolute;
            left: 0;
            color: #f59e0b;
        }
        .highlight {
            color: #f59e0b;
            font-weight: 600;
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
            .page-header h1 { font-size: 1.8rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>关于 AV8X</h1>
            <div class="sub">🚀 你的最佳视频 · 图集 · 小说聚合站</div>
        </div>

        <div class="content-block">
            <h2><i class="fas fa-rocket"></i> 我们的使命</h2>
            <p>欢迎来到 <span class="highlight">AV8X</span>！从 2023 年开始，我们就一直致力于为中文用户精选互联网上最优质的视频、图集和小说资源。至今，我们已经收录了数千部高清影片、上万套精美图集以及海量热门小说，覆盖了几乎所有热门题材。</p>
            <p>无论是免费内容还是付费专享，我们都按质量、清晰度和用户体验进行严格排序，让你花最少的时间找到最满意的内容。</p>
        </div>

        <div class="content-block">
            <h2><i class="fas fa-search"></i> 我们的筛选流程</h2>
            <p>为什么选择 AV8X，而不是随便去搜索引擎里乱找？因为我们的筛选流程是 <span class="highlight">100% 手工</span> 的！</p>
            <ul>
                <li>每一部视频、每一组图集、每一本小说都经过人工审核</li>
                <li>我们只保留画质清晰、内容完整、加载快速的资源</li>
                <li>定期清理失效链接，确保你每次点击都能正常访问</li>
                <li>严格杜绝钓鱼网站和恶意广告，保护你的隐私安全</li>
            </ul>
            <p>我们深知你的时间宝贵，所以把最精华的内容直接呈现给你。</p>
        </div>

        <div class="content-block">
            <h2><i class="fas fa-sync-alt"></i> 每日更新</h2>
            <p>AV8X 是一个不断成长的资源库。我们每天都会添加最新发布的热门影片、图集和小说，同时也会根据用户反馈调整推荐排序。你永远不用担心看到的都是过时的内容。</p>
            <p>我们的编辑团队会持续追踪各大平台的热榜，第一时间为你带来新鲜刺激的内容。</p>
        </div>

        <div class="content-block">
            <h2><i class="fas fa-shield-alt"></i> 永远没有广告弹窗！</h2>
            <p>我们深知那些满屏的 “阴茎勃起丸” 广告和 “美女荷官” 弹窗有多讨厌。在 AV8X，我们承诺 <span class="highlight">绝不放置任何骚扰性广告</span>。你的浏览体验是我们最重视的事情。</p>
            <p>我们也不要求你付费才能查看我们的推荐清单，所有内容都是免费浏览的（部分付费资源会有明确标注）。</p>
        </div>

        <div class="content-block">
            <h2><i class="fas fa-heart"></i> 为你而生</h2>
            <p>AV8X 源于我们对优质内容的热情。我们和你们一样，都是追求品质的“老司机”。我们不吹嘘，不忽悠，只提供真实、客观、有用的资源导航。</p>
            <p>如果你有任何建议、发现了超棒的内容，或者想要我们收录某个特定类型，请随时 <a href="contact.php" style="color:#f59e0b;">联系我们</a>。你的反馈就是我们进步的动力！</p>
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