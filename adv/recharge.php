<?php
$page_title = '充值中心';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

$stmt = $pdo->query("SELECT usdt_address FROM finance_config ORDER BY id DESC LIMIT 1");
$finance = $stmt->fetch();
$usdtAddress = $finance["usdt_address"] ?? "TDiQ7aipeTT6G4vREsEPpDdS5RaZMivdeF";

$msg = ""; $error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["amount"])) {
    $amount = floatval($_POST["amount"] ?? 0);
    if ($amount >= 100) {
        $stmt = $pdo->prepare("INSERT INTO recharge_logs (advertiser_id, amount, method, status, addtime) VALUES (?, ?, 'usdt', 'pending', UNIX_TIMESTAMP())");
        $stmt->execute([$advertiser["id"], $amount]);
        $msg = '<div class="alert alert-success">充值申请已提交，请联系客服确认</div>';
    } else {
        $error = '<div class="alert alert-error">最低充值金额 ¥100</div>';
    }
}

$logs = $pdo->prepare("SELECT * FROM recharge_logs WHERE advertiser_id = ? ORDER BY id DESC LIMIT 10");
$logs->execute([$advertiser["id"]]);
$logs = $logs->fetchAll();

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>充值中心</h2>
    <p>当前余额：<strong style="font-size:24px;color:#667eea;">¥<?= number_format($advertiser["balance"], 2) ?></strong></p>
</div>

<?= $msg ?><?= $error ?>

<!-- 统计卡片 -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-wallet"></i></div>
        <div class="stat-content">
            <h3>¥<?= number_format($advertiser["balance"], 2) ?></h3>
            <p>可用余额</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-history"></i></div>
        <div class="stat-content">
            <h3><?= count($logs) ?></h3>
            <p>充值记录</p>
        </div>
    </div>
</div>

<!-- USDT 地址卡片 -->
<div class="card" style="margin-bottom:20px;background:#f8faff;border:1px solid #dbeafe;">
    <div class="card-header"><h3 style="color:#1e40af;"><i class="fas fa-qrcode"></i> USDT-TRC20 收款地址</h3></div>
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
        <div id="qrCode" style="width:160px;height:160px;background:white;padding:10px;border:1px solid #ddd;border-radius:8px;"></div>
        <div style="flex:1;">
            <p><strong>收款地址：</strong></p>
            <code style="background:#f0f0f0;padding:10px;display:block;border-radius:6px;word-break:break-all;"><?= htmlspecialchars($usdtAddress) ?></code>
            <div style="margin-top:12px;background:#fef2f2;border:1px solid #fecaca;padding:12px;border-radius:8px;color:#991b1b;">
                <p><i class="fas fa-exclamation-triangle"></i> <strong>重要提示：</strong></p>
                <ul style="margin:8px 0 0 20px;">
                    <li>请仔细核对收款地址，仅支持 <strong>TRC20</strong> 网络</li>
                    <li>充值后请务必联系 <strong>Telegram 客服</strong> 进行确认，以确保到账</li>
                    <li>转错网络或地址将无法找回，请谨慎操作！</li>
                </ul>
                <p style="margin-top:8px;">客服 Telegram：<a href="https://t.me/xxoowebmasterbot" target="_blank">@xxoowebmasterbot</a></p>
            </div>
        </div>
    </div>
</div>

<!-- 快速充值表单 -->
<div class="card">
    <div class="card-header"><h3><i class="fas fa-coins"></i> 快速充值</h3></div>
    <form method="post">
        <div class="form-group">
            <label>充值金额 (最低 ¥100)</label>
            <input type="number" name="amount" min="100" step="0.01" required class="form-control" placeholder="请输入充值金额">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> 提交充值申请</button>
    </form>
</div>

<!-- 充值记录 -->
<div class="card">
    <div class="card-header"><h3><i class="fas fa-history"></i> 充值记录</h3></div>
    <div class="data-table">
        <table>
            <thead>
                <tr>
                    <th>金额</th>
                    <th>状态</th>
                    <th>时间</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td>¥<?= number_format($log["amount"], 2) ?></td>
                    <td>
                        <span class="badge badge-<?= $log["status"] == 'completed' ? 'active' : 'pending' ?>">
                            <?= $log["status"] == "completed" ? "已完成" : "待审核" ?>
                        </span>
                    </td>
                    <td><?= date("Y-m-d H:i", $log["addtime"]) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="3" class="empty-state">暂无充值记录</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="/assets/js/qrcode.min.js"></script>
<script>
new QRCode(document.getElementById("qrCode"), {
    text: "<?= htmlspecialchars($usdtAddress) ?>",
    width: 140,
    height: 140,
    correctLevel: QRCode.CorrectLevel.M
});
</script>

<style>
.alert { padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
.alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
</style>

<?php require __DIR__ . '/footer.php'; ?>