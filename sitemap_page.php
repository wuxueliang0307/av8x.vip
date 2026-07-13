<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>站点地图 - AV8X</title>
    <meta name="description" content="AV8X站点导航，包含视频、图集、小说、资讯等全部栏目。">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{background:#f0f2f5;font-family:'Segoe UI',Roboto,'PingFang SC','Microsoft YaHei',sans-serif;font-size:15px;color:#1a1a2e;line-height:1.7}
        a{text-decoration:none;color:#1a1a2e}
        a:hover{color:#e60012}
        .top-bar{background:#fff;border-bottom:2px solid #e8eaed;padding:16px 28px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:100;box-shadow:0 1px 6px rgba(0,0,0,0.04)}
        .top-bar .logo{font-size:26px;font-weight:800;color:#e60012;letter-spacing:1px}
        .container{max-width:1100px;margin:30px auto 40px;padding:0 20px}
        .section{margin-bottom:32px}
        .section h2{font-size:22px;font-weight:700;color:#1a1a2e;margin-bottom:12px;padding-left:14px;border-left:4px solid #e60012}
        .link-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
        .link-card{background:#fff;border-radius:10px;padding:14px 16px;box-shadow:0 2px 8px rgba(0,0,0,0.04);transition:.2s;border:1px solid #f0f0f0}
        .link-card:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(0,0,0,0.08);border-color:#e60012}
        .link-card a{display:block;font-weight:600;font-size:14px;color:#1a0dab}
        .link-card a:hover{color:#e60012}
        .footer{text-align:center;padding:28px;color:#aaa;background:#fff;margin-top:32px}
        @media(max-width:768px){
            .link-grid{grid-template-columns:repeat(2,1fr)}
            .top-bar{padding:12px 18px}
            .top-bar .logo{font-size:20px}
        }
        @media(max-width:480px){
            .link-grid{grid-template-columns:1fr}
        }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="logo">🔥 AV8X · 站点地图</div>
    <div style="font-size:14px;color:#999;"><a href="/" style="color:#e60012;">返回首页</a></div>
</div>

<div class="container">

    <!-- 主要页面 -->
    <div class="section">
        <h2>📌 主要栏目</h2>
        <div class="link-grid">
            <div class="link-card"><a href="/">🏠 首页</a></div>
            <div class="link-card"><a href="index.php">📰 资讯首页</a></div>
            <div class="link-card"><a href="home.php">📺 视频</a></div>
            <div class="link-card"><a href="videos_card.php">🎬 视频分类</a></div>
            <div class="link-card"><a href="gallery.php">📷 图集</a></div>
            <div class="link-card"><a href="novels.php">📖 小说</a></div>
            <div class="link-card"><a href="rank.php">🏆 排行榜</a></div>
            <div class="link-card"><a href="search.php">🔍 搜索</a></div>
            <div class="link-card"><a href="articles.php">📄 资讯列表</a></div>
        </div>
    </div>

    <!-- 视频分类 -->
    <?php
    $cats = $pdo->query("SELECT DISTINCT cid FROM videos WHERE cid > 0")->fetchAll();
    if (!empty($cats)):
    ?>
    <div class="section">
        <h2>🎞️ 视频分类</h2>
        <div class="link-grid">
            <?php
            foreach ($cats as $c) {
                $catName = $pdo->query("SELECT name FROM categories WHERE id = {$c['cid']}")->fetchColumn();
                if ($catName) {
                    echo '<div class="link-card"><a href="videos_card.php?tab=category&cid=' . $c['cid'] . '">' . htmlspecialchars($catName) . '</a></div>';
                }
            }
            ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 热门标签 -->
    <?php
    $tags = $pdo->query("SELECT DISTINCT tags FROM videos WHERE tags IS NOT NULL AND tags != '' LIMIT 60")->fetchAll();
    $tagSet = [];
    foreach ($tags as $t) {
        $parts = explode(',', $t['tags']);
        foreach ($parts as $p) {
            $p = trim($p);
            if (!empty($p)) $tagSet[$p] = 1;
        }
    }
    if (!empty($tagSet)):
    ?>
    <div class="section">
        <h2>🏷️ 热门标签</h2>
        <div class="link-grid">
            <?php foreach (array_keys($tagSet) as $tag): ?>
            <div class="link-card"><a href="videos_card.php?tab=tag&tag=<?= urlencode($tag) ?>"><?= htmlspecialchars($tag) ?></a></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 最新视频 -->
    <?php
    $videos = $pdo->query("SELECT id, title FROM videos ORDER BY id DESC LIMIT 30")->fetchAll();
    if (!empty($videos)):
    ?>
    <div class="section">
        <h2>🎥 最新视频</h2>
        <div class="link-grid">
            <?php foreach ($videos as $v): ?>
            <div class="link-card"><a href="video.php?id=<?= $v['id'] ?>"><?= htmlspecialchars($v['title']) ?></a></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 最新图集 -->
    <?php
    $galleries = $pdo->query("SELECT id, title FROM galleries ORDER BY id DESC LIMIT 20")->fetchAll();
    if (!empty($galleries)):
    ?>
    <div class="section">
        <h2>🖼️ 最新图集</h2>
        <div class="link-grid">
            <?php foreach ($galleries as $g): ?>
            <div class="link-card"><a href="gallery_detail.php?id=<?= $g['id'] ?>"><?= htmlspecialchars($g['title']) ?></a></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 最新小说 -->
    <?php
    $novels = $pdo->query("SELECT id, title FROM novel_books ORDER BY id DESC LIMIT 20")->fetchAll();
    if (!empty($novels)):
    ?>
    <div class="section">
        <h2>📚 最新小说</h2>
        <div class="link-grid">
            <?php foreach ($novels as $n): ?>
            <div class="link-card"><a href="novel_detail.php?id=<?= $n['id'] ?>"><?= htmlspecialchars($n['title']) ?></a></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 最新资讯 -->
    <?php
    $articles = $pdo->query("SELECT id, title FROM seo_articles WHERE status=1 ORDER BY id DESC LIMIT 20")->fetchAll();
    if (!empty($articles)):
    ?>
    <div class="section">
        <h2>📰 最新资讯</h2>
        <div class="link-grid">
            <?php foreach ($articles as $a): ?>
            <div class="link-card"><a href="articles.php?id=<?= $a['id'] ?>"><?= htmlspecialchars($a['title']) ?></a></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<footer class="footer">
    <p>AV8X © 2026 · 站点导航 · 所有内容均来自互联网，仅供学习交流</p>
</footer>
</body>
</html>