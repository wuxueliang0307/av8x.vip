<?php
$page_title = '消费明细';
require_once __DIR__ . "/config.php";
$advertiser = advertiserAuth();

$consumption = $pdo->prepare("SELECT * FROM ad_consumption WHERE advertiser_id = ? ORDER BY id DESC LIMIT 50");
$consumption->execute([$advertiser["id"]]);
$consumption = $consumption->fetchAll();

require __DIR__ . '/header.php';
?>

<div class="page-header">
    <h2>消费明细</h2>
    <p>查看广告消费详情</p>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-chart-pie"></i> 消费记录</h3>
    </div>
    <div class="data-table">
        <table>
            <thead>
                <tr>
                    <th>广告ID</th>
                    <th>金额</th>
                    <th>点击</th>
                    <th>曝光</th>
                    <th>日期</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consumption)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            <i class="fas fa-chart-pie" style="font-size:64px;opacity:0.3;display:block;margin-bottom:20px;"></i>
                            <h3>暂无消费记录</h3>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($consumption as $c): ?>
                    <tr>
                        <td><?= $c["ad_id"] ?></td>
                        <td>¥<?= number_format($c["amount"], 4) ?></td>
                        <td><?= number_format($c["clicks"]) ?></td>
                        <td><?= number_format($c["impressions"]) ?></td>
                        <td><?= $c["date"] ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>