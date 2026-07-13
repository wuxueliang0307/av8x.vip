<?php
$page_title = '下级推广员';
require __DIR__ . '/header.php';

$promoter_id = $promoter['id'];
$error = '';
$success = '';

// ========== 处理添加下级 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sub'])) {
    $sub_name = trim($_POST['sub_name'] ?? '');
    $sub_password = $_POST['sub_password'] ?? '';
    $sub_commission = floatval($_POST['sub_commission'] ?? 0);

    if (empty($sub_name)) {
        $error = '请输入下级推广员名称';
    } elseif (strlen($sub_password) < 6) {
        $error = '密码至少6位';
    } else {
        // 检查名称是否已存在
        $stmt = $pdo->prepare("SELECT id FROM promoters WHERE name = ?");
        $stmt->execute([$sub_name]);
        if ($stmt->fetch()) {
            $error = '该名称已被使用';
        } else {
            // 生成唯一推广码
            do {
                $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
                $stmt = $pdo->prepare("SELECT id FROM promoters WHERE code = ?");
                $stmt->execute([$code]);
            } while ($stmt->fetch());

            // 加密密码
            $hashed = password_hash($sub_password, PASSWORD_DEFAULT);

            // 插入数据库，等待审核（review_status = 0）
            $stmt = $pdo->prepare("INSERT INTO promoters (name, code, password, parent_id, commission, status, addtime, review_status) VALUES (?, ?, ?, ?, ?, 1, UNIX_TIMESTAMP(), 0)");
            $stmt->execute([$sub_name, $code, $hashed, $promoter_id, $sub_commission]);

            $success = "✅ 下级推广员已提交审核，等待管理员批准后方可登录。";
        }
    }
}

// ========== 处理邀请链接生成 ==========
if (isset($_GET['action']) && $_GET['action'] === 'generate_invite') {
    $invite_code = $promoter['code'] . '_' . substr(md5(uniqid()), 0, 6);
    $_SESSION['invite_code'] = $invite_code;
    $success = '邀请链接已生成，复制给下级注册即可自动绑定。';
}

// ========== 搜索/筛选 ==========
$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perpage = 15;
$offset = ($page - 1) * $perpage;

$where = "WHERE parent_id = ?";
$params = [$promoter_id];
if ($search) {
    $where .= " AND (name LIKE ? OR code LIKE ?)";
    array_push($params, "%$search%", "%$search%");
}

// ========== 统计数据 ==========
$stmt = $pdo->prepare("SELECT COUNT(*) FROM promoters WHERE parent_id = ?");
$stmt->execute([$promoter_id]);
$total_sub = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM promoters WHERE parent_id = ? AND FROM_UNIXTIME(addtime, '%Y-%m-%d') = CURDATE()");
$stmt->execute([$promoter_id]);
$today_new = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM promoters WHERE parent_id = ? AND FROM_UNIXTIME(addtime, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
$stmt->execute([$promoter_id]);
$month_new = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_commission), 0) FROM promoters WHERE parent_id = ?");
$stmt->execute([$promoter_id]);
$total_commission = floatval($stmt->fetchColumn());

// ========== 获取下级列表 ==========
$stmt = $pdo->prepare("SELECT * FROM promoters $where ORDER BY id DESC LIMIT $offset, $perpage");
$stmt->execute($params);
$subs = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM promoters $where");
$stmt->execute($params);
$total_rows = $stmt->fetchColumn();
$total_pages = ceil($total_rows / $perpage);
?>

