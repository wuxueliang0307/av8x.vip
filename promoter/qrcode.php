<?php
$page_title = '二维码推广';
require __DIR__ . '/header.php';

$slogan = '';
$shortUrl = '';
$error = '';
$edit_id = intval($_GET['edit'] ?? 0);

// 预设文案库
$presetSlogans = [
    'AVSVA - 精彩内容分享 2026最新AV视频每日更新·高清图集·热门成人小说·全网资源一站看个够',
    '🔥 海量高清视频，每日更新，点击观看',
    '🎬 最新影视资源，免注册在线看',
    '📸 独家图集，美女写真每日更新',
    '📖 热门小说，免费阅读，每日更新',
    '💃 劲爆直播，美女互动，点击进入',
    '🚀 全网资源，一站看个够',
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

    // 上传图片（可选）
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

    if (!$error) {
        if ($edit_id > 0) {
            // 编辑模式：更新广告语，如果上传了新图片则更新，否则保留原图
            if ($image_url) {
                $stmt = $pdo->prepare("UPDATE promo_links SET slogan = ?, image_url = ? WHERE id = ? AND promoter_id = ?");
                $stmt->execute([$slogan, $image_url, $edit_id, $promoter_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE promo_links SET slogan = ? WHERE id = ? AND promoter_id = ?");
                $stmt->execute([$slogan, $edit_id, $promoter_id]);
            }
            $shortUrl = "https://www.av8x.vip/p.php?c=" . $edit_code ?? '';
            // 重新获取短码以便显示
            $stmt = $pdo->prepare("SELECT short_code FROM promo_links WHERE id = ?");
            $stmt->execute([$edit_id]);
            $shortUrl = "https://www.av8x.vip/p.php?c=" . $stmt->fetchColumn();
        } else {
            // 新增模式
            $short_code = substr(md5(uniqid($promoter_id, true)), 0, 8);
            $stmt = $pdo->prepare("INSERT INTO promo_links (promoter_id, slogan, image_url, short_code, addtime) VALUES (?,?,?,?,UNIX_TIMESTAMP())");
            $stmt->execute([$promoter_id, $slogan, $image_url, $short_code]);
            $shortUrl = "https://www.av8x.vip/p.php?c=" . $short_code;
        }
        // 清除编辑参数，防止重复提交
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
        // 图片无法直接回填到文件框，但可以显示预览
    } else {
        $edit_id = 0; // 无效的编辑ID
    }
}

// ========== 获取历史记录 ==========
$links = $pdo->prepare("SELECT * FROM promo_links WHERE promoter_id = ? ORDER BY id DESC LIMIT 20");
$links->execute([$promoter['id']]);
$links = $links->fetchAll();

// 默认广告语
if ($slogan === '') {
    $slogan = $presetSlogans[0];
}
?>

<style>
    .section-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.04); }
    .section-card h3 { font-size: 1.1rem; font-weight: 600; margin-bottom: 16px; color: #1e293b; }
    .form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.9rem; }
    .form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.1); }
    .btn-primary { background: #2563eb; color: #fff; border: none; padding: 8px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-danger { background: #dc2626; color: #fff; border: none; padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; text-decoration: none; }
    .btn-danger:hover { background: #b91c1c; }
    .btn-edit { background: #eab308; color: #000; border: none; padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; text-decoration: none; }
    .btn-edit:hover { background: #ca8a04; }
    .btn-share { background: #16a34a; color: #fff; border: none; padding: 8px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; }
    .btn-share:hover { background: #15803d; }
    .btn-sm { padding: 4px 12px; border-radius: 20px; border: 1px solid #d1d5db; background: #fff; color: #374151; font-size: 0.75rem; cursor: pointer; margin: 2px; }
    .btn-sm:hover { background: #f1f5f9; border-color: #3b82f6; color: #2563eb; }
    .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
    .alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .qr-box { background: #f9fafb; border-radius: 10px; padding: 20px; text-align: center; margin-top: 16px; }
    .short-link { font-family: monospace; background: #f1f5f9; padding: 6px 12px; border-radius: 6px; word-break: break-all; }
    .data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; }
    .data-table th, .data-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; text-align: left; }
    .data-table th { background: #f8fafc; color: #64748b; font-weight: 600; }
    .share-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.3); z-index: 9999; align-items: center; justify-content: center; }
    .share-overlay.show { display: flex; }
    .share-panel { background: #fff; border-radius: 16px; padding: 24px; width: 360px; max-width: 90%; text-align: center; }
    .share-panel h4 { margin-bottom: 20px; }
    .share-icons { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; }
    .share-icon { width: 64px; height: 80px; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; font-size: 0.7rem; color: #fff; cursor: pointer; text-decoration: none; }
    .share-icon span:first-child { font-size: 28px; }
    .share-wechat { background: #07c160; }
    .share-qq { background: #12b7f5; }
    .share-weibo { background: #e6162d; }
    .share-xiaohongshu { background: #fe2c55; }
    .share-douyin { background: #000; }
    .share-kuaishou { background: #ff4906; }
    .share-momo { background: #ff3b30; }
    .share-copy { background: #6b7280; }
    .preview-img { width: 60px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; margin-top: 5px; }
</style>

<div class="section-card">
    <h3><?= $edit_id ? '✏️ 编辑推广链接' : '🎯 生成推广短链接和二维码' ?></h3>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium mb-1">推广广告语</label>
                <input type="text" name="slogan" id="sloganInput" class="form-control" value="<?= htmlspecialchars($slogan) ?>" placeholder="输入或点击下方文案">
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
                <?php if ($edit_id && !empty($editData['image_url'])): ?>
                    <div class="mt-2">
                        <span class="text-xs text-gray-500">当前图片：</span>
                        <img src="<?= htmlspecialchars($editData['image_url']) ?>" class="preview-img">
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
            <button class="btn-share" onclick="shareUrl('<?= htmlspecialchars($shortUrl) ?>', '<?= htmlspecialchars($slogan) ?>')">📤 一键分享</button>
            <button class="btn-primary" onclick="copyToClipboard('<?= htmlspecialchars($shortUrl) ?>')">📋 复制链接</button>
        </div>
        <div id="qrcode" style="width:200px;height:200px;margin:16px auto 0;"></div>
    </div>
    <?php endif; ?>
</div>

<!-- 历史记录 -->
<div class="section-card">
    <h3>📋 我的推广短链接</h3>
    <?php if (empty($links)): ?>
        <div class="text-gray-500 text-center py-4">暂无数据</div>
    <?php else: ?>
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
                $short = "https://www.av8x.vip/p.php?c=" . $l['short_code'];
            ?>
            <tr>
                <td><?= $l['id'] ?></td>
                <td><?= htmlspecialchars($l['slogan'] ?: '-') ?></td>
                <td>
                    <?= $l['image_url'] 
                        ? '<img src="'.htmlspecialchars($l['image_url']).'" style="width:40px;height:40px;object-fit:cover;border-radius:4px;">' 
                        : '-' ?>
                </td>
                <td><a href="<?= $short ?>" target="_blank" class="text-blue-600"><?= $short ?></a></td>
                <td>
                    <button class="btn-sm" onclick="shareUrl('<?= htmlspecialchars($short) ?>', '<?= htmlspecialchars($l['slogan'] ?? '') ?>')">📤</button>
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
    <?php endif; ?>
</div>

<!-- 分享弹窗（同前） -->
<div class="share-overlay" id="shareOverlay" onclick="closeShare()">
    <div class="share-panel" onclick="event.stopPropagation()">
        <h4>分享到</h4>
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
        <button class="btn-primary mt-4" onclick="closeShare()">关闭</button>
    </div>
</div>

<script src="/assets/js/qrcode.min.js"></script>
<script>
var currentShareUrl = '';
var currentShareTitle = '';

function shareUrl(url, title) {
    currentShareUrl = url;
    currentShareTitle = title;
    if (navigator.share) {
        navigator.share({ title: title || '精彩推荐', text: title || '精彩推荐', url: url }).catch(() => {});
    } else {
        document.getElementById('shareOverlay').classList.add('show');
    }
}
function closeShare() { document.getElementById('shareOverlay').classList.remove('show'); }
function shareTo(platform) {
    if (!currentShareUrl) return;
    var text = currentShareTitle || '精彩推荐';
    var url = currentShareUrl;
    var encodedUrl = encodeURIComponent(url);
    var encodedText = encodeURIComponent(text);
    switch(platform) {
        case 'wechat': copyToClipboard(url); alert('链接已复制，请打开微信粘贴发送给好友或朋友圈'); break;
        case 'qq': window.open('https://connect.qq.com/widget/shareqq/index.html?url=' + encodedUrl + '&title=' + encodedText); break;
        case 'weibo': window.open('https://service.weibo.com/share/share.php?url=' + encodedUrl + '&title=' + encodedText); break;
        case 'xiaohongshu': copyToClipboard(url); alert('链接已复制，请打开小红书APP粘贴到笔记或私信'); break;
        case 'douyin': copyToClipboard(url); alert('链接已复制，请打开抖音APP粘贴到视频描述或私信'); break;
        case 'kuaishou': copyToClipboard(url); alert('链接已复制，请打开快手APP粘贴到作品描述或私信'); break;
        case 'momo': copyToClipboard(url); alert('链接已复制，请打开陌陌APP粘贴到动态或聊天'); break;
        case 'copy': default: copyToClipboard(url); break;
    }
    closeShare();
}
function copyToClipboard(text) {
    if (navigator.clipboard) { navigator.clipboard.writeText(text).then(() => alert('链接已复制')); }
    else {
        var textarea = document.createElement('textarea'); textarea.value = text; document.body.appendChild(textarea);
        textarea.select(); document.execCommand('copy'); document.body.removeChild(textarea); alert('链接已复制');
    }
}
<?php if ($shortUrl): ?>
new QRCode(document.getElementById("qrcode"), { text: <?= json_encode($shortUrl) ?>, width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M });
<?php endif; ?>
</script>

<?php require __DIR__ . '/footer.php'; ?>