<?php
include 'includes/db.php';

// ... after include 'includes/db.php';

// Handle profile update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_name'])) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(403); exit();
    }
    
    $fullName = $_POST['full_name'];
    $bio = $_POST['bio'];
    $userId = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, bio = ? WHERE id = ?");
    $stmt->bind_param("ssi", $fullName, $bio, $userId);
    
    if ($stmt->execute()) {
        // We don't need to output anything, the JS will reload the page
        exit();
    } else {
        http_response_code(500);
        echo "Database update failed.";
        exit();
    }
}

// ... the rest of the file continues below this block

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit();
}

$userId = $_SESSION['user_id'];
$uploadDir = 'uploads/';

if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
    $file = $_FILES['profile_image'];
    $fileName = basename($file['name']);
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileType = $file['type'];
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($fileType, $allowedTypes)) {
        http_response_code(400);
        echo "Invalid file type.";
        exit();
    }
    
    // Validate file size (e.g., max 2MB)
    if ($fileSize > 2097152) {
        http_response_code(400);
        echo "File is too large.";
        exit();
    }
    
    // Create a unique file name to prevent overwriting
    $newFileName = uniqid('', true) . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
    $destination = $uploadDir . $newFileName;
    
    if (move_uploaded_file($fileTmpName, $destination)) {
        // Update database
        $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        $stmt->bind_param("si", $newFileName, $userId);
        $stmt->execute();
        
        echo "Upload successful.";
    } else {
        http_response_code(500);
        echo "Failed to move file.";
    }
} else {
    http_response_code(400);
    echo "No file uploaded or an error occurred.";
}
?>