<style>
    .sub-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .sub-stat {
        background: #fff;
        border-radius: 12px;
        padding: 16px 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        display: flex;
        flex-direction: column;
    }
    .sub-stat .label { font-size: 0.8rem; color: #64748b; }
    .sub-stat .value { font-size: 1.6rem; font-weight: 700; color: #1e293b; }
    .sub-stat .sub { font-size: 0.8rem; color: #94a3b8; }
    .invite-box {
        background: #f8fafc;
        border: 2px dashed #d1d5db;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }
    .invite-box input {
        flex: 1;
        padding: 10px 14px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 0.9rem;
        min-width: 200px;
    }
    .invite-box .btn {
        padding: 10px 24px;
        background: #667eea;
        color: #fff;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.9rem;
        transition: 0.2s;
        white-space: nowrap;
    }
    .invite-box .btn:hover { background: #5a6fd6; }
    .invite-box .btn-copy { background: #16a34a; }
    .invite-box .btn-copy:hover { background: #15803d; }
    .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
    .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; }
    .badge-active { background: #d4edda; color: #155724; }
    .badge-inactive { background: #f8d7da; color: #721c24; }
    .btn-sm { padding: 4px 10px; border-radius: 4px; border: 1px solid #d1d5db; background: #f1f5f9; color: #334155; font-size: 0.8rem; cursor: pointer; transition: 0.2s; }
    .btn-sm:hover { background: #e2e8f0; }
    .add-form { 
        background: #f8fafc; 
        border: 1px solid #e2e8f0; 
        border-radius: 8px; 
        padding: 20px; 
        margin-bottom: 20px; 
        display: none; /* 默认隐藏，点击按钮显示 */
    }
    .add-form .form-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: end;
    }
    .add-form .form-group {
        flex: 1;
        min-width: 160px;
    }
    .add-form label {
        display: block;
        font-size: 0.8rem;
        color: #64748b;
        margin-bottom: 4px;
    }
    .add-form input {
        width: 100%;
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 0.9rem;
    }
    .add-form .btn-submit {
        background: #16a34a;
        color: #fff;
        border: none;
        padding: 8px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        white-space: nowrap;
    }
    .add-form .btn-submit:hover { background: #15803d; }
    .toggle-btn {
        background: #667eea;
        color: #fff;
        border: none;
        padding: 8px 18px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        margin-bottom: 12px;
    }
    .toggle-btn:hover { background: #5a6fd6; }
</style>

<div class="section-card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
        <h3 style="margin:0;">👥 下级推广员</h3>
        <div>
            <button class="toggle-btn" id="toggleAddForm">➕ 手动添加下级</button>
            <a href="?action=generate_invite" class="btn btn-primary">📤 生成邀请链接</a>
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- 添加下级表单 -->
    <div id="addForm" class="add-form">
        <h4 style="margin-bottom:12px;">➕ 添加下级推广员</h4>
        <form method="post">
            <div class="form-row">
                <div class="form-group">
                    <label>名称</label>
                    <input type="text" name="sub_name" placeholder="例如：张三" required>
                </div>
                <div class="form-group">
                    <label>密码（至少6位）</label>
                    <input type="password" name="sub_password" placeholder="设置密码" required>
                </div>
                <div class="form-group">
                    <label>佣金比例（%）</label>
                    <input type="number" name="sub_commission" step="0.01" value="0" placeholder="0">
                </div>
                <div class="form-group" style="flex:0 0 auto;">
                    <button type="submit" name="add_sub" value="1" class="btn-submit">✅ 提交审核</button>
                </div>
            </div>
        </form>
        <p style="font-size:0.8rem;color:#94a3b8;margin-top:8px;">提交后需管理员审核通过方可生效。</p>
    </div>

    <?php if (isset($_SESSION['invite_code'])): ?>
    <div class="invite-box">
        <span style="font-weight:600;color:#1e293b;">🔗 邀请链接：</span>
        <input type="text" id="inviteUrl" value="https://<?= $_SERVER['HTTP_HOST'] ?>/register.php?ref=<?= urlencode($_SESSION['invite_code']) ?>" readonly>
        <button class="btn btn-copy" onclick="copyInvite()">📋 复制链接</button>
        <span style="font-size:0.8rem;color:#94a3b8;">下级通过此链接注册，将自动成为你的下级</span>
    </div>
    <script>
    function copyInvite() {
        var input = document.getElementById('inviteUrl');
        input.select();
        document.execCommand('copy');
        alert('邀请链接已复制！');
    }
    </script>
    <?php endif; ?>

    <div class="sub-stats">
        <div class="sub-stat">
            <span class="label">📊 下级总数</span>
            <span class="value"><?= number_format($total_sub) ?></span>
        </div>
        <div class="sub-stat">
            <span class="label">📅 今日新增</span>
            <span class="value" style="color:#16a34a;">+<?= $today_new ?></span>
        </div>
        <div class="sub-stat">
            <span class="label">📆 本月新增</span>
            <span class="value" style="color:#2563eb;"><?= number_format($month_new) ?></span>
        </div>
        <div class="sub-stat">
            <span class="label">💰 下级总佣金</span>
            <span class="value" style="color:#f59e0b;">¥<?= number_format($total_commission, 2) ?></span>
            <span class="sub">（包含已结算）</span>
        </div>
    </div>

    <!-- 搜索 -->
    <div style="margin-bottom:16px;">
        <form method="get" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="搜索名称或推广码" style="flex:1; padding:8px 12px; border:1px solid #d1d5db; border-radius:6px; min-width:160px;">
            <button type="submit" class="btn btn-primary">🔍 搜索</button>
            <?php if ($search): ?>
            <a href="?" class="btn-sm" style="background:#e2e8f0;color:#334155;text-decoration:none;padding:8px 16px;border-radius:6px;">重置</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- 下级列表 -->
    <?php if (empty($subs)): ?>
        <div class="text-center text-gray-500 py-4">暂无下级推广员</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>名称</th>
                    <th>推广码</th>
                    <th>注册时间</th>
                    <th>状态</th>
                    <th>总访问</th>
                    <th>点击</th>
                    <th>佣金</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subs as $sub):
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM visit_logs WHERE share_code = ? OR promoter_code = ?");
                    $stmt->execute([$sub['code'], $sub['code']]);
                    $visits = $stmt->fetchColumn();

                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ad_clicks WHERE share_code = ? OR promoter_code = ?");
                    $stmt->execute([$sub['code'], $sub['code']]);
                    $clicks = $stmt->fetchColumn();
                ?>
                <tr>
                    <td><?= $sub['id'] ?></td>
                    <td><?= htmlspecialchars($sub['name'] ?? '-') ?></td>
                    <td><strong><?= htmlspecialchars($sub['code']) ?></strong></td>
                    <td><?= date('Y-m-d', $sub['addtime'] ?? time()) ?></td>
                    <td><span class="badge <?= ($sub['status'] ?? 1) ? 'badge-active' : 'badge-inactive' ?>"><?= ($sub['status'] ?? 1) ? '启用' : '禁用' ?></span></td>
                    <td><?= number_format($visits) ?></td>
                    <td><?= number_format($clicks) ?></td>
                    <td>¥<?= number_format($sub['total_commission'] ?? 0, 2) ?></td>
                    <td><a href="stats.php?search=<?= urlencode($sub['code']) ?>&tab=visits" class="btn-sm">📊 查看数据</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div style="display:flex; flex-wrap:wrap; gap:4px; margin-top:16px; justify-content:center;">
        <?php $base = '?' . ($search ? 'search=' . urlencode($search) . '&' : ''); ?>
        <?php if ($page > 1): ?>
            <a href="<?= $base ?>page=1" class="btn-sm">首页</a>
            <a href="<?= $base ?>page=<?= $page-1 ?>" class="btn-sm">上一页</a>
        <?php endif; ?>
        <?php
        $start = max(1, $page - 2);
        $end = min($total_pages, $page + 2);
        for ($i = $start; $i <= $end; $i++):
        ?>
            <a href="<?= $base ?>page=<?= $i ?>" class="btn-sm <?= $i==$page ? 'btn-primary' : '' ?>" style="<?= $i==$page ? 'background:#667eea;color:#fff;border-color:#667eea;' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
            <a href="<?= $base ?>page=<?= $page+1 ?>" class="btn-sm">下一页</a>
            <a href="<?= $base ?>page=<?= $total_pages ?>" class="btn-sm">末页</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<script>
    // 显示/隐藏添加表单
    document.getElementById('toggleAddForm').addEventListener('click', function() {
        var form = document.getElementById('addForm');
        if (form.style.display === 'none' || form.style.display === '') {
            form.style.display = 'block';
            this.textContent = '❌ 收起表单';
        } else {
            form.style.display = 'none';
            this.textContent = '➕ 手动添加下级';
        }
    });
</script>

<?php require __DIR__ . '/footer.php'; ?>