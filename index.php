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
$storyUsers = $conn->query("SELECT u.id,u.username,u.profile_image,MAX(s.created_at) AS latest FROM stories s JOIN users u ON u.id=s.user_id WHERE s.expires_at>NOW() GROUP BY u.id,u.username,u.profile_image ORDER BY latest DESC LIMIT 25");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home · Luma</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css">
</head>
<body>

    <?php include 'includes/navigation.php'; ?>
    <main class="social-shell">
      <div class="social-content feed-layout">
        <div>
          <section class="luma-stories" aria-label="Community stories">
            <div class="story-strip">
              <a class="story-item" href="stories.php"><span class="story-ring"><span class="luma-story-add"><i class="fa-solid fa-plus" aria-hidden="true"></i></span></span>Your story</a>
              <?php if ($storyUsers): while ($story=$storyUsers->fetch_assoc()): ?>
                <a class="story-item" href="stories.php"><span class="story-ring"><img src="uploads/<?= rawurlencode(basename((string)$story['profile_image'])) ?>" alt=""></span><?= htmlspecialchars($story['username'],ENT_QUOTES,'UTF-8') ?></a>
              <?php endwhile; endif; ?>
              <?php if (!$storyUsers || $storyUsers->num_rows===0): ?><div class="story-placeholder">Be the first to share a story.</div><?php endif; ?>
            </div>
          </section>
          <div class="luma-section-head"><h1>For you</h1><a href="explore.php">Explore <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
          <button class="luma-create-trigger" type="button" aria-controls="composer-panel" aria-expanded="false"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i><span>Share a moment...</span></button>
          <div id="composer-panel" hidden><div class="post-form">
            <form id="new-post-form" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['post_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <label for="post-content" style="display:block;font-weight:750;margin-bottom:10px">Share a moment</label>
                <textarea name="content" id="post-content" placeholder="What's happening?"></textarea>
                <div class="form-actions">
                    <input type="file" name="media" id="media-input" accept="image/jpeg,image/png,image/gif,video/*,.mkv,.avi,.wmv,.flv,.m4v,.mov,.mpeg,.mpg,.3gp,.3g2,.mts,.m2ts,.ts,.ogv,.ogg">
                    <button type="submit">Share</button>
                </div>
                <div id="upload-feedback" class="upload-feedback" role="status" aria-live="polite" hidden>
                    <label for="upload-progress">Uploading media</label>
                    <progress id="upload-progress" max="100" value="0"></progress>
                    <span id="upload-status"></span>
                </div>
            </form>
          </div>
          </div>
          <div id="feed" aria-live="polite"><p>Loading posts…</p></div>
        </div>
        <aside class="social-aside">
          <h3>Welcome to Luma</h3>
          <p>A home for photos, videos, and the people you follow.</p>
          <p><a href="explore.php"><i class="fa-regular fa-compass"></i> Discover people</a></p>
          <p><a href="saved.php"><i class="fa-regular fa-bookmark"></i> Saved posts</a></p>
          <p style="margin-top:36px;font-size:12px">A community-inspired social platform in development. Respect others and share responsibly.</p>
        </aside>
      </div>
    </main>

    <script src="js/main.js"></script>

</body>
</html>