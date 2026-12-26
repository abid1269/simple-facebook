# Mobile responsive layout

This branch introduces a mobile-first set of overrides in `css/mobile.css` while preserving existing desktop styles in `css/style.css`.

## What changed
- Feed, composer, post media, comments and header adapt to phone widths.
- Profile cover, avatar, details, cards and edit dialog stack on mobile.
- Login and registration fields fit small screens; text inputs use mobile-safe font sizing.
- Existing bottom navigation has larger touch targets and phone safe-area support.
- Video page has phone-friendly spacing and video aspect-ratio constraints.

## Manual QA checklist
1. Serve with PHP + MySQL configured (GitHub Pages cannot run PHP).
2. At 320, 375, 390, 430, 768, 1024 and 1440 CSS pixels, verify no horizontal scroll.
3. On mobile: sign in/up, create image/video posts, like/comment, edit profile and upload avatar.
4. Verify video playback and sticky bottom navigation on iOS Safari and Android Chrome.
5. Check the desktop feed/profile are visually unchanged at wider widths.

No database or backend changes are included. This branch has not been browser-tested against a running PHP server.
