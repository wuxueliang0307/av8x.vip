<?php
$page_title = '系统设置';
require 'header.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS `site_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(100) NOT NULL,
    `value` TEXT DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$defaults = [
    'site_name' => 'AVSVA',
    'site_title' => 'AVSVA - 精彩内容分享',
    'site_keywords' => '视频,小说,图库,AVSVA',
    'site_description' => 'AVSVA是一个分享视频、小说、图库的综合性网站',
    'site_beian' => '',
    'site_copyright' => '© 2026 AVSVA · 版权所有',
    'footer_html' => '',
    'telegram_bot_token' => '8510594916:AAGQWyZ8gCVgYABzm4JACrV6ebWPr7mA0uo',
    'telegram_chat_id' => '7772671784,-1002628360579',
    'telegram_channel' => '@xxootytdwptvip',
    'telegram_enabled' => '1',
    'telegram_notify_new_video' => '1',
    'telegram_notify_new_gallery' => '1',
    'telegram_notify_new_novel' => '1',
    'frontend_protection_enabled' => '1',
    'enable_banner' => '1',
    'enable_icon' => '1',
    'enable_text' => '1',
    'enable_wall' => '1',
    'enable_popup' => '1',
    'enable_native' => '1',
    'popup_duration' => '15',
];
foreach ($defaults as $k => $v) {
    $stmt = $pdo->prepare("SELECT id FROM site_settings WHERE `key` = ?");
    $stmt->execute([$k]);
    if (!$stmt->fetch()) {
        $ins = $pdo->prepare("INSERT INTO site_settings (`key`, `value`) VALUES (?, ?)");
        $ins->execute([$k, $v]);
    }
}

$msg = '';
$protection_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_protection'])) {
    $enabled = isset($_POST['frontend_protection_enabled']) ? '1' : '0';
    $upd = $pdo->prepare("UPDATE site_settings SET `value` = ? WHERE `key` = 'frontend_protection_enabled'");
    $upd->execute([$enabled]);
    $protection_msg = '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">前端防护设置已保存</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_all'])) {
    $adSwitchKeys = ['enable_banner', 'enable_icon', 'enable_text', 'enable_wall', 'enable_popup', 'enable_native',
                     'telegram_notify_new_video', 'telegram_notify_new_gallery', 'telegram_notify_new_novel'];
    foreach ($adSwitchKeys as $key) {
        $upd = $pdo->prepare("UPDATE site_settings SET `value` = '0' WHERE `key` = ?");
        $upd->execute([$key]);
    }
    foreach ($_POST as $key => $val) {
        if (strpos($key, 'setting_') === 0) {
            $skey = substr($key, 8);
            $sval = trim($val);
            $upd = $pdo->prepare("UPDATE site_settings SET `value` = ? WHERE `key` = ?");
            $upd->execute([$sval, $skey]);
        }
    }
    if (isset($_POST['setting_popup_duration'])) {
        $duration = intval($_POST['setting_popup_duration']);
        if ($duration < 1) $duration = 15;
        $upd = $pdo->prepare("UPDATE site_settings SET `value` = ? WHERE `key` = 'popup_duration'");
        $upd->execute([$duration]);
    }
    $msg = '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">设置已保存</div>';
}

