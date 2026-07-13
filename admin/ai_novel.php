<?php
$page_title = 'AI小说生成';
require 'header.php';

$deepseek_api_key = 'sk-ec437e4005ef4f30bb182dcb536c785c';
$deepseek_api_url = 'https://api.deepseek.com/v1/chat/completions';

$categories = $pdo->query("SELECT id, name FROM categories WHERE category_type='novel' ORDER BY sort")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate_novel') {
    $title = trim($_POST['title']);
    $category_id = intval($_POST['category_id']);
    $prompt = trim($_POST['prompt']);
    $chapters_count = intval($_POST['chapters'] ?? 10);
    if (empty($title)) $title = 'AI生成：' . mb_substr($prompt, 0, 30);

    $outline_prompt = "你是一位专业的小说作家。请根据以下主题创作一部小说的详细大纲，包含小说标题、简介和章节列表：\n\n主题：{$prompt}\n\n请用JSON格式返回：\n{\n  \"title\": \"小说标题\",\n  \"summary\": \"小说简介（100字以内）\",\n  \"chapters\": [\"第1章标题\", \"第2章标题\", ...]\n}";
    
    $outline = callDeepSeek($deepseek_api_key, $deepseek_api_url, $outline_prompt);
    $outline_data = json_decode(cleanJson($outline), true);
    
    if ($outline_data) {
        $final_title = $outline_data['title'] ?? $title;
        $summary = $outline_data['summary'] ?? $prompt;
        $chapter_titles = $outline_data['chapters'] ?? [];
        
        $stmt = $pdo->prepare("INSERT INTO novel_books (title, author, summary, cid, views, cover) VALUES (?, 'AI创作', ?, ?, 0, '/uploads/default_cover.png')");
        $stmt->execute([$final_title, $summary, $category_id]);
        $novel_id = $pdo->lastInsertId();
        
        $actual_chapters = min($chapters_count, count($chapter_titles));
        for ($i = 0; $i < $actual_chapters; $i++) {
            $chapter_title = $chapter_titles[$i] ?? "第" . ($i + 1) . "章";
            $chapter_prompt = "你是一位专业的小说作家。小说标题：《{$final_title}》。小说简介：{$summary}。请撰写第" . ($i + 1) . "章「{$chapter_title}」，字数不少于1500字。描写要细腻生动，情节要有张力。";
            $content = callDeepSeek($deepseek_api_key, $deepseek_api_url, $chapter_prompt);
            $stmt = $pdo->prepare("INSERT INTO novel_chapters (book_id, title, content, sort) VALUES (?, ?, ?, ?)");
            $stmt->execute([$novel_id, $chapter_title, $content, $i + 1]);
            sleep(2); // 避免API限流
        }
        echo '<div class="alert alert-success">✅ 小说生成成功！《' . htmlspecialchars($final_title) . '》共' . $actual_chapters . '章</div>';
    } else {
        echo '<div class="alert alert-danger">❌ 大纲生成失败，请重试</div>';
    }
}

function callDeepSeek($api_key, $api_url, $prompt) {
    $data = [
        'model' => 'deepseek-chat',
        'messages' => [
            ['role' => 'system', 'content' => '你是一位专业的中文小说作家，擅长细腻的描写和生动的情节构建。'],
            ['role' => 'user', 'content' => $prompt]
        ],
        'temperature' => 0.8,
        'max_tokens' => 4096
    ];
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    $response = curl_exec($ch);
    curl_close($ch);
    $result = json_decode($response, true);
    return $result['choices'][0]['message']['content'] ?? '';
}

function cleanJson($str) {
    $str = preg_replace('/```json\s*/', '', $str);
    $str = preg_replace('/```\s*$/', '', $str);
    return trim($str);
}
?>
<style>
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; font-weight: 600; margin-bottom: 0.3rem; color: #e5e7eb; }
.form-control { width: 100%; padding: 0.5rem; background: #1e293b; border: 1px solid #334155; border-radius: 0.5rem; color: #e5e7eb; font-size: 0.9rem; }
.form-control:focus { border-color: #f59e0b; outline: none; }
.btn-primary { background: #f59e0b; color: #000; padding: 0.6rem 1.5rem; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; }
.btn-primary:hover { background: #e68a00; }
.alert { padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem; }
.alert-success { background: #065f46; color: #d1fae5; }
.alert-danger { background: #7f1d1d; color: #fecaca; }
.alert-info { background: #1e3a5f; color: #dbeafe; }
textarea.form-control { min-height: 120px; resize: vertical; }
</style>

<div class="container mx-auto px-4 py-4">
    <h2 class="text-2xl font-bold mb-4" style="color:#e5e7eb;">🤖 AI小说生成器</h2>
    <div class="alert alert-info">💡 使用DeepSeek AI自动生成小说。填写主题后系统将自动生成大纲、简介和章节。每个章节间隔2秒以避免限流。</div>
    <div style="background:#1a1a24;border:1px solid #2a2a35;border-radius:0.75rem;padding:1.5rem;max-width:700px;">
        <form method="POST">
            <input type="hidden" name="action" value="generate_novel">
            <div class="form-group">
                <label>📚 小说分类</label>
                <select name="category_id" class="form-control" required>
                    <option value="">请选择分类</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>📝 小说标题（留空则AI自动生成）</label>
                <input type="text" name="title" class="form-control" placeholder="例如：星辰大海">
            </div>
            <div class="form-group">
                <label>🎯 创作主题/提示词 <span style="color:#f59e0b;">*</span></label>
                <textarea name="prompt" class="form-control" placeholder="例如：一个星际探险家意外发现失落文明的故事..." required></textarea>
                <small style="color:#94a3b8;">描述越详细，生成效果越好</small>
            </div>
            <div class="form-group">
                <label>📖 章节数量</label>
                <select name="chapters" class="form-control">
                    <option value="5">5章</option>
                    <option value="10" selected>10章</option>
                    <option value="20">20章</option>
                    <option value="30">30章</option>
                </select>
            </div>
            <button type="submit" class="btn-primary">🚀 开始生成</button>
        </form>
    </div>
</div>

<?php require 'footer.php'; ?>