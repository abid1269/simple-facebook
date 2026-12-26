<?php
// We start the session and include the database connection on every page
// that needs user authentication or database access.
include 'includes/db.php';

// If the user is not logged in (if their user_id is not in the session),
// they are redirected to the login page. This protects the page.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit(); // It's important to exit after a redirect to stop further script execution.
}
if (empty($_SESSION['post_csrf'])) {
    $_SESSION['post_csrf'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Social Network</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <div class="container">
        <header>
            <h1><a href="index.php" class="header-link">My Social Network</a></h1>
            <nav>
                <a href="profile.php">My Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <div class="post-form">
            <form id="new-post-form" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['post_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <textarea name="content" id="post-content" placeholder="What's on your mind?"></textarea>
                <div class="form-actions">
                    <input type="file" name="media" id="media-input" accept="image/jpeg,image/png,image/gif,video/*,.mkv,.avi,.wmv,.flv,.m4v,.mov,.mpeg,.mpg,.3gp,.3g2,.mts,.m2ts,.ts,.ogv,.ogg">
                    <button type="submit">Post</button>
                </div>
                <div id="upload-feedback" class="upload-feedback" role="status" aria-live="polite" hidden>
                    <label for="upload-progress">Uploading media</label>
                    <progress id="upload-progress" max="100" value="0"></progress>
                    <span id="upload-status"></span>
                </div>
            </form>
        </div>

        <div id="feed">
            </div>

    </div>

    <script src="js/main.js"></script>
<?php include 'bottom-nav.php'; ?>
</body>
</html>