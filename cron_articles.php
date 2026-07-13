<?php
require_once __DIR__ . '/config.php';

// 全新文章模板（15 组）
$hot_articles = [
    [
        'title' => '2026 夏季最新泳装写真特辑，清凉一夏',
        'content' => '炎炎夏日，各大品牌纷纷推出新款泳装。本文精选多组人气模特泳装写真，为你带来视觉清凉盛宴。',
        'source' => '时尚频道'
    ],
    [
        'title' => '盘点今年最值得期待的 5 部限制级电影',
        'content' => '从好莱坞到亚洲市场，今年的限制级电影题材丰富、制作精良。本文为你精选最值得期待的 5 部作品。',
        'source' => '电影频道'
    ],
    [
        'title' => '深夜追剧指南：10 部高分成人美剧推荐',
        'content' => '美剧中不乏大尺度题材，本文为你整理 10 部口碑和尺度兼具的高分成人美剧，适合深夜观看。',
        'source' => '剧集频道'
    ],
    [
        'title' => '日本写真界新星「小仓由菜」最新图集曝光',
        'content' => '年仅 22 岁的小仓由菜凭借清纯外表与火辣身材迅速蹿红，最新写真集销量突破 5 万册。',
        'source' => '娱乐频道'
    ],
    [
        'title' => '性感健身：最适合女性塑形的 5 个瑜伽动作',
        'content' => '瑜伽不仅能改善体态，还能提升性感魅力。本文邀请专业教练演示 5 个适合女性塑形的核心动作。',
        'source' => '健身频道'
    ],
    [
        'title' => '韩国选美大赛现场：佳丽云集，亮点不断',
        'content' => '一年一度的韩国选美大赛落下帷幕，多位佳丽凭借出众外貌和才艺脱颖而出，现场精彩瞬间回顾。',
        'source' => '娱乐频道'
    ],
    [
        'title' => '揭秘日本 AV 制作成本：一部作品要花多少钱？',
        'content' => '日本 AV 产业高度成熟，一部作品从策划到后期，成本动辄数百万日元。本文详细拆解制作流程与预算。',
        'source' => '行业观察'
    ],
    [
        'title' => '模特拍摄花絮：镜头前后的巨大反差',
        'content' => '模特在镜头前光鲜亮丽，但拍摄现场充满了忙碌与挑战。跟随本文走进幕后，看真实工作状态。',
        'source' => '时尚频道'
    ],
    [
        'title' => '泰国泼水节辣妹图集：湿身狂欢引爆全场',
        'content' => '泰国泼水节期间，大批游客涌上街头狂欢。本文精选现场辣妹湿身图集，感受热带风情与火热氛围。',
        'source' => '旅游频道'
    ],
    [
        'title' => '成人用品市场调查：2026 年销量最高的 10 款',
        'content' => '成人用品越来越被大众接受，今年哪些产品最受欢迎？本文基于电商数据为你揭晓销量 TOP 10。',
        'source' => '生活频道'
    ],
    [
        'title' => '台湾夜店派对实录：灯光、酒精与激情',
        'content' => '台北最火的夜店每周吸引数千人涌入，本文实拍夜店派对场景，感受音乐与热舞的碰撞。',
        'source' => '夜生活频道'
    ],
    [
        'title' => '最新辣妹车展图集：豪车与美女的完美结合',
        'content' => '国际车展不仅是汽车爱好者的天堂，车模也是一大亮点。本文精选本届车展最美车模图集。',
        'source' => '汽车频道'
    ],
    [
        'title' => '香港小姐 2026 竞选：颜值与才艺的巅峰对决',
        'content' => '香港小姐竞选今年迎来第 50 届，入围佳丽竞争激烈。本文为你盘点热门选手及赛事看点。',
        'source' => '娱乐频道'
    ],
    [
        'title' => '居家情趣：如何用光影营造浪漫卧室氛围',
        'content' => '不需要昂贵道具，只需巧妙运用灯光和布置，就能让卧室充满情趣。本文分享几个实用小技巧。',
        'source' => '家居频道'
    ],
    [
        'title' => '欧洲成人展现场直击：最大胆的展品都在这里',
        'content' => '一年一度的欧洲成人展吸引全球目光，今年展品更加多元化。跟随本文视角一睹为快。',
        'source' => '国际频道'
    ]
];

// 随机打乱并取前 10 条
shuffle($hot_articles);
$articles_to_insert = array_slice($hot_articles, 0, 10);

$inserted = 0;
foreach ($articles_to_insert as $item) {
    $stmt = $pdo->prepare("SELECT id FROM seo_articles WHERE title = ?");
    $stmt->execute([$item['title']]);
    if ($stmt->fetch()) {
        continue;
    }
    $views = rand(0, 5000);
    $stmt = $pdo->prepare("INSERT INTO seo_articles (title, content, source, views, addtime) VALUES (?, ?, ?, ?, UNIX_TIMESTAMP())");
    $stmt->execute([$item['title'], $item['content'], $item['source'], $views]);
    $inserted++;
}

echo "✅ 成功插入 $inserted 篇热门文章，浏览量已随机生成。\n";