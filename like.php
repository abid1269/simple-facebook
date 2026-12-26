<?php
require 'includes/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function fail_like($code,$message){http_response_code($code);echo json_encode(['error'=>$message]);exit;}
if (!isset($_SESSION['user_id'])) fail_like(403,'Please sign in');
if ($_SERVER['REQUEST_METHOD']!=='POST') fail_like(405,'Method not allowed');
$token=$_POST['csrf']??null;
if (!is_string($token)||empty($_SESSION['post_csrf'])||!hash_equals($_SESSION['post_csrf'],$token))fail_like(403,'Invalid session token');
$userId=(int)$_SESSION['user_id'];
$postId=filter_var($_POST['post_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$postId)fail_like(400,'Invalid post');
$stmt=$conn->prepare('SELECT id FROM posts WHERE id=?');
$stmt->bind_param('i',$postId);$stmt->execute();
if (!$stmt->get_result()->fetch_assoc())fail_like(404,'Post not found');
$stmt=$conn->prepare('SELECT id FROM likes WHERE user_id=? AND post_id=?');
$stmt->bind_param('ii',$userId,$postId);$stmt->execute();
$liked=(bool)$stmt->get_result()->fetch_assoc();
$sql=$liked?'DELETE FROM likes WHERE user_id=? AND post_id=?':'INSERT INTO likes (user_id,post_id) VALUES (?,?)';
$stmt=$conn->prepare($sql);$stmt->bind_param('ii',$userId,$postId);
if (!$stmt->execute())fail_like(500,'Could not update like');
$stmt=$conn->prepare('SELECT COUNT(*) AS total FROM likes WHERE post_id=?');
$stmt->bind_param('i',$postId);$stmt->execute();
$total=(int)($stmt->get_result()->fetch_assoc()['total']??0);
if (!$liked) {
  $author=$conn->prepare('SELECT user_id FROM posts WHERE id=?');$author->bind_param('i',$postId);$author->execute();
  $owner=(int)($author->get_result()->fetch_assoc()['user_id']??0);
  if ($owner && $owner!==$userId) {
    $notice=$conn->prepare("INSERT INTO notifications(recipient_id,actor_id,kind,post_id) VALUES (?,?,'like',?)");
    $notice->bind_param('iii',$owner,$userId,$postId);$notice->execute();
  }
}
echo json_encode(['liked'=>!$liked,'likes'=>$total]);
