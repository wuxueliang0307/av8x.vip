<?php
$page_title = '联系客服';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

$msg = ""; $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($subject && $message) {
        $stmt = $pdo->prepare("INSERT INTO support_tickets (user_type, user_id, username, subject, message, status, addtime) VALUES ('advertiser', ?, ?, ?, ?, 'pending', UNIX_TIMESTAMP())");
        $stmt->execute([$advertiser['id'], $advertiser['username'], $subject, $message]);
        $msg = '<div class="alert alert-success">工单已提交，客服会尽快回复您</div>';
    } else {
        $error = '<div class="alert alert-error">请填写完整信息</div>';
    }
}

$tickets = $pdo->prepare("SELECT * FROM support_tickets WHERE user_type = 'advertiser' AND user_id = ? ORDER BY id DESC LIMIT 20");
$tickets->execute([$advertiser['id']]);
$tickets = $tickets->fetchAll();

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>联系客服</h2>
    <p>遇到问题？联系我们的客服团队</p>
</div>

<div style="display: flex; justify-content: center; margin: 40px 0;">
    <a href="https://t.me/avsva_support_bot" target="_blank" class="stat-card" style="cursor: pointer; max-width: 400px; width: 100%; text-decoration: none; color: inherit;">
        <div class="stat-icon" style="background: linear-gradient(135deg, #0088cc, #006699);"><i class="fab fa-telegram" style="font-size: 36px;"></i></div>
        <div class="stat-content" style="text-align: center;">
            <h3 style="font-size: 24px;">@avsva_support_bot</h3>
            <p>点击联系 Telegram 客服</p>
        </div>
    </a>
</div>

<?= $msg ?><?= $error ?>

<div class="card">
    <div class="card-header"><h3><i class="fas fa-ticket-alt"></i> 提交工单</h3></div>
    <form method="post">
        <div class="form-group"><label>问题主题 *</label><input type="text" name="subject" required></div>
        <div class="form-group"><label>详细描述 *</label><textarea name="message" rows="4" required></textarea></div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> 提交工单</button>
    </form>
</div>

<div class="card">
    <div class="card-header"><h3><i class="fas fa-history"></i> 我的工单</h3></div>
    <div class="data-table">
        <table>
            <thead><tr><th>主题</th><th>状态</th><th>时间</th><th>回复</th></tr></thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><?= htmlspecialchars($t['subject']) ?></td>
                    <td><span class="badge badge-<?= $t['status'] == 'replied' ? 'active' : 'pending' ?>"><?= $t['status'] == 'replied' ? '已回复' : '处理中' ?></span></td>
                    <td><?= date('Y-m-d H:i', $t['addtime']) ?></td>
                    <td><?= $t['reply'] ? nl2br(htmlspecialchars($t['reply'])) : '暂无回复' ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tickets)): ?>
                    <tr><td colspan="4" class="empty-state">暂无工单</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>