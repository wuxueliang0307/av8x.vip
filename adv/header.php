<?php
require_once __DIR__ . '/config.php';
$advertiser = advertiserAuth();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? '广告主后台' ?> - AVSVA</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="header">
    <h1><i class="fas fa-ad"></i> 广告系统管理平台</h1>
    <div class="user-info">
        <div class="user-avatar"><?= strtoupper(substr($advertiser['username'] ?? 'A', 0, 1)) ?></div>
        <span><?= htmlspecialchars($advertiser['username'] ?? '广告主') ?></span>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> 退出</a>
    </div>
</div>
<div class="container">
    <div class="sidebar">
        <!-- 概览 -->
        <div class="menu-section">
            <div class="menu-section-title">概览</div>
            <a href="index.php" class="menu-item <?= $current_page == 'index' ? 'active' : '' ?>">
                <i class="fas fa-home"></i><span>数据概览</span>
            </a>
        </div>
        
        <!-- 广告管理 -->
        <div class="menu-section">
            <div class="menu-section-title">广告管理</div>
            <a href="ads.php" class="menu-item <?= $current_page == 'ads' ? 'active' : '' ?>">
                <i class="fas fa-bullhorn"></i><span>我的广告</span>
            </a>
            <a href="create_ad.php" class="menu-item <?= $current_page == 'create_ad' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i><span>创建广告</span>
            </a>
        </div>
        
        <!-- 数据分析 -->
        <div class="menu-section">
            <div class="menu-section-title">数据分析</div>
            <a href="analytics.php" class="menu-item <?= $current_page == 'analytics' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i><span>数据分析</span>
            </a>
        </div>
        
        <!-- 财务中心 -->
        <div class="menu-section">
            <div class="menu-section-title">财务中心</div>
            <a href="recharge.php" class="menu-item <?= $current_page == 'recharge' ? 'active' : '' ?>">
                <i class="fas fa-wallet"></i><span>账户余额</span>
            </a>
            <a href="finance.php" class="menu-item <?= $current_page == 'finance' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i><span>消费明细</span>
            </a>
        </div>
        
        <!-- 工具中心 -->
        <div class="menu-section">
            <div class="menu-section-title">工具中心</div>
            <a href="materials.php" class="menu-item <?= $current_page == 'materials' ? 'active' : '' ?>">
                <i class="fas fa-images"></i><span>素材库</span>
            </a>
        </div>
        
        <!-- 账户安全 -->
        <div class="menu-section">
            <div class="menu-section-title">账户安全</div>
            <a href="security.php" class="menu-item <?= $current_page == 'security' ? 'active' : '' ?>">
                <i class="fas fa-shield-alt"></i><span>安全设置</span>
            </a>
        </div>
        
        <!-- 客服支持 -->
        <div class="menu-section">
            <div class="menu-section-title">客服支持</div>
            <a href="support.php" class="menu-item <?= $current_page == 'support' ? 'active' : '' ?>">
                <i class="fas fa-headset"></i><span>联系客服</span>
            </a>
        </div>
    </div>
    <div class="main-content">