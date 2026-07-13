<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../config.php';

$page_title = '推广员审核';
include 'header.php';

// 处理审核操作
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    if ($action === 'approve') {
        $pdo->prepare("UPDATE promoters SET review_status = 1 WHERE id = ?")->execute([$id]);
        $msg = '✅ 已通过审核';
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE promoters SET review_status = 2 WHERE id = ?")->execute([$id]);
        $msg = '❌ 已拒绝该申请';
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM promoters WHERE id = ?")->execute([$id]);
        $msg = '🗑️ 已删除该记录';
    }
    header('Location: promoter_review.php?msg=' . urlencode($msg));
    exit;
}

// 获取待审核列表
$pending = $pdo->query("SELECT p.*, u.name as parent_name FROM promoters p LEFT JOIN promoters u ON p.parent_id = u.id WHERE p.review_status = 0 ORDER BY p.addtime DESC")->fetchAll();

// 获取已审核列表
$reviewed = $pdo->query("SELECT p.*, u.name as parent_name FROM promoters p LEFT JOIN promoters u ON p.parent_id = u.id WHERE p.review_status IN (1,2) ORDER BY p.addtime DESC LIMIT 50")->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<style>
    .section-card { background: #fff; border-radius: 12px; padding: 24px; margin-bottom: 20px; border: 1px solid #e2e8f0; }
    .table-box { overflow-x: auto; }
    .table-box table { width: 100%; border-collapse: collapse; }
    .table-box th, .table-box td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; text-align: left; }
    .table-box th { background: #f8fafc; font-weight: 600; color: #64748b; }
    .badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 0.8rem; }
    .badge-pending { background: #fef3c7; color: #92400e; }
    .badge-approved { background: #d4edda; color: #155724; }
    .badge-rejected { background: #f8d7da; color: #721c24; }
    .btn { padding: 4px 12px; border-radius: 4px; border: none; cursor: pointer; font-size: 0.8rem; }
    .btn-success { background: #16a34a; color: #fff; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-secondary { background: #6b7280; color: #fff; }
</style>

<div class="section-card">
    <h3>⏳ 待审核推广员</h3>
    <?php if ($msg): ?><div style="padding:10px;border-radius:6px;background:#e0f2fe;color:#0369a1;margin-bottom:12px;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if (empty($pending)): ?>
        <p style="color:#64748b;">暂无待审核的推广员</p>
    <?php else: ?>
        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>名称</th>
                        <th>推广码</th>
                        <th>上级推广员</th>
                        <th>佣金比例</th>
                        <th>申请时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td><?= htmlspecialchars($p['name']) ?></td>
                        <td><strong><?= htmlspecialchars($p['code']) ?></strong></td>
                        <td><?= htmlspecialchars($p['parent_name'] ?? '-') ?></td>
                        <td><?= $p['commission'] ?>%</td>
                        <td><?= date('Y-m-d H:i', $p['addtime']) ?></td>
                        <td>
                            <a href="?action=approve&id=<?= $p['id'] ?>" class="btn btn-success" onclick="return confirm('确认通过审核吗？')">✅ 通过</a>
                            <a href="?action=reject&id=<?= $p['id'] ?>" class="btn btn-danger" onclick="return confirm('确认拒绝吗？')">❌ 拒绝</a>
                            <a href="?action=delete&id=<?= $p['id'] ?>" class="btn btn-secondary" onclick="return confirm('确定删除此记录吗？')">🗑️ 删除</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="section-card">
    <h3>📋 已审核记录</h3>
    <?php if (empty($reviewed)): ?>
        <p style="color:#64748b;">暂无已审核记录</p>
    <?php else: ?>
        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>名称</th>
                        <th>推广码</th>
                        <th>状态</th>
                        <th>审核时间</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviewed as $p): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td><?= htmlspecialchars($p['name']) ?></td>
                        <td><?= htmlspecialchars($p['code']) ?></td>
                        <td><span class="badge <?= $p['review_status'] == 1 ? 'badge-approved' : 'badge-rejected' ?>"><?= $p['review_status'] == 1 ? '✅ 已通过' : '❌ 已拒绝' ?></span></td>
                        <td><?= date('Y-m-d H:i', $p['addtime']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>