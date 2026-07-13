<?php
session_start();
require_once __DIR__ . '/config.php';

// 未登录则跳转
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = '观看记录 - AV8X';

// 处理清空记录
if (isset($_GET['clear'])) {
    $stmt = $pdo->prepare("DELETE FROM watch_history WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header('Location: history.php');
    exit;
}

// 处理删除单条记录
if (isset($_GET['del']) && is_numeric($_GET['del'])) {
    $history_id = intval($_GET['del']);
    $stmt = $pdo->prepare("DELETE FROM watch_history WHERE id = ? AND user_id = ?");
    $stmt->execute([$history_id, $user_id]);
    header('Location: history.php');
    exit;
}

// 获取观看记录
$stmt = $pdo->prepare("
    SELECT 
        h.id as history_id,
        h.video_id,
        h.watched_duration,
        h.addtime,
        v.title,
        v.cover
    FROM watch_history h
    LEFT JOIN videos v ON h.video_id = v.id
    WHERE h.user_id = ?
    ORDER BY h.addtime DESC
    LIMIT 100
");
$stmt->execute([$user_id]);
$histories = $stmt->fetchAll();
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
        .header-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1rem;
            gap: 0.8rem;
        }
        .btn-clear {
            padding: 0.4rem 1.2rem;
            background: #dc2626;
            color: #fff;
            border: none;
            border-radius: 0.4rem;
            font-size: 0.8rem;
            cursor: pointer;
            transition: background 0.2s;
            text-decoration: none;
        }
        .btn-clear:hover {
            background: #b91c1c;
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
        .history-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }
        .history-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: #1e293b;
            border-radius: 0.6rem;
            padding: 0.6rem 0.8rem;
            transition: background 0.2s;
        }
        .history-item:hover {
            background: #2d3a4f;
        }
        .history-item .thumb {
            width: 100px;
            min-width: 100px;
            aspect-ratio: 16/9;
            background: #0f0f13;
            border-radius: 0.4rem;
            overflow: hidden;
        }
        .history-item .thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .history-item .info {
            flex: 1;
            min-width: 0;
        }
        .history-item .info .title {
            display: block;
            color: #e2e8f0;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .history-item .info .title:hover {
            color: #60a5fa;
        }
        .history-item .info .meta {
            color: #94a3b8;
            font-size: 0.75rem;
            margin-top: 0.2rem;
        }
        .history-item .info .meta span {
            margin-right: 0.8rem;
        }
        .history-item .actions {
            display: flex;
            gap: 0.5rem;
        }
        .history-item .actions a {
            color: #94a3b8;
            text-decoration: none;
            padding: 0.2rem 0.5rem;
            border-radius: 0.3rem;
            font-size: 0.75rem;
            transition: background 0.2s;
        }
        .history-item .actions a:hover {
            background: #334155;
        }
        .history-item .actions a.del {
            color: #f87171;
        }
        .history-item .actions a.del:hover {
            background: #7f1d1d;
            color: #fff;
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
            .history-item {
                flex-wrap: wrap;
                padding: 0.5rem;
            }
            .history-item .thumb {
                width: 80px;
                min-width: 80px;
            }
            .history-item .info .title {
                font-size: 0.85rem;
            }
            .container { padding: 0 1rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>⏱️ 观看记录</h1>
            <div class="sub">你最近观看的视频</div>
        </div>

        <?php if (empty($histories)): ?>
            <div class="empty-state">
                <i class="far fa-clock"></i>
                <p>还没有观看记录</p>
                <p><a href="videos_card.php">去发现好视频</a></p>
            </div>
        <?php else: ?>
            <div class="header-actions">
                <a href="?clear=1" class="btn-clear" onclick="return confirm('确定要清空所有观看记录吗？')">清空所有</a>
            </div>
            <div class="history-list">
                <?php foreach ($histories as $h): ?>
                    <?php if (empty($h['title'])) continue; // 如果视频已删除，跳过 ?>
                    <div class="history-item">
                        <a href="/video.php?id=<?= $h['video_id'] ?>" class="thumb">
                            <img src="<?= htmlspecialchars($h['cover'] ?: '/uploads/default_cover.png') ?>" alt="">
                        </a>
                        <div class="info">
                            <a href="/video.php?id=<?= $h['video_id'] ?>" class="title">
                                <?= htmlspecialchars($h['title']) ?>
                            </a>
                            <div class="meta">
                                <span>📅 <?= date('Y-m-d H:i', $h['addtime']) ?></span>
                                <?php if ($h['watched_duration'] > 0): ?>
                                    <span>⏱️ <?= gmdate('i:s', $h['watched_duration']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="actions">
                            <a href="?del=<?= $h['history_id'] ?>" class="del" onclick="return confirm('确定要删除这条记录吗？')">删除</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="profile.php" class="back-link">← 返回个人中心</a>
    </div>

    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>