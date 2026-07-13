<?php
session_start();
require_once __DIR__ . '/config.php';

// 未登录则跳转
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = '个人中心 - AV8X';

// 获取用户信息（移除 addtime）
$stmt = $pdo->prepare("SELECT id, username, mobile, status FROM website_users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// 查询VIP状态
$is_vip = false;
$vip_info = null;
$stmt = $pdo->prepare("SELECT package, expire_time FROM vip_users WHERE user_id = ? AND status = 1 AND expire_time > ?");
$stmt->execute([$user_id, time()]);
$vip_info = $stmt->fetch();
if ($vip_info) {
    $is_vip = true;
}

// 获取收藏数量
$stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
$stmt->execute([$user_id]);
$fav_count = $stmt->fetchColumn();

// 获取观看记录数量
$stmt = $pdo->prepare("SELECT COUNT(*) FROM watch_history WHERE user_id = ?");
$stmt->execute([$user_id]);
$history_count = $stmt->fetchColumn();

// 用户等级
if ($is_vip) {
    $level = 'VIP会员';
    $level_icon = '👑';
} else {
    $level = '普通会员';
    $level_icon = '🔹';
}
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
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        /* ===== 用户信息头部 ===== */
        .user-header {
            background: #1a1a24;
            border-radius: 1rem;
            padding: 1.5rem;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            gap: 1.2rem;
        }
        .user-header .avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #fff;
            flex-shrink: 0;
        }
        .user-header .info {
            flex: 1;
            min-width: 0;
        }
        .user-header .info .name {
            font-size: 1.2rem;
            font-weight: bold;
            color: #e5e7eb;
        }
        .user-header .info .level {
            display: inline-block;
            font-size: 0.75rem;
            padding: 0.1rem 0.8rem;
            border-radius: 999px;
            margin-top: 0.2rem;
        }
        .user-header .info .level.vip {
            background: #f59e0b;
            color: #000;
        }
        .user-header .info .level.normal {
            background: #334155;
            color: #94a3b8;
        }
        .user-header .info .meta {
            color: #94a3b8;
            font-size: 0.75rem;
            margin-top: 0.2rem;
        }
        .user-header .info .meta span {
            margin-right: 0.8rem;
        }
        .user-header .setting-btn {
            color: #94a3b8;
            font-size: 1.2rem;
            text-decoration: none;
            transition: color 0.2s;
        }
        .user-header .setting-btn:hover {
            color: #f59e0b;
        }

        /* ===== VIP入口横幅 ===== */
        .vip-banner {
            background: linear-gradient(135deg, #1a1a24 0%, #2d1b3d 100%);
            border: 1px solid #f59e0b;
            border-radius: 1rem;
            padding: 1rem 1.2rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .vip-banner .left {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .vip-banner .left i {
            font-size: 1.8rem;
            color: #f59e0b;
        }
        .vip-banner .left .text {
            color: #e5e7eb;
        }
        .vip-banner .left .text .title {
            font-weight: bold;
            font-size: 1rem;
        }
        .vip-banner .left .text .sub {
            font-size: 0.8rem;
            color: #94a3b8;
        }
        .vip-banner .btn-vip {
            background: #f59e0b;
            color: #000;
            border: none;
            padding: 0.4rem 1.2rem;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: background 0.2s;
        }
        .vip-banner .btn-vip:hover {
            background: #d97706;
        }

        /* ===== 功能菜单网格 ===== */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.6rem;
            margin-bottom: 1rem;
        }
        .menu-item {
            background: #1a1a24;
            border-radius: 0.8rem;
            padding: 1rem 0.3rem;
            text-align: center;
            text-decoration: none;
            color: #cbd5e1;
            transition: background 0.2s, transform 0.15s;
        }
        .menu-item:hover {
            background: #2d2d3d;
            transform: translateY(-2px);
        }
        .menu-item i {
            font-size: 1.6rem;
            color: #60a5fa;
            display: block;
            margin-bottom: 0.3rem;
        }
        .menu-item .label {
            font-size: 0.7rem;
        }
        .menu-item .badge {
            display: inline-block;
            background: #dc2626;
            color: #fff;
            font-size: 0.6rem;
            border-radius: 999px;
            padding: 0.05rem 0.5rem;
            margin-top: 0.2rem;
        }

        /* ===== 更多菜单列表 ===== */
        .list-menu {
            background: #1a1a24;
            border-radius: 1rem;
            overflow: hidden;
            margin-bottom: 1rem;
        }
        .list-menu .item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.8rem 1.2rem;
            border-bottom: 1px solid #2a2a35;
            text-decoration: none;
            color: #cbd5e1;
            transition: background 0.15s;
        }
        .list-menu .item:last-child {
            border-bottom: none;
        }
        .list-menu .item:hover {
            background: #2d2d3d;
        }
        .list-menu .item .left {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .list-menu .item .left i {
            width: 1.4rem;
            color: #64748b;
            font-size: 1rem;
        }
        .list-menu .item .right {
            color: #64748b;
            font-size: 0.8rem;
        }
        .list-menu .item .right i {
            font-size: 0.8rem;
        }

        /* ===== 退出登录按钮 ===== */
        .logout-btn {
            display: block;
            width: 100%;
            padding: 0.8rem;
            background: #1a1a24;
            color: #f87171;
            border: 1px solid #2a2a35;
            border-radius: 1rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            text-align: center;
            text-decoration: none;
        }
        .logout-btn:hover {
            background: #dc2626;
            color: #fff;
            border-color: #dc2626;
        }

        /* ===== 底部版权 ===== */
        .footer-text {
            text-align: center;
            color: #475569;
            font-size: 0.7rem;
            padding: 1.5rem 0 0.5rem;
        }
        .footer-text a {
            color: #475569;
            text-decoration: none;
            margin: 0 0.3rem;
        }
        .footer-text a:hover {
            color: #94a3b8;
        }

        @media (max-width: 500px) {
            .menu-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 0.4rem;
            }
            .menu-item {
                padding: 0.8rem 0.2rem;
            }
            .menu-item i {
                font-size: 1.3rem;
            }
            .user-header .avatar {
                width: 56px;
                height: 56px;
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- 用户信息 -->
        <div class="user-header">
            <div class="avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="info">
                <div class="name"><?= htmlspecialchars($user['username']) ?></div>
                <div class="level <?= $is_vip ? 'vip' : 'normal' ?>">
                    <?= $level_icon ?> <?= $level ?>
                </div>
                <div class="meta">
                    <span>🆔 #<?= $user['id'] ?></span>
                    <?php if ($is_vip && $vip_info): ?>
                        <span>⏳ <?= date('Y-m-d', $vip_info['expire_time']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="setting.php" class="setting-btn" title="设置">
                <i class="fas fa-gear"></i>
            </a>
        </div>

        <!-- VIP横幅 -->
        <div class="vip-banner">
            <div class="left">
                <i class="fas fa-crown"></i>
                <div class="text">
                    <div class="title"><?= $is_vip ? '🎉 已是VIP会员' : '🔥 升级VIP会员' ?></div>
                    <div class="sub"><?= $is_vip ? '享受全站无限制观看' : '解锁全部高清内容' ?></div>
                </div>
            </div>
            <?php if ($is_vip): ?>
                <a href="vip.php" class="btn-vip">续费</a>
            <?php else: ?>
                <a href="vip.php" class="btn-vip">立即升级</a>
            <?php endif; ?>
        </div>

        <!-- 功能网格 -->
        <div class="menu-grid">
            <a href="favorites.php" class="menu-item">
                <i class="fas fa-heart"></i>
                <span class="label">收藏</span>
                <?php if ($fav_count > 0): ?>
                    <span class="badge"><?= $fav_count ?></span>
                <?php endif; ?>
            </a>
            <a href="history.php" class="menu-item">
                <i class="fas fa-clock"></i>
                <span class="label">观看记录</span>
                <?php if ($history_count > 0): ?>
                    <span class="badge"><?= $history_count ?></span>
                <?php endif; ?>
            </a>
            <a href="feedback.php" class="menu-item">
                <i class="fas fa-comment"></i>
                <span class="label">求片反馈</span>
            </a>
            <a href="https://t.me/avsva_support_bot" target="_blank" class="menu-item">
                <i class="fas fa-headset"></i>
                <span class="label">联系客服</span>
            </a>
        </div>

        <!-- 更多列表菜单 -->
        <div class="list-menu">
            <a href="vip.php" class="item">
                <div class="left">
                    <i class="fas fa-crown" style="color:#f59e0b;"></i>
                    <span>VIP会员</span>
                </div>
                <div class="right">
                    <?= $is_vip ? '已开通' : '去开通' ?>
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            <a href="favorites.php" class="item">
                <div class="left">
                    <i class="fas fa-star" style="color:#eab308;"></i>
                    <span>我的收藏</span>
                </div>
                <div class="right">
                    <?= $fav_count ?> 项
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            <a href="history.php" class="item">
                <div class="left">
                    <i class="fas fa-history" style="color:#3b82f6;"></i>
                    <span>观看记录</span>
                </div>
                <div class="right">
                    <?= $history_count ?> 项
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            <a href="feedback.php" class="item">
                <div class="left">
                    <i class="fas fa-pen" style="color:#8b5cf6;"></i>
                    <span>求片反馈</span>
                </div>
                <div class="right">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            <a href="about.php" class="item">
                <div class="left">
                    <i class="fas fa-info-circle" style="color:#64748b;"></i>
                    <span>关于我们</span>
                </div>
                <div class="right">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            <a href="contact.php" class="item">
                <div class="left">
                    <i class="fas fa-envelope" style="color:#64748b;"></i>
                    <span>联系我们</span>
                </div>
                <div class="right">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
            <a href="privacy.php" class="item">
                <div class="left">
                    <i class="fas fa-shield" style="color:#64748b;"></i>
                    <span>隐私政策</span>
                </div>
                <div class="right">
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
        </div>

        <!-- 退出登录 -->
        <a href="logout.php" class="logout-btn" onclick="return confirm('确定要退出登录吗？')">
            <i class="fas fa-sign-out-alt"></i> 退出登录
        </a>

        <div class="footer-text">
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