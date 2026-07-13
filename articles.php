<?php
require_once __DIR__ . '/config.php';
logVisit();

// ========== 如果有 id，显示文章详情 ==========
if (isset($_GET['id']) && intval($_GET['id']) > 0) {
    $id = intval($_GET['id']);
    $article = $pdo->prepare("SELECT * FROM seo_articles WHERE id = ? AND status = 1");
    $article->execute([$id]);
    $article = $article->fetch();
    if (!$article) {
        http_response_code(404);
        die('文章不存在');
    }
    // 更新浏览量
    $pdo->prepare("UPDATE seo_articles SET views = views + 1 WHERE id = ?")->execute([$id]);

    $page_title = htmlspecialchars($article['title']) . ' - AV8X资讯';
    $page_description = mb_substr(strip_tags($article['content']), 0, 160);
    $page_keywords = htmlspecialchars($article['keywords'] ?? '');
    require_once __DIR__ . '/inc/front_header.php';
    ?>
    <div class="container mx-auto px-4 py-6" style="max-width:800px;">
        <h1 class="text-2xl font-bold mb-2" style="color:#e5e7eb;"><?= htmlspecialchars($article['title']) ?></h1>
        <div class="text-gray-400 text-sm mb-4">
            <?= date('Y-m-d H:i', $article['addtime']) ?> · 阅读 <?= number_format($article['views']) ?> · <?= htmlspecialchars($article['source'] ?? 'AV8X资讯') ?>
        </div>
        <?php if (!empty($article['image_url'])): ?>
        <img src="<?= htmlspecialchars($article['image_url']) ?>" alt="<?= htmlspecialchars($article['title']) ?>" class="w-full rounded-lg mb-6" style="max-height:400px;object-fit:cover;">
        <?php endif; ?>
        <div class="prose prose-invert max-w-none" style="color:#cbd5e1;line-height:1.8;">
            <?= nl2br(htmlspecialchars($article['content'])) ?>
        </div>

        <!-- 🔥 相关文章推荐（增强内链） -->
        <?php
        $keywords = $article['keywords'];
        $keywordArr = explode(',', $keywords);
        $kw1 = $keywordArr[0] ?? '';
        $relatedStmt = $pdo->prepare("SELECT id, title FROM seo_articles WHERE status=1 AND id != ? AND keywords LIKE ? ORDER BY RAND() LIMIT 4");
        $relatedStmt->execute([$id, "%{$kw1}%"]);
        $relatedArticles = $relatedStmt->fetchAll();
        if (!empty($relatedArticles)):
        ?>
        <div class="mt-6">
            <h3 class="text-lg font-bold mb-3" style="color:#f59e0b;">📰 相关文章</h3>
            <div class="grid grid-cols-2 gap-2">
                <?php foreach ($relatedArticles as $ra): ?>
                <a href="articles.php?id=<?= $ra['id'] ?>" class="text-blue-400 hover:underline text-sm"><?= htmlspecialchars($ra['title']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="mt-8 text-center">
            <a href="articles.php" class="text-blue-400 hover:underline">← 返回文章列表</a>
        </div>
    </div>
    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
    <?php
    exit;
}
// ========== 详情页结束 ==========

// 以下是文章列表页逻辑
$page = max(1, intval($_GET['page'] ?? 1));
$perpage = 12;
$offset = ($page - 1) * $perpage;

$total = $pdo->query("SELECT COUNT(*) FROM seo_articles WHERE status=1")->fetchColumn();
$articles = $pdo->query("SELECT * FROM seo_articles WHERE status=1 ORDER BY id DESC LIMIT $offset, $perpage")->fetchAll();
$totalPages = ceil($total / $perpage);

// ========== SEO 优化 ==========
$page_title = '娱乐资讯_明星八卦_美女写真 - 第' . $page . '页 - AV8X';
if ($page == 1) {
    $page_title = '🔥 娱乐资讯_明星八卦_美女写真_影视推荐 - AV8X';
}
$page_description = '每天更新最新娱乐资讯，涵盖明星动态、选美赛事、影视推荐、时尚穿搭。海量美女写真免费在线观看。第' . $page . '页';
$page_keywords = '娱乐资讯,明星八卦,美女写真,香港小姐,日本女星,韩国女团,台湾艺人,影视推荐';

$hotTags = ['香港小姐','日本女星','韩国女团','台湾艺人','明星八卦','影视推荐','时尚穿搭','选美赛事','模特写真','娱乐头条'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($page_description) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($page_keywords) ?>">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'PingFang SC','Microsoft YaHei',sans-serif;background:#0f0f13;color:#e0e0e0}
        .top-bar{background:#0a0a0f;border-bottom:1px solid #2a2a35;padding:12px 0;position:sticky;top:0;z-index:100}
        .top-bar .wrap{max-width:1100px;margin:0 auto;padding:0 15px;display:flex;align-items:center;justify-content:space-between}
        .logo{font-size:20px;font-weight:700;color:#e60012;text-decoration:none}
        .nav-links{display:flex;gap:16px;font-size:13px}
        .nav-links a{color:#d1d5db;text-decoration:none;transition:.2s}
        .nav-links a:hover{color:#f59e0b}
        .nav-links a.hot{color:#f59e0b;font-weight:600}
        .hero{background:linear-gradient(135deg,#e60012,#cc0010);color:#fff;text-align:center;padding:30px 15px}
        .hero h1{font-size:22px;margin-bottom:6px}
        .hero p{font-size:13px;opacity:.9}
        .container{max-width:1100px;margin:0 auto;padding:15px}
        .hot-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px}
        .hot-tags a{padding:5px 12px;border-radius:16px;font-size:11px;text-decoration:none;background:#1a1a24;color:#d1d5db;border:1px solid #2a2a35;transition:.2s}
        .hot-tags a:hover{background:#e60012;color:#fff;border-color:#e60012}
        .article-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
        .card{background:#1a1a24;border:1px solid #2a2a35;border-radius:10px;overflow:hidden;text-decoration:none;color:#e0e0e0;transition:.2s}
        .card:hover{transform:translateY(-3px);border-color:#3b82f6;box-shadow:0 6px 20px rgba(59,130,246,.15)}
        .card .thumb{height:140px;display:flex;align-items:center;justify-content:center;font-size:36px;background:linear-gradient(135deg,#1e293b,#1a1a24);overflow:hidden}
        .card .thumb img{width:100%;height:100%;object-fit:cover}
        .card .info{padding:12px}
        .card h3{font-size:13px;line-height:1.4;margin-bottom:4px;color:#e5e7eb;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .card .meta{font-size:10px;color:#64748b;display:flex;justify-content:space-between;align-items:center}
        .card .source{color:#f59e0b;font-size:10px}
        .cta{background:linear-gradient(135deg,#1d4ed8,#2563eb);text-align:center;padding:18px;margin:18px 0;border-radius:10px;color:#fff}
        .cta p{font-size:14px;margin-bottom:10px}
        .cta-btn{display:inline-block;padding:10px 28px;background:#fff;color:#1d4ed8;border-radius:22px;font-size:14px;font-weight:700;text-decoration:none}
        .cta-btn:hover{transform:scale(1.03)}
        .pagination{text-align:center;padding:25px 0}
        .pagination a,.pagination span{padding:7px 12px;margin:0 2px;border-radius:4px;text-decoration:none;background:#1a1a24;color:#d1d5db;font-size:13px;border:1px solid #2a2a35}
        .pagination a.active{background:#e60012;color:#fff;border-color:#e60012}
        .pagination a:hover{background:#e60012;color:#fff;border-color:#e60012}
        .footer{text-align:center;padding:20px;background:#0a0a0f;color:#64748b;font-size:11px;margin-top:30px;border-top:1px solid #2a2a35}
        @media(max-width:768px){.article-grid{grid-template-columns:repeat(2,1fr)}.hero h1{font-size:18px}}
        @media(max-width:480px){.article-grid{grid-template-columns:1fr}.nav-links{display:none}}
    </style>
</head>
<body>
<div class="top-bar"><div class="wrap">
    <a href="/" class="logo">🔥 AV8X 资讯</a>
    <div class="nav-links">
        <a href="/" class="hot">首页</a>
        <a href="home.php">📺 视频</a>
        <a href="gallery.php">📷 图集</a>
        <a href="novel_list.php">📖 小说</a>
        <a href="rank.php">🏆 排行</a>
    </div>
</div></div>

<div class="hero">
    <h1>🔥 娱乐资讯 · 每日更新</h1>
    <p>香港 · 日本 · 韩国 · 台湾 · 明星八卦 · 影视推荐 · 美女写真</p>
</div>

<div class="container">
    <div class="hot-tags">
        <?php foreach($hotTags as $tag): ?>
        <a href="search.php?q=<?=urlencode($tag)?>"><?=$tag?></a>
        <?php endforeach; ?>
    </div>

    <div class="article-grid">
        <?php foreach($articles as $a): ?>
        <a href="articles.php?id=<?= $a['id'] ?>" class="card">
            <div class="thumb">
                <?php if (!empty($a['image_url'])): ?>
                <img src="<?= htmlspecialchars($a['image_url']) ?>" alt="<?= htmlspecialchars($a['title']) ?>" loading="lazy">
                <?php else: ?>
                📸
                <?php endif; ?>
            </div>
            <div class="info">
                <h3><?= htmlspecialchars($a['title']) ?></h3>
                <div class="meta">
                    <span><?= date('m-d', $a['addtime']) ?> · 阅读 <?= number_format($a['views']) ?></span>
                    <span class="source"><?= htmlspecialchars($a['source'] ?? 'AV8X资讯') ?></span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="cta">
        <p>🔥 海量高清视频，每日更新</p>
        <a href="videos_card.php" class="cta-btn">立即观看 · 最新视频</a>
    </div>

    <div class="pagination">
        <?php if($page>1): ?><a href="?page=1">首页</a><a href="?page=<?=$page-1?>">‹</a><?php endif; ?>
        <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
        <a href="?page=<?=$i?>" class="<?=$i==$page?'active':''?>"><?=$i?></a>
        <?php endfor; ?>
        <?php if($page<$totalPages): ?><a href="?page=<?=$page+1?>">›</a><a href="?page=<?=$totalPages?>">末页</a><?php endif; ?>
    </div>
</div>

<footer class="footer">
    <p>AV8X © 2026 · 最新娱乐资讯 · 明星八卦 · 影视推荐 · 每日更新</p>
    <p style="margin-top:4px;">本站内容均来自互联网，仅供学习交流 · 18岁以下请勿浏览</p>
</footer>
</body>
</html>