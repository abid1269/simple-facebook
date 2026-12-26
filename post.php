<?php
require 'includes/db.php';
require_once 'includes/media.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    media_error('Please log in to continue.', 403);
}
$action = $_GET['action'] ?? '';
$userId = (int) $_SESSION['user_id'];

if ($action === 'create_post') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        media_error('Method not allowed.', 405);
    }
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        media_error('Upload exceeds server post_max_size.', 413);
    }
    if (empty($_SESSION['post_csrf']) || !hash_equals($_SESSION['post_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        media_error('Session expired. Refresh the page and try again.', 403);
    }
    $content = trim((string) ($_POST['content'] ?? ''));
    if (strlen($content) > 10000) {
        media_error('Post text is too long.');
    }
    $mediaPath = null;
    $mediaType = null;
    if (isset($_FILES['media']) && ($_FILES['media']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            [$mediaPath, $mediaType] = ingest_media($_FILES['media'], __DIR__ . '/uploads/posts/');
        } catch (MediaUploadException $error) {
            media_error($error->getMessage(), $error->getCode() ?: 400);
        } catch (Throwable $error) {
            error_log('Media processing error: ' . $error->getMessage());
            media_error('Media processing is unavailable. Check FFmpeg installation and server limits.', 503);
        }
    }
    if ($content === '' && $mediaPath === null) {
        media_error('Write something or attach a file.');
    }
    $sql = 'INSERT INTO posts (user_id, content, media_path, media_type) VALUES (?, ?, ?, ?)';
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        if ($mediaPath !== null) @unlink(__DIR__ . '/uploads/posts/' . $mediaPath);
        media_error('Could not save post.', 500);
    }
    $stmt->bind_param('isss', $userId, $content, $mediaPath, $mediaType);
    if (!$stmt->execute()) {
        if ($mediaPath !== null) @unlink(__DIR__ . '/uploads/posts/' . $mediaPath);
        media_error('Could not save post.', 500);
    }
    echo json_encode(['success' => 'Post created', 'media_type' => $mediaType]);
} elseif ($action === 'get_posts') {
    $sql = "SELECT posts.id, posts.content, posts.media_path, posts.media_type,
                   posts.created_at, users.id AS user_id, users.username,
                   users.profile_image, COUNT(likes.id) AS likes,
                   EXISTS(SELECT 1 FROM likes li WHERE li.post_id=posts.id AND li.user_id=?) AS liked,
                   EXISTS(SELECT 1 FROM saved_posts sp WHERE sp.post_id=posts.id AND sp.user_id=?) AS saved
            FROM posts JOIN users ON posts.user_id = users.id
            LEFT JOIN likes ON posts.id = likes.post_id
            GROUP BY posts.id ORDER BY posts.created_at DESC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) media_error('Could not load posts.', 500);
    $stmt->bind_param('ii', $userId, $userId);
    if (!$stmt->execute()) media_error('Could not load posts.', 500);
    echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC), JSON_INVALID_UTF8_SUBSTITUTE);
} else {
    media_error('Unknown action.', 404);
}
