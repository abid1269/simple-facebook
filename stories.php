<?php
require 'includes/db.php';
require_once 'includes/media.php';
if (!isset($_SESSION['user_id'])) {header('Location: login.php');exit;}
if (empty($_SESSION['post_csrf'])) $_SESSION['post_csrf']=bin2hex(random_bytes(32));
$userId=(int)$_SESSION['user_id'];
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $token=$_POST['csrf']??'';
  if (!is_string($token)||!hash_equals($_SESSION['post_csrf'],$token)) {
    $error='Session expired. Refresh and try again.';
  } elseif (empty($_FILES['media'])||($_FILES['media']['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) {
    $error='Choose a photo or video.';
  } else {
    try {
      [$name,$type]=ingest_media($_FILES['media'],__DIR__.'/uploads/posts/');
      $stmt=$conn->prepare('INSERT INTO stories (user_id,media_path,media_type,expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 24 HOUR))');
      $stmt->bind_param('iss',$userId,$name,$type);
      if (!$stmt->execute()) {
        @unlink(__DIR__.'/uploads/posts/'.$name);
        throw new RuntimeException('Could not save story');
      }
      header('Location: stories.php?created=1');exit;
    } catch(Throwable $e) {error_log('Story upload error: '.$e->getMessage());$error='Story could not be published. Check media format and server settings.';}
  }
}
$stories=$conn->query("SELECT s.id,s.user_id,s.media_path,s.media_type,s.created_at,u.username,u.profile_image FROM stories s JOIN users u ON u.id=s.user_id WHERE s.expires_at>NOW() ORDER BY s.created_at DESC LIMIT 100");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Stories · Luma</title><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css">
<style>
.story-viewer{max-width:460px;margin:0 auto}
.story-frame{background:#17171b;border-radius:14px;overflow:hidden;margin:18px 0}
.story-frame img,.story-frame video{display:block;width:100%;max-height:72dvh;object-fit:contain}
.story-meta{padding:12px 16px;background:#23232a;color:#fff}
.story-upload{padding:16px;display:grid;gap:12px}
.story-upload input{max-width:100%}
</style></head><body>
<?php include 'includes/navigation.php'; ?>
<main class="social-shell"><div class="social-content story-viewer">
<h1 class="social-page-title">Stories</h1><p class="social-subtitle">Share a moment that disappears after 24 hours.</p>
<?php if($error): ?><p role="alert"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<?php if(isset($_GET['created'])): ?><p role="status">Your story is live.</p><?php endif; ?>
<form class="social-panel story-upload" action="stories.php" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['post_csrf'],ENT_QUOTES,'UTF-8') ?>">
<label for="story-media"><strong>Add to your story</strong></label>
<input id="story-media" name="media" type="file" accept="image/jpeg,image/png,image/gif,video/*,.mov,.mkv,.avi,.webm" required>
<small>Images up to 10 MB. Videos up to 200 MB and 10 minutes; FFmpeg is required.</small>
<button type="submit" class="social-primary">Share story</button></form>
<?php if($stories): while($story=$stories->fetch_assoc()): ?>
<article class="story-frame" id="story-<?= (int)$story['id'] ?>">
<div class="story-meta"><a href="profile.php?id=<?= (int)$story['user_id'] ?>" style="color:white"><?= htmlspecialchars($story['username'],ENT_QUOTES,'UTF-8') ?></a> · <?= htmlspecialchars($story['created_at'],ENT_QUOTES,'UTF-8') ?></div>
<?php if($story['media_type']==='video'): ?><video playsinline controls preload="metadata"><source src="uploads/posts/<?= rawurlencode(basename((string)$story['media_path'])) ?>"></video>
<?php else: ?><img loading="lazy" alt="Story by <?= htmlspecialchars($story['username'],ENT_QUOTES,'UTF-8') ?>" src="uploads/posts/<?= rawurlencode(basename((string)$story['media_path'])) ?>"><?php endif; ?>
</article>
<?php endwhile;endif; ?>
</div></main></body></html>