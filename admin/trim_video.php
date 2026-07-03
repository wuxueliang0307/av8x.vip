<?php
session_start();
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin_logged_in'])) die('未登录');

$videoId = intval($_GET['id'] ?? 0);
$trimSeconds = floatval($_GET['trim'] ?? 0);

if ($videoId <= 0 || $trimSeconds <= 0) die('参数错误');

$stmt = $pdo->prepare("SELECT * FROM videos WHERE id = ?");
$stmt->execute([$videoId]);
$video = $stmt->fetch();
if (!$video) die('视频不存在');

$originalUrl = $video['video_url'];
if (empty($originalUrl)) die('视频文件为空');

// 直接拼接绝对路径，不使用parse_url
$originalPath = '/www/wwwroot/av8x.vip' . $originalUrl;
if (!file_exists($originalPath)) die('原视频文件不存在: ' . $originalPath);

$ext = pathinfo($originalPath, PATHINFO_EXTENSION);
$dir = dirname($originalPath);
// 为避免特殊字符问题，生成临时纯数字文件名
$tmpFile = $dir . '/tmp_' . time() . '.' . $ext;
copy($originalPath, $tmpFile);

$newFilename = 'trimmed_' . time() . '_' . rand(100,999) . '.' . $ext;
$newPath = $dir . '/' . $newFilename;

// 使用临时文件进行裁剪
$cmd = "ffmpeg -ss {$trimSeconds} -i " . escapeshellarg($tmpFile) . " -c copy -avoid_negative_ts make_zero " . escapeshellarg($newPath) . " 2>&1";
exec($cmd, $output, $returnCode);

// 清理临时文件
if (file_exists($tmpFile)) unlink($tmpFile);

if ($returnCode !== 0) {
    echo "裁剪失败，错误代码: {$returnCode}\n";
    echo implode("\n", $output);
    exit;
}

// 更新数据库
$newUrl = '/uploads/videos/' . $newFilename;
$stmt = $pdo->prepare("UPDATE videos SET video_url = ? WHERE id = ?");
$stmt->execute([$newUrl, $videoId]);

// 删除原文件
if (file_exists($originalPath)) {
    unlink($originalPath);
}

header("Location: videos.php?edit={$videoId}&trimmed=1");
exit;
