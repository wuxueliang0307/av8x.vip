<?php
/**
 * 成人小说自动生成器
 * 定时任务：每15分钟执行一次
 */
require_once __DIR__ . '/config.php';
global $pdo, $conn;
global $pdo, $conn;

// ========== 素材库 ==========
$titleTemplates = [
    '禁忌的{place}：{char1}与{char2}的秘密',
    '{char1}的{adj}调教',
    '深夜{place}：{char1}的沦陷',
    '{char1}与{char2}的{adj}之夜',
    '合租{place}里的{adj}往事',
    '{char1}：{adj}的办公室恋情',
    '我和{char1}在{place}的{adj}经历',
    '{char1}的{adj}私密日记',
    '{char2}不在家，{char1}对我做了这些...',
    '{adj}的{char1}，在{place}被{action}',
    '妻子的秘密：{char1}的{adj}背叛',
    '出差{place}，{char1}的{adj}服务',
    '健身房{place}的{adj}邂逅',
];

$chars1 = ['姐姐', '嫂子', '小姨子', '女上司', '护士', '老师', '空姐', '学妹', '继母', '表姐', '女邻居', '老板娘', '女教练', '瑜伽导师'];
$chars2 = ['我', '我老公', '我男友', '陌生男人', '快递员', '外卖小哥', '学生', '大叔'];
$places = ['地下室', '厨房', '阳台', '浴室', '车库', '客厅', '办公室', '电梯', '游泳池', '酒店'];
$adjs = ['疯狂', '窒息', '温柔', '粗暴', '禁忌', '隐秘', '湿热', '颤抖', '失控'];
$actions = ['按在墙上', '压在身下', '猛烈冲击', '温柔抚摸', '尽情释放', '强制占有'];
$authors = ['匿名作家', '深夜猫', '欲望之城', '桃色笔记', '禁区写手'];

$bookSummaries = [
    '一段不应该发生的关系，在{place}悄然展开...',
    '当{char1}独自在{place}时，发生了意想不到的事情...',
    '本应平静的生活，因为{char1}的出现彻底改变...',
    '禁忌的边界被打破，两个灵魂在黑暗中相互慰藉...',
    '一次偶然的相遇，让{char1}与{char2}陷入了无法自拔的漩涡...',
];

$paragraphTemplates = [
    '{char1}的呼吸越来越急促，{char2}的手指在她身上游走。{sensory}，让她忍不住发出细微的呻吟。',
    '房间里弥漫着{smell}的味道，{char1}的眼神逐渐迷离。{char2}的动作变得{adj}，每一次触碰都让她颤抖不已。',
    '“{dialogue}”{char1}咬着嘴唇，声音里带着明显的颤抖。',
    '{char2}将{char1}推倒在{place}上，黑暗中只听到布料撕开的声音和两人粗重的呼吸。',
    '{char1}从未想过自己会如此失控，身体的反应背叛了理智。{sensory}，她的手指深深掐进{char2}的后背。',
    '灯光昏暗，{char2}的影子笼罩着{char1}。空气中充满了{smell}的气息，两人之间的温度急剧上升。',
    '“你知道我等这一刻等了多久吗？”{char2}在{char1}耳边低语，热气喷洒在她的颈间。',
    '{char1}的理智彻底崩塌，身体本能地迎合着{char2}的动作。每一次撞击都带来近乎{adj}的刺激，让她脑中一片空白。',
    '就在{place}的角落，{char1}与{char2}忘情地纠缠。{sensory}，时间仿佛在这一刻静止。',
    '事后，{char1}躺在{char2}的怀里，汗水浸湿了床单。她闭上眼，回味着刚才那场{adj}的欢爱。',
];

$sensoryDetails = ['汗水沿着锁骨滑落', '皮肤上的红晕蔓延', '每一次触摸都像电流穿过', '敏感的肌肤在摩擦中发烫', '快感如浪潮般涌来'];
$smells = ['麝香', '汗水和香水', '情欲', '消毒水', '雨后泥土', '淡淡的奶香'];
$dialogues = [
    '再用力一点...',
    '不要停...',
    '会有人来的...',
    '我受不了了...',
    '你比我老公强太多了...',
    '今天的事绝对不能告诉别人...',
    '我要你...',
    '轻一点...',
    '别在这里...',
    '我早就想这样做了...',
];

function pickRandom($array) { return $array[array_rand($array)]; }

function fillTemplate($template, $data) {
    return preg_replace_callback('/\{(\w+)\}/', function($m) use ($data) {
        return $data[$m[1]] ?? $m[0];
    }, $template);
}

// ========== 生成小说 ==========
$char1 = pickRandom($chars1);
$char2 = pickRandom($chars2);
$place = pickRandom($places);
$adj = pickRandom($adjs);
$action = pickRandom($actions);
$author = pickRandom($authors);

$data = compact('char1', 'char2', 'place', 'adj', 'action');
$title = fillTemplate(pickRandom($titleTemplates), $data);
$summary = fillTemplate(pickRandom($bookSummaries), $data);

// 检查是否已存在相同标题
$check = $pdo->prepare("SELECT id FROM novel_books WHERE title = ?");
$check->execute([$title]);
if ($check->fetch()) {
    die("小说已存在: {$title}\n");
}

// 插入书籍
$cover = '/uploads/default_cover.jpg';
$views = rand(500, 5000);
$stmt = $pdo->prepare("INSERT INTO novel_books (title, author, summary, cover, views, addtime) VALUES (?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
$stmt->execute([$title, $author, $summary, $cover, $views]);
$bookId = $pdo->lastInsertId();

// 生成章节
$chapterCount = rand(10, 15);
$chapterStmt = $pdo->prepare("INSERT INTO novel_chapters (book_id, title, content, sort, addtime) VALUES (?, ?, ?, ?, UNIX_TIMESTAMP())");

for ($ch = 1; $ch <= $chapterCount; $ch++) {
    $chapterTitle = "第{$ch}章 " . mb_substr($title, 0, 15) . "·{$ch}";

    $paragraphs = [];
    $paragraphCount = rand(6, 10);
    for ($p = 0; $p < $paragraphCount; $p++) {
        $tpl = pickRandom($paragraphTemplates);
        $sensory = pickRandom($sensoryDetails);
        $smell = pickRandom($smells);
        $dialogue = pickRandom($dialogues);
        $paraData = array_merge($data, compact('sensory', 'smell', 'dialogue'));
        $paragraph = fillTemplate($tpl, $paraData);
        $paragraphs[] = $paragraph;
    }
    $content = implode("\n\n", $paragraphs);

    $chapterStmt->execute([$bookId, $chapterTitle, $content, $ch]);
}

echo date('H:i:s') . " ✅ 新小说:《{$title}》共 {$chapterCount} 章\n";
