<?php
// =======================================================================
// == 1. INITIAL SETUP & SECURITY
// =======================================================================
include 'includes/db.php';

// If the user isn't logged in, they can't see any profile. Redirect them.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$logged_in_user_id = $_SESSION['user_id'];


// =======================================================================
// == 2. HANDLE POST REQUESTS (Profile & Bio Updates)
//    This block MUST come before any HTML is sent to the browser.
// =======================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_name'])) {
    // This is a request to update the user's name and bio
    
    // Sanitize and retrieve data from the form
    $fullName = trim($_POST['full_name']);
    $bio = trim($_POST['bio']);
    
    // Prepare and execute the database update
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, bio = ? WHERE id = ?");
    $stmt->bind_param("ssi", $fullName, $bio, $logged_in_user_id);
    
    if ($stmt->execute()) {
        // Successfully updated. The JS will handle reloading the page,
        // so we just exit the script to prevent further output.
        exit();
    } else {
        // If the update fails, send back an error response.
        http_response_code(500);
        echo "Database update failed.";
        exit();
    }
}


// =======================================================================
// == 3. FETCH DATA FOR DISPLAY
// =======================================================================

// Determine which user's profile we are viewing.
// If an 'id' is in the URL, view that user. Otherwise, view the logged-in user's own profile.
$profile_user_id = isset($_GET['id']) ? (int)$_GET['id'] : $logged_in_user_id;

// A boolean to easily check if the viewer is looking at their own profile
$is_own_profile = ($profile_user_id === $logged_in_user_id);

// --- Fetch data for the main site header (always the logged-in user) ---
$stmt_header = $conn->prepare("SELECT username, profile_image FROM users WHERE id = ?");
$stmt_header->bind_param("i", $logged_in_user_id);
$stmt_header->execute();
$user_result_header = $stmt_header->get_result();
$current_user_header = $user_result_header->fetch_assoc();

// --- Fetch data for the profile being viewed ---
$stmt_profile = $conn->prepare("SELECT username, full_name, bio, profile_image FROM users WHERE id = ?");
$stmt_profile->bind_param("i", $profile_user_id);
$stmt_profile->execute();
$result_profile = $stmt_profile->get_result();
$profile_user = $result_profile->fetch_assoc();

// If no user is found with that ID, show an error and stop.
if (!$profile_user) {
    echo "User not found.";
    exit();
}

// --- Fetch all posts belonging to the profile being viewed ---
$stmt_posts = $conn->prepare(
    "SELECT posts.id, posts.content, posts.created_at, COUNT(likes.id) as likes 
     FROM posts 
     LEFT JOIN likes ON posts.id = likes.post_id 
     WHERE posts.user_id = ? 
     GROUP BY posts.id 
     ORDER BY posts.created_at DESC"
);
$stmt_posts->bind_param("i", $profile_user_id);
$stmt_posts->execute();
$posts_result = $stmt_posts->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profile_user['username']); ?>'s Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/mobile.css">
</head>
<body>
    
    <header class="main-header">
        <div class="header-left">
            <a href="index.php"><i class="fa-brands fa-facebook logo"></i></a>
            <div class="search-bar">
                <i class="fa-solid fa-search"></i>
                <input type="text" placeholder="Search Facebook">
            </div>
        </div>
        <div class="header-center">
            <a href="index.php" class="nav-icon active"><i class="fa-solid fa-house"></i></a>
            <a href="#" class="nav-icon"><i class="fa-solid fa-user-friends"></i></a>
            <a href="#" class="nav-icon"><i class="fa-solid fa-play-circle"></i></a>
            <a href="#" class="nav-icon"><i class="fa-solid fa-store"></i></a>
        </div>
        <div class="header-right">
            <a href="profile.php">
                <img src="uploads/<?php echo htmlspecialchars($current_user_header['profile_image']); ?>" alt="Profile" class="profile-pic-small">
                <span><?php echo htmlspecialchars($current_user_header['username']); ?></span>
            </a>
            <a href="logout.php" style="font-size: 20px; margin-left:10px;"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </header>

    <main class="profile-container">
        <div class="profile-header-card">
            <div class="profile-cover" style="background-image: url('uploads/default-cover.jpg');">
                </div>
            <div class="profile-details">
                <img src="uploads/<?php echo htmlspecialchars($profile_user['profile_image']); ?>" alt="Profile Picture" class="profile-pic-large">
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($profile_user['full_name'] ?? $profile_user['username']); ?></h2>
                    <p class="bio"><?php echo nl2br(htmlspecialchars($profile_user['bio'] ?? 'Write a little about yourself...')); ?></p>
                </div>
            </div>
            <div class="profile-nav">
                <?php if ($is_own_profile): ?>
                    <button id="edit-profile-btn"><i class="fa-solid fa-pen"></i> Edit Profile</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="profile-body">
            <aside class="profile-intro-card">
                <h3>Intro</h3>
                <p><i class="fa-solid fa-user" style="margin-right: 8px;"></i>Username: <strong><?php echo htmlspecialchars($profile_user['username']); ?></strong></p>
                <?php if (!empty($profile_user['full_name'])): ?>
                    <p><i class="fa-solid fa-id-card" style="margin-right: 8px;"></i>Name: <strong><?php echo htmlspecialchars($profile_user['full_name']); ?></strong></p>
                <?php endif; ?>
            </aside>
            <section class="profile-posts-area">
                <div id="feed">
                    <?php if ($posts_result->num_rows > 0): ?>
                        <?php while($post = $posts_result->fetch_assoc()): ?>
                        <div class="post">
                            <div class="post-header">
                                <img src="uploads/<?php echo htmlspecialchars($profile_user['profile_image']); ?>" class="profile-pic-small">
                                <div class="post-author-info">
                                    <a href="profile.php?id=<?php echo $profile_user_id; ?>"><strong><?php echo htmlspecialchars($profile_user['username']); ?></strong></a>
                                    <small><?php echo date('F j, Y, g:i a', strtotime($post['created_at'])); ?></small>
                                </div>
                            </div>
                            <div class="post-content">
                                <p><?php echo htmlspecialchars($post['content']); ?></p>
                            </div>
                            <div class="post-actions">
                                <button class="like-btn" data-post-id="<?php echo $post['id']; ?>"><i class="fa-regular fa-thumbs-up"></i> Like (<?php echo $post['likes']; ?>)</button>
                                <button class="comment-btn" data-post-id="<?php echo $post['id']; ?>"><i class="fa-regular fa-message"></i> Comment</button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="post">
                            <p><?php echo htmlspecialchars($profile_user['username']); ?> hasn't posted anything yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <?php if ($is_own_profile): ?>
    <div id="edit-profile-modal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h3>Edit Your Profile</h3>
            <form id="edit-profile-form">
                <label for="full_name">Full Name:</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($profile_user['full_name'] ?? ''); ?>" placeholder="Your full name">
                
                <label for="bio">Bio:</label>
                <textarea id="bio" name="bio" placeholder="Describe yourself..."><?php echo htmlspecialchars($profile_user['bio'] ?? ''); ?></textarea>
                
                <button type="submit">Save Changes</button>
            </form>
            <hr style="margin: 20px 0;">
            <h4>Change Profile Picture</h4>
            <form id="upload-pic-form" enctype="multipart/form-data">
                <input type="file" name="profile_image" id="profile_image_input" accept="image/png, image/jpeg, image/gif" required>
                <button type="submit">Upload Image</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script src="js/main.js"></script>
<?php include 'bottom-nav.php'; ?>
</body>
</html>