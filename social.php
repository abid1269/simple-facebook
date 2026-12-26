<?php
require 'includes/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function social_fail(int $code, string $message): void { http_response_code($code); echo json_encode(['error'=>$message]); exit; }
if (!isset($_SESSION['user_id'])) social_fail(403,'Sign in required');
$userId = (int)$_SESSION['user_id'];
$action = (string)($_GET['action'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') social_fail(405,'Method not allowed');
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || empty($_SESSION['post_csrf']) || !hash_equals($_SESSION['post_csrf'],$csrf)) social_fail(403,'Refresh the page and try again.');
if ($action === 'save') {
  $postId=filter_var($_POST['post_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if (!$postId) social_fail(400,'Invalid post');
  $check=$conn->prepare('SELECT id FROM posts WHERE id=?');
  $check->bind_param('i',$postId);$check->execute();
  if (!$check->get_result()->fetch_assoc()) social_fail(404,'Post not found');
  $check=$conn->prepare('SELECT post_id FROM saved_posts WHERE user_id=? AND post_id=?');
  $check->bind_param('ii',$userId,$postId);$check->execute();
  $saved=(bool)$check->get_result()->fetch_assoc();
  $sql=$saved?'DELETE FROM saved_posts WHERE user_id=? AND post_id=?':'INSERT IGNORE INTO saved_posts (user_id,post_id) VALUES (?,?)';
  $stmt=$conn->prepare($sql);$stmt->bind_param('ii',$userId,$postId);
  if (!$stmt->execute()) social_fail(500,'Could not update saved posts');
  echo json_encode(['saved'=>!$saved]);exit;
}
if ($action === 'follow') {
  $target=filter_var($_POST['user_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if (!$target || $target === $userId) social_fail(400,'Invalid account');
  $stmt=$conn->prepare('SELECT id FROM users WHERE id=?');$stmt->bind_param('i',$target);$stmt->execute();
  if (!$stmt->get_result()->fetch_assoc()) social_fail(404,'Account not found');
  $stmt=$conn->prepare('SELECT followed_id FROM follows WHERE follower_id=? AND followed_id=?');
  $stmt->bind_param('ii',$userId,$target);$stmt->execute();$following=(bool)$stmt->get_result()->fetch_assoc();
  $sql=$following?'DELETE FROM follows WHERE follower_id=? AND followed_id=?':'INSERT IGNORE INTO follows (follower_id,followed_id) VALUES (?,?)';
  $stmt=$conn->prepare($sql);$stmt->bind_param('ii',$userId,$target);
  if (!$stmt->execute()) social_fail(500,'Could not update following');
  if (!$following) {
    $notice=$conn->prepare("INSERT INTO notifications(recipient_id,actor_id,kind) VALUES (?,?,'follow')");
    $notice->bind_param('ii',$target,$userId);$notice->execute();
  }
  echo json_encode(['following'=>!$following]);exit;
}
social_fail(404,'Unsupported action');
