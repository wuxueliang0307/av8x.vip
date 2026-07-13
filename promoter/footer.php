<?php
// 获取当前页面文件名（用于高亮底部导航）
$current_file = basename($_SERVER['PHP_SELF']);
?>
    </main> <!-- 关闭主内容区 -->

    <!-- ===== 移动端底部导航栏 ===== -->
    <style>
        .mobile-bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            z-index: 999;
            padding: 4px 0 env(safe-area-inset-bottom, 8px) 0;
            box-shadow: 0 -2px 8px rgba(0,0,0,0.06);
        }
        .mobile-bottom-nav .nav-list {
            display: flex;
            justify-content: space-around;
            align-items: center;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .mobile-bottom-nav .nav-item {
            text-align: center;
            flex: 1;
            padding: 4px 0;
        }
        .mobile-bottom-nav .nav-item a {
            text-decoration: none;
            color: #94a3b8;
            font-size: 0.6rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            transition: color 0.2s;
        }
        .mobile-bottom-nav .nav-item a i {
            font-size: 1.4rem;
            transition: color 0.2s;
        }
        .mobile-bottom-nav .nav-item a.active {
            color: #667eea;
        }
        .mobile-bottom-nav .nav-item a.active i {
            color: #667eea;
        }
        .mobile-bottom-nav .nav-item a:hover {
            color: #667eea;
        }
        .mobile-bottom-nav .nav-item a span {
            line-height: 1.2;
        }

        /* 桌面端隐藏 */
        @media (max-width: 767px) {
            .mobile-bottom-nav {
                display: block;
            }
            body {
                padding-bottom: 62px;
            }
        }
        @media (min-width: 768px) {
            .mobile-bottom-nav {
                display: none !important;
            }
            body {
                padding-bottom: 0;
            }
        }
    </style>

    <nav class="mobile-bottom-nav">
        <ul class="nav-list">
            <!-- 账户中心 -->
            <li class="nav-item">
                <a href="account.php" class="<?= $current_file == 'account.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-circle"></i>
                    <span>账户中心</span>
                </a>
            </li>
            <!-- 我的推广 -->
            <li class="nav-item">
                <a href="qrcode.php" class="<?= $current_file == 'qrcode.php' ? 'active' : '' ?>">
                    <i class="fas fa-qrcode"></i>
                    <span>我的推广</span>
                </a>
            </li>
            <!-- 设置 -->
            <li class="nav-item">
                <a href="settings.php" class="<?= $current_file == 'settings.php' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i>
                    <span>设置</span>
                </a>
            </li>
            <!-- 数据中心 -->
            <li class="nav-item">
                <a href="stats.php" class="<?= $current_file == 'stats.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>数据中心</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- ===== 页脚版权信息（可选） ===== -->
    <div style="text-align:center;font-size:0.7rem;color:#94a3b8;padding:8px 0 4px;display:none;" id="footerCopyright">
        © <?= date('Y') ?> AV8X · 推广员系统
    </div>

    <script>
        // 在手机端显示版权（可选）
        if (window.innerWidth < 768) {
            document.getElementById('footerCopyright').style.display = 'block';
        }
    </script>

</body>
</html>