# Luma Premium UI — design upgrade

## Design direction
Instagram-inspired, content-first mobile usability with an original Luma visual identity: refined typography, restrained pink-violet-gold gradient, optional dark appearance, and subtle motion.

## Changes
- Compact fixed-on-scroll mobile top header (brand, theme toggle, notifications, messages).
- Flat, horizontal story rail instead of a large bordered box.
- A compact “Share a moment” control that expands the existing upload composer (including when following a Create deep link).
- Full-width, borderless mobile feed cards, compact post headers and better media prominence.
- Five balanced mobile bottom-navigation actions: Home / Reels / Create / Explore / Profile.
- Desktop left sidebar remains; theme toggle available there.
- Theme preference saved to localStorage and applied to all PHP pages with the shared stylesheet; login/register styles improved.
- Existing vertical-swipe Reels retained; their fullscreen header stays hidden.

## Where to find the change
This branch is based on `feat/vertical-swipe-reels`, which already contains the earlier Instagram-style social platform work and FFmpeg uploader.

Changes are limited to HTML/CSS/client-side UI and do not require new database migrations.

## How to test on XAMPP
1. Back up your site folder (and keep your existing `uploads/` and local database).
2. Merge this PR into its base branch and update your local checkout to the resulting branch, or copy the changed files from this branch.
3. Make sure `css/premium.css` and `js/appearance.js` are present.
4. Hard refresh your local URL and verify stylesheet requests return 200.
5. Test at mobile widths 320, 375, 390 and 430 px, as well as tablets and desktop.
6. Test theme switch (including refresh), bottom navigation, story links, composer show/hide and direct Create link.
7. Upload a new image and new video and verify video playback; test swipe Reels. Test the profile edit form and login/register in both themes.

## Known limitations
No live browser or device testing was performed through the GitHub connector. This is a visual refresh, not an exact copy of Instagram's brand or functionality. Some deeper server-side/social features still need the production-hardening work described in `docs/social-upgrade.md`. No production deployment is implied.
