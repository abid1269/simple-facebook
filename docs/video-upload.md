# Video upload pipeline

## Deployment requirements

- PHP 7.4+ with `fileinfo`, `mysqli`, and `proc_open` enabled.
- System executables `ffmpeg` (built with `libx264` and AAC encoder) and `ffprobe` available in the PHP-FPM/Apache account's PATH.
- Configure PHP for uploads up to 200 MiB, e.g.:
  - `upload_max_filesize = 200M`
  - `post_max_size = 210M`
  - `max_file_uploads = 20`
  - `max_execution_time = 300` (or longer for slow hardware)
  - `memory_limit = 256M`
- Configure nginx/Apache proxy body-size and request-timeout limits accordingly (nginx: `client_max_body_size 210m;`). Also ensure PHP-FPM request termination and reverse proxy timeouts are adequate.
- `uploads/posts/` writable by the PHP account. Temp directory from `sys_get_temp_dir()` must have space for the input (up to 200 MiB) and destination must hold the converted MP4.
- Serve uploaded MP4 using `video/mp4`, support HTTP Range (206) requests, and **never execute uploaded files**. An Apache `.htaccess` is included; equivalent nginx configuration is needed if serving with nginx.
- Use HTTPS and limit concurrent transcodes at the web server/process manager. FFmpeg decoders handle untrusted content; keep FFmpeg patched and consider isolated low-privilege workers for production.

## Supported uploads

Images: JPEG, PNG, GIF (up to 10 MiB).

Common video extensions: MP4, M4V, MOV, WebM, MKV, AVI, WMV, FLV, MPEG/MPG, 3GP/3G2, TS/MTS/M2TS, OGV/OGG (up to 200 MiB and 10 minutes). Video containers/codecs work if the deployed FFmpeg build can decode them. No system can guarantee every possible proprietary codec will decode.

Videos are probed for a real video stream and plausible dimensions and duration. The source is staged outside the public folder, then transcoded to MP4 H.264 (libx264, Main profile, yuv420p, 30 fps maximum output, up to 1920x1080 bounds) + AAC stereo 128kbps 48kHz. `+faststart` moves the MP4 metadata to the start for progressive playback. Sources without an audio track remain silent.

The visible progress indicator measures **upload transfer progress**, then shows **Converting video to MP4…** while the backend processes it. It does not estimate FFmpeg's percentage. Posts appear only after successful conversion and database insertion. Server-side synchronous conversion can time out under load; a background queue and separate status endpoint would be advisable for higher traffic or larger uploads.

## QA

1. Confirm `ffmpeg -encoders` lists libx264 and AAC; confirm `ffprobe -version` works in the PHP service context.
2. Upload MP4, iPhone MOV/HEVC, WebM, MKV, AVI and WMV samples, including portrait and silent videos.
3. Verify stored video filename ends in `.mp4`, its streams report `h264` and `aac` when audio exists, and `moov` is positioned for fast start.
4. Check iOS Safari, Android Chrome, desktop Chrome, Firefox and Safari; verify range responses and seek.
5. Test zero-byte, invalid extension, fake video, mismatched image, oversize (>200MiB), excessive duration (>10min), huge frame dimensions, missing FFmpeg, full storage and interrupted network.
6. Verify rejected uploads leave no files; verify no HTML/JS is executed by viewing uploaded content.

## Known limitations

Legacy video uploads remain in their existing formats until migrated separately. Upload percentage does not reflect the encoding phase. Runtime FFmpeg and real-device playback require deployment to test; PHP/JS syntax checks alone do not verify the codecs or hosting configuration.
