<?php
session_start();
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin_logged_in'])) die('[]');
$dir = $_GET['dir'] ?? 'videos';
$allowed = ['videos', 'covers'];
if (!in_array($dir, $allowed)) die('[]');
$path = '/www/wwwroot/av8x.vip/uploads/' . $dir . '/';
if (!is_dir($path)) die('[]');
$files = scandir($path);
$result = [];
foreach ($files as $f) {
    if ($f !== '.' && $f !== '..' && is_file($path . $f)) {
        $result[] = $f;
    }
}
echo json_encode($result);
