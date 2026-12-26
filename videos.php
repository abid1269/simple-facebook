<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$videos = $conn->query("SELECT p.id, p.content, p.media_path, p.created_at, u.username, (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes FROM posts p JOIN users u ON u.id = p.user_id WHERE p.media_type = 'video' AND p.media_path IS NOT NULL ORDER BY p.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Video | My Social Network</title>
        <style>
* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
@media (max-width: 600px) { .video-header { padding: 12px 14px; } .video-header h1 { font-size: 21px; } .video-header a { font-size: 14px; } .video-feed { width: 100%; margin: 12px auto; padding: 0 10px; } .video-card, .video-empty { border-radius: 10px; margin-bottom: 12px; } .video-card .details, .video-empty { padding: 14px; } .video-card video { max-height: 65dvh; } .video-card button { min-height: 44px; } }
@media (max-width: 360px) { .video-header { gap: 8px; } .video-header a { text-align: right; } }
body { margin: 0; background: #f0f2f5; color: #1c1e21; font: 15px system-ui, sans-serif; }
            .video-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; background: #fff; padding: 16px max(16px, calc((100% - 700px)/2)); box-shadow: 0 1px 5px #0001; }
            .video-header h1 { margin: 0; font-size: 24px; }
            .video-header a { color: #1877f2; font-weight: 700; text-decoration: none; }
            .video-feed { max-width: 700px; margin: 22px auto; padding: 0 12px; }
            .video-card, .video-empty { background: #fff; border-radius: 14px; margin-bottom: 16px; overflow: hidden; box-shadow: 0 2px 8px #0001; }
            .video-card .details, .video-empty { padding: 18px; }
.video-card h2 { font-size: 16px; margin: 0 0 4px; } .video-card time { color: #65676b; font-size: 12px; }
            .video-card p { white-space: pre-wrap; overflow-wrap: anywhere; }
            .video-card video { display: block; width: 100%; max-height: 70vh; background: #111; }
            .video-card button { border: 0; background: #e7f3ff; border-radius: 8px; color: #1877f2; font-weight: 700; padding: 10px 16px; cursor: pointer; }
            .video-empty a { color: #1877f2; }
            </style>
            </head>
            <body>
                <header class="video-header"><h1>Video</h1><a href="index.php">Share a video</a></header>
                <main class="video-feed" aria-label="Videos">
                    <?php if (!$videos): ?>
                        <p class="video-empty">Videos could not be loaded. Please try again later.</p>
                        <?php elseif ($videos->num_rows === 0): ?>
                            <div class="video-empty"><h2>No videos yet</h2><p>Share a video from the <a href="index.php">home feed</a> to see it here.</p></div>
                            <?php else: while ($v = $videos->fetch_assoc()): ?>
                                <article class="video-card">
                                    <div class="details">
                                        <h2><?= htmlspecialchars((string)$v['username'], ENT_QUOTES, 'UTF-8') ?></h2>
                                        <time><?= htmlspecialchars((string)$v['created_at'], ENT_QUOTES, 'UTF-8') ?></time>
                                        <p><?= htmlspecialchars((string)$v['content'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <video controls playsinline preload="metadata" src="uploads/posts/<?= rawurlencode(basename((string)$v['media_path'])) ?>">Your browser cannot play this video.</video>
                            <div class="details"><button type="button" class="video-like" data-id="<?= (int)$v['id'] ?>">Like · <?= (int)$v['likes'] ?></button></div>
                            </article>
                            <?php endwhile; endif; ?>
                            </main>
                            <?php include 'bottom-nav.php'; ?>
                            <script>
                                document.querySelectorAll('.video-like').forEach(button => button.addEventListener('click', async () => {
                                    button.disabled = true;
                                    try { const body = new URLSearchParams({post_id: button.dataset.id}); const response = await fetch('like.php', {method: 'POST', body}); if (!response.ok) throw new Error(); location.reload(); }
                                    catch (error) { button.disabled = false; alert('Could not update like. Please try again.'); }
                                }));
                                </script>
                                </body>
                                </html>