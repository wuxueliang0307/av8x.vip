<?php
session_start();
require_once __DIR__ . '/config.php';

$action = $_POST['action'] ?? '';
if (!$action) exit;

$ref = trim($_POST['ref'] ?? '');
$visitorKey = md5($_SERVER['REMOTE_ADDR'] . ($_SERVER['HTTP_USER_AGENT'] ?? '') . date('Y-m-d'));

function updateLog($pdo, $id, $data) {
    $sets = [];
    $values = [];
    foreach ($data as $key => $val) {
        $sets[] = "$key = ?";
        $values[] = $val;
    }
    $values[] = $id;
    $sql = "UPDATE visitor_logs SET " . implode(', ', $sets) . " WHERE id = ?";
    $pdo->prepare($sql)->execute($values);
}

switch ($action) {
    case 'enter':
        $pageUrl = $_POST['page_url'] ?? '';
        $pageTitle = $_POST['page_title'] ?? '';
        $enterTime = intval($_POST['enter_time'] ?? 0);
        $isVideo = intval($_POST['is_video'] ?? 0);
        $videoId = intval($_POST['video_id'] ?? 0);

        // 同访客同页面10分钟内不重复记录
        $check = $pdo->prepare("SELECT id FROM visitor_logs WHERE visitor_key = ? AND page_url = ? AND created_at > ?");
        $check->execute([$visitorKey, $pageUrl, time() - 600]);
        if ($existing = $check->fetch()) {
            echo json_encode(['id' => $existing['id']]);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO visitor_logs (visitor_key, ref_code, page_url, page_title, enter_time, is_video, video_id, ip, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
        $stmt->execute([$visitorKey, $ref, $pageUrl, $pageTitle, $enterTime, $isVideo, $videoId, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        $id = $pdo->lastInsertId();
        echo json_encode(['id' => $id]);
        break;

    case 'leave':
        $id = intval($_POST['id'] ?? 0);
        $leaveTime = intval($_POST['leave_time'] ?? 0);
        $duration = intval($_POST['duration'] ?? 0);
        $videoWatched = intval($_POST['video_watched'] ?? 0);
        $data = ['leave_time' => $leaveTime, 'duration' => $duration];
        if ($videoWatched > 0) {
            $data['video_watched'] = $videoWatched;
        }
        updateLog($pdo, $id, $data);
        echo 'ok';
        break;

    case 'update_video':
        $id = intval($_POST['id'] ?? 0);
        $videoWatched = intval($_POST['video_watched'] ?? 0);
        updateLog($pdo, $id, ['video_watched' => $videoWatched]);
        echo 'ok';
        break;
}