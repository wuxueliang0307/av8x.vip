<?php
require_once 'config.php';

$sources = [
    ['name' => '香港01', 'url' => 'https://www.hk01.com/search?q='],
    ['name' => '東方日報', 'url' => 'https://orientaldaily.on.cc/search?q='],
];
$source = $sources[array_rand($sources)];

$keywords = [
    '世界盃','足球','C朗','美斯','英超','歐冠','NBA','籃球','體育','賽事',
    '娛樂','明星','藝人','電影','劇集','綜藝','演唱會','紅館',
    '美女','模特','選美','港姐','亞姐','環球小姐','寫真',
    '日本旅遊','韓國','台灣','內地','國際新聞','移民',
    '美食','甜品','自助餐','酒店','打卡','週末','親子',
    '科技','iPhone','手機','電動車','Tesla','AI','加密貨幣',
    '財經','股市','港股','美股','投資','樓市','地產',
    '健康','減肥','健身','瑜伽','美容','護膚','髮型',
    '家居','裝修','收納','風水','星座','生肖','運程',
];

$keyword = $keywords[array_rand($keywords)];
$html = @file_get_contents($source['url'] . urlencode($keyword), false, stream_context_create([
    'http' => ['header' => "User-Agent: Mozilla/5.0\r\n", 'timeout' => 8]
]));

$backup = [
    '2026世界盃｜精彩賽事回顧與球星動態',
    '世界盃熱話｜球迷必看焦點分析與預測',
    '2026體壇大事回顧｜年度最精彩時刻',
    '娛樂圈最新動態｜明星近況速報',
    '最新時事熱點｜每日新聞精選整理',
    '旅遊攻略推薦｜週末短途好去處',
    '科技新產品發佈｜最新數碼資訊速遞',
    '美食探店｜人氣餐廳打卡推薦',
    '財經快訊｜港股美股市場最新動向',
    '體育新聞｜賽事結果與賽後分析',
    '健康養生｜專家推薦日常保健方法',
    '美容護膚｜2026夏季護膚新品推薦',
    '家居裝修｜小戶型收納設計靈感',
    '星座運程｜本週十二星座運勢分析',
    '減肥健身｜高效燃脂運動方法推薦',
    '日本旅遊｜東京大阪自由行攻略',
    '韓國最新｜首爾必去景點推薦',
    '台灣美食｜台北人氣小吃排行榜',
    '親子活動｜週末家庭樂好去處',
    'Tesla最新｜電動車市場動向分析',
    'iPhone最新｜2026新機功能預測',
    '加密貨幣｜比特幣最新行情分析',
    '樓市走勢｜2026下半年置業攻略',
    '演唱會資訊｜2026紅館檔期一覽',
    '港姐2026｜選美賽事精彩回顧',
    '歐冠賽事｜最新比賽結果與精華',
    '電影推薦｜2026暑期檔必看大片',
    'AI科技｜人工智能最新應用趨勢',
];

shuffle($backup);
$titles = $backup;

// 尝试从HTML提取标题和图片
$image_url = '';
if ($html) {
    // 提取图片
    preg_match_all('/<img[^>]+src=["\'](.*?)["\']/is', $html, $imgMatches);
    $validImgs = [];
    foreach ($imgMatches[1] as $img) {
        if (preg_match('/\.(jpg|jpeg|png|webp)/i', $img) && !preg_match('/logo|icon|avatar|emoticon/i', $img)) {
            $validImgs[] = $img;
        }
    }
    if (!empty($validImgs)) {
        $image_url = $validImgs[array_rand($validImgs)];
    }

    // 提取标题
    preg_match_all('/<h[23][^>]*>(.*?)<\/h[23]>/is', $html, $titleMatches);
    foreach ($titleMatches[1] as $t) {
        $t = trim(strip_tags($t));
        if (mb_strlen($t) > 10 && mb_strlen($t) < 100) {
            $titles[] = $t;
        }
    }
}

// 去重选标题
shuffle($titles);
$title = '';
foreach ($titles as $t) {
    $t = mb_substr($t, 0, 75) . ' ' . rand(100,999);
    $exists = $pdo->prepare("SELECT id FROM seo_articles WHERE title = ?");
    $exists->execute([$t]);
    if (!$exists->fetch()) {
        $title = $t;
        break;
    }
}

if (empty($title)) {
    echo "⏭️ 全部重复跳过\n";
    exit;
}

$contents = [
    '每日為您精選最新熱門資訊。我們持續關注各大新聞平台，為讀者帶來最有價值的內容，涵蓋體育、娛樂、科技、財經等多元話題。',
    '緊貼時事脈搏，為您整理每日必看的新聞資訊。無論是國際大事還是本地熱話，我們都為你一一報道，讓你掌握最新動態。',
    '持續更新，讓您掌握第一手消息。關注我們，不錯過任何重要資訊。點擊下方連結查看更多精彩內容。',
    '為您帶來最新最快的資訊報道。從體育賽事到娛樂八卦，從財經分析到生活資訊，一應俱全，滿足您的閱讀需求。',
    '精選每日熱門話題，為你整理最受關注的新聞。無論是時事、娛樂、科技還是生活，我們都為你篩選最有料的內容。',
    '每天更新，從不錯過。我們為你搜集全城最熱門的新聞資訊，讓你一部手機掌握天下事。',
];

$content = $contents[array_rand($contents)] . "\n\n";
$content .= "🔥 更多精彩內容：\n→ 高清視頻在線觀看\n→ 美女寫真圖集精選\n→ 熱門小説每日連載";

$kws = implode(',', array_rand(array_flip($keywords), 5));

$stmt = $pdo->prepare("INSERT INTO seo_articles (title, content, image_url, keywords, source, addtime) VALUES (?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
$stmt->execute([$title, $content, $image_url, $kws, $source['name']]);

echo "✅ [{$source['name']}] {$title}\n";
