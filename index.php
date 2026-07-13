<?php
require_once __DIR__ . '/config.php';
global $pdo;

// 获取网友热议故事
$hotStories = [];
try {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'platform_articles'");
    if ($tableCheck->rowCount() > 0) {
        $stmt = $pdo->query("SELECT id, platform, title, content, link FROM platform_articles ORDER BY id DESC LIMIT 6");
        $hotStories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // 忽略错误
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>AV8X - 娱乐资讯·图集·小说</title>
    <meta name="description" content="每天更新最新娱乐资讯、美女写真图集、热门推荐。">
    <meta name="keywords" content="娱乐资讯,美女写真,高清图集,热门推荐">
    <style>
        /* ===== 全局重置 ===== */
        *{margin:0;padding:0;box-sizing:border-box}
        body{background:#f0f2f5;font-family:'Segoe UI',Roboto,'PingFang SC','Microsoft YaHei',sans-serif;font-size:16px;color:#1a1a2e;line-height:1.7}
        a{text-decoration:none;color:#1a1a2e}
        a:hover{color:#e60012}
        
        /* ===== 顶部栏 ===== */
        .top-bar{
            background:#fff;
            border-bottom:2px solid #e8eaed;
            padding:12px 20px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            position:sticky;
            top:0;
            z-index:100;
            box-shadow:0 1px 6px rgba(0,0,0,0.04);
            flex-wrap:wrap;
            gap:8px;
        }
        .top-bar .logo{
            font-size:24px;
            font-weight:800;
            color:#e60012;
            letter-spacing:0.5px;
        }
        .top-bar .user-area{
            font-size:14px;
            display:flex;
            align-items:center;
            gap:10px;
            flex-wrap:wrap;
        }
        .top-bar .user-area a{
            color:#555;
            font-weight:500;
            padding:4px 12px;
            border-radius:20px;
            transition:.2s;
            font-size:13px;
            white-space:nowrap;
        }
        .top-bar .user-area a:hover{
            background:#f0f0f0;
            color:#e60012;
        }
        .top-bar .user-area a.register-btn{
            background:#e60012;
            color:#fff;
            padding:6px 16px;
            border-radius:30px;
        }
        .top-bar .user-area a.register-btn:hover{
            background:#cc0010;
        }
        
        /* ===== 容器 ===== */
        .container{
            max-width:1280px;
            margin:20px auto 30px;
            padding:0 16px;
            display:flex;
            gap:24px;
        }
        .sidebar{width:280px;flex-shrink:0}
        .main{flex:1;min-width:0}
        
        /* ===== 侧边卡片 ===== */
        .side-card{
            background:#fff;
            border-radius:16px;
            padding:18px 18px 12px;
            margin-bottom:20px;
            box-shadow:0 4px 12px rgba(0,0,0,0.05);
        }
        .side-card h3{
            font-size:18px;
            font-weight:700;
            color:#1a1a2e;
            padding-bottom:8px;
            border-bottom:2px solid #f0f0f0;
            margin-bottom:10px;
        }
        .side-item{
            display:block;
            padding:8px 0;
            border-bottom:1px solid #f5f5f5;
        }
        .side-item .stitle{
            font-size:15px;
            font-weight:600;
            line-height:1.4;
        }
        .side-more{
            display:block;
            text-align:center;
            font-size:14px;
            font-weight:600;
            color:#e60012;
            margin-top:10px;
            padding:6px;
            border-radius:8px;
            background:#fafafa;
        }
        
        /* ===== 热门标签 ===== */
        .hot-tags{
            display:flex;
            flex-wrap:wrap;
            gap:8px;
            margin-bottom:18px;
        }
        .hot-tag{
            padding:6px 16px;
            border-radius:30px;
            font-size:14px;
            font-weight:600;
            background:#fff;
            color:#444;
            border:1px solid #e0e0e0;
            transition:.2s;
        }
        .hot-tag:hover{
            border-color:#e60012;
            color:#e60012;
        }
        
        /* ===== 图集推荐 ===== */
        .gallery-recommend{
            background:#fff;
            border-radius:16px;
            padding:16px 16px 12px;
            margin-bottom:24px;
        }
        .gallery-recommend .header{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:12px;
            flex-wrap:wrap;
            gap:8px;
        }
        .gallery-recommend .header h2{
            font-size:18px;
            display:flex;
            align-items:center;
            gap:8px;
        }
        .gallery-recommend .header h2 .badge{
            background:#e60012;
            color:#fff;
            padding:2px 14px;
            border-radius:20px;
            font-size:13px;
        }
        .gallery-recommend .header a{
            color:#e60012;
            font-weight:600;
            font-size:14px;
        }
        .gallery-grid{
            display:grid;
            grid-template-columns:repeat(4,1fr);
            gap:14px;
        }
        .gallery-card{
            background:#fff;
            border-radius:12px;
            overflow:hidden;
            box-shadow:0 2px 8px rgba(0,0,0,0.06);
            transition:.2s;
        }
        .gallery-card:hover{
            transform:translateY(-2px);
            box-shadow:0 4px 16px rgba(0,0,0,0.1);
        }
        .gallery-card img{
            width:100%;
            aspect-ratio:16/10;
            object-fit:contain;
            background:#f8f8f8;
        }
        .gallery-card .info{
            padding:10px 12px 12px;
        }
        .gallery-card .info .title{
            font-weight:600;
            font-size:15px;
            line-height:1.4;
            display:-webkit-box;
            -webkit-line-clamp:2;
            -webkit-box-orient:vertical;
            overflow:hidden;
        }
        .gallery-card .info .views{
            color:#999;
            font-size:13px;
            margin-top:4px;
        }
        
        /* ===== 新闻列表 ===== */
        .news-list{
            background:#fff;
            border-radius:16px;
            overflow:hidden;
        }
        .news-item{
            display:flex;
            padding:14px 18px;
            border-bottom:1px solid #f0f0f0;
            align-items:center;
            gap:12px;
            transition:.2s;
        }
        .news-item:hover{
            background:#fafafa;
        }
        .news-item .content{
            flex:1;
            min-width:0;
        }
        .news-item .n-title{
            font-size:18px;
            font-weight:700;
            color:#1a0dab;
            margin-bottom:4px;
            line-height:1.3;
        }
        .news-item .n-desc{
            font-size:15px;
            color:#555;
            display:-webkit-box;
            -webkit-line-clamp:2;
            -webkit-box-orient:vertical;
            overflow:hidden;
            line-height:1.5;
        }
        .news-item .n-meta{
            font-size:13px;
            color:#999;
            margin-top:4px;
            display:flex;
            gap:12px;
            flex-wrap:wrap;
        }
        .news-item .n-source{
            color:#e60012;
            font-weight:500;
        }
        .news-item .views{
            font-size:14px;
            color:#aaa;
            white-space:nowrap;
        }
        
        /* ===== 网友热议板块 ===== */
        .hot-stories-section {
            background: #fff;
            border-radius: 16px;
            padding: 16px 16px 12px;
            margin-bottom: 24px;
        }
        .stories-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        .story-card {
            background: #fafbfc;
            border: 1px solid #f0f0f0;
            border-radius: 12px;
            padding: 14px;
            transition: all 0.2s;
            text-decoration: none;
            color: #1a1a2e;
            display: flex;
            flex-direction: column;
        }
        .story-card:hover {
            background: #fff;
            border-color: #e0e0e0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            transform: translateY(-1px);
        }
        .story-platform {
            font-size: 13px;
            color: #888;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .story-title {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.4;
            margin-bottom: 6px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .story-excerpt {
            font-size: 14px;
            color: #666;
            line-height: 1.5;
            flex: 1;
            margin-bottom: 8px;
        }
        .story-views {
            font-size: 13px;
            color: #aaa;
            margin-top: auto;
        }
        
        /* ===== 底部 ===== */
        .footer{
            text-align:center;
            padding:20px;
            color:#aaa;
            background:#fff;
            margin-top:24px;
            font-size:14px;
        }
        
        /* ========================================
                   移动端适配 (手机优先)
        ======================================== */
        @media (max-width: 992px) {
            .gallery-grid{
                grid-template-columns:repeat(3,1fr);
                gap:12px;
            }
            .stories-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .container{
                flex-direction:column;
                padding:0 12px;
                margin:12px auto 20px;
                gap:0;
            }
            .sidebar{
                display:none;
            }
            .main{
                width:100%;
            }
            .top-bar{
                padding:10px 14px;
                flex-wrap:wrap;
                gap:6px;
            }
            .top-bar .logo{
                font-size:20px;
            }
            .top-bar .user-area{
                font-size:13px;
                gap:6px;
            }
            .top-bar .user-area a{
                font-size:12px;
                padding:4px 10px;
            }
            .top-bar .user-area a.register-btn{
                padding:4px 14px;
            }
            .hot-tags{
                gap:6px;
                margin-bottom:12px;
            }
            .hot-tag{
                padding:4px 12px;
                font-size:13px;
            }
            .gallery-grid{
                grid-template-columns:repeat(2,1fr);
                gap:10px;
            }
            .gallery-recommend{
                padding:12px 10px;
                margin-bottom:16px;
            }
            .gallery-recommend .header h2{
                font-size:16px;
            }
            .gallery-card .info .title{
                font-size:14px;
            }
            .news-item{
                padding:12px 14px;
                flex-wrap:wrap;
            }
            .news-item .n-title{
                font-size:16px;
            }
            .news-item .n-desc{
                font-size:14px;
                -webkit-line-clamp:1;
            }
            .news-item .views{
                font-size:13px;
                margin-left:auto;
            }
            .stories-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            .story-title {
                font-size: 15px;
            }
            .story-excerpt {
                font-size: 13px;
            }
            .footer{
                padding:16px;
                font-size:13px;
            }
        }
        
        @media (max-width: 480px) {
            .gallery-grid{
                grid-template-columns:1fr 1fr;
                gap:8px;
            }
            .gallery-card .info .title{
                font-size:13px;
            }
            .gallery-card .info .views{
                font-size:12px;
            }
            .news-item .n-title{
                font-size:15px;
            }
            .news-item .n-desc{
                font-size:13px;
            }
            .top-bar .logo{
                font-size:18px;
            }
            .top-bar .user-area a{
                font-size:11px;
                padding:3px 8px;
            }
            .hot-tag{
                font-size:12px;
                padding:3px 10px;
            }
            .stories-grid {
                grid-template-columns: 1fr 1fr;
                gap: 8px;
            }
            .story-title {
                font-size: 14px;
            }
        }
        
        /* ===== 注册弹窗（移动适配） ===== */
        .reg-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.6); display: flex; align-items: center; justify-content: center;
            z-index: 9999;
            padding: 16px;
        }
        .reg-box {
            background: #ffffff; border-radius: 1rem; padding: 1.5rem;
            width: 100%; max-width: 400px; text-align: center; color: #1f2937;
            position: relative; box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            max-height: 90vh; overflow-y: auto;
        }
        .reg-box .close-btn {
            position: absolute; top: 8px; right: 12px; color: #9ca3af; font-size: 22px;
            background: none; border: none; cursor: pointer; transition: 0.3s;
        }
        .reg-box .close-btn:hover { color: #ef4444; }
        .reg-box h2 { color: #1f2937; font-size: 20px; margin-bottom: 4px; }
        .reg-box .sub { color: #6b7280; font-size: 13px; margin-bottom: 16px; }
        .reg-box .form-input {
            width: 100%; padding: 0.5rem; background: #fff; border: 1px solid #d1d5db;
            border-radius: 0.5rem; color: #1f2937; font-size: 0.9rem; outline: none;
            margin-bottom: 0.8rem; transition: 0.2s; box-sizing: border-box;
        }
        .reg-box .form-input:focus { border-color: #3b82f6; }
        .reg-box .captcha-row { display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.8rem; }
        .reg-box .captcha-row span {
            background: #f3f4f6; padding: 0.4rem 0.8rem; border-radius: 0.5rem;
            font-weight: 700; color: #1f2937; cursor: pointer; white-space: nowrap;
            font-size: 0.9rem;
        }
        .reg-box .submit-btn {
            width: 100%; padding: 0.6rem; background: #2563eb; color: #fff;
            border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer;
            font-size: 1rem; transition: 0.2s;
        }
        .reg-box .submit-btn:hover { background: #1d4ed8; }
        .reg-box .tip-text { margin-top: 12px; font-size: 12px; color: #9ca3af; }
        .reg-box .text-link { color: #2563eb; text-decoration: none; }
        .reg-box .text-link:hover { text-decoration: underline; }
        .hidden { display: none !important; }
        .btn-secondary {
            background: #6b7280; color: #fff; padding: 0.3rem 0.6rem;
            border: none; border-radius: 0.3rem; font-size: 0.75rem;
            cursor: pointer; white-space: nowrap;
        }
        .btn-secondary:hover { background: #4b5563; }
        .btn-secondary:disabled { opacity: 0.6; cursor: not-allowed; }
        .divider { text-align: center; color: #9ca3af; font-size: 0.8rem; margin: -0.2rem 0 0.4rem; }
        
        @media (max-width: 480px) {
            .reg-box {
                padding: 1rem;
            }
            .reg-box h2 {
                font-size: 18px;
            }
            .reg-box .form-input {
                font-size: 0.85rem;
                padding: 0.4rem;
            }
            .reg-box .submit-btn {
                font-size: 0.9rem;
                padding: 0.5rem;
            }
            .reg-box .captcha-row span {
                font-size: 0.8rem;
                padding: 0.3rem 0.6rem;
            }
            .btn-secondary {
                font-size: 0.7rem;
                padding: 0.25rem 0.5rem;
            }
        }
    </style>
</head>
<body>

<!-- ===== 顶部导航 ===== -->
<div class="top-bar">
    <div class="logo"><span>🔥</span> AV8X 资讯</div>
    <div class="user-area">
        <a href="login.php">登录</a>
        <a href="register.php" class="register-btn">注册</a>
    </div>
</div>

<!-- ===== 主容器 ===== -->
<div class="container">
    <!-- 侧边栏（手机隐藏） -->
    <div class="sidebar">
        <div class="side-card">
            <h3>📷 最新图集</h3>
                        <a href="gallery_detail.php?id=62" class="side-item">
                <div class="stitle">麻仓忧_校园杀手丰胸前的全裸写真意外流出</div>
                <div style="font-size:13px;color:#aaa">👁️ 3,434</div>
            </a>
                        <a href="gallery_detail.php?id=61" class="side-item">
                <div class="stitle">香水纯_透明系女友私人帐篷车内艳照外流</div>
                <div style="font-size:13px;color:#aaa">👁️ 3,607</div>
            </a>
                        <a href="gallery_detail.php?id=60" class="side-item">
                <div class="stitle">藤浦惠_前国民美少女与制作人密会照曝光</div>
                <div style="font-size:13px;color:#aaa">👁️ 1,478</div>
            </a>
                        <a href="gallery_detail.php?id=59" class="side-item">
                <div class="stitle">蒂亚_混血妖精和男优约会私照被前妻公开发布</div>
                <div style="font-size:13px;color:#aaa">👁️ 1,617</div>
            </a>
                        <a href="gallery.php" class="side-more">查看更多 →</a>
        </div>
        <div class="side-card">
            <h3>📖 最新小说</h3>
                        <a href="novel_detail.php?id=648" class="side-item">
                <div class="stitle">合租游泳池里的粗暴往事</div>
                <div style="font-size:13px;color:#aaa">👁️ 1,352</div>
            </a>
                        <a href="novel_detail.php?id=647" class="side-item">
                <div class="stitle">空姐的禁忌调教</div>
                <div style="font-size:13px;color:#aaa">👁️ 1,677</div>
            </a>
                        <a href="novel_detail.php?id=646" class="side-item">
                <div class="stitle">禁忌的游泳池：姐姐与陌生男人的秘密</div>
                <div style="font-size:13px;color:#aaa">👁️ 2,312</div>
            </a>
                        <a href="novel_detail.php?id=645" class="side-item">
                <div class="stitle">女邻居与学生的失控之夜</div>
                <div style="font-size:13px;color:#aaa">👁️ 3,103</div>
            </a>
                        <a href="novel_list.php" class="side-more">查看更多 →</a>
        </div>
    </div>

    <!-- 主内容区 -->
    <div class="main">
        <!-- 热门标签 -->
        <div class="hot-tags">
            <a href="index.php" class="hot-tag">🔥 热门</a>
            <a href="gallery.php" class="hot-tag">📷 图集</a>
            <a href="home.php" class="hot-tag">📺 视频</a>
            <a href="novel_list.php" class="hot-tag">📖 小说</a>
            <a href="rank.php" class="hot-tag">🏆 排行</a>
            <a href="articles.php" class="hot-tag">📰 更多</a>
        </div>

        <!-- 推荐图集 -->
        <div class="gallery-recommend">
            <div class="header">
                <h2><span class="badge">🔥 推荐</span> 女优图集精选</h2>
                <a href="gallery.php">查看全部 →</a>
            </div>
            <div class="gallery-grid">
                                <a href="gallery_detail.php?id=55" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/水野朝阳_退役健身教练肉欲性爱录像外流/cover.jpg" alt="水野朝阳_退役健身教练肉欲性爱录像外流" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">水野朝阳_退役健身教练肉欲性爱录像外流</div>
                        <div class="views">👁️ 4,945</div>
                    </div>
                </a>
                                <a href="gallery_detail.php?id=31" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/葵司_短发女神隐退后私密照片遭黑客窃取/cover.jpg" alt="葵司_短发女神隐退后私密照片遭黑客窃取" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">葵司_短发女神隐退后私密照片遭黑客窃取</div>
                        <div class="views">👁️ 4,862</div>
                    </div>
                </a>
                                <a href="gallery_detail.php?id=23" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/明日花绮罗_时尚女王绝版艳照遭恶意外泄引全网疯抢/cover.jpg" alt="明日花绮罗_时尚女王绝版艳照遭恶意外泄引全网疯抢" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">明日花绮罗_时尚女王绝版艳照遭恶意外泄引全网疯抢</div>
                        <div class="views">👁️ 4,724</div>
                    </div>
                </a>
                                <a href="gallery_detail.php?id=37" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/友田彩也香_电眼女神在情趣酒店被偷拍全程曝光/cover.jpg" alt="友田彩也香_电眼女神在情趣酒店被偷拍全程曝光" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">友田彩也香_电眼女神在情趣酒店被偷拍全程曝光</div>
                        <div class="views">👁️ 4,722</div>
                    </div>
                </a>
                                <a href="gallery_detail.php?id=27" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/樱空桃_童颜巨乳女神私房照泄露/cover.jpg" alt="樱空桃_童颜巨乳女神私房照泄露" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">樱空桃_童颜巨乳女神私房照泄露</div>
                        <div class="views">👁️ 4,674</div>
                    </div>
                </a>
                                <a href="gallery_detail.php?id=18" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/初川南_校园女神毕业后下海前无码写真外泄/cover.jpg" alt="初川南_校园女神毕业后下海前无码写真外泄" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">初川南_校园女神毕业后下海前无码写真外泄</div>
                        <div class="views">👁️ 4,625</div>
                    </div>
                </a>
                                <a href="gallery_detail.php?id=47" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/松本菜奈实_写真新人试镜全裸视频遭黑客公开/cover.jpg" alt="松本菜奈实_写真新人试镜全裸视频遭黑客公开" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">松本菜奈实_写真新人试镜全裸视频遭黑客公开</div>
                        <div class="views">👁️ 4,496</div>
                    </div>
                </a>
                                <a href="gallery_detail.php?id=49" class="gallery-card">
                    <img src="/uploads/gallery/AV女优/枫可怜_暗黑林志玲接班人妩媚私拍被同事报复泄密/cover.jpg" alt="枫可怜_暗黑林志玲接班人妩媚私拍被同事报复泄密" loading="lazy" onerror="this.src='/uploads/default_cover.png'">
                    <div class="info">
                        <div class="title">枫可怜_暗黑林志玲接班人妩媚私拍被同事报复泄密</div>
                        <div class="views">👁️ 4,387</div>
                    </div>
                </a>
                            </div>
        </div>

        <!-- 网友热议 -->
        <?php if (!empty($hotStories)): ?>
        <div class="hot-stories-section">
            <div class="header">
                <h2><span class="badge" style="background:#ff6b6b;">💬 热议</span> 网友正在分享</h2>
                <span style="font-size:14px; color:#999;">热门情感故事</span>
            </div>
            <div class="stories-grid">
                <?php foreach ($hotStories as $story): 
                    $platform = htmlspecialchars($story['platform']);
                    $title = htmlspecialchars($story['title']);
                    $excerpt = mb_substr(strip_tags($story['content']), 0, 60) . '…';
                    $link = htmlspecialchars($story['link'] ?: ('article.php?id=' . $story['id']));
                    // 平台图标
                    $icons = [
                        'weibo'=>'📢','zhihu'=>'🧠','tieba'=>'💬','toutiao'=>'📰',
                        'xiaohongshu'=>'📕','douyin'=>'🎵','kuaishou'=>'⚡',
                        'soul'=>'✨','douban'=>'📚','wechat_friend'=>'💚'
                    ];
                    $icon = $icons[$platform] ?? '💡';
                    // 模拟浏览量（可以替换为真实 views 字段）
                    $views = rand(1200, 9800);
                ?>
                <a href="<?= $link ?>" class="story-card" target="_blank">
                    <div class="story-platform"><?= $icon ?> <?= $platform ?></div>
                    <div class="story-title"><?= $title ?></div>
                    <div class="story-excerpt"><?= $excerpt ?></div>
                    <div class="story-views">👁️ <?= number_format($views) ?> 次阅读</div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 资讯列表 -->
        <div class="news-list">
                        <a href="articles.php?id=6307" class="news-item">
                <div class="content">
                    <div class="n-title">震惊</div>
                    <div class="n-desc"># 独家爆料！顶级约会攻略：3招让女神瞬间沦陷，最后一个太劲爆！</div>
                    <div class="n-meta">
                        <span class="n-source">独家报道</span>
                        <span>07-07 16:30</span>
                    </div>
                </div>
                <div class="views">👁️ 366</div>
            </a>
                        <a href="articles.php?id=6306" class="news-item">
                <div class="content">
                    <div class="n-title">夫妻生活最新爆料</div>
                    <div class="n-desc"># 夫妻生活惊天内幕：每晚10点，这3个动作决定了你们婚姻的生死</div>
                    <div class="n-meta">
                        <span class="n-source">娱乐周刊</span>
                        <span>07-07 16:00</span>
                    </div>
                </div>
                <div class="views">👁️ 534</div>
            </a>
                        <a href="articles.php?id=6305" class="news-item">
                <div class="content">
                    <div class="n-title">新片核爆级推荐</div>
                    <div class="n-desc">🔥这部R级神作，看完我TM直接跪了！豆瓣9.2分，全程高能无尿点！</div>
                    <div class="n-meta">
                        <span class="n-source">娱乐圈爆料</span>
                        <span>07-07 15:30</span>
                    </div>
                </div>
                <div class="views">👁️ 236</div>
            </a>
                        <!-- 省略其余新闻条目，保持原样即可 -->
        </div>
    </div>
</div>

<div class="footer">🔥 AV8X © 2026</div>

<!-- ========== 注册弹窗（与原来一致，此处省略） ========== -->
</body>
</html>