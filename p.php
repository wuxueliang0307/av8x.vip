<?php
require __DIR__ . '/config.php';

$code = trim($_GET['c'] ?? '');
if (!$code) { header('Location: /'); exit; }

$stmt = $pdo->prepare("SELECT * FROM promo_links WHERE short_code = ?");
$stmt->execute([$code]);
$link = $stmt->fetch();

if (!$link) { header('Location: /'); exit; }

// 增加点击计数
$pdo->prepare("UPDATE promo_links SET clicks = clicks + 1 WHERE id = ?")->execute([$link['id']]);

$promoter_code = '';
$promoter = $pdo->query("SELECT code FROM promoters WHERE id = " . intval($link['promoter_id']))->fetch();
if ($promoter) $promoter_code = $promoter['code'];

// ========== 即时记录推广访问 ==========
$ref = $promoter_code;
$visitorKey = md5($_SERVER['REMOTE_ADDR'] . ($_SERVER['HTTP_USER_AGENT'] ?? '') . $ref . date('Y-m-d'));
try {
    $stmt = $pdo->prepare("SELECT id FROM promoter_visits WHERE visitor_key = ?");
    $stmt->execute([$visitorKey]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("SELECT id, commission FROM promoters WHERE code = ? AND status = 1");
        $stmt->execute([$ref]);
        $p = $stmt->fetch();
        if ($p) {
            $commission = 0.10;
            $pdo->prepare("INSERT INTO promoter_visits (promoter_id, ref_code, visitor_key, ip, user_agent, page, created_at) VALUES (?, ?, ?, ?, ?, 'home', UNIX_TIMESTAMP())")->execute([$p['id'], $ref, $visitorKey, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
            $pdo->prepare("UPDATE promoters SET total_commission = total_commission + ? WHERE id = ?")->execute([$commission, $p['id']]);
        }
    }
} catch (Exception $e) {}

// 设置推广码 Cookie（跨域到 .av8x.vip 和 .8x8x.baby）
setcookie('promoter_code', $ref, time() + 86400 * 30, '/', '.av8x.vip');
setcookie('promoter_code', $ref, time() + 86400 * 30, '/', '.8x8x.baby');

$slogan = $link['slogan'] ?? '';
$image_url = $link['image_url'] ?? '';

// 目标链接
$ref_url = "https://www.av8x.vip/?ref=" . $ref;
if ($slogan) $ref_url .= '&slogan=' . urlencode($slogan);

if ($slogan || $image_url) {
    ?>
    <!DOCTYPE html>
    <html lang="zh-CN">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
        <title>精彩推荐</title>
        <style>
            *{margin:0;padding:0;box-sizing:border-box}
            body{background:#0f172a;color:#e5e7eb;font-family:Arial,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:16px}
            .card{max-width:400px;width:100%;background:#1e293b;border-radius:16px;padding:24px;text-align:center;border:1px solid #334155}
            .card img{max-width:100%;border-radius:12px;margin-bottom:16px}
            .card h2{font-size:1.2rem;margin-bottom:16px;color:#f59e0b}
            .card p{font-size:0.9rem;color:#94a3b8;margin-bottom:20px}
            .btn{display:inline-block;padding:12px 32px;background:#f59e0b;color:#000;font-weight:700;border-radius:24px;text-decoration:none;font-size:1rem}
            .btn:hover{background:#d97706}
        </style>
    </head>
    <body>
        <div class="card">
            <?php if($image_url): ?><img src="<?=htmlspecialchars($image_url)?>" alt=""><?php endif; ?>
            <?php if($slogan): ?><h2><?=htmlspecialchars($slogan)?></h2><?php endif; ?>
            <p>🔥 海量视频，每日更新</p>
            <a href="<?=$ref_url?>" class="btn">立即观看</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

header("Location: $ref_url");
exit;
