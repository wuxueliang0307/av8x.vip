<?php
session_start();
require_once __DIR__ . '/config.php';
logVisit();

$user = getCurrentUser();
$isGuest = !$user || $user['status'] != 1;
$user_id = $user ? $user['id'] : 0;

$id = intval($_GET['id'] ?? 0);
$video = $pdo->prepare("SELECT v.*, c.name as cat_name FROM videos v LEFT JOIN categories c ON v.cid = c.id WHERE v.id=?");
$video->execute([$id]);
$video = $video->fetch();
if (!$video) die('视频不存在');

// 浏览量+1
$pdo->prepare("UPDATE videos SET views = views + 1 WHERE id = ?")->execute([$id]);
logVideoView($id);

// ====== 收藏处理（切换收藏状态） ======
$isFavorited = false;
if ($user_id) {
    // 检查是否已收藏
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND type = 'video' AND target_id = ?");
    $stmt->execute([$user_id, $id]);
    $isFavorited = $stmt->fetch() ? true : false;

    // 处理收藏/取消收藏请求
    if (isset($_GET['fav_action'])) {
        $action = $_GET['fav_action'];
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, type, target_id, addtime) VALUES (?, 'video', ?, ?)");
            $stmt->execute([$user_id, $id, time()]);
            $isFavorited = true;
        } elseif ($action === 'remove') {
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND type = 'video' AND target_id = ?");
            $stmt->execute([$user_id, $id]);
            $isFavorited = false;
        }
        // 刷新页面以更新按钮状态（也可以使用 AJAX，这里简单重定向）
        header("Location: video.php?id=$id");
        exit;
    }

    // ====== 记录观看历史 ======
    // 插入或更新观看记录（更新时间）
    $stmt = $pdo->prepare("INSERT INTO watch_history (user_id, video_id, addtime) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE addtime = ?");
    $stmt->execute([$user_id, $id, time(), time()]);
}

// 标签
$tagNames = [];
if (!empty($video['tags'])) {
    $tagIds = explode(',', $video['tags']);
    $placeholders = implode(',', array_fill(0, count($tagIds), '?'));
    $stmt = $pdo->prepare("SELECT name FROM tags WHERE id IN ($placeholders)");
    $stmt->execute($tagIds);
    $tagNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// 热门推荐
$hotVideos = $pdo->query("SELECT v.id, v.title, v.cover, v.views, c.name as cat_name FROM videos v LEFT JOIN categories c ON v.cid = c.id ORDER BY v.views DESC LIMIT 15")->fetchAll();

// 相关视频（同分类随机5条）
$relatedVideos = [];
if (!empty($video['cid'])) {
    $stmt = $pdo->prepare("SELECT id, title, cover FROM videos WHERE cid = ? AND id != ? ORDER BY RAND() LIMIT 5");
    $stmt->execute([$video['cid'], $id]);
    $relatedVideos = $stmt->fetchAll();
}

// 广告
$sideAds = $pdo->query("SELECT id, image_url, link_url, title FROM ads WHERE type='banner' AND status=1 ORDER BY RAND() LIMIT 5")->fetchAll();
$enable_popup = $pdo->query("SELECT value FROM site_settings WHERE `key`='enable_popup'")->fetchColumn() == '1';
$popupAd = $enable_popup ? $pdo->query("SELECT id, title, image_url, link_url FROM ads WHERE type='popup' AND status=1 ORDER BY RAND() LIMIT 1")->fetch() : null;

// 推广码
$promoCode = $_GET['ref'] ?? $_COOKIE['promoter_code'] ?? '';
$slogan = $_GET['slogan'] ?? '';

// ========== SEO 优化 ==========
$actress = !empty($video['actress']) ? '主演：' . $video['actress'] . '，' : '';
$cat_name = !empty($video['cat_name']) ? '分类：' . $video['cat_name'] . '，' : '';
$tags_str = !empty($tagNames) ? '标签：' . implode('、', array_slice($tagNames, 0, 5)) : '';
$page_title = htmlspecialchars($video['title']) . ' - 在线观看 - AV8X';
$page_description = '在线观看《' . htmlspecialchars($video['title']) . '》高清完整版。' . $actress . $cat_name . $tags_str . '每日更新海量视频，尽在AV8X。';
$page_description = mb_substr($page_description, 0, 160);
$page_keywords = implode(',', array_unique(array_filter(array_merge(
    [$video['title'], $video['actress'] ?? '', $video['cat_name'] ?? ''],
    $tagNames,
    ['在线观看', '高清视频', 'AV视频']
))));

require_once __DIR__ . '/inc/front_header.php';
?>

<!-- ========== 结构化数据 (JSON-LD) ========== -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "VideoObject",
  "name": "<?= htmlspecialchars($video['title']) ?>",
  "description": "<?= htmlspecialchars(mb_substr(strip_tags($video['title']), 0, 150)) ?>",
  "thumbnailUrl": "<?= htmlspecialchars($video['cover'] ?: '/uploads/default_cover.png') ?>",
  "contentUrl": "<?= htmlspecialchars($video['video_url']) ?>",
  "uploadDate": "<?= date('c', $video['addtime']) ?>",
  "duration": "PT10M"
}
</script>

