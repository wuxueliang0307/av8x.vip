<?php
require_once __DIR__ . '/config.php';
global $pdo, $conn;
global $pdo, $conn;

// 每次最多处理的小说数量
$maxBooks = 5;
// 每本小说生成章节数范围
$minChapters = 8;
$maxChapters = 12;

// 找出还没有章节的小说
$sql = "SELECT b.id, b.title, b.author 
        FROM novel_books b 
        LEFT JOIN novel_chapters c ON b.id = c.book_id 
        WHERE c.book_id IS NULL 
        ORDER BY b.id DESC 
        LIMIT {$maxBooks}";
$books = $pdo->query($sql)->fetchAll();

if (empty($books)) {
    echo "✅ 所有小说已包含章节，无需生成。\n";
    exit;
}

// 素材库
$characters = ['林逸', '苏瑶', '陆沉', '萧雪', '楚云', '叶倾城', '秦漠', '沈清', '顾北辰', '温然'];
$locations  = ['海边别墅', '繁华都市', '偏僻小镇', '校园图书馆', '豪华酒店', '密林深处', '废弃工厂', '星空下的露台', '雨夜的街角', '咖啡馆'];
$actions    = ['转身离开', '紧握对方的手', '低头沉默不语', '露出神秘的微笑', '突然冲上前去', '在雨中奔跑', '靠在窗边发呆', '点燃一支烟', '轻轻叹息', '眼中闪过一丝光芒'];
$dialogues  = [
    '"你真的决定了吗？"',
    '"不，这不是结束，而是开始。"',
    '"你永远猜不透我的心。"',
    '"我会一直等你，直到你回头。"',
    '"有些秘密，永远不能说出口。"',
    '"你还相信爱情吗？"',
    '"这世界很小，我们总会再见。"',
    '"你变了。"',
    '"为什么不早点告诉我？"',
    '"跟我走，离开这里。"'
];
$emotions   = ['心跳加速', '浑身冰冷', '脸上发烫', '心中涌起一股暖流', '莫名的悲伤袭来', '喜悦难以自抑', '恐惧笼罩全身', '觉得无比自由'];
$plotTwists = [
    '突然，门外传来一阵急促的脚步声。',
    '就在这时，手机响了，屏幕上显示着一个陌生号码。',
    '他/她转过头，发现身后空无一人。',
    '一切仿佛在瞬间静止，时间停止了流动。',
    '记忆的碎片在脑海中闪现，真相渐渐浮出水面。'
];
$fillers    = [
    '风轻轻吹过，带来远处花香。',
    '月光洒下，将影子拉得很长。',
    '时间仿佛在那一刻凝固。',
    '一切发生得如此突然，让人措手不及。',
    '那些过往的记忆如同潮水般涌现。',
    '空气中弥漫着一种说不清的气息。',
    '他/她深深地吸了一口气，努力让自己平静下来。',
    '或许这就是命运的安排吧。'
];

$booksProcessed = 0;

foreach ($books as $book) {
    $bookId    = $book['id'];
    $bookTitle = $book['title'];
    $bookAuthor = $book['author'] ?? '佚名';

    $chapterCount = rand($minChapters, $maxChapters);

    $stmt = $pdo->prepare("INSERT INTO novel_chapters (book_id, title, content, sort, addtime) VALUES (?, ?, ?, ?, UNIX_TIMESTAMP())");

    for ($i = 1; $i <= $chapterCount; $i++) {
        // 章节标题
        $chapterTitle = "第{$i}章 " . mb_substr($bookTitle, 0, 15) . "·" . $i;

        // 随机生成 5~8 个段落
        $paragraphs = [];
        $paragraphCount = rand(5, 8);
        for ($p = 0; $p < $paragraphCount; $p++) {
            $char = $characters[array_rand($characters)];
            $loc  = $locations[array_rand($locations)];
            $act  = $actions[array_rand($actions)];
            $dlg  = $dialogues[array_rand($dialogues)];
            $emo  = $emotions[array_rand($emotions)];
            $twist = (rand(0, 1) ? $plotTwists[array_rand($plotTwists)] : '');
            $filler = $fillers[array_rand($fillers)];

            $paragraph = "{$char}站在{$loc}，{$act}。{$emo}，心中五味杂陈。{$dlg} {$twist} {$filler}";
            $paragraphs[] = $paragraph;
        }

        $content = implode("\n\n", $paragraphs);

        try {
            $stmt->execute([$bookId, $chapterTitle, $content, $i]);
        } catch (Exception $e) {
            echo "❌ 插入章节失败（书ID:{$bookId} 第{$i}章）：" . $e->getMessage() . "\n";
        }
    }

    $booksProcessed++;
    echo "📖 《{$bookTitle}》已生成 {$chapterCount} 章\n";
}

echo "\n===== 完成 =====\n";
echo "共处理 {$booksProcessed} 本小说，补充章节完成。\n";