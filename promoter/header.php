<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';   // 加载 promoter/config.php
$promoter = promoterAuth();            // 必须！获取当前推广员信息
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// 定义页面标题映射
$page_titles = [
    'index' => '数据概览',
    'account' => '账户中心',
    'settings' => '安全设置',
    'stats' => '详细数据',
    'sub_promoters' => '下级推广员',
    'qrcode' => '二维码推广',
    'materials' => '素材管理',
];
$page_title = $page_titles[$current_page] ?? '推广员后台';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?= $page_title ?> - AV8X 推广员</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== 全局重置 ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, 'Segoe UI', Roboto, 'PingFang SC', 'Microsoft YaHei', sans-serif;
            background: #f0f2f5;
            color: #1e293b;
            padding-bottom: 0; /* 由 footer 控制 */
        }
        a { text-decoration: none; color: inherit; }

        /* ===== 顶部导航 ===== */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 56px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }
        .header h1 {
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }
        .header .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
            color: #fff;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .header .logout-btn {
            background: rgba(255,255,255,0.15);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.25);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            transition: 0.2s;
            cursor: pointer;
        }
        .header .logout-btn:hover { background: rgba(255,255,255,0.3); }

        /* ===== 汉堡菜单按钮（手机） ===== */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 4px 8px;
        }
        @media (max-width: 767px) {
            .menu-toggle { display: block; }
        }

        /* ===== 侧边栏 ===== */
        .sidebar {
            width: 240px;
            background: #ffffff;
            box-shadow: 2px 0 12px rgba(0,0,0,0.06);
            position: fixed;
            top: 56px;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 999;
            transition: transform 0.3s ease;
            padding-bottom: 20px;
            border-right: 1px solid #e2e8f0;
        }
        @media (max-width: 767px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
                box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            }
            .sidebar.open {
                transform: translateX(0);
            }
        }

        .sidebar .menu-section {
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .sidebar .menu-section-title {
            padding: 0 20px 8px;
            font-size: 11px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .sidebar .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #334155;
            font-size: 14px;
            border-left: 3px solid transparent;
            transition: all 0.2s;
            cursor: pointer;
        }
        .sidebar .menu-item:hover {
            background: #f8fafc;
            border-left-color: #667eea;
        }
        .sidebar .menu-item.active {
            background: #f0f2ff;
            border-left-color: #667eea;
            color: #667eea;
            font-weight: 600;
        }
        .sidebar .menu-item i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        /* ===== 遮罩（手机） ===== */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 56px;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.3);
            z-index: 998;
        }
        .sidebar-overlay.show {
            display: block;
        }

        /* ===== 主内容区 ===== */
        .main-content {
            margin-left: 240px;
            padding: 20px 24px;
            min-height: calc(100vh - 56px);
            margin-top: 56px;
            padding-bottom: 80px; /* 为手机底部导航留空间 */
        }
        @media (max-width: 767px) {
            .main-content {
                margin-left: 0;
                padding: 16px 14px 70px;
            }
        }

        /* ===== 卡片 ===== */
        .section-card {
            background: #fff;
            border-radius: 12px;
            padding: 24px 20px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }
        .section-card h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: #1e293b;
        }
        @media (max-width: 600px) {
            .section-card { padding: 16px 14px; }
        }

        /* ===== 表格响应式 ===== */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 0 -4px;
        }
        .table-responsive table {
            min-width: 600px;
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        .table-responsive th,
        .table-responsive td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            text-align: left;
            white-space: nowrap;
        }
        .table-responsive th {
            background: #f8fafc;
            font-weight: 600;
            color: #64748b;
        }

        /* ===== 统计卡片网格 ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .stat-card .label { font-size: 0.8rem; color: #64748b; }
        .stat-card .value { font-size: 1.5rem; font-weight: 700; color: #1e293b; }
        @media (max-width: 500px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
        }

        /* ===== 表单 ===== */
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102,126,234,0.15);
        }

        /* ===== 按钮 ===== */
        .btn {
            padding: 8px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary {
            background: #667eea;
            color: #fff;
        }
        .btn-primary:hover {
            background: #5a6fd6;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102,126,234,0.3);
        }
        .btn-sm {
            padding: 4px 12px;
            font-size: 0.8rem;
            border-radius: 4px;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
        }
        .btn-danger {
            background: #dc2626;
            color: #fff;
        }
        .btn-danger:hover { background: #b91c1c; }

        /* ===== 工具类 ===== */
        .text-center { text-align: center; }
        .text-gray-500 { color: #94a3b8; }
        .mt-2 { margin-top: 12px; }
        .mt-3 { margin-top: 16px; }
        .mt-4 { margin-top: 20px; }
        .mb-2 { margin-bottom: 12px; }
        .flex { display: flex; }
        .flex-wrap { flex-wrap: wrap; }
        .gap-2 { gap: 8px; }
        .gap-4 { gap: 16px; }
        .justify-between { justify-content: space-between; }
        .items-center { align-items: center; }

        /* ===== PWA 相关 ===== */
        .hidden { display: none; }
        @media (max-width: 767px) {
            .hidden { display: inline; }
        }
    </style>
</head>
<body>
    <!-- ===== 顶部导航 ===== -->
    <header class="header">
        <div style="display:flex;align-items:center;gap:10px;">
            <button class="menu-toggle" id="menuToggle" aria-label="切换菜单">
                <i class="fas fa-bars"></i>
            </button>
            <h1><i class="fas fa-bullhorn"></i> 推广员</h1>
        </div>
        <div class="user-info">
            <span class="user-avatar"><?= strtoupper(substr($promoter['name'] ?? 'A', 0, 1)) ?></span>
            <span class="hidden sm:inline"><?= htmlspecialchars($promoter['name'] ?? '推广员') ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> <span class="hidden sm:inline">退出</span></a>
        </div>
    </header>

    <!-- ===== 侧边栏遮罩 ===== -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ===== 侧边栏 ===== -->
    <aside class="sidebar" id="sidebar">
        <div class="menu-section">
            <div class="menu-section-title">账户</div>
            <a href="account.php" class="menu-item <?= $current_page == 'account' ? 'active' : '' ?>"><i class="fas fa-wallet"></i> 账户中心</a>
            <a href="settings.php" class="menu-item <?= $current_page == 'settings' ? 'active' : '' ?>"><i class="fas fa-cog"></i> 安全设置</a>
        </div>
        <div class="menu-section">
            <div class="menu-section-title">数据</div>
            <a href="index.php" class="menu-item <?= $current_page == 'index' ? 'active' : '' ?>"><i class="fas fa-home"></i> 数据概览</a>
            <a href="stats.php" class="menu-item <?= $current_page == 'stats' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i> 详细数据</a>
            <a href="sub_promoters.php" class="menu-item <?= $current_page == 'sub_promoters' ? 'active' : '' ?>"><i class="fas fa-users"></i> 下级推广员</a>
        </div>
        <div class="menu-section">
            <div class="menu-section-title">推广工具</div>
            <a href="qrcode.php" class="menu-item <?= $current_page == 'qrcode' ? 'active' : '' ?>"><i class="fas fa-qrcode"></i> 二维码推广</a>
            <a href="materials.php" class="menu-item <?= $current_page == 'materials' ? 'active' : '' ?>"><i class="fas fa-images"></i> 素材管理</a>
        </div>
        <div class="menu-section" style="border-bottom:none;">
            <a href="logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i> 退出登录</a>
        </div>
    </aside>

    <!-- ===== 主内容区 ===== -->
    <main class="main-content" id="mainContent">

    <script>
        // ===== 手机侧边栏切换 =====
        (function() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            function toggleSidebar() {
                sidebar.classList.toggle('open');
                overlay.classList.toggle('show');
                document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
            }

            function closeSidebar() {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
                document.body.style.overflow = '';
            }

            if (menuToggle) {
                menuToggle.addEventListener('click', toggleSidebar);
            }
            if (overlay) {
                overlay.addEventListener('click', closeSidebar);
            }
            // 点击侧边栏内链接后自动关闭（移动端）
            sidebar.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 768) {
                        closeSidebar();
                    }
                });
            });
            // 窗口大小变化时，如果宽度变大则自动关闭
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 768) {
                    closeSidebar();
                }
            });
        })();
    </script>