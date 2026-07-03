<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) die('参数错误');
require_once 'config.php';
logVisit();

$stmt = $pdo->prepare("SELECT * FROM novel_books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();
if (!$book) die('小说不存在');
$pdo->prepare("UPDATE novel_books SET views = views + 1 WHERE id = ?")->execute([$id]);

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
<div class="container mx-auto px-4 py-6">
    <div class="dark-card p-6 mb-6">
        <div class="flex flex-col md:flex-row gap-6">
            <div class="flex-1">
                <div class="flex items-center justify-between mb-2">
                    <h1 class="text-2xl font-bold" style="color:#e5e7eb;"><?= htmlspecialchars($book['title']) ?></h1>
                    <button onclick="shareContent('<?= htmlspecialchars($slogan ?: $book['title']) ?>', '<?= htmlspecialchars($shareUrl) ?>')" style="background:#2563eb; color:#fff; border:none; padding:8px 18px; border-radius:8px; cursor:pointer; font-size:0.9rem; white-space:nowrap;">📤 分享</button>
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