<?php
// inc/popup_ad.php
// 公共弹窗广告组件（依赖 $pdo 已存在）

// 检查 $pdo 是否存在
if (!isset($pdo)) {
    require_once __DIR__ . '/../config.php';
}

$enable_popup = $pdo->query("SELECT `value` FROM site_settings WHERE `key` = 'enable_popup'")->fetchColumn();
$popup_duration = intval($pdo->query("SELECT `value` FROM site_settings WHERE `key` = 'popup_duration'")->fetchColumn());
if ($popup_duration < 1) $popup_duration = 15;

if ($enable_popup == '1'):
    $popupAds = $pdo->query("SELECT id, title, image_url, link_url FROM ads WHERE type = 'popup' AND status = 1 ORDER BY sort ASC LIMIT 6")->fetchAll();
    if (!empty($popupAds)):
?>
<!-- 弹窗广告容器 -->
<div id="popup-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:9999; justify-content:center; align-items:center;">
    <div style="position:relative; max-width:500px; width:90%; background:#1f2937; border-radius:12px; overflow:hidden; box-shadow:0 0 30px rgba(0,0,0,0.8);">
        <span id="popup-close" style="position:absolute; top:10px; right:15px; font-size:28px; color:#fff; cursor:pointer; z-index:10; line-height:1;">&times;</span>
        <a id="popup-link" href="#" target="_blank" rel="noopener noreferrer">
            <img id="popup-img" src="" alt="" style="width:100%; display:block;">
        </a>
        <div id="popup-title" style="padding:12px; text-align:center; color:#e5e7eb; font-size:14px; display:none;"></div>
        <div id="popup-timer" style="text-align:center; padding:8px; color:#f59e0b; font-size:13px; background:rgba(0,0,0,0.5);"></div>
    </div>
</div>

<script>
(function() {
    var ads = <?= json_encode($popupAds) ?>;
    if (ads.length === 0) return;
    var duration = <?= $popup_duration ?>;
    var currentIndex = 0;
    var timerInterval = null;
    var timeLeft = duration;

    var overlay = document.getElementById('popup-overlay');
    var img = document.getElementById('popup-img');
    var link = document.getElementById('popup-link');
    var titleDiv = document.getElementById('popup-title');
    var timerDiv = document.getElementById('popup-timer');
    var closeBtn = document.getElementById('popup-close');

    function showAd(index) {
        if (index >= ads.length) {
            overlay.style.display = 'none';
            return;
        }
        var ad = ads[index];
        img.src = ad.image_url || '/uploads/default_cover.png';
        link.href = 'adclick.php?id=' + ad.id + '&url=' + encodeURIComponent(ad.link_url || '#');
            // 标题已隐藏，后台管理可查看
            titleDiv.style.display = 'none';
        // 标题已隐藏
        timeLeft = duration;
        timerDiv.textContent = '倒计时 ' + timeLeft + ' 秒';
        overlay.style.display = 'flex';

        clearInterval(timerInterval);
        timerInterval = setInterval(function() {
            timeLeft--;
            timerDiv.textContent = '倒计时 ' + timeLeft + ' 秒';
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                currentIndex++;
                showAd(currentIndex);
            }
        }, 1000);
    }

    closeBtn.addEventListener('click', function() {
        clearInterval(timerInterval);
        currentIndex++;
        showAd(currentIndex);
    });

    // 点击遮罩空白处关闭当前
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
            clearInterval(timerInterval);
            currentIndex++;
            showAd(currentIndex);
        }
    });

    // 3秒后开始展示第一个
    setTimeout(function() {
        showAd(0);
    }, 3000);
})();
</script>
<?php
    endif;
endif;
?>
