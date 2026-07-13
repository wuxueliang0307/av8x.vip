<?php
$page_title = '二维码推广';

// ========== 1. 先加载配置和鉴权（获取 $pdo 和 $promoter） ==========
require_once __DIR__ . '/config.php';
$promoter = promoterAuth();  // 获取当前推广员信息（逻辑中需要使用）

$slogan = '';
$shortUrl = '';
$error = '';
$edit_id = intval($_GET['edit'] ?? 0);
$posterUrl = '';  // 新增海报URL

// ========== 生成唯一短码（3-6位，数字+英文字母） ==========
function generateShortCode($pdo) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $maxAttempts = 50;
    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $length = rand(3, 6);
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        $stmt = $pdo->prepare("SELECT id FROM promo_links WHERE short_code = ?");
        $stmt->execute([$code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }
    return substr(md5(uniqid(mt_rand(), true)), 0, 6);
}

// ========== 生成海报 ==========
function generatePoster($bgPath, $shortUrl, $slogan, $short_code) {
    // 创建目录
    $posterDir = __DIR__ . '/../uploads/posters/';
    if (!is_dir($posterDir)) mkdir($posterDir, 0755, true);
    $posterFile = $posterDir . 'poster_' . $short_code . '.jpg';
    $posterUrl = '/uploads/posters/poster_' . $short_code . '.jpg';

    // 如果已存在则直接返回
    if (file_exists($posterFile)) return $posterUrl;

    // 1. 获取背景图片（素材图或默认背景）
    if (!empty($bgPath) && file_exists(__DIR__ . '/../' . ltrim($bgPath, '/'))) {
        $bg = imagecreatefromstring(file_get_contents(__DIR__ . '/../' . ltrim($bgPath, '/')));
    } else {
        // 默认背景（纯色渐变）
        $bg = imagecreatetruecolor(750, 1334);
        $color1 = imagecolorallocate($bg, 30, 30, 50);
        $color2 = imagecolorallocate($bg, 20, 20, 40);
        imagefill($bg, 0, 0, $color1);
        for ($i = 0; $i < 1334; $i++) {
            $ratio = $i / 1334;
            $r = 30 + (20 - 30) * $ratio;
            $g = 30 + (20 - 30) * $ratio;
            $b = 50 + (40 - 50) * $ratio;
            $color = imagecolorallocate($bg, $r, $g, $b);
            imageline($bg, 0, $i, 750, $i, $color);
        }
    }

    $bgW = imagesx($bg);
    $bgH = imagesy($bg);

    // 2. 生成二维码（使用外部API）
    $qrCodeData = urlencode($shortUrl);
    $qrApi = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data={$qrCodeData}";
    $qrImg = @imagecreatefromstring(file_get_contents($qrApi));
    if (!$qrImg) {
        $qrImg = imagecreatetruecolor(300, 300);
        $white = imagecolorallocate($qrImg, 255, 255, 255);
        $black = imagecolorallocate($qrImg, 0, 0, 0);
        imagefill($qrImg, 0, 0, $white);
        imagestring($qrImg, 5, 50, 140, 'QR Code', $black);
    }

    $qrW = 200;
    $qrH = 200;
    $qrResized = imagecreatetruecolor($qrW, $qrH);
    imagecopyresampled($qrResized, $qrImg, 0, 0, 0, 0, $qrW, $qrH, imagesx($qrImg), imagesy($qrImg));

    // 3. 合成二维码到右下角
    $dstX = $bgW - $qrW - 40;
    $dstY = $bgH - $qrH - 40;
    imagecopy($bg, $qrResized, $dstX, $dstY, 0, 0, $qrW, $qrH);

    // 4. 添加文案
    $fontSize = 28;
    $fontColor = imagecolorallocate($bg, 255, 255, 255);
    $text = mb_substr($slogan, 0, 30);
    $fontPath = __DIR__ . '/../assets/fonts/arial.ttf';
    if (!file_exists($fontPath)) {
        imagestring($bg, 5, 50, 80, $text, $fontColor);
    } else {
        imagettftext($bg, $fontSize, 0, 30, 120, $fontColor, $fontPath, $text);
    }

    // 5. 添加水印
    $watermarkColor = imagecolorallocate($bg, 200, 200, 200);
    imagestring($bg, 3, 30, $bgH - 80, 'AV8X 推广', $watermarkColor);

    // 6. 保存
    imagejpeg($bg, $posterFile, 90);
    imagedestroy($bg);
    imagedestroy($qrImg);
    imagedestroy($qrResized);

    return $posterUrl;
}

