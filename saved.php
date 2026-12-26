<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) {header('Location: login.php');exit;}
if (empty($_SESSION['post_csrf'])) $_SESSION['post_csrf']=bin2hex(random_bytes(32));
$uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare('SELECT p.id,p.content,p.media_path,p.media_type,u.username FROM saved_posts s JOIN posts p ON p.id=s.post_id JOIN users u ON u.id=p.user_id WHERE s.user_id=? ORDER BY s.created_at DESC LIMIT 100');
$stmt->bind_param('i',$uid);$stmt->execute();$posts=$stmt->get_result();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Saved · Luma</title><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css"></head><body>
<?php include 'includes/navigation.php'; ?>
<main class="social-shell"><div class="social-content">
<h1 class="social-page-title">Saved posts</h1><p class="social-subtitle">Only you can see the posts you save.</p>
<?php if (!$posts->num_rows): ?><div class="social-panel" style="padding:30px;text-align:center"><i class="fa-regular fa-bookmark fa-2x"></i><h2>Nothing saved yet</h2><p>Save a post from your feed and it will appear here.</p><a href="index.php">Back to feed</a></div><?php endif; ?>
<div class="discovery-grid"><?php while($p=$posts->fetch_assoc()): ?>
<a class="discovery-tile" href="index.php#post-<?= (int)$p['id'] ?>" aria-label="Saved post by <?= htmlspecialchars($p['username'],ENT_QUOTES,'UTF-8') ?>">
<?php if ($p['media_type']==='image'): ?><img loading="lazy" alt="" src="uploads/posts/<?= rawurlencode(basename((string)$p['media_path'])) ?>"><?php elseif ($p['media_type']==='video'): ?><video muted preload="none" playsinline><source src="uploads/posts/<?= rawurlencode(basename((string)$p['media_path'])) ?>"></video><?php endif; ?>
<span class="tile-overlay"><?= htmlspecialchars($p['username'],ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars(substr((string)$p['content'],0,90),ENT_QUOTES,'UTF-8') ?></span></a>
<?php endwhile; ?></div>
</div></main></body></html>