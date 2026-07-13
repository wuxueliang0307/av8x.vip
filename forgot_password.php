<?php
session_start();
require_once __DIR__ . '/config.php';
$page_title = '找回密码 - AV8X';
require_once __DIR__ . '/inc/front_header.php';
?>

<style>
    .reset-container { max-width: 400px; margin: 40px auto; background: #1a1a24; padding: 30px; border-radius: 10px; border:1px solid #2a2a35; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display:block; margin-bottom:6px; color:#e0e0e0; font-size:14px; }
    .form-group input { width:100%; padding:10px; background:#0f0f13; border:1px solid #333; border-radius:6px; color:#fff; }
    .code-row { display:flex; gap:10px; }
    .code-row input { flex:1; }
    .code-btn { background:#2563eb; color:#fff; border:none; padding:0 20px; border-radius:6px; cursor:pointer; white-space:nowrap; }
    .code-btn:disabled { opacity:0.6; }
    .submit-btn { width:100%; padding:12px; background:#f59e0b; color:#000; border:none; border-radius:6px; font-weight:600; cursor:pointer; }
    .message { margin-top:10px; font-size:14px; }
</style>

<div class="reset-container">
    <h2 class="text-xl font-bold mb-6" style="color:#e5e7eb;">🔑 找回密码</h2>
    <div id="step1">
        <div class="form-group">
            <label for="reset_account">手机号 / 邮箱</label>
            <input type="text" id="reset_account" placeholder="请输入已注册的手机号或邮箱">
        </div>
        <button class="submit-btn" onclick="sendResetCode()">获取验证码</button>
        <div id="msg1" class="message"></div>
    </div>
    <div id="step2" style="display:none;">
        <div class="form-group">
            <label>验证码</label>
            <div class="code-row">
                <input type="text" id="reset_code" placeholder="6位验证码">
            </div>
        </div>
        <div class="form-group">
            <label for="reset_password">新密码</label>
            <input type="password" id="reset_password" placeholder="至少6位新密码">
        </div>
        <button class="submit-btn" onclick="resetPassword()">重置密码</button>
        <div id="msg2" class="message"></div>
    </div>
    <p class="text-sm text-gray-400 mt-4">想起密码了？<a href="login.php" style="color:#3b82f6;">立即登录</a></p>
</div>

<script>
let resetAccount = '';
let countdown = 0;

function sendResetCode() {
    resetAccount = document.getElementById('reset_account').value.trim();
    if (!resetAccount) return alert('请输入手机号或邮箱');
    const btn = document.querySelector('#step1 .submit-btn');
    btn.disabled = true;
    btn.innerText = '发送中...';
    fetch('/ajax_send_reset_code.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'account=' + encodeURIComponent(resetAccount)
    }).then(r => r.json()).then(data => {
        document.getElementById('msg1').innerHTML = data.message;
        if (data.success) {
            document.getElementById('step1').style.display = 'none';
            document.getElementById('step2').style.display = 'block';
        } else {
            btn.disabled = false;
            btn.innerText = '获取验证码';
        }
    }).catch(err => {
        document.getElementById('msg1').innerHTML = '请求失败，请重试';
        btn.disabled = false;
        btn.innerText = '获取验证码';
    });
}

function resetPassword() {
    const code = document.getElementById('reset_code').value.trim();
    const password = document.getElementById('reset_password').value.trim();
    if (!code || !password) return alert('请填写完整信息');
    if (password.length < 6) return alert('密码至少6位');
    fetch('/ajax_reset_password.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'account=' + encodeURIComponent(resetAccount) + '&code=' + encodeURIComponent(code) + '&password=' + encodeURIComponent(password)
    }).then(r => r.json()).then(data => {
        document.getElementById('msg2').innerHTML = data.message;
        if (data.success) {
            setTimeout(() => location.href = 'login.php', 1500);
        }
    });
}
</script>

<?php require_once __DIR__ . '/inc/front_footer.php'; ?>