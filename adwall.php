<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION["site_verified"]) || $_SESSION["site_verified"] !== true) { header("Location: verify.php"); exit; }
require __DIR__ . "/config.php";

$enable_wall = $pdo->query("SELECT value FROM site_settings WHERE `key`='enable_wall'")->fetchColumn() == '1';
if (!$enable_wall) { header("Location: home.php"); exit; }

$allowed_nexts = ['home.php','index.php','video.php','videos_card.php','category.php','gallery.php','gallery_detail.php','novels.php','novel_list.php','novel_detail.php','novel_chapter.php','rank.php','search.php','articles.php'];
$next = $_GET['next'] ?? 'home.php';
if (!in_array($next, $allowed_nexts)) $next = 'home.php';

$wallAds = $pdo->query("SELECT * FROM ads WHERE type='wall' AND status=1 ORDER BY sort")->fetchAll();
if (empty($wallAds)) {
    // 无广告，直接跳转到目标页，并标记注册弹窗
    setcookie('show_reg_popup', '1', time()+60, '/');
    header("Location: $next");
    exit;
}

// 广告结束时需要设置 cookie 并跳转，这里通过 JS 完成
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0,user-scalable=yes">
<title>精彩推荐 - AV8X</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#000;overflow:hidden;height:100vh}
.overlay{position:fixed;top:0;left:0;width:100%;height:100%;z-index:10;display:flex;align-items:center;justify-content:center}
.screen{display:flex;flex-direction:column;align-items:center;text-align:center;width:90%;max-width:500px;position:relative}
.slide{display:none;flex-direction:column;align-items:center;animation:fadeIn 0.4s}
.slide.active{display:flex}
@keyframes fadeIn{from{opacity:0;transform:translateY(15px)}to{opacity:1;transform:translateY(0)}}
.slide img{width:100%;max-height:65vh;object-fit:contain;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,0.6);margin-bottom:16px}
.slide h2{color:#fff;font-size:18px;font-weight:700;margin-bottom:12px;text-shadow:0 2px 8px rgba(0,0,0,0.5)}
.btn-link{display:inline-block;padding:12px 30px;background:#f59e0b;color:#000;font-weight:800;border-radius:25px;text-decoration:none;font-size:15px;margin-bottom:16px;transition:0.2s}
.btn-link:hover{transform:scale(1.05)}
.timer-row{display:flex;align-items:center;gap:8px;color:#ccc;font-size:13px}
.timer-bar{width:180px;height:4px;background:rgba(255,255,255,0.15);border-radius:2px;overflow:hidden}
.timer-fill{height:100%;background:#f59e0b;width:100%;transition:width 0.1s linear}
.dots{display:flex;gap:6px;margin-bottom:10px}
.dots .d{width:7px;height:7px;border-radius:50%;background:rgba(255,255,255,0.2)}
.dots .d.now{background:#f59e0b;box-shadow:0 0 6px #f59e0b}
.dots .d.ok{background:#22c55e}
.close{position:fixed;top:16px;right:20px;font-size:22px;color:rgba(255,255,255,0.5);cursor:pointer;z-index:20;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:rgba(255,255,255,0.05)}
.close:hover{color:#fff;background:rgba(255,255,255,0.1)}
.finish{display:none;padding:14px 38px;background:#22c55e;color:#fff;font-weight:800;border-radius:25px;text-decoration:none;font-size:17px;animation:fadeIn 0.5s}
.finish.show{display:inline-block}
</style>
</head>
<body>
<div class="overlay">
<div class="screen" id="screen">
    <span class="close" id="closeBtn">&times;</span>
    <div class="dots" id="dots"></div>
    <?php foreach($wallAds as $i => $ad): ?>
    <div class="slide" data-id="<?=$ad['id']?>">
        <img src="<?=htmlspecialchars($ad['image_url']?:'/uploads/default_cover.png')?>" alt="">
        <h2><?=htmlspecialchars($ad['title'])?></h2>
        <a href="adclick.php?id=<?=$ad['id']?>&url=<?=urlencode($ad['link_url']?:'#')?>&from=wall" target="_blank" class="btn-link">点击访问</a>
        <div class="timer-row">
            <div class="timer-bar"><div class="timer-fill" id="fill<?=$i?>"></div></div>
            <span id="txt<?=$i?>">10s</span>
        </div>
    </div>
    <?php endforeach; ?>
    <a href="<?=$next?>" class="finish" id="finishBtn" onclick="document.cookie='show_reg_popup=1; path=/; max-age=60';">✅ 进入主站</a>
</div>
</div>
<script>
var slides=document.querySelectorAll('.slide'),total=slides.length,cur=0,seen=new Set,timer=null;
var fills=[],txts=[];
for(var i=0;i<total;i++){fills.push(document.getElementById('fill'+i));txts.push(document.getElementById('txt'+i))}
var dotsEl=document.getElementById('dots');
for(var i=0;i<total;i++){var d=document.createElement('div');d.className='d';dotsEl.appendChild(d)}
var dots=document.querySelectorAll('.d');

function show(n){
    if(seen.size>=total){done();return}
    slides.forEach(function(s){s.classList.remove('active')});
    dots.forEach(function(d){d.classList.remove('now')});
    slides[n].classList.add('active');dots[n].classList.add('now');
    cur=n;var left=10;
    fills[n].style.width='100%';txts[n].textContent=left+'s';
    clearInterval(timer);var start=Date.now();
    timer=setInterval(function(){
        var el=(Date.now()-start)/1000,l=Math.max(0,left-el);
        fills[n].style.width=(l/left*100)+'%';txts[n].textContent=Math.ceil(l)+'s';
        if(l<=0){clearInterval(timer);mark(n)}
    },100);
}

function mark(n){seen.add(n);dots[n].classList.add('ok');var nxt=-1;for(var i=0;i<total;i++){if(!seen.has(i)){nxt=i;break}}if(nxt>=0)show(nxt);else done()}

function done(){
    slides.forEach(function(s){s.classList.remove('active')});
    document.getElementById('closeBtn').style.display='none';
    document.getElementById('dots').style.display='none';
    document.getElementById('finishBtn').classList.add('show');
    // 设置 cookie 以便前端弹出注册
    document.cookie = "show_reg_popup=1; path=/; max-age=60";
}

document.querySelectorAll('.btn-link').forEach(function(b){b.addEventListener('click',function(e){
    // 点击访问按钮跳过当前广告，但仍打开链接
    clearInterval(timer);mark(cur);
})});
document.getElementById('closeBtn').addEventListener('click',function(){clearInterval(timer);mark(cur)});
show(0);
</script>
</body>
</html>