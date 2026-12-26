<?php $navPage = basename($_SERVER['PHP_SELF']); ?>
<style>
    body { padding-bottom: calc(84px + env(safe-area-inset-bottom)) !important; }
    .demo-bottom-nav { position: fixed; z-index: 1000; bottom: 0; left: 50%; transform: translateX(-50%); display: flex; justify-content: space-around; align-items: stretch; width: min(100%, 720px); padding: 6px 4px max(6px, env(safe-area-inset-bottom)); background: #fff; border: 1px solid #e4e6eb; border-radius: 16px 16px 0 0; box-shadow: 0 -4px 20px rgba(0,0,0,.08); }
    .demo-bottom-nav a, .demo-bottom-nav span.nav-disabled { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; min-height: 52px; color: #65676b; text-decoration: none; font: 600 12px system-ui, sans-serif; }
    .demo-bottom-nav .nav-icon { font-size: 22px; line-height: 1; }
    .demo-bottom-nav a[aria-current="page"] { color: #1877f2; border-bottom: 3px solid #1877f2; }
    .demo-bottom-nav .nav-disabled { opacity: .55; }
    @media (max-width: 600px) { .demo-bottom-nav { width: 100%; border-left: 0; border-right: 0; border-radius: 12px 12px 0 0; } .demo-bottom-nav a, .demo-bottom-nav span.nav-disabled { min-width: 0; min-height: 56px; font-size: 11px; text-align: center; } .demo-bottom-nav .nav-icon { font-size: 24px; } }
    </style>
    <nav class="demo-bottom-nav" aria-label="Main navigation">
    <a href="index.php"<?= $navPage === 'index.php' ? ' aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">⌂</span>Home</a>
    <a href="videos.php"<?= $navPage === 'videos.php' ? ' aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">▷</span>Video</a>
    <a href="profile.php"<?= $navPage === 'profile.php' ? ' aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">◉</span>Profile</a>
    <span class="nav-disabled" aria-disabled="true" title="Games coming soon"><span class="nav-icon" aria-hidden="true">♟</span>Games · Soon</span>
</nav>