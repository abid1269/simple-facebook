<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php');exit; }
if (empty($_SESSION['post_csrf'])) $_SESSION['post_csrf']=bin2hex(random_bytes(32));
$q=trim((string)($_GET['q'] ?? ''));
$q=substr($q,0,80);
$users=[];
if ($q !== '') {
  $stmt=$conn->prepare('SELECT id,username,full_name,profile_image FROM users WHERE username LIKE ? OR full_name LIKE ? ORDER BY username LIMIT 20');
  $pattern='%'.$q.'%';$stmt->bind_param('ss',$pattern,$pattern);$stmt->execute();
  $users=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
$posts=$conn->query("SELECT p.id,p.content,p.media_path,p.media_type,u.username FROM posts p JOIN users u ON u.id=p.user_id WHERE p.media_path IS NOT NULL AND p.media_type IN ('image','video') ORDER BY p.created_at DESC LIMIT 60");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Explore · Luma</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css"></head><body>
<?php include 'includes/navigation.php'; ?>
<main class="social-shell"><div class="social-content">
<h1 class="social-page-title">Explore</h1><p class="social-subtitle">Find creators and discover what people are sharing.</p>
<form action="explore.php" method="get" role="search"><label for="explore-query" class="sr-only">Search people</label><input id="explore-query" class="discovery-search" type="search" name="q" maxlength="80" placeholder="Search people by username or name" value="<?= htmlspecialchars($q,ENT_QUOTES,'UTF-8') ?>"></form>
<?php if ($q !== ''): ?>
  <section class="social-panel" aria-label="People"><h2 style="padding:16px;margin:0">People</h2>
  <?php foreach ($users as $person): ?>
    <a class="user-result" href="profile.php?id=<?= (int)$person['id'] ?>"><img alt="" loading="lazy" src="uploads/<?= rawurlencode(basename((string)$person['profile_image'])) ?>"><span><strong><?= htmlspecialchars($person['username'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars($person['full_name'] ?? '',ENT_QUOTES,'UTF-8') ?></small></span></a>
  <?php endforeach; ?>
  <?php if (!$users): ?><p style="padding:16px">No accounts found.</p><?php endif; ?>
  </section><br>
<?php endif; ?>
<h2>Recent posts</h2><div class="discovery-grid">
<?php if ($posts): while ($p=$posts->fetch_assoc()): ?>
<a class="discovery-tile" href="index.php#post-<?= (int)$p['id'] ?>" aria-label="Post by <?= htmlspecialchars($p['username'],ENT_QUOTES,'UTF-8') ?>">
<?php if ($p['media_type']==='video'): ?><video preload="none" muted playsinline aria-hidden="true"><source src="uploads/posts/<?= rawurlencode(basename((string)$p['media_path'])) ?>"></video><span class="tile-overlay">▶ <?= htmlspecialchars($p['username'],ENT_QUOTES,'UTF-8') ?></span>
<?php else: ?><img loading="lazy" alt="Photo shared by <?= htmlspecialchars($p['username'],ENT_QUOTES,'UTF-8') ?>" src="uploads/posts/<?= rawurlencode(basename((string)$p['media_path'])) ?>"><span class="tile-overlay"><?= htmlspecialchars($p['username'],ENT_QUOTES,'UTF-8') ?></span><?php endif; ?></a>
<?php endwhile; endif; ?></div>
</div></main></body></html>