$settings = [];
$stmt = $pdo->query("SELECT `key`, `value` FROM site_settings");
while ($row = $stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}
?>
<style>
.form-group { margin-bottom: 1rem; }
.form-group label { font-weight: 600; margin-bottom: 0.25rem; display: block; }
.form-control { width: 100%; padding: 0.5rem; border: 1px solid #ccc; border-radius: 0.375rem; }
.help-text { font-size: 0.75rem; color: #6b7280; margin-top: 0.25rem; }
.section-title { font-size: 1.125rem; font-weight: 600; margin: 1.5rem 0 1rem 0; border-left: 4px solid #3b82f6; padding-left: 0.75rem; }
hr { margin: 1.5rem 0; }
</style>
<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">⚙️ 系统设置</h2>

    <div class="bg-gray-50 p-4 rounded-lg mb-6">
        <div class="section-title" style="margin-top:0;">🛡️ 前端防护开关</div>
        <?php if ($protection_msg) echo $protection_msg; ?>
        <form method="POST">
            <div class="form-group">
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" name="frontend_protection_enabled" value="1" <?= ($settings['frontend_protection_enabled'] ?? '1') == '1' ? 'checked' : '' ?>> 启用前端防护
                </label>
            </div>
            <button type="submit" name="save_protection" class="btn-primary">保存防护设置</button>
        </form>
    </div>

    <?php if ($msg) echo $msg; ?>
    <form method="POST">
        <input type="hidden" name="save_all" value="1">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="form-group"><label>站点名称</label><input type="text" name="setting_site_name" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>"></div>
            <div class="form-group"><label>站点标题</label><input type="text" name="setting_site_title" class="form-control" value="<?= htmlspecialchars($settings['site_title'] ?? '') ?>"></div>
            <div class="form-group"><label>SEO关键词</label><input type="text" name="setting_site_keywords" class="form-control" value="<?= htmlspecialchars($settings['site_keywords'] ?? '') ?>"></div>
            <div class="form-group"><label>SEO描述</label><textarea name="setting_site_description" rows="3" class="form-control"><?= htmlspecialchars($settings['site_description'] ?? '') ?></textarea></div>
            <div class="form-group"><label>备案号</label><input type="text" name="setting_site_beian" class="form-control" value="<?= htmlspecialchars($settings['site_beian'] ?? '') ?>"></div>
            <div class="form-group"><label>底部版权</label><input type="text" name="setting_site_copyright" class="form-control" value="<?= htmlspecialchars($settings['site_copyright'] ?? '') ?>"></div>
        </div>
        <div class="form-group mt-4"><label>自定义底部HTML</label><textarea name="setting_footer_html" rows="4" class="form-control"><?= htmlspecialchars($settings['footer_html'] ?? '') ?></textarea></div>

        <hr>
        <div class="section-title">📢 广告区域开关</div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_enable_banner" value="1" <?= ($settings['enable_banner'] ?? '1') == '1' ? 'checked' : '' ?>> 横幅广告</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_enable_icon" value="1" <?= ($settings['enable_icon'] ?? '1') == '1' ? 'checked' : '' ?>> 图标广告</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_enable_text" value="1" <?= ($settings['enable_text'] ?? '1') == '1' ? 'checked' : '' ?>> 文字广告</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_enable_wall" value="1" <?= ($settings['enable_wall'] ?? '1') == '1' ? 'checked' : '' ?>> 墙广告</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_enable_popup" value="1" <?= ($settings['enable_popup'] ?? '1') == '1' ? 'checked' : '' ?>> 弹窗广告</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_enable_native" value="1" <?= ($settings['enable_native'] ?? '1') == '1' ? 'checked' : '' ?>> 原生广告</label>
        </div>
        <div class="form-group"><label>弹窗停留时间（秒）</label><input type="number" name="setting_popup_duration" class="form-control" value="<?= $settings['popup_duration'] ?? 15 ?>" min="1" max="60"></div>

        <hr>
        <div class="section-title">🤖 Telegram 通知配置</div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="form-group"><label>Bot Token</label><input type="text" name="setting_telegram_bot_token" class="form-control" value="<?= htmlspecialchars($settings['telegram_bot_token'] ?? '') ?>"></div>
            <div class="form-group"><label>通知 Chat ID（个人/群组，逗号分隔）</label><input type="text" name="setting_telegram_chat_id" class="form-control" value="<?= htmlspecialchars($settings['telegram_chat_id'] ?? '') ?>"></div>
            <div class="form-group"><label>频道 @username</label><input type="text" name="setting_telegram_channel" class="form-control" value="<?= htmlspecialchars($settings['telegram_channel'] ?? '') ?>"></div>
            <div class="form-group"><label><input type="checkbox" name="setting_telegram_enabled" value="1" <?= ($settings['telegram_enabled'] ?? '0') == '1' ? 'checked' : '' ?>> 启用通知</label></div>
        </div>
        <div class="mt-3 font-bold text-sm">📢 新内容推送到频道</div>
        <div class="grid grid-cols-3 gap-4 mt-2">
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_telegram_notify_new_video" value="1" <?= ($settings['telegram_notify_new_video'] ?? '1') == '1' ? 'checked' : '' ?>> 新视频</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_telegram_notify_new_gallery" value="1" <?= ($settings['telegram_notify_new_gallery'] ?? '1') == '1' ? 'checked' : '' ?>> 新图集</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="setting_telegram_notify_new_novel" value="1" <?= ($settings['telegram_notify_new_novel'] ?? '1') == '1' ? 'checked' : '' ?>> 新小说</label>
        </div>
        <div class="flex gap-2 mt-6"><button type="submit" class="btn-primary">保存所有设置</button></div>
    </form>
</div>
<?php require 'footer.php'; ?>
