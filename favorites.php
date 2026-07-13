<?php
session_start();
require_once __DIR__ . '/config.php';

// 未登录则跳转
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = '我的收藏 - AV8X';
$success = false;
$error = '';

// 处理删除收藏
if (isset($_GET['del']) && is_numeric($_GET['del'])) {
    $fav_id = intval($_GET['del']);
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE id = ? AND user_id = ?");
    $stmt->execute([$fav_id, $user_id]);
    $success = true;
}

// 获取收藏列表（关联视频、图集、小说）
// 这里使用 UNION 合并三种类型，你也可以分开查询
$stmt = $pdo->prepare("
    SELECT 
        f.id as fav_id,
        f.type,
        f.target_id,
        f.addtime,
        CASE 
            WHEN f.type = 'video' THEN v.title
            WHEN f.type = 'gallery' THEN g.title
            WHEN f.type = 'novel' THEN n.title
        END as title,
        CASE 
            WHEN f.type = 'video' THEN v.cover
            WHEN f.type = 'gallery' THEN g.cover
            WHEN f.type = 'novel' THEN n.cover
        END as cover,
        CASE 
            WHEN f.type = 'video' THEN '/video.php?id='
            WHEN f.type = 'gallery' THEN '/gallery_detail.php?id='
            WHEN f.type = 'novel' THEN '/novel_detail.php?id='
        END as link_prefix
    FROM favorites f
    LEFT JOIN videos v ON f.type = 'video' AND f.target_id = v.id
    LEFT JOIN galleries g ON f.type = 'gallery' AND f.target_id = g.id
    LEFT JOIN novel_books n ON f.type = 'novel' AND f.target_id = n.id
    WHERE f.user_id = ?
    ORDER BY f.addtime DESC
");
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll();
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
            font-family: system-ui, sans-serif;
            padding-bottom: 75px;
        }
        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }
        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .page-header h1 {
            font-size: 2rem;
            color: #f59e0b;
            border-bottom: 2px solid #334155;
            padding-bottom: 1rem;
        }
        .page-header .sub {
            color: #94a3b8;
            font-size: 0.95rem;
            margin-top: 0.5rem;
        }
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #1e293b;
            border-radius: 1rem;
        }
        .empty-state i {
            font-size: 4rem;
            color: #334155;
            margin-bottom: 1rem;
        }
        .empty-state p {
            color: #94a3b8;
        }
        .empty-state a {
            color: #f59e0b;
            text-decoration: none;
        }
        .empty-state a:hover {
            text-decoration: underline;
        }
        .fav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.2rem;
        }
        .fav-card {
            background: #1e293b;
            border-radius: 0.8rem;
            overflow: hidden;
            transition: transform 0.2s;
            position: relative;
        }
        .fav-card:hover {
            transform: translateY(-3px);
        }
        .fav-card .cover {
            aspect-ratio: 16/10;
            background: #0f0f13;
            overflow: hidden;
        }
        .fav-card .cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .fav-card .info {
            padding: 0.7rem 0.8rem;
        }
        .fav-card .info .title {
            display: block;
            color: #e2e8f0;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .fav-card .info .title:hover {
            color: #60a5fa;
        }
        .fav-card .info .meta {
            color: #94a3b8;
            font-size: 0.7rem;
            margin-top: 0.3rem;
        }
        .fav-card .info .type-badge {
            display: inline-block;
            padding: 0.1rem 0.5rem;
            border-radius: 999px;
            font-size: 0.6rem;
            font-weight: 600;
            margin-right: 0.3rem;
        }
        .type-video { background: #3b82f6; color: #fff; }
        .type-gallery { background: #8b5cf6; color: #fff; }
        .type-novel { background: #f59e0b; color: #000; }
        .fav-card .del-btn {
            position: absolute;
            top: 0.3rem;
            right: 0.3rem;
            background: rgba(220, 38, 38, 0.9);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: background 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .fav-card .del-btn:hover {
            background: #dc2626;
        }
        .back-link {
            display: inline-block;
            margin-top: 1.5rem;
            color: #60a5fa;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .fav-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }
            .container { padding: 0 1rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>❤️ 我的收藏</h1>
            <div class="sub">你收藏的所有视频、图集和小说</div>
        </div>

        <?php if (empty($favorites)): ?>
            <div class="empty-state">
                <i class="far fa-heart"></i>
                <p>还没有收藏任何内容</p>
                <p><a href="home.php">去首页逛逛</a></p>
            </div>
        <?php else: ?>
            <div class="fav-grid">
                <?php foreach ($favorites as $fav): ?>
                    <?php if (empty($fav['title'])) continue; // 如果原内容已删除，跳过 ?>
                    <div class="fav-card">
                        <a href="<?= $fav['link_prefix'] . $fav['target_id'] ?>" class="cover">
                            <img src="<?= htmlspecialchars($fav['cover'] ?: '/uploads/default_cover.png') ?>" alt="">
                        </a>
                        <div class="info">
                            <a href="<?= $fav['link_prefix'] . $fav['target_id'] ?>" class="title">
                                <?= htmlspecialchars($fav['title']) ?>
                            </a>
                            <div class="meta">
                                <span class="type-badge type-<?= $fav['type'] ?>">
                                    <?= $fav['type'] == 'video' ? '视频' : ($fav['type'] == 'gallery' ? '图集' : '小说') ?>
                                </span>
                                <?= date('Y-m-d', $fav['addtime']) ?>
                            </div>
                        </div>
                        <a href="?del=<?= $fav['fav_id'] ?>" class="del-btn" onclick="return confirm('确定要取消收藏吗？')" title="取消收藏">
                            <i class="fas fa-times"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="profile.php" class="back-link">← 返回个人中心</a>
    </div>

    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>