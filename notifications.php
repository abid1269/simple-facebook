<?php
require 'includes/db.php';
if(!isset($_SESSION['user_id'])){header('Location: login.php');exit;}
$uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare('SELECT n.kind,n.post_id,n.created_at,n.id,u.username,u.id AS actor_id FROM notifications n JOIN users u ON u.id=n.actor_id WHERE n.recipient_id=? ORDER BY n.created_at DESC LIMIT 100');
$stmt->bind_param('i',$uid);$stmt->execute();$notifications=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$mark=$conn->prepare('UPDATE notifications SET read_at=NOW() WHERE recipient_id=? AND read_at IS NULL');$mark->bind_param('i',$uid);$mark->execute();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notifications · Luma</title><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css"></head><body>
<?php include 'includes/navigation.php'; ?>
<main class="social-shell"><div class="social-content" style="max-width:650px">
<h1 class="social-page-title">Notifications</h1><p class="social-subtitle">Your latest activity</p>
<div class="social-panel">
<?php if(!$notifications): ?><p style="padding:24px">You're all caught up.</p><?php endif; ?>
<?php foreach($notifications as $n):
$description=['follow'=>'started following you','like'=>'liked your post','comment'=>'commented on your post','message'=>'sent you a message'][$n['kind']]??'interacted with you';
$url=$n['kind']==='message'?'messages.php?with='.(int)$n['actor_id']:($n['post_id']?'index.php#post-'.(int)$n['post_id']:'profile.php?id='.(int)$n['actor_id']);
?>
<a class="user-result" href="<?= htmlspecialchars($url,ENT_QUOTES,'UTF-8') ?>">
<span><strong><?= htmlspecialchars($n['username'],ENT_QUOTES,'UTF-8') ?></strong> <?= htmlspecialchars($description,ENT_QUOTES,'UTF-8') ?><small><?= htmlspecialchars($n['created_at'],ENT_QUOTES,'UTF-8') ?></small></span></a>
<?php endforeach; ?></div></div></main></body></html>