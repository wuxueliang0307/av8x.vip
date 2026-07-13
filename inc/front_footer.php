</div> <!-- 闭合容器 -->

<!-- ====== 页脚 ====== -->
<footer class="footer-dark mt-12 py-6 text-center text-gray-400 text-sm">
    <div class="container mx-auto px-4">
        <p>&copy; 2026 AV8X · 版权所有 · 本站内容仅供交流</p>
        <div class="flex justify-center space-x-4 mt-3">
            <a href="/about.php" class="hover:text-blue-400">关于我们</a>
            <a href="/contact.php" class="hover:text-blue-400">联系我们</a>
            <a href="/privacy.php" class="hover:text-blue-400">隐私政策</a>
        </div>
    </div>
</footer>

<!-- ========== 移动端底部导航栏（5项） ========== -->
<style>
.mobile-bottom-nav {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    width: 100%;
    background: #0a0a0f;
    border-top: 1px solid #2a2a35;
    z-index: 999;
    padding: 10px 0 12px;
}
.mobile-bottom-nav .nav-list {
    display: flex;
    justify-content: space-around;
    align-items: center;
    list-style: none;
    margin: 0;
    padding: 0;
}
.mobile-bottom-nav .nav-item {
    text-align: center;
    flex: 1;
}
.mobile-bottom-nav .nav-item a {
    text-decoration: none;
    color: #94a3b8;
    font-size: 0.65rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    transition: color 0.2s;
}
.mobile-bottom-nav .nav-item a i {
    font-size: 1.2rem;
}
.mobile-bottom-nav .nav-item a.active {
    color: #f59e0b;
}
.mobile-bottom-nav .nav-item a:hover {
    color: #e2e8f0;
}
@media (max-width: 767px) {
    .mobile-bottom-nav {
        display: block;
    }
    body {
        padding-bottom: 75px;
    }
}
/* 桌面端隐藏 */
@media (min-width: 768px) {
    .mobile-bottom-nav {
        display: none !important;
    }
    body {
        padding-bottom: 0;
    }
}
</style>

<div class="mobile-bottom-nav">
    <ul class="nav-list">
        <!-- 1. 看片 → 视频列表页 -->
        <li class="nav-item">
            <a href="/videos_card.php" class="<?= basename($_SERVER['PHP_SELF']) == 'videos_card.php' ? 'active' : '' ?>">
                <i class="fas fa-play-circle"></i>
                <span>看片</span>
            </a>
        </li>
        <!-- 2. VIP中心 -->
        <li class="nav-item">
            <a href="/vip.php" class="<?= basename($_SERVER['PHP_SELF']) == 'vip.php' ? 'active' : '' ?>">
                <i class="fas fa-crown"></i>
                <span>VIP中心</span>
            </a>
        </li>
        <!-- 3. 图集 -->
        <li class="nav-item">
            <a href="/gallery.php" class="<?= basename($_SERVER['PHP_SELF']) == 'gallery.php' ? 'active' : '' ?>">
                <i class="fas fa-images"></i>
                <span>图集</span>
            </a>
        </li>
        <!-- 4. 小说 -->
        <li class="nav-item">
            <a href="/novels.php" class="<?= basename($_SERVER['PHP_SELF']) == 'novels.php' ? 'active' : '' ?>">
                <i class="fas fa-book-open"></i>
                <span>小说</span>
            </a>
        </li>
        <!-- 5. 我的（已登录→个人中心，未登录→登录页） -->
        <li class="nav-item">
            <a href="<?= !empty($_SESSION['user_id']) ? '/profile.php' : '/login.php' ?>" 
               class="<?= in_array(basename($_SERVER['PHP_SELF']), ['profile.php','login.php']) ? 'active' : '' ?>">
                <i class="fas fa-user"></i>
                <span>我的</span>
            </a>
        </li>
    </ul>
</div>

<!-- ====== 移动端菜单切换（保留原功能） ====== -->
<script>
    const menuBtn = document.getElementById('mobile-menu-btn');
    if (menuBtn) {
        menuBtn.addEventListener('click', () => {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        });
    }
</script>

<?php
// 根据数据库配置决定是否加载防护脚本
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}
$stmt = $pdo->prepare("SELECT value FROM site_settings WHERE `key` = ?");
$stmt->execute(["frontend_protection_enabled"]);
$enabled = $stmt->fetchColumn();
if ($enabled == '1') {
?>
<script src="/assets/js/anti_bot.js?v=<?= time() ?>"></script>
<?php } ?>

<!-- ========== 访客行为追踪 ========== -->
<script>
(function() {
    var visitorLogId = null;
    var enterTime = Math.floor(Date.now() / 1000);
    var refCode = getCookie('promoter_code') || '';
    var pageUrl = window.location.pathname + window.location.search;
    var pageTitle = document.title;
    var isVideoPage = (pageUrl.indexOf('video.php') !== -1);
    var videoId = isVideoPage ? new URLSearchParams(window.location.search).get('id') || 0 : 0;
    var videoWatched = 0;
    var videoTimer = null;

    function logPageEnter() {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/ajax_visitor_log.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        var params = 'action=enter&page_url=' + encodeURIComponent(pageUrl) +
                     '&page_title=' + encodeURIComponent(pageTitle) +
                     '&ref=' + encodeURIComponent(refCode) +
                     '&is_video=' + (isVideoPage ? '1' : '0') +
                     '&video_id=' + videoId +
                     '&enter_time=' + enterTime;
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.id) visitorLogId = resp.id;
                } catch(e) {}
            }
        };
        xhr.send(params);
    }

    function logPageLeave() {
        if (!visitorLogId) return;
        var leaveTime = Math.floor(Date.now() / 1000);
        var duration = leaveTime - enterTime;
        var data = 'action=leave&id=' + visitorLogId +
                   '&leave_time=' + leaveTime +
                   '&duration=' + duration;
        if (videoWatched > 0) {
            data += '&video_watched=' + videoWatched;
        }
        navigator.sendBeacon('/ajax_visitor_log.php', data);
    }

    if (isVideoPage) {
        var video = document.querySelector('video');
        if (video) {
            video.addEventListener('play', function() {
                videoTimer = setInterval(function() {
                    if (!video.paused) {
                        videoWatched += 5;
                        if (visitorLogId && videoWatched % 30 === 0) {
                            var xhr = new XMLHttpRequest();
                            xhr.open('POST', '/ajax_visitor_log.php', true);
                            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                            xhr.send('action=update_video&id=' + visitorLogId + '&video_watched=' + videoWatched);
                        }
                    }
                }, 5000);
            });
            video.addEventListener('pause', function() { clearInterval(videoTimer); });
            video.addEventListener('ended', function() { clearInterval(videoTimer); });
            video.addEventListener('abort', function() { clearInterval(videoTimer); });
        }
    }

    window.addEventListener('beforeunload', function() {
        logPageLeave();
    });

    window.addEventListener('load', function() {
        logPageEnter();
    });

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? decodeURIComponent(match[2]) : null;
    }
})();
</script>

</body>
</html>