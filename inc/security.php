<?php
$current_page = basename($_SERVER['PHP_SELF']);
$skip_pages = ['verify.php', 'adwall.php', 'bot_check.php'];
if (in_array($current_page, $skip_pages)) return;

if (strpos(($_SERVER['REQUEST_URI'] ?? ''), '/admin/') === 0 || !empty($_SESSION['admin_logged_in'])) return;

if (session_status() === PHP_SESSION_NONE) session_start();

$max_requests = 10;
$time_window = 5;
$now = time();
if (!isset($_SESSION['security_requests'])) $_SESSION['security_requests'] = [];
$_SESSION['security_requests'] = array_filter($_SESSION['security_requests'], function($t) use ($now, $time_window) { return ($now - $t) < $time_window; });
$_SESSION['security_requests'][] = $now;

if (count($_SESSION['security_requests']) > $max_requests) {
    http_response_code(429);
    die('请求过于频繁，请稍后再试');
}
