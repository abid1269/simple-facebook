<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) {header('Location: login.php');exit;}
if (empty($_SESSION['post_csrf'])) $_SESSION['post_csrf']=bin2hex(random_bytes(32));
$videos=$conn->query("SELECT p.id,p.content,p.media_path,p.created_at,u.username,u.id AS user_id,(SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) AS likes FROM posts p JOIN users u ON u.id=p.user_id WHERE p.media_type='video' AND p.media_path IS NOT NULL ORDER BY p.created_at DESC LIMIT 60");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reels · Luma</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<style>
.reel-feed{max-width:460px;margin:0 auto}.reel-card{background:#fff;border:1px solid #eee;border-radius:16px;overflow:hidden;margin:0 0 22px}
.reel-card video{display:block;width:100%;max-height:76dvh;background:#121217;object-fit:contain}
.reel-details{padding:15px 17px}.reel-details p{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.5}
.reel-details a{text-decoration:none;font-weight:700}.reel-actions{display:flex;gap:12px;align-items:center}
.reel-actions button{border:0;background:#f5f5f7;padding:10px 14px;border-radius:8px;min-height:44px}
</style></head><body>
<?php include 'includes/navigation.php'; ?>
<main class="social-shell"><div class="social-content reel-feed">
<h1 class="social-page-title">Reels</h1><p class="social-subtitle">Short videos and creative moments from the community.</p>
<?php if (!$videos || !$videos->num_rows): ?><div class="social-panel" style="padding:24px"><p>No videos yet. <a href="index.php#new-post-form">Share the first video.</a></p></div><?php endif; ?>
<?php if($videos):while($v=$videos->fetch_assoc()): ?>
<article class="reel-card">
<div class="reel-details"><a href="profile.php?id=<?= (int)$v['user_id'] ?>"><?= htmlspecialchars($v['username'],ENT_QUOTES,'UTF-8') ?></a></div>
<video controls playsinline preload="metadata" aria-label="Video posted by <?= htmlspecialchars($v['username'],ENT_QUOTES,'UTF-8') ?>"><source src="uploads/posts/<?= rawurlencode(basename((string)$v['media_path'])) ?>">Your browser cannot play this video.</video>
<div class="reel-details">
<p><?= htmlspecialchars($v['content'],ENT_QUOTES,'UTF-8') ?></p>
<div class="reel-actions"><button class="reel-like" data-id="<?= (int)$v['id'] ?>" type="button"><i class="fa-regular fa-heart"></i> Like</button><span><?= (int)$v['likes'] ?> likes</span></div></div>
</article>
<?php endwhile;endif; ?>
</div></main>
<script>
const reelToken=<?= json_encode($_SESSION['post_csrf']) ?>;
document.querySelectorAll('.reel-like').forEach(button=>button.addEventListener('click',async()=>{
  button.disabled=true;
  try {
    const response=await fetch('like.php',{method:'POST',body:new URLSearchParams({post_id:button.dataset.id,csrf:reelToken})});
    const data=await response.json();
    if(!response.ok)throw Error(data.error||'Could not like');
    button.querySelector('i').className=data.liked?'fa-solid fa-heart':'fa-regular fa-heart';
    button.parentElement.querySelector('span').textContent=Number(data.likes)+' likes';
  }catch(error){alert(error.message)}finally{button.disabled=false}
}));
</script></body></html>