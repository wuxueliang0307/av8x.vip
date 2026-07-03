<?php
$page_title = '提现审核';
require 'header.php';

// 审核操作
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $pdo->prepare("UPDATE withdraw_logs SET status = 'completed' WHERE id = ?")->execute([$id]);
    // 减少推广员累计佣金
    $log = $pdo->prepare("SELECT * FROM withdraw_logs WHERE id = ?");
    $log->execute([$id]);
    $log = $log->fetch();
    if ($log) {
        $pdo->prepare("UPDATE promoters SET total_commission = total_commission - ? WHERE id = ?")->execute([$log['amount'], $log['promoter_id']]);
    }
    echo '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">提现已通过</div>';
}
if (isset($_GET['reject'])) {
    $pdo->prepare("UPDATE withdraw_logs SET status = 'rejected' WHERE id = ?")->execute([intval($_GET['reject'])]);
    echo '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">提现已拒绝</div>';
}

// 待审核
$pending = $pdo->query("SELECT w.*, p.name, p.code FROM withdraw_logs w LEFT JOIN promoters p ON w.promoter_id = p.id WHERE w.status = 'pending' ORDER BY w.id DESC")->fetchAll();
// 已审核
$reviewed = $pdo->query("SELECT w.*, p.name, p.code FROM withdraw_logs w LEFT JOIN promoters p ON w.promoter_id = p.id WHERE w.status != 'pending' ORDER BY w.id DESC LIMIT 50")->fetchAll();
?>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">💰 提现审核</h2>

    <div class="mb-8">
        <h3 class="text-lg font-semibold mb-3 text-orange-600">⏳ 待审核 (<?= count($pending) ?>)</h3>
        <?php if (empty($pending)): ?>
            <div class="text-gray-400 text-center py-8">暂无待审核提现</div>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>ID</th><th>推广员</th><th>推广码</th><th>金额</th><th>USDT地址</th><th>申请时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($pending as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['name'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['code'] ?? '-') ?></td>
                <td class="font-bold">¥<?= number_format($p['amount'], 2) ?></td>
                <td><code><?= htmlspecialchars($p['usdt_address']) ?></code></td>
                <td><?= date('Y-m-d H:i', $p['addtime']) ?></td>
                <td>
                    <a href="?approve=<?= $p['id'] ?>" class="btn-primary btn-sm" onclick="return confirm('确认通过？')">✅ 通过</a>
                    <a href="?reject=<?= $p['id'] ?>" class="bg-red-500 text-white px-3 py-1 rounded text-sm" onclick="return confirm('确认拒绝？')">❌ 拒绝</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div>
        <h3 class="text-lg font-semibold mb-3 text-gray-600">📝 审核记录</h3>
        <table class="data-table">
            <thead><tr><th>ID</th><th>推广员</th><th>金额</th><th>状态</th><th>时间</th></tr></thead>
            <tbody>
            <?php foreach ($reviewed as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><?= htmlspecialchars($r['name'] ?? '-') ?></td>
                <td>¥<?= number_format($r['amount'], 2) ?></td>
                <td><span class="badge badge-<?= $r['status'] === 'completed' ? 'active' : 'rejected' ?>"><?= $r['status'] === 'completed' ? '✅ 已通过' : '❌ 已拒绝' ?></span></td>
                <td><?= date('Y-m-d H:i', $r['addtime']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require 'footer.php'; ?>
