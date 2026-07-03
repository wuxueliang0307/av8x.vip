<?php
$book_id = intval($_GET['book_id'] ?? 0);
$chapter_id = intval($_GET['chapter_id'] ?? 0);
if (!$book_id || !$chapter_id) die('参数错误');
require_once 'config.php';

$stmt = $pdo->prepare("SELECT * FROM novel_chapters WHERE id = ? AND book_id = ?");
$stmt->execute([$chapter_id, $book_id]);
$chapter = $stmt->fetch();
if (!$chapter) die('章节不存在');

$bookStmt = $pdo->prepare("SELECT title FROM novel_books WHERE id = ?");
$bookStmt->execute([$book_id]);
$book = $bookStmt->fetch();

// 上下章节
$prev = $pdo->prepare("SELECT id, title FROM novel_chapters WHERE book_id = ? AND sort < ? ORDER BY sort DESC LIMIT 1");
$prev->execute([$book_id, $chapter['sort']]);
$prevChapter = $prev->fetch();
$next = $pdo->prepare("SELECT id, title FROM novel_chapters WHERE book_id = ? AND sort > ? ORDER BY sort ASC LIMIT 1");
$next->execute([$book_id, $chapter['sort']]);
$nextChapter = $next->fetch();

// ========== SEO 优化 ==========
$book_title = htmlspecialchars($book['title'] ?? '');
$chapter_title = htmlspecialchars($chapter['title'] ?? '');
$page_title = $chapter_title . ' - ' . $book_title . ' - AV8X小说';
$page_description = '阅读《' . $book_title . '》最新章节：' . $chapter_title . '。高清全文，流畅阅读。';
$page_description = mb_substr($page_description, 0, 160);
$page_keywords = implode(',', array_filter([$book_title, $chapter_title, '小说', '在线阅读']));

require_once __DIR__ . '/inc/front_header.php';
?>
<div class="container mx-auto px-4 py-6">
    <div class="dark-card p-6">
        <h1 class="text-2xl font-bold mb-4"><?= $chapter_title ?></h1>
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

        <div class="mt-4 text-center">
            <a href="novel_detail.php?id=<?= $book_id ?>" class="text-gray-400 hover:underline">← 返回章节目录</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/inc/popup_ad.php'; ?>
<?php require_once __DIR__ . '/inc/front_footer.php'; ?>