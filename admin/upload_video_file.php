<?php
session_start();
require __DIR__ . '/../config.php';

$token = $_GET['token'] ?? '';
$validToken = md5(session_id() . 'upload_secret');
if (empty($_SESSION['admin_logged_in']) && $token !== $validToken) {
    die('未登录');
}

$type = $_GET['type'] ?? 'cover';
$uploadDir = '/www/wwwroot/av8x.vip/uploads/';
$subDir = ($type === 'video') ? 'videos/' : 'covers/';
$targetDir = $uploadDir . $subDir;
if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

if (empty($_FILES['file'])) {
    die('没有上传文件');
}

$file = $_FILES['file'];
// 关键修复：trim() 去除文件名中的换行符、空格等不可见字符
$ext = trim(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)));

$allowedImg = ['jpg','jpeg','png','gif','webp','bmp'];
$allowedVideo = ['mp4','webm','mkv','avi'];
$allowed = ($type === 'video') ? $allowedVideo : $allowedImg;

if (!in_array($ext, $allowed)) {
    die('格式不允许: ' . $ext);
}

$newName = ($type === 'cover' ? 'cover_' : ($type === 'video' ? 'video_' : 'detail_')) . substr(md5(uniqid()), 0, 13) . '.' . $ext;
$path = $targetDir . $newName;

if (move_uploaded_file($file['tmp_name'], $path)) {
    echo '/uploads/' . $subDir . $newName;
} else {
    die('上传失败：无法移动文件，请检查目录权限或磁盘空间');
}