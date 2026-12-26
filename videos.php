<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if (empty($_SESSION['post_csrf'])) $_SESSION['post_csrf'] = bin2hex(random_bytes(32));
$videos = $conn->query("SELECT p.id,p.content,p.media_path,p.created_at,u.username,u.id AS user_id,(SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) AS likes FROM posts p JOIN users u ON u.id=p.user_id WHERE p.media_type='video' AND p.media_path IS NOT NULL ORDER BY p.created_at DESC LIMIT 60");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Reels · Luma</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css">
<style>
html,body{height:100%;overscroll-behavior-y:none}
body.reels-page{background:#08080a;color:#fff;overflow:hidden}
.reels-page .social-sidebar{color:#16161b}
.reels-page .social-mobile-nav{color:#16161b}
.reels-page .social-shell{padding:0;margin-left:240px;min-height:0}
.reels-viewer{height:100dvh;overflow-y:auto;scroll-snap-type:y mandatory;scrollbar-width:none;overscroll-behavior-y:contain;scroll-behavior:smooth}
.reels-viewer::-webkit-scrollbar{display:none}
.reel-slide{height:100dvh;min-height:100dvh;scroll-snap-align:start;scroll-snap-stop:always;display:flex;align-items:center;justify-content:center;position:relative;background:#08080a;overflow:hidden}
.reel-frame{height:100%;width:min(100%,520px);position:relative;background:#111;overflow:hidden}
.reel-video{display:block;width:100%;height:100%;object-fit:contain;background:#08080a}
.reel-gradient{position:absolute;left:0;right:0;bottom:0;height:40%;pointer-events:none;background:linear-gradient(transparent,rgba(0,0,0,.75))}
.reel-info{position:absolute;bottom:44px;left:18px;right:78px;z-index:1;text-shadow:0 1px 4px #000;pointer-events:none}
.reel-info a{color:#fff;font-weight:750;text-decoration:none;pointer-events:auto}
.reel-info p{margin:10px 0 0;line-height:1.45;white-space:pre-wrap;overflow-wrap:anywhere;max-height:6em;overflow:auto;pointer-events:auto}
.reel-actions{position:absolute;right:12px;bottom:50px;z-index:2;display:flex;flex-direction:column;gap:14px;align-items:center}
.reel-actions button{border:0;background:rgba(0,0,0,.35);color:#fff;border-radius:100px;width:52px;height:52px;display:grid;place-items:center;font-size:23px;cursor:pointer}
.reel-actions button:focus-visible,.reel-info a:focus-visible{outline:3px solid #fff;outline-offset:2px}
.reel-actions button[aria-pressed=true]{color:#ff4d79}
.reel-actions small{font-size:12px;text-shadow:0 1px 3px #000}
.reel-top{position:absolute;top:max(16px,env(safe-area-inset-top));left:18px;z-index:2;font-weight:800;font-size:22px;text-shadow:0 1px 4px #000}
.reel-hint{position:absolute;top:22px;right:14px;z-index:2;font-size:12px;color:#ddd}
.reel-empty{padding:60px 24px;text-align:center;align-self:center}
.reel-empty a{color:#fff}
@media(max-width:1150px){.reels-page .social-shell{margin-left:76px}}
@media(max-width:700px){
.reels-page .social-shell{margin-left:0;padding:0}
.reels-viewer,.reel-slide{height:100dvh;min-height:100dvh}
.reel-frame{width:100%}
.reel-info{bottom:calc(96px + env(safe-area-inset-bottom))}
.reel-actions{bottom:calc(100px + env(safe-area-inset-bottom))}
.reel-top{top:max(14px,env(safe-area-inset-top))}
.reel-hint{display:none}
}
@media(prefers-reduced-motion:reduce){.reels-viewer{scroll-behavior:auto}}
</style>
</head>
<body class="reels-page">
<?php include 'includes/navigation.php'; ?>
<main class="social-shell">
<div class="reels-viewer" id="reels-viewer" aria-label="Reels. Scroll or swipe vertically to view the next video.">
<?php if (!$videos || $videos->num_rows === 0): ?>
<section class="reel-slide"><div class="reel-empty"><h1>Reels</h1><p>No videos yet.</p><a href="index.php#new-post-form">Share the first video</a></div></section>
<?php endif; ?>
<?php if ($videos): while ($v=$videos->fetch_assoc()): ?>
<section class="reel-slide" aria-label="Reel by <?= htmlspecialchars($v['username'],ENT_QUOTES,'UTF-8') ?>">
<div class="reel-frame">
<video class="reel-video" playsinline webkit-playsinline loop muted preload="none" aria-label="Video posted by <?= htmlspecialchars($v['username'],ENT_QUOTES,'UTF-8') ?>">
<source src="uploads/posts/<?= rawurlencode(basename((string)$v['media_path'])) ?>">
Your browser cannot play this video.
</video>
<div class="reel-gradient"></div>
<div class="reel-top">Reels</div>
<div class="reel-hint">Scroll ↓ for next reel</div>
<div class="reel-info"><a href="profile.php?id=<?= (int)$v['user_id'] ?>">@<?= htmlspecialchars($v['username'],ENT_QUOTES,'UTF-8') ?></a><p><?= htmlspecialchars($v['content']??'',ENT_QUOTES,'UTF-8') ?></p></div>
<div class="reel-actions">
<button type="button" class="reel-like" data-id="<?= (int)$v['id'] ?>" aria-label="Like reel" aria-pressed="false"><i class="fa-regular fa-heart" aria-hidden="true"></i></button>
<small class="reel-like-count"><?= (int)$v['likes'] ?> likes</small>
<button type="button" class="reel-sound" aria-label="Unmute video" aria-pressed="false"><i class="fa-solid fa-volume-xmark" aria-hidden="true"></i></button>
<button type="button" class="reel-play" aria-label="Pause video"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>
</div>
</div>
</section>
<?php endwhile; endif; ?>
</div>
</main>
<script>
(() => {
const viewer = document.getElementById('reels-viewer');
const slides = [...viewer.querySelectorAll('.reel-slide')];
const token = <?= json_encode($_SESSION['post_csrf']) ?>;
let active = -1;
let soundOn = false;
function updateControls(slide){
  const video = slide.querySelector('video');
  if (!video) return;
  const play = slide.querySelector('.reel-play');
  const sound = slide.querySelector('.reel-sound');
  play.setAttribute('aria-label', video.paused ? 'Play video' : 'Pause video');
  play.querySelector('i').className = video.paused ? 'fa-solid fa-play' : 'fa-solid fa-pause';
  sound.setAttribute('aria-label',video.muted ? 'Unmute video':'Mute video');
  sound.setAttribute('aria-pressed',String(!video.muted));
  sound.querySelector('i').className = video.muted ? 'fa-solid fa-volume-xmark':'fa-solid fa-volume-high';
}
function activate(index){
  if (index < 0 || index >= slides.length || !slides[index].querySelector('video')) return;
  if (active === index) return;
  active = index;
  slides.forEach((slide, i) => {
    const video = slide.querySelector('video');
    if (!video) return;
    if (i !== index) { video.pause(); if (Math.abs(i-index)>1) video.removeAttribute('autoplay'); }
    else {
      video.muted = !soundOn;
      video.preload = 'auto';
      video.play().catch(() => { video.pause(); updateControls(slide); });
    }
    if (Math.abs(i-index) === 1) video.preload = 'metadata';
    updateControls(slide);
  });
}
let scrollTimer;
function nearest(){
 const center=viewer.scrollTop+viewer.clientHeight/2;
 let best=0, distance=Infinity;
 slides.forEach((slide,i)=>{const d=Math.abs(slide.offsetTop+slide.offsetHeight/2-center);if(d<distance){distance=d;best=i;}});
 activate(best);
}
viewer.addEventListener('scroll',()=>{clearTimeout(scrollTimer);scrollTimer=setTimeout(nearest,90);},{passive:true});
document.addEventListener('visibilitychange',()=>{
 if(document.hidden){slides.forEach(slide=>slide.querySelector('video')?.pause());}
 else if(active>=0){const video=slides[active].querySelector('video');video?.play().catch(()=>{});}
});
slides.forEach(slide=>{
 const video=slide.querySelector('video');
 if(!video)return;
 const play=slide.querySelector('.reel-play');
 const sound=slide.querySelector('.reel-sound');
 play.addEventListener('click',()=>{if(video.paused)video.play().catch(()=>{});else video.pause();updateControls(slide);});
 video.addEventListener('click',()=>play.click());
 video.addEventListener('play',()=>updateControls(slide));
 video.addEventListener('pause',()=>updateControls(slide));
 sound.addEventListener('click',()=>{
 soundOn=video.muted;video.muted=!soundOn;
 updateControls(slide);
 });
 slide.querySelector('.reel-like').addEventListener('click',async event=>{
   const button=event.currentTarget;
   if(button.disabled)return;
   button.disabled=true;
   try{
     const response=await fetch('like.php',{method:'POST',credentials:'same-origin',body:new URLSearchParams({post_id:button.dataset.id,csrf:token})});
     const data=await response.json();
     if(!response.ok)throw Error(data.error||'Could not like reel');
     button.setAttribute('aria-pressed',String(Boolean(data.liked)));
     button.querySelector('i').className=data.liked?'fa-solid fa-heart':'fa-regular fa-heart';
     slide.querySelector('.reel-like-count').textContent=Number(data.likes||0)+' likes';
   }catch(error){alert(error.message||'Please try again');}finally{button.disabled=false;}
 });
});
viewer.addEventListener('keydown',event=>{
 if(event.target.closest('button,a,input,textarea'))return;
 if(event.key==='ArrowDown'||event.key==='ArrowUp'){
 event.preventDefault();
 const next=Math.min(slides.length-1,Math.max(0,active+(event.key==='ArrowDown'?1:-1)));
 slides[next].scrollIntoView({behavior:'smooth',block:'start'});
 }
});
viewer.tabIndex=0;
if(slides.some(slide=>slide.querySelector('video')))activate(0);
})();
</script>
</body>
</html>