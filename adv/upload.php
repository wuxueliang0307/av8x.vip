<?php
session_start();
require_once __DIR__ . '/config.php';  // 会调用 advertiserAuth()
$advertiser = advertiserAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => '无效请求']);
    exit;
}

$file = $_FILES['file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
if (!in_array($ext, $allowed)) {
    echo json_encode(['success' => false, 'error' => '不支持的文件格式']);
    exit;
}

$dir = dirname(__DIR__) . '/uploads/ads/';
if (!is_dir($dir)) mkdir($dir, 0755, true);
$filename = 'ad_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest = $dir . $filename;

if (move_uploaded_file($file['tmp_name'], $dest)) {
    $url = '/uploads/ads/' . $filename;
    // 同时写入素材库
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO ad_materials (advertiser_id, name, url, type, size, addtime) VALUES (?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
    $stmt->execute([$advertiser['id'], $file['name'], $url, $ext, $file['size']]);
    
    echo json_encode(['success' => true, 'url' => $url]);
} else {
    echo json_encode(['success' => false, 'error' => '上传失败']);
}