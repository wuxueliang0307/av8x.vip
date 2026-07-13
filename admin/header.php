<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../config.php";
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$page_titles = [
    'index' => '仪表盘',
    'videos' => '视频管理',
    'novels' => '小说管理',
    'images' => '图库管理',
    'ads' => '广告管理',
    'cards' => '首页卡片',
    'categories' => '分类管理',
    'tags' => '标签管理',
    'stats_detail' => '详细数据',
    'promoters' => '推广员管理',
    'settings' => '系统设置',
    'edit_index' => '首页内容编辑',
    'galleries' => '图集管理',
    'novel_books' => '小说管理',
    'actresses' => '演员管理',
    'themes' => '主题管理',
    'ads_review' => '广告审核',
    'advertisers' => '广告主管理',
    'public_materials' => '公共素材管理',
    'slogans' => '推广文案管理',
    'promoter_review' => '推广员审核',  // 新增
];
$page_title = $page_titles[$current_page] ?? '管理后台';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - AV8X 后台</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .sidebar { transition: transform 0.3s; }
        .sidebar-item:hover { background: #334155; transform: translateX(4px); }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal-content { background: white; border-radius: 1rem; max-width: 90%; width: 600px; padding: 1.5rem; }
        .btn-primary { background: #2563eb; color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.375rem; cursor: pointer; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 0.75rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .data-table th { background: #f8fafc; font-weight: 600; }
        .form-group { margin-bottom: 1rem; }
        .form-control { width: 100%; padding: 0.5rem; border: 1px solid #ccc; border-radius: 0.375rem; }
        .flex.min-h-screen { height: 100vh; overflow: hidden; }
        .sidebar { overflow-y: auto; height: 100vh; position: sticky; top: 0; }
        .flex-1 { overflow-y: auto; height: 100vh; }
    </style>
</head>
<body class="bg-gray-100">
<div class="flex min-h-screen">
    <aside class="sidebar fixed md:relative top-0 left-0 h-full w-64 bg-slate-800 text-white shadow-lg z-20 transition-transform">
        <div class="p-4 text-xl font-bold border-b border-slate-700">✨ AV8X 后台</div>
        <nav class="mt-4">
            <a href="index.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-tachometer-alt w-5"></i> 仪表盘</a>
            <a href="edit_index.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-home w-5"></i> 首页内容编辑</a>
            <div class="text-xs uppercase text-slate-500 mt-4 px-4">内容管理</div>
            <a href="videos.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-video w-5"></i> 视频管理</a>
            <a href="novel_books.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-book w-5"></i> 小说管理</a>
            <a href="galleries.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-camera w-5"></i> 图集管理</a>
            <a href="ads.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-ad w-5"></i> 广告管理</a>
            <a href="public_materials.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-images w-5"></i> 公共素材</a>
            <div class="text-xs uppercase text-slate-500 mt-4 px-4">分类/标签</div>
            <a href="categories.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-folder w-5"></i> 分类管理</a>
            <a href="tags.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-tag w-5"></i> 标签管理</a>
            <a href="actresses.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-user-friends w-5"></i> 演员管理</a>
            <a href="themes.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-palette w-5"></i> 主题管理</a>
            <div class="text-xs uppercase text-slate-500 mt-4 px-4">用户管理</div>
            <a href="advertisers.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-users w-5"></i> 广告主管理</a>
            <a href="promoters.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-user-check w-5"></i> 推广员管理</a>
            <!-- 修正后的推广员审核菜单 -->
            <a href="promoter_review.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700 <?= $current_page == 'promoter_review' ? 'active' : '' ?>">
                <i class="fas fa-check-double w-5"></i> 推广员审核
            </a>
            <div class="text-xs uppercase text-slate-500 mt-4 px-4">数据</div>
            <a href="stats_detail.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-table w-5"></i> 详细数据</a>
            <a href="ads_review.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-check-circle w-5"></i> 广告审核</a>
            <a href="withdraw_review.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-money-bill-wave w-5"></i> 提现审核</a>
            <div class="text-xs uppercase text-slate-500 mt-4 px-4">系统</div>
            <a href="slogans.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-quote-right w-5"></i> 推广文案</a>
            <a href="support.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-headset w-5"></i> 在线客服</a>
            <a href="finance.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-coins w-5"></i> 财务中心</a>
            <a href="settings.php" class="sidebar-item flex items-center gap-3 px-4 py-2 text-slate-300 hover:bg-slate-700"><i class="fas fa-cog w-5"></i> 系统设置</a>
        </nav>
    </aside>
    <script>document.addEventListener('click', function(e){if(window.innerWidth<768){let s=document.querySelector('.sidebar'),btn=e.target.closest('.md\\:hidden');if(s&&!s.contains(e.target)&&!btn)s.classList.remove('open');}});</script>

    <div class="flex-1">
        <div class="bg-white shadow-sm px-6 py-3 flex justify-between items-center sticky top-0 z-10">
            <button class="md:hidden text-gray-600" onclick="document.querySelector('.sidebar').classList.toggle('open')"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-xl font-semibold text-gray-800"><?= $page_title ?></h1>
            <div class="flex items-center space-x-4">
                <span class="text-gray-600"><?= $_SESSION['admin_username'] ?? '管理员' ?></span>
                <a href="logout.php" class="text-red-500 hover:text-red-700"><i class="fas fa-sign-out-alt"></i> 退出</a>
            </div>
        </div>
        <div class="p-6">