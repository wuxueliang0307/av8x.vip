<?php
$page_title = '编辑引流页面';
require 'header.php';

$indexFile = dirname(__DIR__) . '/index.php';
$message = '';

// 保存内容
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $content = $_POST['content'];
    if (file_put_contents($indexFile, $content) !== false) {
        $message = '<div class="bg-green-100 text-green-700 p-3 rounded mb-4">页面内容已保存成功！</div>';
    } else {
        $message = '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">保存失败，请检查文件权限。</div>';
    }
}

// 读取当前内容
$currentContent = file_exists($indexFile) ? file_get_contents($indexFile) : '';
?>
<style>
    .CodeMirror { height: auto; border: 1px solid #ccc; border-radius: 4px; }
    .form-group textarea { font-family: monospace; font-size: 13px; }
</style>
<div class="bg-white rounded-xl shadow p-6">
    <h2 class="text-2xl font-bold mb-4">✏️ 编辑引流页面 (index.php)</h2>
    <?= $message ?>
    <form method="post">
        <div class="form-group">
            <label>页面 PHP + HTML 代码</label>
            <textarea name="content" rows="25" class="form-control font-mono text-sm"><?= htmlspecialchars($currentContent) ?></textarea>
        </div>
        <div class="flex gap-2 mt-4">
            <button type="submit" class="btn-primary">保存更改</button>
            <a href="/index.php" target="_blank" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">预览页面</a>
        </div>
    </form>
    <div class="mt-6 text-sm text-gray-500">
        <p>💡 提示：</p>
        <ul class="list-disc list-inside ml-4">
            <li>文件开头必须保留 <code>&lt;?php ... ?&gt;</code> 跳转逻辑。</li>
            <li>所有链接保持 <code>verify.php?next=...</code> 格式。</li>
            <li>建议先备份：<code>cp index.php index.php.bak</code></li>
        </ul>
    </div>
</div>
<?php require 'footer.php'; ?>
