<?php
session_start();
require_once __DIR__ . '/config.php';

$page_title = 'VIP中心 - AV8X';

// 获取当前用户
$user = getCurrentUser();
$isLoggedIn = ($user && $user['status'] == 1);
$user_id = $isLoggedIn ? $user['id'] : 0;

// 查询当前用户的VIP状态
$vip_info = null;
$is_vip = false;
$expire_time = 0;
if ($isLoggedIn) {
    $stmt = $pdo->prepare("SELECT package, expire_time FROM vip_users WHERE user_id = ? AND status = 1");
    $stmt->execute([$user_id]);
    $vip_info = $stmt->fetch();
    if ($vip_info && $vip_info['expire_time'] > time()) {
        $is_vip = true;
        $expire_time = $vip_info['expire_time'];
    }
}

// 支付成功返回提示
$success_msg = '';
if (isset($_GET['paid']) && $_GET['paid'] == '1') {
    $success_msg = '支付成功！VIP 已开通，请刷新页面查看最新状态。';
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
            line-height: 1.6;
        }
        .vip-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }
        .vip-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        .vip-header h1 {
            font-size: 2.5rem;
            color: #f59e0b;
            border-bottom: 2px solid #334155;
            padding-bottom: 1rem;
        }
        .vip-header .sub {
            color: #94a3b8;
            font-size: 1rem;
            margin-top: 0.5rem;
        }
        .vip-status {
            background: #1e293b;
            border-radius: 1rem;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border-left: 4px solid #f59e0b;
        }
        .vip-status .label {
            color: #94a3b8;
            font-size: 0.9rem;
        }
        .vip-status .value {
            font-size: 1.2rem;
            font-weight: bold;
            color: #e2e8f0;
        }
        .vip-status .highlight {
            color: #f59e0b;
        }
        .vip-status .btn-vip {
            background: #f59e0b;
            color: #000;
            padding: 0.4rem 1.2rem;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            margin-top: 0.5rem;
        }
        .plans {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        .plan-card {
            background: #1e293b;
            border-radius: 1rem;
            padding: 2rem 1.5rem;
            text-align: center;
            border: 1px solid #334155;
            transition: transform 0.2s, border-color 0.2s;
        }
        .plan-card:hover {
            transform: translateY(-5px);
            border-color: #f59e0b;
        }
        .plan-card .name {
            font-size: 1.4rem;
            font-weight: bold;
            color: #e5e7eb;
        }
        .plan-card .price {
            font-size: 2.5rem;
            font-weight: bold;
            color: #f59e0b;
            margin: 0.5rem 0;
        }
        .plan-card .price small {
            font-size: 1rem;
            color: #94a3b8;
        }
        .plan-card .features {
            list-style: none;
            padding: 0;
            margin: 1rem 0;
            text-align: left;
        }
        .plan-card .features li {
            padding: 0.3rem 0;
            color: #cbd5e1;
        }
        .plan-card .features li::before {
            content: "✅ ";
            color: #34d399;
        }
        .plan-card .btn-buy {
            background: #3b82f6;
            color: #fff;
            border: none;
            padding: 0.7rem 2rem;
            border-radius: 999px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            width: 100%;
        }
        .plan-card .btn-buy:hover {
            background: #2563eb;
        }
        .plan-card.recommended {
            border-color: #f59e0b;
            position: relative;
        }
        .plan-card.recommended::before {
            content: "推荐";
            position: absolute;
            top: -10px;
            right: 20px;
            background: #f59e0b;
            color: #000;
            padding: 0.2rem 1rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: bold;
        }
        .vip-features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        .vip-feature-item {
            background: #1e293b;
            padding: 1.5rem 1rem;
            border-radius: 0.8rem;
            text-align: center;
        }
        .vip-feature-item i {
            font-size: 2rem;
            color: #f59e0b;
        }
        .vip-feature-item span {
            display: block;
            margin-top: 0.5rem;
            color: #e2e8f0;
            font-size: 0.9rem;
        }
        .section-title {
            color: #e5e7eb;
            font-size: 1.5rem;
            margin-top: 2.5rem;
            border-left: 4px solid #f59e0b;
            padding-left: 0.8rem;
        }
        .footer-bottom {
            margin-top: 2rem;
            text-align: center;
            color: #94a3b8;
            font-size: 0.9rem;
            padding-top: 1rem;
            border-top: 1px solid #334155;
        }
        .footer-bottom a {
            color: #f59e0b;
            text-decoration: none;
        }
        .footer-bottom a:hover {
            text-decoration: underline;
        }
        .alert-success {
            background: #16a34a;
            color: #fff;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        @media (max-width: 600px) {
            .vip-container { padding: 0 1rem; }
            .vip-header h1 { font-size: 2rem; }
            .plans { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="vip-container">
        <div class="vip-header">
            <h1>👑 VIP 会员</h1>
            <div class="sub">解锁全部高清内容，享受极致体验</div>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert-success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
            <div class="vip-status">
                <div class="label">当前状态</div>
                <?php if ($is_vip): ?>
                    <div class="value">✅ <span class="highlight">VIP 会员</span>（<?= $vip_info['package'] == 'monthly' ? '月卡' : ($vip_info['package'] == 'seasonal' ? '季卡' : '年卡') ?>）</div>
                    <div class="label" style="margin-top:0.3rem;">到期时间：<?= date('Y-m-d H:i:s', $expire_time) ?></div>
                    <div style="margin-top:0.3rem; color:#94a3b8;">剩余 <?= ceil(($expire_time - time()) / 86400) ?> 天</div>
                <?php else: ?>
                    <div class="value">🔴 普通会员</div>
                    <div class="label" style="margin-top:0.3rem;">升级 VIP 享受更多特权</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="vip-status" style="border-left-color: #3b82f6;">
                <div class="value">🔒 请先 <a href="login.php" style="color:#f59e0b;">登录</a> 查看VIP状态</div>
            </div>
        <?php endif; ?>

        <h2 class="section-title">🔥 选择你的套餐</h2>
        <div class="plans">
            <!-- 月卡 -->
            <div class="plan-card">
                <div class="name">月卡</div>
                <div class="price">¥29 <small>/ 月</small></div>
                <ul class="features">
                    <li>解锁所有付费视频</li>
                    <li>高清图集无限制浏览</li>
                    <li>小说全本阅读</li>
                    <li>无广告干扰</li>
                </ul>
                <button class="btn-buy" onclick="buyVip('monthly')">立即购买</button>
            </div>

            <!-- 季卡（推荐） -->
            <div class="plan-card recommended">
                <div class="name">季卡</div>
                <div class="price">¥69 <small>/ 季</small></div>
                <ul class="features">
                    <li>月卡全部特权</li>
                    <li>专属VIP客服</li>
                    <li>每月免费求片2次</li>
                    <li>优先体验新功能</li>
                </ul>
                <button class="btn-buy" onclick="buyVip('seasonal')">立即购买</button>
            </div>

            <!-- 年卡 -->
            <div class="plan-card">
                <div class="name">年卡</div>
                <div class="price">¥199 <small>/ 年</small></div>
                <ul class="features">
                    <li>季卡全部特权</li>
                    <li>全年无限次求片</li>
                    <li>专属VIP标识</li>
                    <li>线下活动优先权</li>
                </ul>
                <button class="btn-buy" onclick="buyVip('yearly')">立即购买</button>
            </div>
        </div>

        <h2 class="section-title">✨ VIP 专属特权</h2>
        <div class="vip-features-grid">
            <div class="vip-feature-item">
                <i class="fas fa-video"></i>
                <span>全站视频无限制</span>
            </div>
            <div class="vip-feature-item">
                <i class="fas fa-images"></i>
                <span>图集高清下载</span>
            </div>
            <div class="vip-feature-item">
                <i class="fas fa-book"></i>
                <span>小说全本畅读</span>
            </div>
            <div class="vip-feature-item">
                <i class="fas fa-ad"></i>
                <span>免广告打扰</span>
            </div>
            <div class="vip-feature-item">
                <i class="fas fa-headset"></i>
                <span>专属客服支持</span>
            </div>
        </div>

        <div class="footer-bottom">
            <p>购买后自动开通，如有疑问请联系 <a href="contact.php">客服</a></p>
            <p style="font-size:0.85rem; margin-top:0.3rem;">支付方式支持：微信 / 支付宝 / USDT</p>
        </div>
    </div>

    <script>
    async function buyVip(package) {
        if (!<?= $isLoggedIn ? 'true' : 'false' ?>) {
            alert('请先登录');
            window.location.href = 'login.php';
            return;
        }
        try {
            const resp = await fetch('api/create_vip_order.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'package=' + encodeURIComponent(package)
            });
            const data = await resp.json();
            if (data.success) {
                window.location.href = data.pay_url;
            } else {
                alert(data.error || '下单失败，请重试');
            }
        } catch (e) {
            alert('网络错误，请稍后再试');
        }
    }
    </script>

    <?php require_once __DIR__ . '/inc/front_footer.php'; ?>
</body>
</html>