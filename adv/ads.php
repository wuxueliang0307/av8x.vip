<?php
$page_title = '我的广告';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

// 获取当前广告主的广告
$ads = $pdo->prepare("SELECT * FROM ads WHERE advertiser_id = ? ORDER BY id DESC");
$ads->execute([$advertiser["id"]]);
$ads = $ads->fetchAll();

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>广告管理</h2>
    <p>管理所有广告投放计划</p>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list"></i> 广告列表</h3>
        <a href="create_ad.php" class="btn btn-primary"><i class="fas fa-plus"></i> 创建广告</a>
    </div>
    <div class="data-table">
        <table>
            <thead>
                <tr>
                    <th>广告名称</th>
                    <th>类型</th>
                    <th>预算/消费</th>
                    <th>曝光/点击</th>
                    <th>状态</th>
                    <th>提交时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ads)): ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            <i class="fas fa-bullhorn" style="font-size:64px;opacity:0.3;display:block;margin-bottom:20px;"></i>
                            <h3>暂无广告</h3>
                            <p>点击上方按钮创建您的第一个广告</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ads as $ad): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($ad["title"]) ?></strong>
                            <?php if (!empty($ad["description"])): ?>
                                <br><small style="color:#666;"><?= htmlspecialchars(mb_substr($ad["description"], 0, 30)) ?>...</small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-pending"><?= htmlspecialchars($ad["type"]) ?></span></td>
                        <td>
                            <div>预算: ¥<?= number_format($ad["budget"] ?? 0, 2) ?></div>
                            <div style="color:#666;font-size:12px;">消费: ¥<?= number_format($ad["spent"] ?? 0, 2) ?></div>
                        </td>
                        <td>
                            <div>曝光: <?= number_format($ad["impressions"] ?? 0) ?></div>
                            <div style="color:#666;font-size:12px;">点击: <?= number_format($ad["clicks"] ?? 0) ?></div>
                        </td>
                        <td>
                            <?php
                            $status = $ad["status"] ?? 'pending';
                            $statusText = [
                                'pending' => '待审核',
                                'active' => '投放中',
                                'paused' => '已暂停',
                                'rejected' => '已拒绝',
                                'completed' => '已完成'
                            ];
                            $badgeClass = $status === 'active' ? 'active' : ($status === 'paused' ? 'paused' : 'pending');
                            ?>
                            <span class="badge badge-<?= $badgeClass ?>"><?= $statusText[$status] ?? $status ?></span>
                        </td>
                        <td><?= date("Y-m-d H:i", $ad["addtime"]) ?></td>
                        <td>
                            <div class="action-btns">
                                <button class="action-btn action-btn-view" onclick="viewAd(<?= $ad['id'] ?>)"><i class="fas fa-eye"></i></button>
                                <?php if ($status === 'active'): ?>
                                    <button class="action-btn action-btn-edit" onclick="pauseAd(<?= $ad['id'] ?>)"><i class="fas fa-pause"></i></button>
                                <?php elseif ($status === 'paused'): ?>
                                    <button class="action-btn action-btn-success" onclick="resumeAd(<?= $ad['id'] ?>)"><i class="fas fa-play"></i></button>
                                <?php endif; ?>
                                <button class="action-btn action-btn-delete" onclick="deleteAd(<?= $ad['id'] ?>)"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function viewAd(id) {
    alert('广告详情功能即将上线');
}
function pauseAd(id) {
    if (confirm('确认暂停该广告？')) {
        fetch('/adv/ads.php?action=pause&id=' + id)
            .then(() => location.reload());
    }
}
function resumeAd(id) {
    if (confirm('确认恢复该广告？')) {
        fetch('/adv/ads.php?action=resume&id=' + id)
            .then(() => location.reload());
    }
}
function deleteAd(id) {
    if (confirm('确认删除该广告？此操作不可恢复。')) {
        fetch('/adv/ads.php?action=delete&id=' + id)
            .then(() => location.reload());
    }
}
</script>

<style>
.action-btns { display: flex; gap: 6px; }
.action-btn {
    padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; transition: all 0.2s;
}
.action-btn-view { background-color: #e3f2fd; color: #1976d2; }
.action-btn-edit { background-color: #fff3e0; color: #f57c00; }
.action-btn-success { background-color: #e8f5e9; color: #388e3c; }
.action-btn-delete { background-color: #ffebee; color: #d32f2f; }
.action-btn:hover { opacity: 0.8; }
</style>

<?php require __DIR__ . '/footer.php'; ?>