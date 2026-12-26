<?php
require 'includes/db.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function fail_comment($code, $message) { http_response_code($code); echo json_encode(['error' => $message]); exit; }
if (!isset($_SESSION['user_id'])) fail_comment(403, 'Sign in required');
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') fail_comment(405, 'Method not allowed');
$input = $method === 'POST' ? ($_POST['post_id'] ?? null) : ($_GET['post_id'] ?? null);
$postId = filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$postId) fail_comment(400, 'Invalid post');
if (empty($_SESSION['comment_csrf'])) $_SESSION['comment_csrf'] = bin2hex(random_bytes(32));
$stmt = $conn->prepare('SELECT id FROM posts WHERE id = ?'); if (!$stmt) fail_comment(500, 'Database error');
$stmt->bind_param('i', $postId); if (!$stmt->execute()) fail_comment(500, 'Database error');
$result = $stmt->get_result(); if (!$result || !$result->fetch_assoc()) fail_comment(404, 'Post not found');
$stmt->close();
if ($method === 'POST') {
    $token = $_POST['csrf'] ?? ''; if (!is_string($token) || !hash_equals($_SESSION['comment_csrf'], $token)) fail_comment(403, 'Invalid token');
    $comment = $_POST['comment'] ?? ''; if (!is_string($comment)) fail_comment(400, 'Invalid comment');
    $comment = trim($comment); if ($comment === '' || strlen($comment) > 4000 || !preg_match('//u', $comment) || preg_match_all('/./us', $comment) > 1000) fail_comment(400, 'Comment must be 1 to 1000 characters');
    $userId = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare('INSERT INTO comments (user_id, post_id, comment) VALUES (?, ?, ?)'); if (!$stmt) fail_comment(500, 'Database error');
    $stmt->bind_param('iis', $userId, $postId, $comment); if (!$stmt->execute()) fail_comment(500, 'Database error');
    $stmt->close();
    $author=$conn->prepare('SELECT user_id FROM posts WHERE id=?');$author->bind_param('i',$postId);$author->execute();
    $owner=(int)($author->get_result()->fetch_assoc()['user_id']??0);
    if ($owner && $owner!==$userId) {
        $notice=$conn->prepare("INSERT INTO notifications(recipient_id,actor_id,kind,post_id) VALUES (?,?,'comment',?)");
        $notice->bind_param('iii',$owner,$userId,$postId);$notice->execute();
    }
}
$stmt = $conn->prepare('SELECT c.comment, c.created_at, u.username FROM comments c JOIN users u ON u.id = c.user_id WHERE c.post_id = ? ORDER BY c.id DESC LIMIT 200'); if (!$stmt) fail_comment(500, 'Database error');
$stmt->bind_param('i', $postId); if (!$stmt->execute()) fail_comment(500, 'Database error');
$result = $stmt->get_result(); if (!$result) fail_comment(500, 'Database error');
echo json_encode(['csrf' => $_SESSION['comment_csrf'], 'comments' => array_reverse($result->fetch_all(MYSQLI_ASSOC))], JSON_INVALID_UTF8_SUBSTITUTE);
$stmt->close();
