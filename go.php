<?php
/**
 * 入口跳转控制
 * - 后台路径 /admin, /adv, /promoter 不跳转，直接执行对应 PHP
 * - 特殊页面（sitemap.php、robots.txt、index.php 等）不跳转
 * - 搜索引擎爬虫：直接执行本地 PHP，不跳转（以便收录）
 * - 普通用户：跳转到随机 6 位子域名 avsva.lol
 */

$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// ========== 1. 后台路径例外 ==========
$admin_paths = '#^/(admin|adv|promoter)/?#';
if (preg_match($admin_paths, $path)) {
    $file = $_SERVER['DOCUMENT_ROOT'] . $path;

    // 如果路径是一个目录，尝试补全 index.php 或 go.php
    if (is_dir($file)) {
        foreach (['index.php', 'go.php'] as $index) {
            if (is_file($file . $index)) {
                include $file . $index;
                exit;
            }
        }
    }

    // 如果是具体文件且是 .php 文件，直接包含执行
    if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
        include $file;
        exit;
    }

    // 文件或目录都不存在 → 404
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

// ========== 2. 特殊页面例外（直接执行，不跳转） ==========
$skip_paths = '#^/(sitemap\.php|robots\.txt|BingSiteAuth\.xml|index\.php|verify\.php)#';
if (preg_match($skip_paths, $path)) {
    $file = $_SERVER['DOCUMENT_ROOT'] . $path;
    if (is_file($file)) {
        // 如果是 PHP 文件，include 执行
        if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
            include $file;
            exit;
        }
        // 非 PHP 文件（如 .txt .xml）直接交给 Nginx 返回，这里不需要额外处理
    }
    // 文件不存在 → 404
    http_response_code(404);
    exit;
}

// ========== 3. 搜索引擎爬虫：直接执行本地 PHP，不跳转 ==========
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$is_bot = preg_match('/bot|crawl|spider|googlebot|bingbot|slurp|duckduckbot|baiduspider/i', $user_agent);

if ($is_bot) {
    $file = $_SERVER['DOCUMENT_ROOT'] . $path;

    // 尝试直接执行请求的 PHP 文件
    if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
        include $file;
        exit;
    }

    // 如果是目录，尝试默认文件
    if (is_dir($file)) {
        foreach (['index.php', 'home.php', 'go.php'] as $index) {
            if (is_file($file . $index)) {
                include $file . $index;
                exit;
            }
        }
    }

    // 都不存在 → 404
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

// ========== 4. 普通用户：跳转到随机子域名 ==========
$chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
$random = '';
for ($i = 0; $i < 6; $i++) {
    $random .= $chars[rand(0, strlen($chars) - 1)];
}
$target_host = $random . '.avsva.lol';
header('Location: https://' . $target_host . $request_uri);
exit;