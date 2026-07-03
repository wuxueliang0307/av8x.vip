<?php
/**
 * 批量补全视频标签
 * 依据：分类名、女优名、标题关键词
 */

require_once __DIR__ . '/config.php';

// 常用标签库（可用作标题匹配）
$tagLib = [
    '国产' => ['国产', '国产AV', '国产精品'],
    '日韩' => ['日韩', '日本AV', '韩国'],
    '欧美' => ['欧美', '欧美AV'],
    '三级' => ['三级', '港台三级', '韩国三级', '美国三级'],
    '动漫' => ['动漫', '3D动漫', '同人'],
    'SM' => ['SM', '调教', '捆绑'],
    '中文字幕' => ['中文字幕'],
    '高清无码' => ['无码', '高清', '无码高清'],
    '有码' => ['有码'],
    '热门推荐' => ['热门推荐'],
    '人妻' => ['人妻', '熟女'],
    '学生妹' => ['学生', '校园'],
    '偷拍' => ['偷拍'],
    '网红' => ['网红', '推特'],
    '百合' => ['百合', '女同'],
    '口交' => ['口交', '深喉'],
    '巨乳' => ['巨乳', '爆乳'],
    '肥臀' => ['美臀', '蜜桃臀'],
    '丝袜' => ['丝袜', '黑丝'],
    '制服' => ['制服', 'OL'],
];

$updated = 0;
$videos = $pdo->query("SELECT id, title, cid, actress, tags FROM videos WHERE tags IS NULL OR tags = ''")->fetchAll();

foreach ($videos as $v) {
    $tags = [];

    // 1. 根据分类ID获取分类名
    if (!empty($v['cid'])) {
        $cat = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
        $cat->execute([$v['cid']]);
        $catName = $cat->fetchColumn();
        if ($catName) {
            $tags[] = $catName;
            // 如果分类名在库中有映射，加上别名
            if (isset($tagLib[$catName])) {
                $tags = array_merge($tags, $tagLib[$catName]);
            }
        }
    }

    // 2. 根据女优名添加标签
    if (!empty($v['actress'])) {
        $tags[] = $v['actress'];
    }

    // 3. 标题关键词匹配
    $title = $v['title'];
    foreach ($tagLib as $mainTag => $aliases) {
        foreach ($aliases as $alias) {
            if (mb_strpos($title, $alias) !== false) {
                $tags[] = $mainTag;
                break;
            }
        }
    }

    // 去重、过滤空值、取前8个
    $tags = array_unique(array_filter($tags));
    $tags = array_slice($tags, 0, 8);
    $tagsStr = implode(',', $tags);

    if (!empty($tagsStr)) {
        $pdo->prepare("UPDATE videos SET tags = ? WHERE id = ?")->execute([$tagsStr, $v['id']]);
        $updated++;
        echo "ID {$v['id']} → {$tagsStr}\n";
    }
}

echo "\n✅ 共更新 {$updated} 个视频的标签\n";