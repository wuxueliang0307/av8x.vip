<?php
defined('IN_SITE') or define('IN_SITE', true);

// ======================================
// 1. 客户端信息解析
// ======================================
function parseUA($ua) {
    $device = "未知";
    $os = "";
    $browser = "Unknown";
    if (preg_match("/Mobile|Android|iPhone|iPad|iPod/i", $ua)) {
        $device = preg_match("/iPhone|iPad|iPod/i", $ua) ? "苹果设备" : "安卓手机";
    } elseif (preg_match("/Tablet|iPad/i", $ua)) {
        $device = "平板";
    } elseif (preg_match("/Windows|Macintosh|Linux|CrOS/i", $ua)) {
        $device = "电脑";
    }
    if (preg_match("/Windows NT 10.0/i", $ua)) $os = "Windows 10";
    elseif (preg_match("/Windows NT 6.3/i", $ua)) $os = "Windows 8.1";
    elseif (preg_match("/Mac OS X/i", $ua)) $os = "macOS";
    elseif (preg_match("/Linux/i", $ua)) $os = "Linux";
    if (preg_match("/Edg\/([0-9.]+)/i", $ua, $m)) $browser = "Edge " . $m[1];
    elseif (preg_match("/Chrome\/([0-9.]+)/i", $ua, $m)) $browser = "Chrome " . $m[1];
    elseif (preg_match("/Firefox\/([0-9.]+)/i", $ua, $m)) $browser = "Firefox " . $m[1];
    elseif (preg_match("/Safari\/([0-9.]+)/i", $ua, $m)) $browser = "Safari " . $m[1];
    $deviceStandard = match(true) {
        $device === "电脑" => "desktop",
        in_array($device, ["手机", "安卓手机", "苹果设备"]) => "mobile",
        default => "tablet"
    };
    return [
        "device_type"   => $deviceStandard,
        "device_detail" => $device . ($os ? " " . $os : "") . " " . $browser,
        "os"            => $os,
        "browser"       => $browser
    ];
}

