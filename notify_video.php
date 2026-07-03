<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/telegram.php';

$title = $_GET['title'] ?? '未知视频';
notifyVideoView($title, getClientIP(), '');
