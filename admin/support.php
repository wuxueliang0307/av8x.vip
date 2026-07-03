<?php
$page_title = '在线客服';
require 'header.php';

// 回复工单
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $ticket_id = intval($_POST['ticket_id']);
    $reply = trim($_POST['reply_message']);
    if ($reply) {
        $pdo->prepare("UPDATE support_tickets SET reply = ?, status = 'replied', reply_time = UNIX_TIMESTAMP() WHERE id = ?")->execute([$reply, $ticket_id]);
        echo '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">回复已发送</div>';
    }
}

// 获取待处理工单
$pendingTickets = $pdo->query("SELECT * FROM support_tickets WHERE status = 'pending' ORDER BY id DESC")->fetchAll();
// 获取已回复工单
$repliedTickets = $pdo->query("SELECT * FROM support_tickets WHERE status = 'replied' ORDER BY id DESC LIMIT 30")->fetchAll();
?>

<style>
.ticket-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
.ticket-card h4 { color: #333; margin-bottom: 8px; }
.ticket-card .meta { color: #999; font-size: 13px; margin-bottom: 10px; }
.ticket-card .msg { background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 10px; color: #555; }
.ticket-card .reply-box { background: #f0fdf4; padding: 12px; border-radius: 8px; margin-bottom: 10px; border: 1px solid #bbf7d0; }
.reply-form textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; min-height: 80px; }
.reply-form textarea:focus { outline: none; border-color: #667eea; }
.btn-sm { padding: 6px 14px; font-size: 13px; border-radius: 6px; cursor: pointer; }
</style>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">💬 在线客服</h2>

    <!-- 快捷联系方式 -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl p-8 text-center">
            <i class="fab fa-telegram text-5xl mb-4"></i>
            <h3 class="text-xl font-bold mb-2">Telegram 客服</h3>
            <p class="mb-4 opacity-90">@avsvasupport</p>
            <a href="https://t.me/avsvasupport" target="_blank" class="inline-block bg-white text-blue-600 px-6 py-3 rounded-lg font-bold hover:bg-gray-100 transition">打开对话</a>
        </div>
        <div class="bg-white border rounded-xl p-8">
            <h3 class="text-lg font-bold mb-4"><i class="fas fa-clock"></i> 服务时间</h3>
            <ul class="space-y-3 text-gray-600">
                <li><i class="fas fa-check-circle text-green-500 mr-2"></i> 工作日：9:00 - 21:00</li>
                <li><i class="fas fa-check-circle text-green-500 mr-2"></i> 周末及节假日：10:00 - 18:00</li>
            </ul>
        </div>
    </div>

    <!-- 待处理工单 -->
    <div class="mb-8">
        <h3 class="text-lg font-semibold mb-3 text-orange-600">📋 待处理工单 (<?= count($pendingTickets) ?>)</h3>
        <?php if (empty($pendingTickets)): ?>
            <div class="text-gray-400 text-center py-8">暂无待处理工单</div>
        <?php else: ?>
            <?php foreach ($pendingTickets as $ticket): ?>
            <div class="ticket-card">
                <h4><?= htmlspecialchars($ticket['subject']) ?></h4>
                <div class="meta">
                    <?= htmlspecialchars($ticket['username'] ?? '匿名') ?> · 
                    <?= $ticket['user_type'] === 'advertiser' ? '广告主' : '推广员' ?> · 
                    <?= date('Y-m-d H:i', $ticket['addtime']) ?>
                </div>
                <div class="msg"><?= nl2br(htmlspecialchars($ticket['message'])) ?></div>
                <form method="post" class="reply-form">
                    <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">
                    <textarea name="reply_message" placeholder="输入回复内容..." required></textarea>
                    <button type="submit" name="reply" value="1" class="btn btn-primary btn-sm mt-2"><i class="fas fa-reply"></i> 发送回复</button>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- 已回复工单 -->
    <div>
        <h3 class="text-lg font-semibold mb-3 text-green-600">✅ 已回复工单</h3>
        <?php if (empty($repliedTickets)): ?>
            <div class="text-gray-400 text-center py-8">暂无已回复工单</div>
        <?php else: ?>
            <?php foreach ($repliedTickets as $ticket): ?>
            <div class="ticket-card">
                <h4><?= htmlspecialchars($ticket['subject']) ?></h4>
                <div class="meta"><?= htmlspecialchars($ticket['username'] ?? '匿名') ?> · <?= date('Y-m-d H:i', $ticket['addtime']) ?></div>
                <div class="msg"><?= nl2br(htmlspecialchars($ticket['message'])) ?></div>
                <div class="reply-box">
                    <strong>📝 回复：</strong> <?= nl2br(htmlspecialchars($ticket['reply'])) ?>
                    <div class="meta" style="margin-top:4px;">回复于 <?= date('Y-m-d H:i', $ticket['reply_time']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require 'footer.php'; ?>
