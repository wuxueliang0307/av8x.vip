</div>
    <footer class="footer-dark mt-12 py-6 text-center text-gray-400 text-sm">
        <div class="container mx-auto px-4">
            <p>&copy; 2026 AVSVA · 版权所有 · 本站内容仅供交流</p>
            <div class="flex justify-center space-x-4 mt-3">
                <a href="#" class="hover:text-blue-400">关于我们</a>
                <a href="#" class="hover:text-blue-400">联系我们</a>
                <a href="#" class="hover:text-blue-400">隐私政策</a>
            </div>
        </div>
    </footer>
</div>
<script>
    // 移动端菜单切换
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

    // 1. 页面进入时发送记录，获取日志ID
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

    // 2. 页面离开时更新停留时长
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

    // 3. 视频观看时长统计（每5秒更新一次）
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

    // 4. 页面关闭或刷新时触发离开记录
    window.addEventListener('beforeunload', function() {
        logPageLeave();
    });

    // 5. 页面加载完成后发送进入请求
    window.addEventListener('load', function() {
        logPageEnter();
    });

    // 获取Cookie
    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? decodeURIComponent(match[2]) : null;
    }
})();
</script>

</body>
</html>