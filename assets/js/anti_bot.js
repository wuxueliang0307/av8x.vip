/**
 * 前端防护脚本（已禁用开发者工具检测）
 * 功能：禁止右键、禁止复制、限制高频点击、简单反爬（UA检测）
 */

(function() {
    // 1. 禁止右键菜单
    document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    });

    // 2. 禁止复制、剪切、选择
    document.addEventListener('copy', function(e) {
        e.preventDefault();
        return false;
    });
    document.addEventListener('cut', function(e) {
        e.preventDefault();
        return false;
    });
    document.addEventListener('selectstart', function(e) {
        e.preventDefault();
        return false;
    });

    // 3. 禁止常见开发者工具快捷键
    document.addEventListener('keydown', function(e) {
        if (e.key === 'F12' || e.keyCode === 123) {
            e.preventDefault();
            return false;
        }
        if (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.keyCode === 73)) {
            e.preventDefault();
            return false;
        }
        if (e.ctrlKey && e.shiftKey && (e.key === 'J' || e.keyCode === 74)) {
            e.preventDefault();
            return false;
        }
        if (e.ctrlKey && (e.key === 'U' || e.keyCode === 85)) {
            e.preventDefault();
            return false;
        }
        if (e.ctrlKey && (e.key === 'S' || e.keyCode === 83)) {
            e.preventDefault();
            return false;
        }
    });

    // 4. 限制高频点击（防刷）
    let clickThrottle = false;
    document.addEventListener('click', function(e) {
        let target = e.target.closest('a, button, [role="button"]');
        if (target) {
            if (clickThrottle) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
            clickThrottle = true;
            setTimeout(() => {
                clickThrottle = false;
            }, 500);
        }
    }, true);

    // 5. 简单反爬：检测可疑 User-Agent
    const ua = navigator.userAgent.toLowerCase();
    const botKeywords = ['headless', 'phantom', 'selenium', 'puppeteer', 'crawler', 'spider', 'bot'];
    for (let keyword of botKeywords) {
        if (ua.includes(keyword)) {
            window.location.href = '/bot_check.php';
            break;
        }
    }
})();