// ========== 从数据库读取各平台推广文案 ==========
$platformSlogans = [];
$dbSlogans = $pdo->query("SELECT platform, slogan FROM promotion_slogans WHERE status = 1 ORDER BY sort ASC, id ASC")->fetchAll();
if (!empty($dbSlogans)) {
    foreach ($dbSlogans as $row) {
        $platformSlogans[$row['platform']][] = $row['slogan'];
    }
} else {
    $platformSlogans = [
        '抖音' => ['🎬 每天更新热门短视频，娱乐休闲好去处！ #精彩推荐 #每日更新', '🔥 发现一个宝藏内容站，视频、图集、小说全都有！ #好物分享'],
        '快手' => ['老铁们，发现一个看视频、图集、小说都方便的地方，每天更新，分享给大伙儿！', '日常休闲好去处，视频、图集、小说一站式！'],
        '微信' => ['分享一个内容挺丰富的娱乐站，视频、图集、小说都有，每天更新，闲暇时看看挺不错的。', '推荐一个日常休闲好去处，视频、图集、小说一站式，内容每天更新。'],
    ];
}

// 预设快速文案
$presetSlogans = [
    'av8x - 精彩内容分享 2026最新AV视频每日更新·高清图集·热门成人小说·全网资源一站看个够',
    '🔥 海量高清视频，每日更新，点击观看',
    '🎬 最新影视资源，免注册在线看',
];

// ========== 删除短链接 ==========
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM promo_links WHERE id = ? AND promoter_id = ?");
    $stmt->execute([$del_id, $promoter['id']]);
    header('Location: qrcode.php');
    exit;
}

// ========== 处理表单（新增或编辑） ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $slogan = trim($_POST['slogan'] ?? '');
    $promoter_id = $promoter['id'];
    $edit_id = intval($_POST['edit_id'] ?? 0);

    $image_url = '';
    if (!empty($_FILES['image_file']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $error = '图片格式不支持';
        } elseif ($_FILES['image_file']['size'] > 5 * 1024 * 1024) {
            $error = '图片不能超过5MB';
        } else {
            $dir = dirname(__DIR__) . '/uploads/promo';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $fname = uniqid('promo_') . '.' . $ext;
            move_uploaded_file($_FILES['image_file']['tmp_name'], $dir . '/' . $fname);
            $image_url = '/uploads/promo/' . $fname;
        }
    }

    if (empty($image_url) && !empty($_POST['material_url'])) {
        $image_url = trim($_POST['material_url']);
    }

    if (!$error) {
        if ($edit_id > 0) {
            if ($image_url) {
                $stmt = $pdo->prepare("UPDATE promo_links SET slogan = ?, image_url = ? WHERE id = ? AND promoter_id = ?");
                $stmt->execute([$slogan, $image_url, $edit_id, $promoter_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE promo_links SET slogan = ? WHERE id = ? AND promoter_id = ?");
                $stmt->execute([$slogan, $edit_id, $promoter_id]);
            }
            $stmt = $pdo->prepare("SELECT short_code FROM promo_links WHERE id = ?");
            $stmt->execute([$edit_id]);
            $short_code = $stmt->fetchColumn();
            $shortUrl = getPromoUrl($short_code);
        } else {
            $short_code = generateShortCode($pdo);
            $stmt = $pdo->prepare("INSERT INTO promo_links (promoter_id, slogan, image_url, short_code, addtime) VALUES (?,?,?,?,UNIX_TIMESTAMP())");
            $stmt->execute([$promoter_id, $slogan, $image_url, $short_code]);
            $shortUrl = getPromoUrl($short_code);
        }

        // ===== 生成海报 =====
        if ($image_url && $shortUrl) {
            $posterUrl = generatePoster($image_url, $shortUrl, $slogan, $short_code);
        }

        if ($edit_id) {
            header('Location: qrcode.php');
            exit;
        }
    }
}

// ========== 编辑时加载数据 ==========
if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM promo_links WHERE id = ? AND promoter_id = ?");
    $stmt->execute([$edit_id, $promoter['id']]);
    $editData = $stmt->fetch();
    if ($editData) {
        $slogan = $editData['slogan'];
    } else {
        $edit_id = 0;
    }
}

