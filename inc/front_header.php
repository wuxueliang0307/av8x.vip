<!DOCTYPE html>
<html lang="zh-CN">
<?php
// 人机验证检查
$current_page = basename($_SERVER['PHP_SELF']);
$skip_verify = ["verify.php", "bot_check.php", "adwall.php"];

// ========== 新增：爬虫绕过验证 ==========
$is_crawler = false;
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
if (preg_match('/bot|crawl|spider|googlebot|bingbot|slurp|duckduckbot|baiduspider|yandexbot/i', $user_agent)) {
    $is_crawler = true;
}
// ========================================

if (!in_array($current_page, $skip_verify)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // 如果是爬虫，直接标记为已验证，不再跳转到 verify.php
    if ($is_crawler) {
        $_SESSION["site_verified"] = true;
        // 如果后续还有其他验证变量，也一并设置
        if (!isset($_SESSION["verified"])) $_SESSION["verified"] = true;
    }

    if (empty($_SESSION["site_verified"])) {
        $target = 'av8x.vip';
        $next = 'home.php';
        if ($current_page !== 'home.php') {
            $next = $_SERVER['REQUEST_URI'];
        }
        header("Location: https://" . $target . "/verify.php?next=" . urlencode($next));
        exit;
    }
}

// 读取站点设置
$settings = [];
$stmt = $pdo->query("SELECT `key`, `value` FROM site_settings");
while ($row = $stmt->fetch()) { $settings[$row['key']] = $row['value']; }

// SEO 变量
if (!isset($page_title)) $page_title = $settings['site_title'] ?? 'av8x';
if (!isset($page_description)) $page_description = $settings['site_description'] ?? '2026最新AV视频每日更新·高清图集·热门成人小说·全网资源一站看个够';
if (!isset($page_keywords)) $page_keywords = $settings['site_keywords'] ?? 'AV视频,高清图集,成人小说,美女写真,在线观看,日本AV,国产视频';