function getClientIP() {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function getIpLocation($ip) {
    $geo = ['country' => '', 'regionName' => '', 'city' => ''];
    try {
        $data = @file_get_contents("http://ip-api.com/json/{$ip}?lang=zh-CN&fields=country,regionName,city");
        if ($data) {
            $result = json_decode($data, true);
            $geo['country']    = $result['country'] ?? '';
            $geo['regionName'] = $result['regionName'] ?? '';
            $geo['city']       = $result['city'] ?? '';
        }
    } catch (Exception $e) {}
    return $geo;
}

// ======================================
// 2. 日志记录函数（已修复推广码写入 + 佣金累加 + 资金明细）
// ======================================
function logVisit() {
    global $pdo;
    if (!$pdo) return false;
    $ip      = getClientIP();
    $ua      = $_SERVER["HTTP_USER_AGENT"] ?? "";
    $referer = $_SERVER["HTTP_REFERER"] ?? "";
    $page    = $_SERVER["REQUEST_URI"] ?? "";
    $visitorId = md5($ip . "_" . $ua);
    $uaInfo  = parseUA($ua);
    $geo     = getIpLocation($ip);
    $promoCode = $_GET['ref'] ?? $_COOKIE['promoter_code'] ?? '';
    try {
        $stmt = $pdo->prepare("INSERT INTO visit_logs 
            (visitor_id, ip, page, entry_page, user_agent, referer, device_type, country, region, city, addtime, stay_seconds, referer_code, share_code, promoter_code) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP(), 0, ?, ?, ?)");
        $stmt->execute([
            $visitorId, $ip, $page, $page, $ua, $referer,
            $uaInfo["device_type"], $geo['country'], $geo['regionName'], $geo['city'],
            $GLOBALS["_from_channel"] ?? '',
            $promoCode,
            $promoCode
        ]);
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        return false;
    }
}

function logVideoView($videoId) {
    global $pdo;
    if (!$pdo || empty($videoId)) return false;
    $ip = getClientIP();
    $ua = $_SERVER["HTTP_USER_AGENT"] ?? "";
    $uaInfo = parseUA($ua);
    $geo = getIpLocation($ip);
    $promoCode = $_COOKIE['promoter_code'] ?? '';
    $videoTitle = "";
    try {
        $stmt = $pdo->prepare("SELECT title FROM videos WHERE id = ?");
        $stmt->execute([$videoId]);
        $videoTitle = $stmt->fetchColumn() ?: "未知视频";
    } catch (Exception $e) {}
    try {
        $stmt = $pdo->prepare("INSERT INTO video_views 
            (video_id, video_title, ip, user_agent, device_type, country, region, city, promoter_code, addtime) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
        $stmt->execute([$videoId, $videoTitle, $ip, $ua, $uaInfo["device_type"], $geo['country'], $geo['regionName'], $geo['city'], $promoCode]);
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        return false;
    }
}

function logAdClick($adId, $adTitle = '', $adType = '', $position = '', $linkUrl = '', $shareCode = '') {
    global $pdo;
    if (!$pdo || empty($adId)) return false;
    $ip = getClientIP();
    $ua = $_SERVER["HTTP_USER_AGENT"] ?? "";
    $referer = $_SERVER["HTTP_REFERER"] ?? "";
    $uaInfo = parseUA($ua);
    $geo = getIpLocation($ip);
    $promoCode = $_COOKIE['promoter_code'] ?? $shareCode;
    try {
        $stmt = $pdo->prepare("INSERT INTO ad_clicks 
            (ad_id, ad_title, ad_type, position, link_url, ip, country, region, city, user_agent, device_type, referer, share_code, promoter_code, addtime) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
        $stmt->execute([
            $adId, $adTitle, $adType, $position, $linkUrl, $ip,
            $geo['country'], $geo['regionName'], $geo['city'], $ua, $uaInfo["device_type"], $referer,
            $promoCode,
            $promoCode
        ]);

        // ---- 累加推广员佣金 ----
        if (!empty($promoCode)) {
            $stmtPromoter = $pdo->prepare("SELECT id, commission FROM promoters WHERE code = ? AND status = 1");
            $stmtPromoter->execute([$promoCode]);
            $promoterData = $stmtPromoter->fetch();
            if ($promoterData) {
                $baseCommission = floatval($pdo->query("SELECT `value` FROM site_settings WHERE `key`='ad_click_commission'")->fetchColumn() ?: 0.01);
                $amount = round($baseCommission * ($promoterData['commission'] / 100), 2);
                $pdo->prepare("UPDATE promoters SET total_commission = total_commission + ? WHERE id = ?")
                    ->execute([$amount, $promoterData['id']]);

                // ---- 记录资金明细 ----
                $stmtFund = $pdo->prepare("SELECT total_commission FROM promoters WHERE id = ?");
                $stmtFund->execute([$promoterData['id']]);
                $balanceAfter = $stmtFund->fetchColumn();
                $balanceBefore = $balanceAfter - $amount;
                $pdo->prepare("INSERT INTO fund_logs (type, category, amount, balance_before, balance_after, related_id, note, addtime) VALUES ('income', 'ad_click', ?, ?, ?, ?, CONCAT('推广员佣金：', ?), UNIX_TIMESTAMP())")
                    ->execute([$amount, $balanceBefore, $balanceAfter, $promoterData['id'], $promoCode]);
            }
        }

        return $pdo->lastInsertId();
    } catch (Exception $e) {
        return false;
    }
}

// ======================================
// 3. 防爬虫检测（用于 Telegram 通知过滤）
// ======================================

/**
 * 判断当前访问是否来自爬虫/机器人
 * @param string $ip 可选，默认自动获取
 * @param string $ua 可选，默认自动获取
 * @return bool
 */
function isCrawler($ip = null, $ua = null) {
    if ($ip === null) $ip = getClientIP();
    if ($ua === null) $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

    // 1. IP 黑名单（数据中心 IP 段，可自行添加）
    $blockedIPs = [
        '74.7.241.',    // HostPapa 数据中心
        '18.211.148.',  // AWS
        '52.0.0.0/8',   // AWS (部分)
        '3.0.0.0/8',    // AWS
        // 可继续添加其他爬虫 IP 段
    ];
    foreach ($blockedIPs as $segment) {
        if (strpos($ip, $segment) === 0) {
            return true;
        }
    }

    // 2. User-Agent 关键字（常见爬虫 UA）
    $crawlerKeywords = [
        'bot', 'crawl', 'spider', 'scrape', 'puppeteer', 'headless',
        'googlebot', 'bingbot', 'slurp', 'duckduckbot', 'baiduspider',
        'yandexbot', 'facebot', 'ia_archiver', 'python-requests', 'postman',
        'apache-httpclient', 'java', 'curl', 'wget', 'nutch', 'sogou',
        'exabot', 'dotbot', 'ai2bot', 'microsoft-url-control', 'adsbot',
        'facebookexternalhit', 'twitterbot', 'linkedinbot', 'applebot',
        'perl', 'lwp', 'urllib', 'http-client', 'axios', 'got', 'node-fetch'
    ];
    $uaLower = strtolower($ua);
    foreach ($crawlerKeywords as $keyword) {
        if (strpos($uaLower, $keyword) !== false) {
            return true;
        }
    }

    // 3. 频率限制（可选，需额外实现）
    // 此处略，可自行扩展

    return false; // 不是爬虫
}
?>