<style>
.video-layout { display: flex; gap: 10px; max-width: 1400px; margin: 0 auto; padding: 0 6px; }
.sidebar-left, .sidebar-right { width: 200px; flex-shrink: 0; max-height: calc(100vh - 60px); overflow-y: auto; position: sticky; top: 60px; }
.sidebar-left::-webkit-scrollbar, .sidebar-right::-webkit-scrollbar { width: 3px; }
.sidebar-left::-webkit-scrollbar-thumb, .sidebar-right::-webkit-scrollbar-thumb { background: #374151; border-radius: 2px; }
.video-main { flex: 1; min-width: 0; }
.side-ad { display: block; margin-bottom: 6px; border-radius: 6px; overflow: hidden; }
.side-ad img { width: 100%; display: block; }
.hot-item { display: flex; gap: 6px; padding: 6px; border-radius: 6px; text-decoration: none; color: #cbd5e1; margin-bottom: 4px; background: #1a1a24; transition: 0.15s; }
.hot-item:hover { background: #1e293b; }
.hot-item img { width: 80px; height: 50px; object-fit: cover; border-radius: 3px; flex-shrink: 0; }
.hot-info { min-width: 0; }
.hot-info .hcat { font-size: 0.6rem; color: #3b82f6; margin-bottom: 1px; }
.hot-info .htitle { font-size: 0.72rem; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.hot-info .hviews { font-size: 0.6rem; color: #64748b; margin-top: 1px; }
.video-wrapper { background: #000; border-radius: 12px; overflow: hidden; min-height: 400px; position: relative; }
.video-wrapper video { width: 100%; display: block; }
.info-card { background: #1a1a24; border: 1px solid #2a2a35; border-radius: 12px; padding: 14px; margin-top: 10px; }
.tag-item { display: inline-block; padding: 3px 10px; background: #374151; color: #e5e7eb; border-radius: 20px; font-size: 0.7rem; margin-right: 4px; margin-bottom: 4px; text-decoration:none; }
.tag-item:hover { background: #3b82f6; }
.action-bar { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.action-btn { padding: 6px 12px; border-radius: 20px; font-size: 0.78rem; border: 1px solid #374151; background: #1e293b; color: #cbd5e1; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
.action-btn:hover { background: #3b82f6; border-color: #3b82f6; color: #fff; }
.action-btn.favorited { background: #dc2626; border-color: #dc2626; color: #fff; }
.action-btn.favorited:hover { background: #b91c1c; }
.popup-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; justify-content: center; align-items: center; }
.popup-box { position: relative; max-width: 400px; width: 90%; background: #1f2937; border-radius: 12px; overflow: hidden; }
.popup-close { position: absolute; top: 8px; right: 14px; font-size: 26px; color: #fff; cursor: pointer; z-index: 10; }
#timeLimitOverlay {
    display: none;
    position: absolute;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.85);
    justify-content: center;
    align-items: center;
    flex-direction: column;
    color: #fff;
    border-radius: 12px;
    z-index: 10;
}
#timeLimitOverlay .icon { font-size: 48px; margin-bottom: 16px; }
#timeLimitOverlay h2 { font-size: 24px; margin-bottom: 8px; }
#timeLimitOverlay p { color: #aaa; margin-bottom: 24px; }
#timeLimitOverlay .btn-group a {
    display: inline-block;
    padding: 10px 30px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    margin: 0 6px;
}
#timeLimitOverlay .btn-login { background: #3b82f6; color: #fff; }
#timeLimitOverlay .btn-register { background: #e60012; color: #fff; }
@media (max-width: 1024px) { .sidebar-left, .sidebar-right { display: none; } }
</style>

<div class="video-layout">
    <div class="sidebar-left">
        <?php foreach ($sideAds as $ad): ?>
        <a href="adclick.php?id=<?= $ad['id'] ?>&url=<?= urlencode($ad['link_url']) ?>" target="_blank" class="side-ad">
            <img src="<?= htmlspecialchars($ad['image_url']) ?>" alt="<?= htmlspecialchars($ad['title']) ?>">
        </a>
        <?php endforeach; ?>
        <?php if (empty($sideAds)): ?>
        <div class="text-gray-500 text-xs text-center py-4">暂无广告</div>
        <?php endif; ?>
    </div>

    <div class="video-main">
        <div class="video-wrapper">
            <video id="mainVideo" controls controlsList="nodownload" oncontextmenu="return false" poster="<?= htmlspecialchars($video['cover'] ?: '/uploads/default_cover.png') ?>">
                <source src="<?= htmlspecialchars($video['video_url']) ?>" type="video/mp4">
            </video>
            <?php if ($isGuest): ?>
            <div id="timeLimitOverlay">
                <div class="icon">🔒</div>
                <h2>试看结束</h2>
                <p>您已观看10分钟，请登录或注册解锁完整视频</p>
                <div class="btn-group">
                    <a href="/login.php" class="btn-login">登录</a>
                    <a href="/register.php" class="btn-register">注册</a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php
        $playerBanner = $pdo->query("SELECT * FROM ads WHERE type='player_banner' AND status=1 ORDER BY RAND() LIMIT 1")->fetch();
        if ($playerBanner): ?>
        <a href="adclick.php?id=<?= $playerBanner['id'] ?>&url=<?= urlencode($playerBanner['link_url']) ?>" target="_blank" style="display:block;width:100%;margin-top:6px;border-radius:8px;overflow:hidden;">
            <img src="<?= htmlspecialchars($playerBanner['image_url'] ?: '/uploads/default_cover.png') ?>" style="width:100%;height:80px;object-fit:cover;" alt="<?= htmlspecialchars($playerBanner['title']) ?>">
        </a>
        <?php endif; ?>

        <div class="info-card">
            <h1 class="text-lg font-bold" style="color:#e5e7eb;"><?= htmlspecialchars($video['title']) ?></h1>
            <div class="flex flex-wrap items-center gap-2 mt-2">
                <?php if ($video['cat_name']): ?>
                <span class="px-3 py-1 rounded-full text-xs font-bold" style="background:#1d4ed8;color:#bfdbfe;"><?= htmlspecialchars($video['cat_name']) ?></span>
                <?php endif; ?>
                <span style="color:#9ca3af;font-size:0.75rem;">👁️ <?= number_format($video['views']) ?> 次播放</span>
            </div>
            <div class="mt-2">
                <?php foreach ($tagNames as $t): ?>
                <a href="videos_card.php?tab=tag&tag=<?= urlencode($t) ?>" class="tag-item"><?= htmlspecialchars($t) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="action-bar">
                <!-- 收藏按钮 -->
                <?php if (!$isGuest): ?>
                    <?php if ($isFavorited): ?>
                        <a href="?id=<?= $id ?>&fav_action=remove" class="action-btn favorited" onclick="return confirm('确定取消收藏吗？')">❤️ 已收藏</a>
                    <?php else: ?>
                        <a href="?id=<?= $id ?>&fav_action=add" class="action-btn">🤍 收藏</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="/login.php" class="action-btn">🔒 登录收藏</a>
                <?php endif; ?>

                <button class="action-btn" onclick="shareVideo()">📤 分享</button>
                <button class="action-btn" onclick="copyLink()">🔗 复制</button>
                <button class="action-btn" onclick="showPromote()">💰 推广</button>
            </div>
            <div id="promoteBox" style="display:none;margin-top:10px;padding:10px;background:#1e293b;border-radius:8px;">
                <input id="promoteUrl" type="text" readonly class="w-full p-2 rounded bg-gray-800 text-green-400 text-xs border border-gray-600" onclick="this.select()">
            </div>
        </div>

        <?php if (!empty($relatedVideos)): ?>
        <div class="info-card mt-4">
            <h2 class="text-sm font-bold mb-3" style="color:#f59e0b;">✨ 相关推荐</h2>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                <?php foreach ($relatedVideos as $rv): ?>
                <a href="video.php?id=<?= $rv['id'] ?>" class="text-center block">
                    <img src="<?= htmlspecialchars($rv['cover'] ?: '/uploads/default_cover.png') ?>" class="w-full aspect-video object-cover rounded">
                    <span class="text-xs mt-1 line-clamp-2" style="color:#cbd5e1;"><?= htmlspecialchars($rv['title']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="sidebar-right">
        <div class="text-xs font-bold text-gray-400 mb-2 px-1">🔥 热门推荐</div>
        <?php foreach ($hotVideos as $hv): ?>
        <a href="video.php?id=<?= $hv['id'] ?>" class="hot-item">
            <img src="<?= htmlspecialchars($hv['cover'] ?: '/uploads/default_cover.png') ?>" alt="">
            <div class="hot-info">
                <div class="hcat"><?= htmlspecialchars($hv['cat_name'] ?: '未分类') ?></div>
                <div class="htitle"><?= htmlspecialchars($hv['title']) ?></div>
                <div class="hviews">👁️ <?= number_format($hv['views']) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($popupAd): ?>
<div class="popup-overlay" id="popupOverlay">
    <div class="popup-box">
        <span class="popup-close" onclick="document.getElementById('popupOverlay').style.display='none'">&times;</span>
        <a href="adclick.php?id=<?= $popupAd['id'] ?>&url=<?= urlencode($popupAd['link_url']) ?>" target="_blank">
            <img src="<?= htmlspecialchars($popupAd['image_url'] ?: '/uploads/default_cover.png') ?>" style="width:100%;">
        </a>
    </div>
</div>
<?php endif; ?>

<script>
var v=document.getElementById('mainVideo'),n=false,p=false;
var promoCode = <?= json_encode($promoCode) ?>;
var shareUrl = location.origin + '/video.php?id=<?= $id ?>' + (promoCode ? '&ref=' + promoCode : '');
var shareTitle = <?= json_encode($slogan ?: $video['title']) ?>;
var isGuest = <?= $isGuest ? 'true' : 'false' ?>;

if (v) {
    if (isGuest) {
        var overlay = document.getElementById('timeLimitOverlay');
        v.addEventListener('timeupdate', function() {
            if (v.currentTime >= 600 && overlay.style.display !== 'flex') {
                v.pause();
                overlay.style.display = 'flex';
            }
        });
    }

    v.addEventListener('timeupdate',function(){
        if(!n&&v.currentTime>=30){n=true;fetch('notify_video.php?id=<?=$id?>&title='+encodeURIComponent(<?=json_encode($video['title'])?>)).catch(function(){});}
        <?php if($popupAd):?>
        if(!p&&v.currentTime>=15){p=true;document.getElementById('popupOverlay').style.display='flex';}
        <?php endif;?>
    });
}

function shareVideo() {
    if (navigator.share) {
        navigator.share({
            title: shareTitle,
            text: shareTitle,
            url: shareUrl
        }).catch(function(){});
    } else {
        copyLink();
        alert('链接已复制，可粘贴分享！\n推荐文案：' + shareTitle);
    }
}

function copyLink() {
    var input = document.createElement('textarea');
    input.value = shareUrl;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    document.body.removeChild(input);
    var btn = event.target;
    var origText = btn.textContent;
    btn.textContent = '✅ 已复制';
    setTimeout(function(){ btn.textContent = origText; }, 2000);
}

function showPromote() {
    var box = document.getElementById('promoteBox');
    if (box.style.display === 'none') {
        box.style.display = 'block';
        document.getElementById('promoteUrl').value = shareUrl;
    } else {
        box.style.display = 'none';
    }
}
</script>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>