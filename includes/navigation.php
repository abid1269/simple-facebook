<?php
$page = basename($_SERVER['PHP_SELF']);
$links = [
    ['index.php','fa-house','Home'],
    ['explore.php','fa-compass','Explore'],
    ['stories.php','fa-circle-play','Stories'],
    ['messages.php','fa-paper-plane','Messages'],
    ['notifications.php','fa-heart','Notifications'],
    ['videos.php','fa-clapperboard','Reels'],
    ['saved.php','fa-bookmark','Saved'],
    ['profile.php','fa-user','Profile']
];
?>
<nav class="social-sidebar" aria-label="Primary navigation">
  <a href="index.php" class="social-wordmark" aria-label="Luma home">luma<span>.</span></a>
  <div class="social-links">
    <?php foreach ($links as [$href,$icon,$label]): ?>
      <a href="<?= $href ?>" <?= $page === $href ? 'aria-current="page"' : '' ?>>
        <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><span><?= $label ?></span>
      </a>
    <?php endforeach; ?>
    <a href="index.php#new-post-form"><i class="fa-regular fa-square-plus" aria-hidden="true"></i><span>Create</span></a>
  </div>
  <div class="sidebar-footer"><a href="logout.php"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log out</a></div>
</nav>
<nav class="social-mobile-nav" aria-label="Mobile navigation">
  <?php foreach ([$links[0],$links[1],$links[3],$links[7]] as [$href,$icon,$label]): ?>
    <a href="<?= $href ?>" <?= $page === $href ? 'aria-current="page"' : '' ?> aria-label="<?= $label ?>"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><span><?= $label ?></span></a>
  <?php endforeach; ?>
  <a href="index.php#new-post-form" aria-label="Create post"><i class="fa-regular fa-square-plus" aria-hidden="true"></i><span>Create</span></a>
</nav>