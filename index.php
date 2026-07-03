<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ 保留：未验证跳验证页
if (!isset($_SESSION['site_verified']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    header('Location: /verify.php?next=' . urlencode('/index.php'));
    exit;
}

// 数据查询
$latestGalleries = $pdo->query("SELECT id, title, cover, views, description FROM galleries ORDER BY id DESC LIMIT 4")->fetchAll();
$hotGalleries = $pdo->query("SELECT id, title, cover, views FROM galleries ORDER BY views DESC LIMIT 8")->fetchAll();
$latestNovels = $pdo->query("SELECT id, title, cover, views, summary FROM novel_books ORDER BY id DESC LIMIT 4")->fetchAll();
$articles = $pdo->query("SELECT id, title, content, source, views, addtime FROM seo_articles WHERE status=1 ORDER BY addtime DESC LIMIT 30")->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>AV8X - 娱乐资讯·图集·小说</title>
    <meta name="description" content="每天更新最新娱乐资讯、美女写真图集、热门推荐。">
    <meta name="keywords" content="娱乐资讯,美女写真,高清图集,热门推荐">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{background:#f0f2f5;font-family:'Segoe UI',Roboto,'PingFang SC','Microsoft YaHei',sans-serif;font-size:16px;color:#1a1a2e;line-height:1.7}
        a{text-decoration:none;color:#1a1a2e}
        a:hover{color:#e60012}
        .top-bar{background:#fff;border-bottom:2px solid #e8eaed;padding:16px 28px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:100;box-shadow:0 1px 6px rgba(0,0,0,0.04)}
        .top-bar .logo{font-size:28px;font-weight:800;color:#e60012;letter-spacing:1px}
        .top-bar .user-area{font-size:15px;display:flex;align-items:center;gap:16px}
        .top-bar .user-area a{color:#555;font-weight:500;padding:6px 14px;border-radius:20px;transition:.2s}
        .top-bar .user-area a:hover{background:#f0f0f0;color:#e60012}
        .container{max-width:1280px;margin:28px auto 40px;padding:0 24px;display:flex;gap:36px}
        .sidebar{width:280px;flex-shrink:0}
        .main{flex:1;min-width:0}
        .side-card{background:#fff;border-radius:16px;padding:20px 22px;margin-bottom:24px;box-shadow:0 4px 12px rgba(0,0,0,0.05)}
        .side-card h3{font-size:20px;font-weight:700;color:#1a1a2e;padding-bottom:10px;border-bottom:2px solid #f0f0f0;margin-bottom:14px}
        .side-item{display:block;padding:10px 0;border-bottom:1px solid #f5f5f5}
        .side-item .stitle{font-size:16px;font-weight:600;line-height:1.4}
        .side-more{display:block;text-align:center;font-size:15px;font-weight:600;color:#e60012;margin-top:12px;padding:8px;border-radius:8px;background:#fafafa}
        .hot-tags{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:22px}
        .hot-tag{padding:8px 20px;border-radius:30px;font-size:15px;font-weight:600;background:#fff;color:#444;border:1px solid #e0e0e0}
        .gallery-recommend{background:#fff;border-radius:16px;padding:20px 24px;margin-bottom:28px}
        .gallery-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
        .gallery-card{background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.06)}
        .gallery-card img{width:100%;height:240px;object-fit:contain}
        .news-list{background:#fff;border-radius:16px;overflow:hidden}
        .news-item{display:flex;padding:18px 24px;border-bottom:1px solid #f0f0f0}
        .news-item .n-title{font-size:20px;font-weight:700;color:#1a0dab;margin-bottom:6px}
        .news-item .n-desc{font-size:15px;color:#555}
        .news-item .n-meta{font-size:14px;color:#999;margin-top:4px}
        .news-item .n-source{color:#e60012}
        .footer{text-align:center;padding:28px;color:#aaa;background:#fff;margin-top:32px}
        @media(max-width:768px){
            .container{flex-direction:column;padding:0 12px;margin:16px auto 24px;gap:0}
            .sidebar{display:none}
            .main{width:100%}
            .top-bar{padding:10px 14px}
            .top-bar .logo{font-size:20px}
            .top-bar .user-area{font-size:13px;gap:8px}
            .top-bar .user-area a{padding:5px 10px;font-size:13px}
            .hot-tags{gap:8px;margin-bottom:16px}
            .hot-tag{padding:6px 14px;font-size:13px}
            .gallery-grid{grid-template-columns:repeat(2,1fr);gap:10px}
            .gallery-card img{height:180px}
            .gallery-recommend{padding:14px 12px;margin-bottom:16px;border-radius:12px}
            .news-item{padding:14px 12px}
        }
        @media(max-width:480px){
            .gallery-grid{grid-template-columns:1fr;gap:12px}
            .gallery-card img{height:220px}
            body{font-size:14px}
        }
        html,body{overflow-x:hidden}
    </style>
</head>
<body>

<div class="top-bar">
    <div class="logo"><span>🔥</span> AV8X 资讯</div>
    <div class="user-area">
        <?php
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("SELECT username FROM website_users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
        }
        if ($user): ?>
            <span>👤 <?= htmlspecialchars($user['username']) ?></span>
            <a href="logout.php">退出</a>
        <?php else: ?>
            <a href="login.php">登录</a>
            <a href="register.php" style="background:#e60012;color:#fff;padding:6px 18px;border-radius:30px;">注册</a>
        <?php endif; ?>
    </div>
</div>

<div class="container">
    <!-- 左侧栏 -->
    <div class="sidebar">
        <div class="side-card">
            <h3>📷 最新图集</h3>
            <?php foreach ($latestGalleries as $g): ?>
            <a href="gallery_detail.php?id=<?= $g['id'] ?>" class="side-item">
                <div class="stitle"><?=htmlspecialchars($g['title'])?></div>
                <div style="font-size:13px;color:#aaa">👁️ <?=number_format($g['views'])?></div>
            </a>
            <?php endforeach; ?>
            <a href="gallery.php" class="side-more">查看更多 →</a>
        </div>
        <div class="side-card">
            <h3>📖 最新小说</h3>
            <?php foreach ($latestNovels as $n): ?>
            <a href="novel_detail.php?id=<?= $n['id'] ?>" class="side-item">
                <div class="stitle"><?=htmlspecialchars($n['title'])?></div>
                <div style="font-size:13px;color:#aaa">👁️ <?=number_format($n['views'])?></div>
            </a>
            <?php endforeach; ?>
            <a href="novel_list.php" class="side-more">查看更多 →</a>
        </div>
    </div>

    <!-- 主内容区 -->
    <div class="main">
        <div class="hot-tags">
            <a href="index.php" class="hot-tag">🔥 热门</a>
            <a href="gallery.php" class="hot-tag">📷 图集</a>
            <a href="home.php" class="hot-tag">📺 视频</a>
            <a href="novel_list.php" class="hot-tag">📖 小说</a>
            <a href="rank.php" class="hot-tag">🏆 排行</a>
            <a href="articles.php" class="hot-tag">📰 更多</a>
        </div>

        <!-- 推荐图集 -->
        <div class="gallery-recommend">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                <h2><span style="background:#e60012;color:#fff;padding:2px 14px;border-radius:20px;font-size:13px;">🔥 推荐</span> 女优图集精选</h2>
                <a href="gallery.php" style="color:#e60012;font-weight:600">查看全部 →</a>
            </div>
            <div class="gallery-grid">
                <?php foreach ($hotGalleries as $g): ?>
                <a href="gallery_detail.php?id=<?= $g['id'] ?>" class="gallery-card">
                    <img src="<?= htmlspecialchars($g['cover'] ?: '/uploads/default_cover.png') ?>" alt="<?= htmlspecialchars($g['title']) ?>" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div style="padding:12px">
                        <div style="font-weight:600;font-size:15px"><?= htmlspecialchars($g['title']) ?></div>
                        <div style="color:#999;font-size:13px;margin-top:4px">👁️ <?= number_format($g['views']) ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 资讯列表 -->
        <div class="news-list">
            <?php foreach ($articles as $a): ?>
            <a href="articles.php?id=<?= $a['id'] ?>" class="news-item">
                <div style="flex:1">
                    <div class="n-title"><?=htmlspecialchars($a['title'])?></div>
                    <div class="n-desc"><?=htmlspecialchars(mb_substr(strip_tags($a['content']),0,80))?>...</div>
                    <div class="n-meta">
                        <span class="n-source"><?=htmlspecialchars($a['source'])?></span>
                        <span><?=date('m-d H:i', $a['addtime'])?></span>
                    </div>
                </div>
                <div style="font-size:14px;color:#aaa">👁️ <?=number_format($a['views'])?></div>
            </a>
            <?php endforeach; ?>
            <?php if(empty($articles)): ?>
            <div style="text-align:center;padding:60px;color:#999">🤖 AI正在疯狂写稿中，稍后回来...</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="footer">🔥 AV8X © 2026 · AI驱动的内容平台</div>

</body>
</html>