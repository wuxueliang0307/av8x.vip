<?php
$page_title = '财务中心';
require 'header.php';

$stmt = $pdo->query("SELECT * FROM finance_config ORDER BY id DESC LIMIT 1");
$financeConfig = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_config'])) {
    $usdt_address = trim($_POST['usdt_address'] ?? '');
    $min_withdraw = floatval($_POST['min_withdraw'] ?? 10);
    $withdraw_fee = floatval($_POST['withdraw_fee'] ?? 0);
    $bot_token = trim($_POST['bot_token'] ?? '');
    $admin_chat_id = trim($_POST['admin_chat_id'] ?? '');

    $stmt = $pdo->prepare("UPDATE finance_config SET usdt_address = ?, min_withdraw = ?, withdraw_fee = ?, bot_token = ?, admin_chat_id = ?, updated_at = UNIX_TIMESTAMP() WHERE id = ?");
    $stmt->execute([$usdt_address, $min_withdraw, $withdraw_fee, $bot_token, $admin_chat_id, $financeConfig['id']]);
    
    echo '<div class="alert alert-success">配置已保存，将在广告主充值页和推广员提现页展示</div>';
    
    $stmt = $pdo->query("SELECT * FROM finance_config ORDER BY id DESC LIMIT 1");
    $financeConfig = $stmt->fetch();
}

// 资金明细
$type = $_GET['type'] ?? '';
$category = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where = "WHERE 1=1";
$params = [];
if ($type) { $where .= " AND type = ?"; $params[] = $type; }
if ($category) { $where .= " AND category = ?"; $params[] = $category; }
if ($date_from) { $where .= " AND addtime >= ?"; $params[] = strtotime($date_from); }
if ($date_to) { $where .= " AND addtime <= ?"; $params[] = strtotime($date_to . ' 23:59:59'); }

$stmt = $pdo->prepare("SELECT * FROM fund_logs $where ORDER BY id DESC LIMIT 100");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$totalIncome = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fund_logs WHERE type = 'income'")->fetchColumn();
$totalExpense = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fund_logs WHERE type = 'expense'")->fetchColumn();
$todayIncome = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fund_logs WHERE type = 'income' AND FROM_UNIXTIME(addtime, '%Y-%m-%d') = CURDATE()")->fetchColumn();
?>

<style>
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 25px; }
.stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); display: flex; align-items: center; gap: 15px; }
.stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
.stat-icon.green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
.stat-icon.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
.stat-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
.stat-content h3 { font-size: 26px; color: #333; }
.stat-content p { color: #666; font-size: 13px; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; }
.btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; }
.alert-success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #f0f0f0; }
.data-table th { background: #f8f9fa; font-weight: 600; }
.badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; }
.badge-income { background: #d4edda; color: #155724; }
.badge-expense { background: #f8d7da; color: #721c24; }
@media (max-width: 768px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">💰 财务中心</h2>
    <p class="text-gray-500 mb-4">配置 USDT 收款信息，此信息将展示在广告主充值页和推广员提现页</p>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-arrow-down"></i></div>
            <div class="stat-content"><h3>¥<?= number_format($totalIncome, 2) ?></h3><p>总收入</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-arrow-up"></i></div>
            <div class="stat-content"><h3>¥<?= number_format($totalExpense, 2) ?></h3><p>总支出</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-content"><h3>¥<?= number_format($todayIncome, 2) ?></h3><p>今日收入</p></div>
        </div>
    </div>

    <!-- USDT 收款配置 + Telegram Bot 配置 -->
    <div class="card">
        <div class="card-header"><h3><i class="fas fa-cog"></i> 系统配置</h3></div>
        <form method="post">
            <div class="form-group">
                <label>USDT-TRC20 收款地址</label>
                <input type="text" name="usdt_address" class="form-control" value="<?= htmlspecialchars($financeConfig['usdt_address'] ?? '') ?>">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="form-group"><label>最低提现金额 (元)</label><input type="number" name="min_withdraw" class="form-control" value="<?= $financeConfig['min_withdraw'] ?? 10 ?>" min="1"></div>
                <div class="form-group"><label>提现手续费 (%)</label><input type="number" name="withdraw_fee" class="form-control" value="<?= $financeConfig['withdraw_fee'] ?? 0 ?>" min="0" max="100"></div>
            </div>
            <hr style="margin:20px 0;">
            <h3><i class="fab fa-telegram"></i> Telegram 机器人配置</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="form-group"><label>Bot Token</label><input type="text" name="bot_token" class="form-control" value="<?= htmlspecialchars($financeConfig['bot_token'] ?? '') ?>"></div>
                <div class="form-group"><label>管理员 Chat ID</label><input type="text" name="admin_chat_id" class="form-control" value="<?= htmlspecialchars($financeConfig['admin_chat_id'] ?? '') ?>"><p style="font-size:12px;color:#666;">获取方式：向机器人发送 /start，然后访问 https://api.telegram.org/bot&lt;你的token&gt;/getUpdates 查看 chat.id</p></div>
            </div>
            <button type="submit" name="save_config" value="1" class="btn btn-primary mt-4"><i class="fas fa-save"></i> 保存配置</button>
        </form>
    </div>

    <!-- 资金明细 -->
    <div class="card">
        <div class="card-header"><h3><i class="fas fa-list-alt"></i> 资金明细</h3></div>
        <form method="get" class="flex flex-wrap gap-3 mb-4 items-end">
            <div><select name="type" class="form-control"><option value="">全部类型</option><option value="income">收入</option><option value="expense">支出</option></select></div>
            <div><input type="date" name="date_from" class="form-control" value="<?= $date_from ?>"></div>
            <div><input type="date" name="date_to" class="form-control" value="<?= $date_to ?>"></div>
            <button type="submit" class="btn btn-primary">🔍 筛选</button>
            <a href="finance.php" class="btn btn-primary" style="background:#6b7280;">🔄 重置</a>
        </form>
        <table class="data-table">
            <thead><tr><th>ID</th><th>类型</th><th>金额</th><th>说明</th><th>时间</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
            <tr>
                <td><?= $log['id'] ?></td>
                <td><span class="badge badge-<?= $log['type'] === 'income' ? 'income' : 'expense' ?>"><?= $log['type'] === 'income' ? '收入' : '支出' ?></span></td>
                <td style="color:<?= $log['type'] === 'income' ? '#16a34a' : '#dc2626' ?>"><?= $log['type'] === 'income' ? '+' : '-' ?>¥<?= number_format($log['amount'], 2) ?></td>
                <td><?= htmlspecialchars($log['note']) ?></td>
                <td><?= date('Y-m-d H:i', $log['addtime']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require 'footer.php'; ?>
