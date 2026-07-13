<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) die('参数错误');
require_once __DIR__ . '/config.php';
logVisit();

// ====== 用户登录状态 ======
$user = getCurrentUser();
$isGuest = !$user || $user['status'] != 1;
$user_id = $user ? $user['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM novel_books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();
if (!$book) die('小说不存在');
$pdo->prepare("UPDATE novel_books SET views = views + 1 WHERE id = ?")->execute([$id]);

// ====== 收藏处理（切换收藏状态） ======
$isFavorited = false;
if ($user_id) {
    // 检查是否已收藏
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND type = 'novel' AND target_id = ?");
    $stmt->execute([$user_id, $id]);
    $isFavorited = $stmt->fetch() ? true : false;

    // 处理收藏/取消收藏请求
    if (isset($_GET['fav_action'])) {
        $action = $_GET['fav_action'];
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, type, target_id, addtime) VALUES (?, 'novel', ?, ?)");
            $stmt->execute([$user_id, $id, time()]);
            $isFavorited = true;
        } elseif ($action === 'remove') {
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND type = 'novel' AND target_id = ?");
            $stmt->execute([$user_id, $id]);
            $isFavorited = false;
        }
        header("Location: novel_detail.php?id=$id");
        exit;
    }
}

// Telegram通知
require_once __DIR__ . '/inc/telegram.php';
notifyNewVisit(getClientIP(), '', '', '📖小说: ' . $book['title']);

$chapters = $pdo->prepare("SELECT id, title, sort FROM novel_chapters WHERE book_id = ? ORDER BY sort ASC, id ASC");
$chapters->execute([$id]);
$chapters = $chapters->fetchAll();

// 获取推广码（用于分享链接）
$promoCode = $_GET['ref'] ?? $_COOKIE['promoter_code'] ?? '';
$slogan = $_GET['slogan'] ?? '';
$shareUrl = "https://www.av8x.vip/novel_detail.php?id=" . $id;
if ($promoCode) {
    $shareUrl .= '&ref=' . urlencode($promoCode);
}

// ---- SEO 变量 ----
$page_title = htmlspecialchars($book['title']) . ' - 在线阅读';
$page_description = mb_substr(strip_tags($book['title'] . '，' . ($book['author'] ? '作者：' . $book['author'] . '。' : '') . ($book['summary'] ? mb_substr(strip_tags($book['summary']), 0, 100) : '精彩小说在线免费阅读。') . '更多热门小说尽在AVSVA。'), 0, 160);
$page_keywords = implode(',', array_slice(array_merge([$book['title'], $book['author'] ?? '', '小说', '在线阅读', '成人小说']), 0, 10));

require_once __DIR__ . '/inc/front_header.php';
?>

<style>
/* 小说头部样式 */
.novel-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 0.5rem;
}
.novel-header h1 {
    font-size: 1.5rem;
    font-weight: bold;
    color: #e5e7eb;
    margin: 0;
}
.novel-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.action-btn {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    border: 1px solid #374151;
    background: #1e293b;
    color: #cbd5e1;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: 0.2s;
}
.action-btn:hover {
    background: #3b82f6;
    border-color: #3b82f6;
    color: #fff;
}
.action-btn.favorited {
    background: #dc2626;
    border-color: #dc2626;
    color: #fff;
}
.action-btn.favorited:hover {
    background: #b91c1c;
}
</style>

<div class="container mx-auto px-4 py-6">
    <div class="dark-card p-6 mb-6">
        <div class="flex flex-col md:flex-row gap-6">
            <div class="flex-1">
                <div class="novel-header">
                    <h1><?= htmlspecialchars($book['title']) ?></h1>
                    <div class="novel-actions">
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
                        <button onclick="shareContent('<?= htmlspecialchars($slogan ?: $book['title']) ?>', '<?= htmlspecialchars($shareUrl) ?>')" class="action-btn" style="background:#2563eb; border-color:#2563eb; color:#fff;">📤 分享</button>
                    </div>
                </div>
                <div class="text-gray-400 text-sm mb-4">
                    🔹 <span style="color:#3b82f6;">作者：<?= htmlspecialchars($book['author'] ?: '佚名') ?></span> · <?= $book['views'] ?> 阅读
                </div>
                <?php if ($book['summary']): ?>
                    <div class="text-gray-300 mb-4">
                        📖 <span style="color:#f59e0b;">简介：</span><?= nl2br(htmlspecialchars($book['summary'])) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="dark-card p-6">
        <h2 class="text-xl font-bold mb-4"><span style="color:#e5e7eb;">📚 章节目录</span></h2>
        <?php if (empty($chapters)): ?>
            <div class="text-gray-400">暂无章节</div>
        <?php else: ?>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2">
                <?php foreach ($chapters as $ch): ?>
                    <a href="novel_chapter.php?book_id=<?= $id ?>&chapter_id=<?= $ch['id'] ?>" class="bg-gray-800 hover:bg-gray-700 px-3 py-2 rounded text-center text-sm transition">
                        <?= htmlspecialchars($ch['title']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
var shareTitle = <?= json_encode($slogan ?: $book['title']) ?>;
function shareContent(title, url) {
    if (navigator.share) {
        navigator.share({ title: shareTitle, text: shareTitle, url: url }).catch(() => {});
    } else {
        var input = document.createElement('textarea');
        input.value = url;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
        alert('链接已复制！\n推荐文案：' + shareTitle);
    }
}
</script>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>