// ========== 获取素材列表（私有+公共） ==========
$private_materials = $pdo->prepare("SELECT id, file_path, description, 'private' as source, 'image' as file_type FROM promoter_materials WHERE promoter_id = ? ORDER BY upload_time DESC");
$private_materials->execute([$promoter['id']]);
$private_materials = $private_materials->fetchAll();

$public_materials = $pdo->query("SELECT id, file_path, title as description, 'public' as source, file_type FROM public_materials WHERE status = 1 ORDER BY addtime DESC")->fetchAll();
$materials = array_merge($public_materials, $private_materials);

// ========== 获取历史记录 ==========
$links = $pdo->prepare("SELECT * FROM promo_links WHERE promoter_id = ? ORDER BY id DESC LIMIT 20");
$links->execute([$promoter['id']]);
$links = $links->fetchAll();

if ($slogan === '') {
    $slogan = $presetSlogans[0];
}

// ====== 新增：获取 AI 生成的故事文案（如果表存在） ======
$aiArticles = [];
$tableCheck = $pdo->query("SHOW TABLES LIKE 'platform_articles'");
if ($tableCheck->rowCount() > 0) {
    // 获取最新的 6 条，按时间倒序
    $stmt = $pdo->query("SELECT id, platform, title, content, link FROM platform_articles ORDER BY id DESC LIMIT 6");
    $aiArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================================
// ========== 所有 PHP 逻辑处理完毕，加载 HTML 头部 ==========
// ============================================================
require __DIR__ . '/header.php';
?>

<style>
    /* ===== 全局间距优化 ===== */
    .section-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 24px 20px;
        margin-bottom: 20px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
    }
    .section-card h3 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 16px;
        color: #1e293b;
    }
    .form-control {
        width: 100%;
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 0.9rem;
        margin-bottom: 8px;
    }
    .form-control:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59,130,246,0.1);
    }
    .btn-primary {
        background: #2563eb;
        color: #fff;
        border: none;
        padding: 8px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        margin: 4px 0;
    }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-danger {
        background: #dc2626;
        color: #fff;
        border: none;
        padding: 4px 10px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.8rem;
    }
    .btn-danger:hover { background: #b91c1c; }
    .btn-edit {
        background: #eab308;
        color: #000;
        border: none;
        padding: 4px 10px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.8rem;
    }
    .btn-edit:hover { background: #ca8a04; }
    .btn-share {
        background: #16a34a;
        color: #fff;
        border: none;
        padding: 8px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        margin: 4px 0;
    }
    .btn-share:hover { background: #15803d; }
    .btn-sm {
        padding: 4px 12px;
        border-radius: 20px;
        border: 1px solid #d1d5db;
        background: #fff;
        color: #374151;
        font-size: 0.75rem;
        cursor: pointer;
        margin: 4px 4px 4px 0;
    }
    .btn-sm:hover {
        background: #f1f5f9;
        border-color: #3b82f6;
        color: #2563eb;
    }
    .alert {
        padding: 8px 12px;
        border-radius: 6px;
        margin-bottom: 12px;
    }
    .alert-error {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }
    .qr-box {
        background: #f9fafb;
        border-radius: 10px;
        padding: 20px;
        text-align: center;
        margin-top: 16px;
    }
    .short-link {
        font-family: monospace;
        background: #f1f5f9;
        padding: 6px 12px;
        border-radius: 6px;
        word-break: break-all;
        margin: 8px 0;
        font-size: 0.85rem;
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
    }
    .data-table th,
    .data-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #f1f5f9;
        text-align: left;
    }
    .data-table th {
        background: #f8fafc;
        color: #64748b;
        font-weight: 600;
    }
    .share-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.3);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }
    .share-overlay.show { display: flex; }
    .share-panel {
        background: #fff;
        border-radius: 16px;
        padding: 24px 20px;
        width: 360px;
        max-width: 90%;
        text-align: center;
        max-height: 90vh;
        overflow-y: auto;
    }
    .share-panel h4 { margin-bottom: 16px; }
    .share-icons {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        justify-content: center;
        margin: 12px 0;
    }
    .share-icon {
        width: 64px;
        height: 80px;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        font-size: 0.7rem;
        color: #fff;
        cursor: pointer;
        text-decoration: none;
    }
    .share-icon span:first-child { font-size: 28px; }
    .share-wechat { background: #07c160; }
    .share-qq { background: #12b7f5; }
    .share-weibo { background: #e6162d; }
    .share-xiaohongshu { background: #fe2c55; }
    .share-douyin { background: #000; }
    .share-kuaishou { background: #ff4906; }
    .share-momo { background: #ff3b30; }
    .share-copy { background: #6b7280; }
    .preview-img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        margin-top: 6px;
    }
    #sloganQuickButtons {
        margin: 8px 0 12px 0;
    }
    .grid {
        gap: 16px;
    }
    .mt-3 { margin-top: 12px; }
    .mt-2 { margin-top: 8px; }
    .mt-4 { margin-top: 16px; }
    .mb-1 { margin-bottom: 4px; }
    .mb-4 { margin-bottom: 16px; }
    .block { display: block; }
    .text-sm { font-size: 0.9rem; }
    .font-medium { font-weight: 500; }
    .text-gray-500 { color: #64748b; }
    .text-xs { font-size: 0.8rem; }
    .text-center { text-align: center; }
    .py-4 { padding: 16px 0; }
    .px-4 { padding: 0 16px; }
    .flex { display: flex; }
    .flex-wrap { flex-wrap: wrap; }
    .gap-1 { gap: 4px; }
    .gap-2 { gap: 8px; }
    .gap-4 { gap: 16px; }
    .justify-center { justify-content: center; }
    .grid-cols-1 { grid-template-columns: 1fr; }
    .md\:grid-cols-2 { grid-template-columns: 1fr 1fr; }
    .preview-container {
        margin-top: 8px;
        display: none;
        position: relative;
    }
    .preview-container img,
    .preview-container video {
        max-width: 150px;
        max-height: 120px;
        border-radius: 6px;
        background: #000;
    }
    .preview-container .type-label {
        font-size: 0.7rem;
        color: #94a3b8;
        margin-top: 4px;
    }

    /* 海报预览 */
    .poster-preview {
        margin-top: 16px;
        text-align: center;
    }
    .poster-preview img {
        max-width: 100%;
        max-height: 400px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .poster-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: center;
        margin-top: 12px;
    }

    /* 新增：故事卡片样式 */
    .ai-article-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px;
        margin-bottom: 10px;
    }
    .ai-article-card .platform-badge {
        display: inline-block;
        background: #dbeafe;
        color: #1e40af;
        padding: 2px 8px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        margin-bottom: 6px;
    }
    .ai-article-card .title {
        font-weight: 600;
        margin-bottom: 4px;
    }
    .ai-article-card .excerpt {
        font-size: 0.8rem;
        color: #4b5563;
        line-height: 1.4;
        margin-bottom: 8px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .ai-article-card .btn-use {
        background: #2563eb;
        color: #fff;
        border: none;
        padding: 4px 14px;
        border-radius: 6px;
        font-size: 0.75rem;
        cursor: pointer;
    }
    .ai-article-card .btn-use:hover { background: #1d4ed8; }

    /* 手机适配 */
    @media (max-width: 768px) {
        .md\:grid-cols-2 { grid-template-columns: 1fr; }
        .section-card { padding: 16px 12px; }
        .qr-box { padding: 14px 12px; }
        .data-table th,
        .data-table td {
            padding: 6px 8px;
            font-size: 0.75rem;
            white-space: nowrap;
        }
        .data-table td:nth-child(2) {
            white-space: normal;
            max-width: 120px;
            word-break: break-word;
        }
        .data-table td:nth-child(4) {
            font-size: 0.7rem;
            max-width: 100px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .share-panel {
            padding: 16px 12px;
            width: 95%;
        }
        .share-icon {
            width: 50px;
            height: 66px;
            font-size: 0.6rem;
        }
        .share-icon span:first-child { font-size: 22px; }
        .poster-preview img {
            max-height: 300px;
        }
        .btn {
            font-size: 0.8rem;
            padding: 6px 14px;
        }
    }
</style>

<!-- ====== AI 故事文案区 ====== -->
<?php if (!empty($aiArticles)): ?>
<div class="section-card">
    <h3>🔥 最新推广文案（AI生成）</h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px;">
        <?php foreach ($aiArticles as $article): 
            $platform = htmlspecialchars($article['platform']);
            $title = htmlspecialchars($article['title']);
            $content = htmlspecialchars($article['content']);
            $shortText = mb_substr(strip_tags($content), 0, 100) . '…';
        ?>
        <div class="ai-article-card"
             data-title="<?= htmlspecialchars(json_encode($title), ENT_QUOTES, 'UTF-8') ?>"
             data-content="<?= htmlspecialchars(json_encode($content), ENT_QUOTES, 'UTF-8') ?>"
             data-id="<?= $article['id'] ?>">
            <span class="platform-badge"><?= $platform ?></span>
            <div class="title"><?= $title ?></div>
            <div class="excerpt"><?= $shortText ?></div>
            <button class="btn-share share-article-btn" style="width:100%; margin-top:6px;">
                📤 一键分享
            </button>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="section-card">
    <h3><?= $edit_id ? '✏️ 编辑推广链接' : '🎯 生成推广短链接和二维码' ?></h3>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium mb-1">推广广告语</label>
                <input type="text" name="slogan" id="sloganInput" class="form-control" value="<?= htmlspecialchars($slogan) ?>" placeholder="输入或点击下方文案">

                <div class="mt-2">
                    <label class="block text-xs text-gray-500 mb-1">快速选择平台文案：</label>
                    <select id="platformSelect" class="form-control" onchange="fillSlogan()">
                        <option value="">-- 选择平台 --</option>
                        <?php foreach ($platformSlogans as $platform => $slogans): ?>
                            <option value="<?= htmlspecialchars($platform) ?>"><?= htmlspecialchars($platform) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="sloganQuickButtons" class="mt-2 flex flex-wrap gap-1"></div>

                <div class="mt-2 flex flex-wrap">
                    <span class="text-xs text-gray-500 mr-2">📝 快速填写：</span>
                    <?php foreach ($presetSlogans as $idx => $ps): ?>
                        <button type="button" class="btn-sm" onclick="document.getElementById('sloganInput').value=<?= json_encode($ps) ?>"><?= mb_substr($ps, 0, 18) ?>…</button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">上传图片（可选，≤5MB）</label>
                <input type="file" name="image_file" accept="image/*" class="form-control">

                <?php if (!empty($materials)): ?>
                <div class="mt-3">
                    <label class="block text-xs text-gray-500 mb-1">或从素材库选择：</label>
                    <select id="materialSelect" class="form-control">
                        <option value="">-- 不使用素材 --</option>
                        <?php foreach ($materials as $mat): ?>
                            <option value="<?= htmlspecialchars($mat['file_path']) ?>"
                                    data-type="<?= htmlspecialchars($mat['file_type'] ?? 'image') ?>"
                                    data-platform="<?= htmlspecialchars($mat['platform'] ?? '') ?>">
                                <?php if ($mat['source'] == 'public'): ?>🌟 公共 - <?php else: ?>🔒 私有 - <?php endif; ?>
                                <?= htmlspecialchars($mat['description'] ?: $mat['file_path']) ?>
                                <?php if (!empty($mat['platform'])): ?> (<?= htmlspecialchars($mat['platform']) ?>)<?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="material_url" id="materialUrlInput" value="">

                    <div id="previewContainer" class="preview-container">
                        <img id="previewImg" src="" style="display:none; max-width:150px; max-height:120px; border-radius:6px;" />
                        <video id="previewVideo" src="" controls style="display:none; max-width:150px; max-height:120px; border-radius:6px; background:#000;" muted></video>
                        <div id="previewTypeLabel" class="type-label"></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <button type="submit" name="generate" value="1" class="btn-primary">
            <?= $edit_id ? '保存修改' : '生成短链接' ?>
        </button>
        <?php if ($edit_id): ?>
            <a href="qrcode.php" class="btn-sm" style="margin-left:10px;">取消编辑</a>
        <?php endif; ?>
    </form>

    <?php if ($shortUrl): ?>
    <div class="qr-box">
        <p class="text-sm mb-2">✅ 短链接已生成</p>
        <div class="short-link"><?= htmlspecialchars($shortUrl) ?></div>
        <div class="flex justify-center gap-2 mt-3">
            <button class="btn-share" onclick="shareWithPoster('<?= htmlspecialchars($shortUrl) ?>', '<?= htmlspecialchars($slogan) ?>', '<?= htmlspecialchars($posterUrl) ?>')">📤 一键分享（含海报）</button>
            <button class="btn-primary" onclick="copyToClipboard('<?= htmlspecialchars($shortUrl) ?>')">📋 复制链接</button>
        </div>
        <div id="qrcode" style="width:200px;height:200px;margin:16px auto 0;"></div>

        <!-- 海报显示 -->
        <?php if ($posterUrl): ?>
        <div class="poster-preview">
            <h4 style="margin:16px 0 8px;color:#1e293b;">📸 推广海报</h4>
            <img src="<?= htmlspecialchars($posterUrl) ?>" alt="推广海报" />
            <div class="poster-actions">
                <a href="<?= htmlspecialchars($posterUrl) ?>" download="海报_<?= $short_code ?>.jpg" class="btn btn-primary">📥 下载海报</a>
                <button class="btn btn-share" onclick="sharePosterDirect('<?= htmlspecialchars($posterUrl) ?>', '<?= htmlspecialchars($slogan) ?>', '<?= htmlspecialchars($shortUrl) ?>')">📤 分享海报</button>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- 历史记录 -->
<div class="section-card">
    <h3>📋 我的推广短链接</h3>
    <?php if (empty($links)): ?>
        <div class="text-gray-500 text-center py-4">暂无数据</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>广告语</th>
                    <th>图片</th>
                    <th>短链接</th>
                    <th>分享</th>
                    <th>创建时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($links as $l):
                    $short = getPromoUrl($l['short_code']);
                    $posterFile = __DIR__ . '/../uploads/posters/poster_' . $l['short_code'] . '.jpg';
                    $hasPoster = file_exists($posterFile);
                ?>
                <tr>
                    <td><?= $l['id'] ?></td>
                    <td><?= htmlspecialchars(mb_substr($l['slogan'] ?: '-', 0, 20)) ?>…</td>
                    <td>
                        <?= $l['image_url'] 
                            ? '<img src="'.htmlspecialchars($l['image_url']).'" style="width:40px;height:40px;object-fit:cover;border-radius:4px;">' 
                            : '-' ?>
                    </td>
                    <td><a href="<?= $short ?>" target="_blank" class="text-blue-600" style="word-break:break-all;"><?= $short ?></a></td>
                    <td>
                        <button class="btn-sm" onclick="shareUrl('<?= htmlspecialchars($short) ?>', '<?= htmlspecialchars($l['slogan'] ?? '') ?>')">📤</button>
                        <?php if ($hasPoster): ?>
                        <button class="btn-sm" onclick="shareWithPoster('<?= htmlspecialchars($short) ?>', '<?= htmlspecialchars($l['slogan'] ?? '') ?>', '/uploads/posters/poster_<?= $l['short_code'] ?>.jpg')" title="分享海报">🖼️</button>
                        <?php endif; ?>
                    </td>
                    <td><?= date('Y-m-d H:i', $l['addtime']) ?></td>
                    <td style="white-space:nowrap;">
                        <a href="qrcode.php?edit=<?= $l['id'] ?>" class="btn-edit">✏️</a>
                        <a href="qrcode.php?delete=<?= $l['id'] ?>" class="btn-danger" onclick="return confirm('确定要删除该推广链接吗？')">🗑️</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- 分享弹窗 -->
<div class="share-overlay" id="shareOverlay" onclick="closeShare()">
    <div class="share-panel" onclick="event.stopPropagation()">
        <h4>📤 分享推广</h4>
        <div id="shareContent">
            <div id="sharePosterPreview" style="margin-bottom:12px;display:none;">
                <img id="sharePosterImg" src="" style="max-width:100%;max-height:300px;border-radius:8px;border:1px solid #e2e8f0;" />
            </div>
            <div id="shareTextPreview" style="background:#f8fafc;padding:8px;border-radius:6px;margin-bottom:12px;text-align:left;word-break:break-word;font-size:0.85rem;color:#334155;">
                <span id="shareSloganDisplay"></span>
                <br>
                <span id="shareLinkDisplay" style="color:#2563eb;word-break:break-all;"></span>
            </div>
            <div class="share-icons">
                <div class="share-icon share-wechat" onclick="shareTo('wechat')"><span>💬</span><span>微信</span></div>
                <div class="share-icon share-qq" onclick="shareTo('qq')"><span>🐧</span><span>QQ</span></div>
                <div class="share-icon share-weibo" onclick="shareTo('weibo')"><span>📢</span><span>微博</span></div>
                <div class="share-icon share-xiaohongshu" onclick="shareTo('xiaohongshu')"><span>📕</span><span>小红书</span></div>
                <div class="share-icon share-douyin" onclick="shareTo('douyin')"><span>🎵</span><span>抖音</span></div>
                <div class="share-icon share-kuaishou" onclick="shareTo('kuaishou')"><span>⚡</span><span>快手</span></div>
                <div class="share-icon share-momo" onclick="shareTo('momo')"><span>👻</span><span>陌陌</span></div>
                <div class="share-icon share-copy" onclick="shareTo('copy')"><span>📋</span><span>复制</span></div>
            </div>
            <?php if (!empty($posterUrl)): ?>
            <div style="margin-top:12px;">
                <a href="<?= htmlspecialchars($posterUrl) ?>" download="海报.jpg" class="btn btn-primary" style="width:100%;">📥 下载海报图片</a>
            </div>
            <?php endif; ?>
        </div>
        <button class="btn btn-sm" onclick="closeShare()" style="margin-top:12px;">关闭</button>
    </div>
</div>

<script src="/assets/js/qrcode.min.js"></script>
<script>
var currentShareUrl = '';
var currentShareTitle = '';
var currentSharePoster = '';
var platformSlogans = <?= json_encode($platformSlogans) ?>;

function fillSlogan() {
    var select = document.getElementById('platformSelect');
    var platform = select.value;
    var btnContainer = document.getElementById('sloganQuickButtons');
    btnContainer.innerHTML = '';
    if (platform && platformSlogans[platform]) {
        var slogans = platformSlogans[platform];
        slogans.forEach(function(slogan, index) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn-sm';
            btn.textContent = '#' + (index + 1);
            btn.title = slogan;
            btn.onclick = function() {
                document.getElementById('sloganInput').value = slogan;
            };
            btnContainer.appendChild(btn);
        });
    }
}

// ===== 素材选择 =====
document.getElementById('materialSelect')?.addEventListener('change', function() {
    var select = this;
    var selectedOption = select.options[select.selectedIndex];
    var filePath = select.value;
    var fileType = selectedOption.getAttribute('data-type') || 'image';
    var platform = selectedOption.getAttribute('data-platform') || '';

    var container = document.getElementById('previewContainer');
    var imgPreview = document.getElementById('previewImg');
    var videoPreview = document.getElementById('previewVideo');
    var typeLabel = document.getElementById('previewTypeLabel');
    var urlInput = document.getElementById('materialUrlInput');

    container.style.display = 'none';
    imgPreview.style.display = 'none';
    videoPreview.style.display = 'none';
    videoPreview.pause();

    if (!filePath) {
        urlInput.value = '';
        return;
    }

    container.style.display = 'block';
    urlInput.value = filePath;

    if (fileType === 'video') {
        imgPreview.style.display = 'none';
        videoPreview.style.display = 'block';
        videoPreview.src = filePath;
        videoPreview.load();
        typeLabel.textContent = '🎬 短视频素材';
    } else {
        videoPreview.style.display = 'none';
        imgPreview.style.display = 'block';
        imgPreview.src = filePath;
        typeLabel.textContent = '🖼️ 图片素材';
    }

    // 自动匹配平台
    if (platform) {
        var platformSelect = document.getElementById('platformSelect');
        for (var i = 0; i < platformSelect.options.length; i++) {
            if (platformSelect.options[i].value === platform) {
                platformSelect.selectedIndex = i;
                fillSlogan();
                break;
            }
        }
    }
});

// ===== 使用此文（保留原有功能，可选） =====
function useAiArticle(title, content) {
    var fullText = title + '\n' + content;
    document.getElementById('sloganInput').value = fullText;
    copyToClipboard(fullText);
    document.getElementById('sloganInput').scrollIntoView({ behavior: 'smooth' });
    alert('已填入推广语并复制全文，可直接粘贴到其他平台！');
}

// ===== 一键分享 AI 故事 =====
function shareAiArticle(title, content, articleId) {
    fetch('ajax_generate_article_shortlink.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'article_id=' + articleId
    })
    .then(res => res.json())
    .then(data => {
        if (data.success && data.short_url) {
            var shortLink = data.short_url;
            var fullText = title + '\n' + content + '\n\n👉 更多故事：' + shortLink;
            shareUrl(shortLink, fullText);
        } else {
            alert('生成分享链接失败，请稍后重试');
        }
    })
    .catch(err => {
        alert('网络错误，请稍后重试');
    });
}

// ===== 分享功能 =====
function shareWithPoster(url, title, poster) {
    currentShareUrl = url;
    currentShareTitle = title;
    currentSharePoster = poster;
    document.getElementById('shareSloganDisplay').innerText = title || '精彩推荐';
    document.getElementById('shareLinkDisplay').innerText = url;
    var posterPreview = document.getElementById('sharePosterPreview');
    var posterImg = document.getElementById('sharePosterImg');
    if (poster) {
        posterImg.src = poster;
        posterPreview.style.display = 'block';
    } else {
        posterPreview.style.display = 'none';
    }
    document.getElementById('shareOverlay').classList.add('show');
}

function shareUrl(url, title) {
    currentShareUrl = url;
    currentShareTitle = title;
    currentSharePoster = '';
    document.getElementById('shareSloganDisplay').innerText = title || '精彩推荐';
    document.getElementById('shareLinkDisplay').innerText = url;
    document.getElementById('sharePosterPreview').style.display = 'none';
    document.getElementById('shareOverlay').classList.add('show');
}

function closeShare() {
    document.getElementById('shareOverlay').classList.remove('show');
}

function shareTo(platform) {
    if (!currentShareUrl) return;
    var text = currentShareTitle || '精彩推荐';
    var url = currentShareUrl;
    var encodedUrl = encodeURIComponent(url);
    var encodedText = encodeURIComponent(text);

    // 原生分享
    if (navigator.share && platform === 'native') {
        navigator.share({
            title: text,
            text: text + '\n' + url,
            url: url
        }).catch(() => {});
        return;
    }

    switch(platform) {
        case 'wechat':
            copyToClipboard(url + '\n' + text);
            alert('链接已复制，请打开微信粘贴发送给好友或朋友圈');
            break;
        case 'qq':
            window.open('https://connect.qq.com/widget/shareqq/index.html?url=' + encodedUrl + '&title=' + encodedText);
            break;
        case 'weibo':
            window.open('https://service.weibo.com/share/share.php?url=' + encodedUrl + '&title=' + encodedText);
            break;
        case 'xiaohongshu':
            copyToClipboard(url + '\n' + text);
            alert('链接已复制，请打开小红书APP粘贴到笔记或私信');
            break;
        case 'douyin':
            copyToClipboard(url + '\n' + text);
            alert('链接已复制，请打开抖音APP粘贴到视频描述或私信');
            break;
        case 'kuaishou':
            copyToClipboard(url + '\n' + text);
            alert('链接已复制，请打开快手APP粘贴到作品描述或私信');
            break;
        case 'momo':
            copyToClipboard(url + '\n' + text);
            alert('链接已复制，请打开陌陌APP粘贴到动态或聊天');
            break;
        case 'copy':
        default:
            copyToClipboard(url + '\n' + text);
            break;
    }
    closeShare();
}

function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            alert('已复制到剪贴板');
        }).catch(() => fallbackCopy(text));
    } else {
        fallbackCopy(text);
    }
}

function fallbackCopy(text) {
    var textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = 0;
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
    alert('已复制到剪贴板');
}

function sharePosterDirect(posterUrl, title, link) {
    if (navigator.share) {
        fetch(posterUrl)
            .then(res => res.blob())
            .then(blob => {
                const file = new File([blob], '海报.jpg', { type: 'image/jpeg' });
                navigator.share({
                    title: title || '推广海报',
                    text: title + '\n' + link,
                    files: [file]
                }).catch(() => {});
            })
            .catch(() => {
                copyToClipboard(title + '\n' + link);
            });
    } else {
        copyToClipboard(title + '\n' + link);
        alert('海报已保存，请手动下载或截图分享');
    }
}

// ===== QRCode 生成 =====
<?php if ($shortUrl): ?>
new QRCode(document.getElementById("qrcode"), {
    text: <?= json_encode($shortUrl) ?>,
    width: 200,
    height: 200,
    correctLevel: QRCode.CorrectLevel.M
});
<?php endif; ?>

// ===== 监听所有“一键分享”按钮 =====
document.querySelectorAll('.share-article-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const card = this.closest('.ai-article-card');
        if (!card) return;
        const title = JSON.parse(card.dataset.title);
        const content = JSON.parse(card.dataset.content);
        const articleId = card.dataset.id;
        shareAiArticle(title, content, articleId);
    });
});
</script>

<?php require __DIR__ . '/footer.php'; ?>