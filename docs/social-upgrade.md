# Luma · Social Platform Upgrade

A responsive, independent-brand social experience inspired by familiar photo-sharing UX, built on the existing PHP/MySQL repository.

## Implemented in this branch

- Desktop sidebar and mobile bottom navigation
- Home feed with media, comments, like toggles, post sharing, saved posts, user-specific like/save states
- Explore grid and account search
- Profiles with posts, media, follower counts, follow/unfollow controls, editing and profile-photo upload
- 24-hour **story listing** with authenticated photo/video uploads (server-side display expiry)
- Reels video feed
- Private 1:1 messages with conversation history and read timestamps (not real-time/push)
- Activity notifications for follow, likes, comments and messages
- Login, registration, and logout with basic validation and CSRF checks
- Existing FFmpeg MP4 transcoding foundation and upload transfer progress from parent branch

## IMPORTANT: database migration required

Back up your MySQL database and run `migrations/001_social_features.sql` against `simple_facebook` **before** deploying this branch. The new pages expect the following tables: `follows`, `saved_posts`, `stories`, `direct_messages`, `notifications`.

The base `users`, `posts`, `likes`, and `comments` tables are expected to match those already used by the original project. Migration assumes existing `users.id` and `posts.id` are INT; check the exact signedness before running foreign keys.

## FFmpeg / hosting

Follow `docs/video-upload.md` for FFmpeg, ffprobe, MIME/range support, PHP process execution, upload limits, memory and execution timeout configuration. PHP and MySQL hosting is required; GitHub Pages cannot execute PHP.

The branch was created from `feat/ffmpeg-video-uploads`. Merging to `main` includes the FFmpeg changes too. Another open branch `feat/mobile-responsive-layout` modifies overlapping UI code: review merge conflicts rather than merging both blindly.

## Production readiness: NOT YET

This is a functional application foundation, **not** a feature-complete or production-hardened Instagram equivalent. Do not go live without automated integration tests, real-device QA, a proper migration/rollback plan, rate limiting, spam and abuse safeguards, content moderation/reporting tools, hardened media sandboxing, logging/alerts, backups, accessible usability review, and security review.

Not included: real-time DMs/push notifications, private accounts, blocking/restricting, reports/moderation queue, multi-photo carousel uploads, collaborative posts, custom story stickers/music, live streaming, filters/editor, video thumbnails/transcoding queue, account recovery/email verification, 2FA, algorithmic recommendations, analytics/ads, commerce, location tagging, hashtags, translations, advanced search, accessibility audit, or infinite-scroll pagination.

Stories are hidden from the viewer after 24 hours, but their files remain on disk; schedule private media cleanup and revoke direct URL access if strict expiry or sensitive stories are desired.

## Manual QA

1. Back up database and apply migration in a staging environment.
2. Confirm page access: sign in, sign out, register, home, Explore, profile, Reels, Stories, Saved, Messages, Notifications.
3. Test as two accounts: follow/unfollow, send/read messages, like/unlike, comment, save/unsave, verify notification records.
4. Test uploads (images/videos with common formats) and FFmpeg conversion on host.
5. Test failed CSRF, invalid media, oversized uploads, missing media, invalid IDs, account permissions and HTML-in-text escaping.
6. Test widths 320/360/390/430/768/1024/1440 and iOS Safari/Android Chrome/desktop browsers.
7. Test full backup restore and rollback. Do not run migration directly in production without a backup.
