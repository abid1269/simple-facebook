<?php
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit();
}

$action = $_GET['action'];
$userId = $_SESSION['user_id'];

if ($action == 'create_post') {
    $content = $_POST['content'];
    $mediaPath = null;
    $mediaType = null;

    // --- FILE UPLOAD LOGIC ---
    if (isset($_FILES['media']) && $_FILES['media']['error'] == 0) {
        $uploadDir = 'uploads/posts/';
        $file = $_FILES['media'];
        
        $fileName = basename($file['name']);
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileType = $file['type'];

        // Allowed image types
        $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif'];
        // Allowed video types
        $allowedVideoTypes = ['video/mp4', 'video/webm', 'video/ogg'];

        if (in_array($fileType, $allowedImageTypes)) {
            $mediaType = 'image';
        } elseif (in_array($fileType, $allowedVideoTypes)) {
            $mediaType = 'video';
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid file type. Only JPG, PNG, GIF, MP4, WEBM, OGG are allowed.']);
            exit();
        }

        // Check file size (e.g., max 50MB for videos)
        if ($fileSize > 52428800) {
            http_response_code(400);
            echo json_encode(['error' => 'File is too large. Max size is 50MB.']);
            exit();
        }

        // Create a unique file name
        $newFileName = uniqid('', true) . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
        $destination = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpName, $destination)) {
            $mediaPath = $newFileName;
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to upload file.']);
            exit();
        }
    }
    // --- END FILE UPLOAD LOGIC ---

    // Insert post into database
    $sql = "INSERT INTO posts (user_id, content, media_path, media_type) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $userId, $content, $mediaPath, $mediaType);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => 'Post created']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Database error.']);
    }

} elseif ($action == 'get_posts') {
    $sql = "SELECT 
                posts.id, 
                posts.content,
                posts.media_path,
                posts.media_type, 
                posts.created_at,
                users.id as user_id, 
                users.username,
                users.profile_image, 
                COUNT(likes.id) as likes
            FROM posts
            JOIN users ON posts.user_id = users.id
            LEFT JOIN likes ON posts.id = likes.post_id
            GROUP BY posts.id
            ORDER BY posts.created_at DESC";
            
    $result = $conn->query($sql);
    $posts = [];
    while($row = $result->fetch_assoc()) {
        $posts[] = $row;
    }
    echo json_encode($posts);
}
?>