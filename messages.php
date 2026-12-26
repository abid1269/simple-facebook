<?php
require 'includes/db.php';
if(!isset($_SESSION['user_id'])){header('Location: login.php');exit;}
if(empty($_SESSION['post_csrf'])) $_SESSION['post_csrf']=bin2hex(random_bytes(32));
$uid=(int)$_SESSION['user_id'];$partner=filter_var($_GET['with']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$error='';
if($partner===$uid)$partner=null;
$person=null;
if($partner){
  $stmt=$conn->prepare('SELECT id,username,profile_image FROM users WHERE id=?');$stmt->bind_param('i',$partner);$stmt->execute();$person=$stmt->get_result()->fetch_assoc();
  if(!$person)$partner=null;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
  $token=$_POST['csrf']??'';
  if(!is_string($token)||!hash_equals($_SESSION['post_csrf'],$token))$error='Invalid session. Refresh and try again.';
  elseif(!$person)$error='Select a person to message.';
  else{
    $body=trim((string)($_POST['body']??''));
    if($body===''||strlen($body)>4000||!preg_match('//u',$body))$error='Message must be 1 to 4000 bytes of valid text.';
    else{
      $stmt=$conn->prepare('INSERT INTO direct_messages(sender_id,recipient_id,body) VALUES (?,?,?)');
      $stmt->bind_param('iis',$uid,$partner,$body);
      if($stmt->execute()){
        $notify=$conn->prepare("INSERT INTO notifications(recipient_id,actor_id,kind) VALUES (?,?,'message')");
        $notify->bind_param('ii',$partner,$uid);$notify->execute();
        header('Location: messages.php?with='.$partner);exit;
      }else $error='Message could not be sent.';
    }
  }
}
$thread=[];
if($person){
  $stmt=$conn->prepare('SELECT sender_id,body,created_at FROM direct_messages WHERE (sender_id=? AND recipient_id=?) OR (sender_id=? AND recipient_id=?) ORDER BY id DESC LIMIT 100');
  $stmt->bind_param('iiii',$uid,$partner,$partner,$uid);$stmt->execute();
  $thread=array_reverse($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
  $mark=$conn->prepare('UPDATE direct_messages SET read_at=NOW() WHERE sender_id=? AND recipient_id=? AND read_at IS NULL');
  $mark->bind_param('ii',$partner,$uid);$mark->execute();
}
$stmt=$conn->prepare("SELECT u.id,u.username,u.profile_image,MAX(dm.created_at) AS last_message
  FROM direct_messages dm JOIN users u ON u.id=IF(dm.sender_id=?,dm.recipient_id,dm.sender_id)
  WHERE dm.sender_id=? OR dm.recipient_id=?
  GROUP BY u.id,u.username,u.profile_image ORDER BY last_message DESC LIMIT 50");
$stmt->bind_param('iii',$uid,$uid,$uid);$stmt->execute();$conversations=$stmt->get_result();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages · Luma</title><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css">
<style>
.message-layout{display:grid;grid-template-columns:270px minmax(0,1fr);min-height:70dvh}
.message-list{border-right:1px solid #eee;padding:12px}.message-thread{padding:16px;min-width:0}
.bubble{width:fit-content;max-width:85%;border-radius:14px;padding:11px 14px;margin:12px 0;background:#f2f2f4;overflow-wrap:anywhere}
.bubble.mine{background:#fce7f3;margin-left:auto}
.bubble small{display:block;color:#777;font-size:11px;margin-top:5px}
.message-form{display:flex;gap:9px;margin-top:20px}
.message-form input{flex:1;min-width:0;padding:12px;border:1px solid #ddd;border-radius:10px;font-size:16px}
@media(max-width:700px){.message-layout{grid-template-columns:minmax(0,1fr)}.message-list{border-right:0;border-bottom:1px solid #eee}.message-thread{padding:12px}}
</style></head><body>
<?php include 'includes/navigation.php'; ?>
<main class="social-shell"><div class="social-content">
<h1 class="social-page-title">Messages</h1><p class="social-subtitle">Private, one-to-one conversations.</p>
<?php if($error): ?><p role="alert"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<div class="social-panel message-layout">
<aside class="message-list"><h2 style="font-size:16px">Conversations</h2>
<?php while($c=$conversations->fetch_assoc()): ?>
<a class="user-result" href="messages.php?with=<?= (int)$c['id'] ?>">
<img src="uploads/<?= rawurlencode(basename((string)$c['profile_image'])) ?>" alt="">
<strong><?= htmlspecialchars($c['username'],ENT_QUOTES,'UTF-8') ?></strong></a>
<?php endwhile; ?>
<p style="font-size:13px;color:#777">Visit someone's profile to start a conversation.</p></aside>
<section class="message-thread">
<?php if($person): ?>
<h2 style="font-size:19px"><a href="profile.php?id=<?= (int)$person['id'] ?>"><?= htmlspecialchars($person['username'],ENT_QUOTES,'UTF-8') ?></a></h2>
<?php if(!$thread): ?><p>Say hello to start your conversation.</p><?php endif; ?>
<?php foreach($thread as $m): ?><div class="bubble <?= (int)$m['sender_id']===$uid?'mine':'' ?>">
<?= nl2br(htmlspecialchars($m['body'],ENT_QUOTES,'UTF-8')) ?><small><?= htmlspecialchars($m['created_at'],ENT_QUOTES,'UTF-8') ?></small></div><?php endforeach; ?>
<form class="message-form" method="post" action="messages.php?with=<?= (int)$person['id'] ?>">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['post_csrf'],ENT_QUOTES,'UTF-8') ?>">
<label for="message-body" class="sr-only">Message</label><input id="message-body" name="body" maxlength="4000" required placeholder="Write a message…">
<button class="social-primary" type="submit">Send</button></form>
<?php else: ?><p>Select a conversation or open a profile to send a message.</p><?php endif; ?>
</section></div></div></main></body></html>