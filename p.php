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

$slogan = $link['slogan'] ?? '';
$image_url = $link['image_url'] ?? '';
$promoter_code = '';
$promoter = $pdo->query("SELECT code FROM promoters WHERE id = " . intval($link['promoter_id']))->fetch();
if ($promoter) $promoter_code = $promoter['code'];

// 目标链接，带上推广码和广告语（如果有）
$ref_url = "https://www.av8x.vip/?ref=" . $promoter_code;
if ($slogan) {
    $ref_url .= '&slogan=' . urlencode($slogan);
}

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

// 无内容时直接跳转
header("Location: $ref_url");
exit;