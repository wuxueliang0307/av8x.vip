<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

// 如果是已存在的 PHP 文件，直接加载
if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
    include $file;
    exit;
}

// 如果是目录，尝试 index.php 或 home.php
if (is_dir($file)) {
    foreach (['index.php', 'home.php'] as $index) {
        if (is_file($file . '/' . $index)) {
            include $file . '/' . $index;
            exit;
        }
    }
}

// 其他情况全部加载首页
include __DIR__ . '/home.php';
