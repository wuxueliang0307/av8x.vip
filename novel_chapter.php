<?php
$book_id = intval($_GET['book_id'] ?? 0);
$chapter_id = intval($_GET['chapter_id'] ?? 0);
if (!$book_id || !$chapter_id) die('参数错误');
require_once __DIR__ . '/config.php';

// ====== 用户状态 ======
$user = getCurrentUser();
$isGuest = !$user || $user['status'] != 1;
$user_id = $user ? $user['id'] : 0;

// ====== 获取章节和书籍信息 ======
$stmt = $pdo->prepare("SELECT * FROM novel_chapters WHERE id = ? AND book_id = ?");
$stmt->execute([$chapter_id, $book_id]);
$chapter = $stmt->fetch();
if (!$chapter) die('章节不存在');

$bookStmt = $pdo->prepare("SELECT title FROM novel_books WHERE id = ?");
$bookStmt->execute([$book_id]);
$book = $bookStmt->fetch();

// ====== 收藏逻辑 ======
$isFavorited = false;
if ($user_id) {
    // 检查是否已收藏整本小说
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND type = 'novel' AND target_id = ?");
    $stmt->execute([$user_id, $book_id]);
    $isFavorited = $stmt->fetch() ? true : false;

    // 处理收藏/取消收藏
    if (isset($_GET['fav_action'])) {
        $action = $_GET['fav_action'];
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, type, target_id, addtime) VALUES (?, 'novel', ?, ?)");
            $stmt->execute([$user_id, $book_id, time()]);
            $isFavorited = true;
        } elseif ($action === 'remove') {
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND type = 'novel' AND target_id = ?");
            $stmt->execute([$user_id, $book_id]);
            $isFavorited = false;
        }
        header("Location: novel_chapter.php?book_id=$book_id&chapter_id=$chapter_id");
        exit;
    }

    // ====== 记录阅读进度 ======
    $stmt = $pdo->prepare("INSERT INTO reading_history (user_id, book_id, chapter_id, addtime) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE chapter_id = ?, addtime = ?");
    $stmt->execute([$user_id, $book_id, $chapter_id, time(), $chapter_id, time()]);
}

// ====== 上下章节 ======
$prev = $pdo->prepare("SELECT id, title FROM novel_chapters WHERE book_id = ? AND sort < ? ORDER BY sort DESC LIMIT 1");
$prev->execute([$book_id, $chapter['sort']]);
$prevChapter = $prev->fetch();
$next = $pdo->prepare("SELECT id, title FROM novel_chapters WHERE book_id = ? AND sort > ? ORDER BY sort ASC LIMIT 1");
$next->execute([$book_id, $chapter['sort']]);
$nextChapter = $next->fetch();

// ========== SEO ==========
$book_title = htmlspecialchars($book['title'] ?? '');
$chapter_title = htmlspecialchars($chapter['title'] ?? '');
$page_title = $chapter_title . ' - ' . $book_title . ' - AV8X小说';
$page_description = '阅读《' . $book_title . '》最新章节：' . $chapter_title . '。高清全文，流畅阅读。';
$page_description = mb_substr($page_description, 0, 160);
$page_keywords = implode(',', array_filter([$book_title, $chapter_title, '小说', '在线阅读']));

require_once __DIR__ . '/inc/front_header.php';
?>

<style>
.chapter-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 1rem;
}
.chapter-header h1 {
    font-size: 1.5rem;
    font-weight: bold;
    color: #e5e7eb;
    margin: 0;
}
.chapter-actions {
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
    <div class="dark-card p-6">
        <div class="chapter-header">
            <h1><?= $chapter_title ?></h1>
            <div class="chapter-actions">
                <!-- 收藏按钮（收藏整本小说） -->
                <?php if (!$isGuest): ?>
                    <?php if ($isFavorited): ?>
                        <a href="?book_id=<?= $book_id ?>&chapter_id=<?= $chapter_id ?>&fav_action=remove" class="action-btn favorited" onclick="return confirm('确定取消收藏吗？')">❤️ 已收藏</a>
                    <?php else: ?>
                        <a href="?book_id=<?= $book_id ?>&chapter_id=<?= $chapter_id ?>&fav_action=add" class="action-btn">🤍 收藏</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="/login.php" class="action-btn">🔒 登录收藏</a>
                <?php endif; ?>
                <a href="novel_detail.php?id=<?= $book_id ?>" class="action-btn" style="background:#374151; border-color:#374151;">📚 目录</a>
            </div>
        </div>

        <div class="prose prose-invert max-w-none">
            <?= nl2br(htmlspecialchars($chapter['content'])) ?>
        </div>

        <div class="flex justify-between mt-8 pt-4 border-t border-gray-700">
            <?php if ($prevChapter): ?>
                <a href="novel_chapter.php?book_id=<?= $book_id ?>&chapter_id=<?= $prevChapter['id'] ?>" class="text-blue-400 hover:underline">← 上一章：<?= htmlspecialchars($prevChapter['title']) ?></a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <?php if ($nextChapter): ?>
                <a href="novel_chapter.php?book_id=<?= $book_id ?>&chapter_id=<?= $nextChapter['id'] ?>" class="text-blue-400 hover:underline">下一章：<?= htmlspecialchars($nextChapter['title']) ?> →</a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>