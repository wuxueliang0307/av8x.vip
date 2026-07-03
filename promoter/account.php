<?php
$page_title = '账户中心';
require __DIR__ . '/header.php';

$msg = '';
$error = '';

// 获取当前推广员完整数据
$stmt = $pdo->prepare("SELECT * FROM promoters WHERE id = ?");
$stmt->execute([$promoter['id']]);
$currentData = $stmt->fetch() ?: [];

// ========== 绑定/修改 USDT 地址 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bind_usdt'])) {
    $usdtAddress = trim($_POST['usdt_address'] ?? '');
    if (strlen($usdtAddress) > 10) {
        $pdo->prepare("UPDATE promoters SET usdt_address = ?, usdt_verified = 0 WHERE id = ?")->execute([$usdtAddress, $promoter['id']]);
        $msg = 'USDT地址已保存';
    } else {
        $error = '请输入有效的USDT地址';
    }
}

// ========== 提交提现申请 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $amount = floatval($_POST['withdraw_amount'] ?? 0);
    $usdtAddress = trim($_POST['withdraw_address'] ?? $currentData['usdt_address']);
    
    if (empty($usdtAddress)) {
        $error = '请先绑定USDT提现地址';
    } elseif ($amount < 10) {
        $error = '最低提现金额为 ¥10';
    } elseif ($amount > $currentData['total_commission']) {
        $error = '可提现余额不足';
    } else {
        $stmt = $pdo->prepare("INSERT INTO withdraw_logs (promoter_id, amount, usdt_address, status, addtime) VALUES (?, ?, ?, 'pending', UNIX_TIMESTAMP())");
        $stmt->execute([$promoter['id'], $amount, $usdtAddress]);
        $msg = '提现申请已提交，等待审核';
    }
}

// 获取提现记录
$withdraws = $pdo->prepare("SELECT * FROM withdraw_logs WHERE promoter_id = ? ORDER BY id DESC LIMIT 20");
$withdraws->execute([$promoter['id']]);
$withdraws = $withdraws->fetchAll();

// 佣金收入明细（广告点击产生的佣金）
$commissionLogs = $pdo->prepare("
    SELECT a.id, a.ad_title, a.addtime, 
           ROUND((SELECT value FROM site_settings WHERE `key`='ad_click_commission') * (? / 100), 4) as amount
    FROM ad_clicks a 
    WHERE (a.share_code = ? OR a.promoter_code = ?) 
    ORDER BY a.id DESC LIMIT 50
");
$commissionLogs->execute([$currentData['commission'], $promoter['code'], $promoter['code']]);
$commissionLogs = $commissionLogs->fetchAll();

// 累计佣金和已提现金额
$totalCommission = $currentData['total_commission'] ?? 0;
$totalWithdrawn = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM withdraw_logs WHERE promoter_id = ? AND status = 'completed'");
$totalWithdrawn->execute([$promoter['id']]);
$totalWithdrawn = $totalWithdrawn->fetchColumn();
$availableBalance = $totalCommission - $totalWithdrawn;
?>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- 资产概览 -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-coins"></i></div>
        <div class="stat-content"><h3>¥<?= number_format($totalCommission, 2) ?></h3><p>累计佣金</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-content"><h3>¥<?= number_format($totalWithdrawn, 2) ?></h3><p>已提现</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-wallet"></i></div>
        <div class="stat-content"><h3>¥<?= number_format($availableBalance, 2) ?></h3><p>可提现余额</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-link"></i></div>
        <div class="stat-content"><h3><?= !empty($currentData['usdt_address']) ? '✅ 已绑定' : '❌ 未绑定' ?></h3><p>USDT地址</p></div>
    </div>
</div>

<!-- 资金明细 -->
<div class="card">
    <div class="card-header"><h3><i class="fas fa-list-alt"></i> 资金明细</h3></div>
    <table class="data-table">
        <thead><tr><th>时间</th><th>类型</th><th>金额</th><th>说明</th></tr></thead>
        <tbody>
        <!-- 佣金收入 -->
        <?php foreach ($commissionLogs as $log): ?>
        <tr>
            <td><?= date('Y-m-d H:i', $log['addtime']) ?></td>
            <td><span class="badge badge-active">佣金收入</span></td>
            <td style="color:#16a34a;">+¥<?= number_format($log['amount'], 4) ?></td>
            <td>广告点击: <?= htmlspecialchars(mb_substr($log['ad_title'] ?? '-', 0, 30)) ?></td>
        </tr>
        <?php endforeach; ?>
        <!-- 提现记录 -->
        <?php foreach ($withdraws as $w): ?>
        <tr>
            <td><?= date('Y-m-d H:i', $w['addtime']) ?></td>
            <td><span class="badge badge-<?= $w['status'] === 'completed' ? 'active' : 'pending' ?>"><?= $w['status'] === 'completed' ? '提现成功' : '提现处理中' ?></span></td>
            <td style="color:#dc2626;">-¥<?= number_format($w['amount'], 2) ?></td>
            <td>USDT提现: <?= htmlspecialchars(substr($w['usdt_address'], 0, 10)) ?>...</td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($commissionLogs) && empty($withdraws)): ?>
        <tr><td colspan="4" style="text-align:center;color:#999;padding:40px;">暂无资金记录</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- 绑定 USDT 地址 -->
<div class="card">
    <?php $fc = $pdo->query("SELECT * FROM finance_config LIMIT 1")->fetch(); ?>
    <?php if (!empty($fc["usdt_address"])): ?>
    <div class="card" style="background:#f0fdf4;border:1px solid #bbf7d0;">
        <h3 style="color:#16a34a;"><i class="fas fa-info-circle"></i> 平台收款信息</h3>
        <p style="color:#555;">请使用 <strong>TRC20</strong> 网络向以下地址转账后提交工单</p>
        <code style="background:#fff;padding:8px;border-radius:4px;display:block;margin:8px 0;"><?= htmlspecialchars($fc["usdt_address"]) ?></code>
        <p style="color:#dc2626;font-size:12px;"><i class="fas fa-exclamation-triangle"></i> 仅支持 TRC20，转错概不负责</p>
    </div>
    <?php endif; ?>

    <div class="card-header"><h3><i class="fas fa-link"></i> 绑定 USDT 提现地址 (TRC20)</h3></div>
    <form method="post">
        <div class="form-group">
            <label>USDT-TRC20 地址</label>
            <input type="text" name="usdt_address" class="form-control" value="<?= htmlspecialchars($currentData['usdt_address'] ?? '') ?>" placeholder="请输入您的TRC20地址">
        </div>
        <button type="submit" name="bind_usdt" value="1" class="btn btn-primary"><i class="fas fa-save"></i> 保存地址</button>
    </form>
</div>

<!-- 提现申请 -->
<div class="card">
    <div class="card-header"><h3><i class="fas fa-money-bill-wave"></i> 申请提现</h3></div>
    <form method="post">
        <div class="form-group">
            <label>提现金额 (最低 ¥10，可提现 ¥<?= number_format($availableBalance, 2) ?>)</label>
            <input type="number" name="withdraw_amount" class="form-control" min="10" step="0.01" placeholder="输入提现金额">
        </div>
        <button type="submit" name="withdraw" value="1" class="btn btn-primary"><i class="fas fa-paper-plane"></i> 提交提现申请</button>
    </form>
</div>

<?php require __DIR__ . '/footer.php'; ?>