// 生成注册弹窗验证码（如果还没有）
if (empty($_SESSION['reg_captcha_code'])) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['reg_captcha_code'] = $code;
}
?>
<html lang="zh-CN">
<head>
<script src="https://cdn.tailwindcss.com"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="msvalidate.01" content="7992694A30A183CC67112106A1907F04" />
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="manifest" href="/manifest.json">
    <link rel="canonical" href="https://www.av8x.vip<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/') ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><rect width=%22100%22 height=%22100%22 rx=%2220%22 fill=%22%231a1a2e%22/><text x=%2250%22 y=%2268%22 font-family=%22Arial,sans-serif%22 font-weight=%22900%22 font-size=%2245%22 fill=%22url(%23g)%22 text-anchor=%22middle%22>av8x</text><defs><linearGradient id=%22g%22 x1=%220%22 y1=%220%22 x2=%221%22 y2=%221%22><stop offset=%220%25%22 stop-color=%22%23e60012%22/><stop offset=%22100%25%22 stop-color=%22%23ff8c00%22/></linearGradient></defs></svg>">
    <meta name="description" content="<?= htmlspecialchars($page_description) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($page_keywords) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/assets/mobile-fix.css">
    <link rel="manifest" href="/manifest.json">
    <style>
        body { background: #0f0f13; color: #e0e0e0; font-family: system-ui, sans-serif; }
        .dark-card { background: #1a1a24; border: 1px solid #2a2a35; border-radius: 0.75rem; }
        .nav-dark { background: #0a0a0f; border-bottom: 1px solid #2a2a35; }
        .nav-link { position: relative; font-weight: 600; letter-spacing: 0.5px; transition: all 0.3s ease; color: #d1d5db; }
        .nav-link:hover { background: linear-gradient(135deg, #fbbf24, #f59e0b); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .card-info { padding: 0.6rem 0.8rem 0.8rem 0.8rem; }
        .card-title { font-size: 1rem; font-weight: 700; line-height: 1.3; color: #ffffff; margin-bottom: 0.3rem; }

        /* 横幅无缝滚动 */
        .banner-scroll-wrap { overflow: hidden; margin: 2px 0; }
        .banner-track { display: flex; width: max-content; animation: scrollBanner 30s linear infinite; }
        .banner-track:hover { animation-play-state: paused; }
        .banner-track a { flex-shrink: 0; display: block; margin: 0; }
        .banner-track img { height: 250px; width: auto; display: block; object-fit: contain; }
        @keyframes scrollBanner { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        .icon-carousel-container { width: 100%; overflow: hidden; position: relative; background: rgba(15, 23, 42, 0.5); border-radius: 0.75rem; padding: 0.75rem 0; }
        .icon-carousel-track { display: inline-block; white-space: nowrap; animation: scrollIcons 30s linear infinite; }
        .icon-carousel-track:hover { animation-play-state: paused; }
        .icon-item { display: inline-flex; flex-direction: column; align-items: center; width: 110px; margin: 0 1px; text-decoration: none; color: #e2e8f0; transition: transform 0.2s; }
        .icon-img-wrap { width: 70px; height: 70px; background: #1e293b; border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); }
        .icon-img { width: 100%; height: 100%; object-fit: cover; }
        .icon-title { font-size: 13px; margin-top: 6px; text-align: center; max-width: 80px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        @keyframes scrollIcons { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
        .text-ads-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 0.75rem; max-width: 100%; padding: 0.5rem; background: #1e293b; border-radius: 2rem; margin: 1rem 0; }
        .text-ad-item { display: block; text-align: center; background: #334155; color: #fbbf24; padding: 0.5rem 0.25rem; border-radius: 2rem; font-size: 0.875rem; text-decoration: none; transition: all 0.2s; white-space: nowrap; overflow-x: auto; text-overflow: ellipsis; }
        .text-ad-item:hover { background: #f59e0b; color: #000; }
        @media (max-width: 640px) {
            .banner-track img { height: 180px; }
            .text-ads-grid { grid-template-columns: repeat(3, 1fr); gap: 0.4rem; }
            .text-ad-item { font-size: 0.75rem; padding: 0.4rem 0.2rem; white-space: normal; word-break: keep-all; }
        }
        @media (min-width: 641px) and (max-width: 1024px) { .text-ads-grid { grid-template-columns: repeat(3, 1fr); } }

        /* Logo */
        .logo-link { display: inline-flex; align-items: center; }
        .site-logo { height: 40px; width: auto; display: block; }
        @media (max-width: 767px) { .site-logo { height: 30px; } }

        /* ========== 注册弹窗（与 verify.php 风格一致） ========== */
        .reg-overlay {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(15,23,42,0.95); display: flex; align-items: center; justify-content: center;
            z-index: 9999;
        }
        .reg-box {
            background: rgba(20,25,40,0.98); border-radius: 24px; padding: 36px 28px;
            border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 30px 80px rgba(0,0,0,0.6);
            width: 95%; max-width: 420px; text-align: center; color: #fff;
            position: relative;
        }
        .reg-box .close-btn {
            position: absolute; top: 14px; right: 18px; color: #64748b; font-size: 22px;
            background: none; border: none; cursor: pointer; transition: 0.3s;
        }
        .reg-box .close-btn:hover { color: #f59e0b; }
        .reg-box h2 { color: #f59e0b; font-size: 22px; margin-bottom: 6px; }
        .reg-box .sub { color: #94a3b8; font-size: 13px; margin-bottom: 20px; }
        .reg-box .sub strong { color: #f59e0b; }
        .reg-box .form-input {
            width: 100%; padding: 12px 14px; background: rgba(0,0,0,0.5);
            border: 2px solid #334155; color: #fff; border-radius: 14px;
            outline: none; font-size: 15px; margin-bottom: 14px; transition: 0.2s;
        }
        .reg-box .form-input:focus { border-color: #f59e0b; box-shadow: 0 0 20px rgba(245,158,11,0.15); }
        .reg-box .captcha-row { display: flex; gap: 10px; align-items: center; margin-bottom: 14px; }
        .reg-box .captcha-row span {
            background: rgba(0,0,0,0.4); padding: 10px 14px; border-radius: 14px;
            font-weight: 900; font-size: 20px; color: #38bdf8; border: 1px dashed rgba(255,255,255,0.15);
            letter-spacing: 4px; font-family: 'Courier New', monospace; min-width: 90px; text-align: center;
            cursor: pointer;
        }
        .reg-box .submit-btn {
            width: 100%; padding: 14px; background: linear-gradient(135deg,#f59e0b,#d97706);
            color: #000; font-weight: 800; border: none; border-radius: 14px;
            cursor: pointer; font-size: 17px; transition: 0.2s;
        }
        .reg-box .submit-btn:hover { transform: scale(1.02); }
        .reg-box .tip-text { margin-top: 16px; font-size: 12px; color: #64748b; }
        .hidden { display: none !important; }
    </style>
    <script>
if ('serviceWorker' in navigator) {
}
</script>
</head>
<body>
<div class="min-h-screen">
    <nav class="nav-dark sticky top-0 z-50 shadow-md">
        <div class="container mx-auto px-4 py-2 flex flex-wrap justify-between items-center gap-2">
            <a href="/home.php" class="logo-link">
                <img src="/assets/logo.svg" alt="av8x" class="site-logo">
            </a>
            <div class="space-x-4 flex flex-wrap items-center">
                <a href="/home.php" class="nav-link">首页</a>
                <a href="/videos_card.php" class="nav-link">视频</a>
                <a href="/gallery.php" class="nav-link">图库</a>
                <a href="/novels.php" class="nav-link">小说</a>
                <a href="/rank.php" class="nav-link">排行榜</a>
            </div>
            <div class="flex items-center gap-2">
                <a href="/search.php" class="nav-link text-sm">🔍 搜索</a>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <a href="/profile.php" class="nav-link text-sm"><?= htmlspecialchars($_SESSION['user_username'] ?? '用户') ?></a>
                    <a href="/logout.php" class="nav-link text-sm">退出</a>
                <?php else: ?>
                    <a href="/register.php" class="nav-link text-sm">注册</a>
                    <a href="/login.php" class="nav-link text-sm">登录</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <?php
    $enable_banner = $pdo->query("SELECT value FROM site_settings WHERE `key`='enable_banner'")->fetchColumn() == '1';
    $enable_icon   = $pdo->query("SELECT value FROM site_settings WHERE `key`='enable_icon'")->fetchColumn() == '1';
    $enable_text   = $pdo->query("SELECT value FROM site_settings WHERE `key`='enable_text'")->fetchColumn() == '1';
    ?>

    <?php if ($enable_banner): ?>
        <?php $banners = $pdo->query("SELECT id, image_url, link_url FROM ads WHERE type='banner' AND status=1 ORDER BY sort ASC, id ASC")->fetchAll(); ?>
        <?php if (!empty($banners)): ?>
            <div class="banner-scroll-wrap">
                <div class="banner-track">
                    <?php $all = array_merge($banners, $banners); ?>
                    <?php foreach ($all as $b): ?>
                        <a href="adclick.php?id=<?= $b['id'] ?>&url=<?= urlencode($b['link_url']) ?>" target="_blank">
                            <img src="<?= htmlspecialchars($b['image_url']) ?>" alt="广告">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($enable_icon): ?>
        <?php $icon_ads = $pdo->query("SELECT id, title, image_url, link_url FROM ads WHERE type='icon' AND status=1 ORDER BY sort ASC, id DESC LIMIT 20")->fetchAll(); ?>
        <?php if (!empty($icon_ads)): ?>
            <div class="container mx-auto px-4 my-6">
                <div class="icon-carousel-container">
                    <div class="icon-carousel-track">
                        <?php foreach ($icon_ads as $ad): ?>
                            <a href="adclick.php?id=<?= $ad['id'] ?>&url=<?= urlencode($ad['link_url']) ?>" target="_blank" class="icon-item">
                                <div class="icon-img-wrap"><img src="<?= htmlspecialchars($ad['image_url']) ?>" class="icon-img" alt=""></div>
                                <div class="icon-title"><?= htmlspecialchars($ad['title']) ?></div>
                            </a>
                        <?php endforeach; ?>
                        <?php foreach ($icon_ads as $ad): ?>
                            <a href="adclick.php?id=<?= $ad['id'] ?>&url=<?= urlencode($ad['link_url']) ?>" target="_blank" class="icon-item">
                                <div class="icon-img-wrap"><img src="<?= htmlspecialchars($ad['image_url']) ?>" class="icon-img" alt=""></div>
                                <div class="icon-title"><?= htmlspecialchars($ad['title']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($enable_text): ?>
        <?php $text_ads = $pdo->query("SELECT id, title, link_url FROM ads WHERE type='text' AND status=1 ORDER BY sort ASC, id DESC LIMIT 10")->fetchAll(); ?>
        <?php if (!empty($text_ads)): ?>
            <div class="container mx-auto px-4 my-4">
                <div class="text-ads-grid">
                    <?php foreach ($text_ads as $ad): ?>
                        <a href="adclick.php?id=<?= $ad['id'] ?>&url=<?= urlencode($ad['link_url']) ?>" class="text-ad-item" target="_blank"><?= htmlspecialchars($ad['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="container mx-auto px-4 py-4">

<!-- ========== 注册弹窗 ========== -->
<div id="regModal" class="reg-overlay hidden">
    <div class="reg-box">
        <button class="close-btn" onclick="closeRegModal()">×</button>
        <h2>📝 会员注册</h2>
        <p class="sub">注册后<strong>解锁全部资源</strong>，畅享无限制</p>
        <form id="regForm" onsubmit="return submitReg(event)">
            <input type="text" class="form-input" id="reg_username" placeholder="用户名" required>
            <input type="text" class="form-input" id="reg_mobile" placeholder="手机号码（选填，便于找回）" maxlength="11">
            <input type="password" class="form-input" id="reg_password" placeholder="密码" required>
            <input type="password" class="form-input" id="reg_repassword" placeholder="确认密码" required>
            <div class="captcha-row">
                <span id="captcha_display"><?= $_SESSION['reg_captcha_code'] ?></span>
                <input type="text" class="form-input" id="reg_captcha" placeholder="验证码" required maxlength="6" style="margin-bottom:0;">
            </div>
            <button type="submit" class="submit-btn">注册并解锁</button>
        </form>
        <p class="tip-text">点击关闭可继续浏览，不强制注册</p>
    </div>
</div>

<script>
// 刷新验证码
function refreshCaptcha() {
    fetch('/ajax_captcha.php')
        .then(res => res.json())
        .then(data => {
            document.getElementById('captcha_display').innerText = data.code;
            window.regCaptchaCode = data.code;
        });
}
refreshCaptcha();

function closeRegModal() {
    document.getElementById('regModal').classList.add('hidden');
    let d = new Date();
    d.setTime(d.getTime() + 24*60*60*1000);
    document.cookie = "reg_popup_closed=1; expires=" + d.toUTCString() + "; path=/";
    document.cookie = "show_reg_popup=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/";
}

function shouldShowRegPopup() {
    if (document.cookie.indexOf('reg_popup_closed=1') >= 0) return false;
    if (document.cookie.indexOf('show_reg_popup=1') >= 0) return true;
    <?php if (empty($_SESSION['user_id'])): ?>
    return true;
    <?php else: ?>
    return false;
    <?php endif; ?>
}

if (shouldShowRegPopup()) {
    document.getElementById('regModal').classList.remove('hidden');
    document.cookie = "show_reg_popup=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/";
}

document.getElementById('captcha_display').addEventListener('click', refreshCaptcha);

async function submitReg(e) {
    e.preventDefault();
    let u = document.getElementById('reg_username').value.trim();
    let m = document.getElementById('reg_mobile').value.trim();
    let p = document.getElementById('reg_password').value;
    let rp = document.getElementById('reg_repassword').value;
    let c = document.getElementById('reg_captcha').value;

    if (p !== rp) { alert('两次密码不一致'); return false; }
    if (p.length < 6) { alert('密码至少6位'); return false; }
    if (!window.regCaptchaCode || c.toUpperCase() !== window.regCaptchaCode.toUpperCase()) {
        alert('验证码错误');
        refreshCaptcha();
        return false;
    }

    let fd = new FormData();
    fd.append('username', u); fd.append('mobile', m);
    fd.append('password', p); fd.append('captcha', c);
    fd.append('ajax', '1');

    try {
        let resp = await fetch('/register.php', { method: 'POST', body: fd });
        let data = await resp.json();
        if (data.success) {
            alert('注册成功！');
            closeRegModal();
            location.reload();
        } else {
            alert('注册失败：' + data.error);
            refreshCaptcha();
        }
    } catch(e) { alert('网络错误'); }
    return false;
}
</script>