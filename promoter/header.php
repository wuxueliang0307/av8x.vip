<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
$promoter = promoterAuth();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? '推广员后台' ?> - AVSVA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; padding: 0 30px; display: flex; justify-content: space-between;
            align-items: center; height: 60px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
        }
        .header h1 { font-size: 20px; display: flex; align-items: center; gap: 10px; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-avatar { width: 36px; height: 36px; border-radius: 50%; background: white; display: flex; align-items: center; justify-content: center; color: #667eea; font-weight: bold; font-size: 14px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3); padding: 8px 16px; border-radius: 6px; font-size: 13px; text-decoration: none; transition: all 0.3s; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        .container { display: flex; margin-top: 60px; min-height: calc(100vh - 60px); }
        .sidebar {
            width: 240px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            position: fixed; top: 60px; left: 0; bottom: 0; overflow-y: auto; z-index: 100;
        }
        .menu-section { padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
        .menu-section-title { padding: 10px 20px; font-size: 11px; color: #999; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .menu-item {
            padding: 12px 20px; color: #333; cursor: pointer; display: flex; align-items: center; gap: 12px;
            border-left: 3px solid transparent; font-size: 14px; text-decoration: none; transition: all 0.3s;
        }
        .menu-item:hover { background: #f8f9fa; border-left-color: #667eea; }
        .menu-item.active { background: #f0f2ff; border-left-color: #667eea; color: #667eea; font-weight: 600; }
        .menu-item i { width: 20px; text-align: center; font-size: 16px; }
        .main-content { flex: 1; margin-left: 240px; padding: 25px; min-height: calc(100vh - 60px); }
        .card { background: white; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; }
        .card-header h3 { font-size: 16px; color: #333; display: flex; align-items: center; gap: 8px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); display: flex; align-items: center; gap: 15px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
        .stat-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
        .stat-icon.purple { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
        .stat-content h3 { font-size: 26px; color: #333; }
        .stat-content p { color: #666; font-size: 13px; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; font-weight: 500; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4); }
        .form-group { margin-bottom: 1rem; }
        .form-group label { font-weight: 600; display: block; margin-bottom: 4px; }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 14px 12px; text-align: left; border-bottom: 1px solid #f0f0f0; }
        .data-table th { background: #f8f9fa; color: #333; font-weight: 600; font-size: 13px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        @media (max-width: 768px) { .sidebar { width: 60px; } .sidebar .menu-item span, .sidebar .menu-section-title { display: none; } .main-content { margin-left: 60px; } }
    </style>
</head>
<body>
<div class="header">
    <h1><i class="fas fa-bullhorn"></i> 推广员后台</h1>
    <div class="user-info">
        <div class="user-avatar"><?= strtoupper(substr($promoter['name'] ?? 'A', 0, 1)) ?></div>
        <span><?= htmlspecialchars($promoter['name'] ?? '推广员') ?> (<?= htmlspecialchars($promoter['code'] ?? '') ?>)</span>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> 退出</a>
    </div>
</div>
<div class="container">
    <div class="sidebar">
        <div class="menu-section">
            <div class="menu-section-title">账户</div>
            <a href="account.php" class="menu-item <?= $current_page == 'account' ? 'active' : '' ?>"><i class="fas fa-wallet"></i><span>账户中心</span></a>
            <a href="settings.php" class="menu-item <?= $current_page == 'settings' ? 'active' : '' ?>"><i class="fas fa-cog"></i><span>安全设置</span></a>
        </div>
        <div class="menu-section">
            <div class="menu-section-title">数据</div>
            <a href="index.php" class="menu-item <?= $current_page == 'index' ? 'active' : '' ?>"><i class="fas fa-home"></i><span>数据概览</span></a>
            <a href="stats.php" class="menu-item <?= $current_page == 'stats' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i><span>详细数据</span></a>
            <a href="sub_promoters.php" class="menu-item <?= $current_page == 'sub_promoters' ? 'active' : '' ?>"><i class="fas fa-users"></i><span>下级推广员</span></a>
        </div>
        <div class="menu-section">
            <div class="menu-section-title">推广工具</div>
            <a href="qrcode.php" class="menu-item <?= $current_page == 'qrcode' ? 'active' : '' ?>"><i class="fas fa-qrcode"></i><span>二维码推广</span></a>
        </div>
        <div class="menu-section">
            <a href="logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i><span>退出登录</span></a>
        </div>
    </div>
    <div class="main-content">
