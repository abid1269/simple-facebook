<?php
/**
 * Validated media ingestion. Requires PHP 7.4+, fileinfo, proc_open, ffmpeg and ffprobe.
 * Upload bytes are staged in the OS temp directory, never served directly.
 */
const MAX_VIDEO_BYTES = 209715200; // 200 MiB
const MAX_IMAGE_BYTES = 10485760; // 10 MiB
const MAX_VIDEO_SECONDS = 600; // 10 minutes

class MediaUploadException extends RuntimeException {}

function media_error(string $message, int $status = 400): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message]);
    exit;
}

function media_command(array $command, ?string &$stdout = null): int {
    $log = tempnam(sys_get_temp_dir(), 'media-log-');
    if ($log === false) {
        throw new RuntimeException('Cannot create conversion log');
    }
    try {
        // Array arguments avoid shell interpolation; untrusted names are never commands.
        $process = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['file', $log, 'a'],
        ], $pipes, null, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('Media processor unavailable');
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        return proc_close($process);
    } finally {
        @unlink($log);
    }
}

function ingest_media(array $file, string $destinationDir): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        media_error('Invalid upload.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        media_error($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'File exceeds the server upload limit.' : 'Upload did not complete.');
    }
    $size = (int) ($file['size'] ?? 0);
    $tmp = $file['tmp_name'] ?? '';
    if ($size <= 0 || $size > MAX_VIDEO_BYTES || !is_string($tmp) || !is_uploaded_file($tmp)) {
        media_error('Invalid file or file exceeds the 200 MB limit.');
    }
    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $videoExtensions = ['mp4', 'm4v', 'mov', 'webm', 'mkv', 'avi', 'wmv', 'flv',
        'mpeg', 'mpg', '3gp', '3g2', 'ts', 'mts', 'm2ts', 'ogv', 'ogg'];
    if (!in_array($extension, array_merge($imageExtensions, $videoExtensions), true)) {
        media_error('Unsupported file extension.');
    }
    if (!is_dir($destinationDir) || !is_writable($destinationDir)) {
        media_error('Media storage is not configured.', 500);
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $isImage = in_array($extension, $imageExtensions, true);
    if ($isImage) {
        $allowedImages = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        $details = @getimagesize($tmp);
        if ($size > MAX_IMAGE_BYTES || !isset($allowedImages[$mime]) || $details === false ||
            ($details[0] * $details[1]) > 40000000) {
            media_error('Invalid image or image exceeds 10 MB.');
        }
        // Never keep client-provided filenames or executable extensions.
        $name = bin2hex(random_bytes(16)) . '.' . $allowedImages[$mime];
        if (!move_uploaded_file($tmp, $destinationDir . $name)) {
            media_error('Could not save image.', 500);
        }
        return [$name, 'image'];
    }

    // finfo is advisory for containers; ffprobe validates actual decodable streams.
    $permittedMime = ['application/octet-stream', 'application/x-troff-msvideo',
        'application/vnd.ms-asf', 'video/x-ms-asf', 'application/x-msvideo', 'application/x-matroska', 'application/ogg',
        'application/mp4', 'application/x-quicktime', 'application/x-flv',
        'video/mp4', 'video/quicktime', 'video/x-m4v', 'video/webm',
        'video/x-matroska', 'video/x-msvideo', 'video/x-ms-wmv', 'video/x-flv',
        'video/mpeg', 'video/3gpp', 'video/3gpp2', 'video/mp2t', 'video/ogg'];
    if (!in_array($mime, $permittedMime, true)) {
        media_error('File does not appear to be a video.');
    }
    if (!function_exists('proc_open')) {
        media_error('FFmpeg integration is not enabled on this server.', 503);
    }
    $staged = tempnam(sys_get_temp_dir(), 'media-in-');
    if ($staged === false) {
        media_error('Temporary storage is unavailable.', 500);
    }
    $output = $destinationDir . bin2hex(random_bytes(16)) . '.mp4';
    $completed = false;
    try {
        if (!move_uploaded_file($tmp, $staged)) {
            throw new MediaUploadException('Could not stage video upload.', 500);
        }
        $probeJson = '';
        $probeExit = media_command(['ffprobe', '-v', 'error', '-protocol_whitelist', 'file,pipe',
            '-show_entries', 'format=duration:stream=codec_type,width,height',
            '-of', 'json', $staged], $probeJson);
        $probe = json_decode($probeJson, true);
        if ($probeExit !== 0 || !is_array($probe)) {
            throw new MediaUploadException('Video file could not be validated.', 400);
        }
        $duration = (float) ($probe['format']['duration'] ?? 0);
        $validVideo = false;
        foreach (($probe['streams'] ?? []) as $stream) {
            if (($stream['codec_type'] ?? '') === 'video') {
                $width = (int) ($stream['width'] ?? 0);
                $height = (int) ($stream['height'] ?? 0);
                if ($width > 0 && $height > 0 && $width <= 4096 && $height <= 4096 &&
                    $width * $height <= 8847360) {
                    $validVideo = true;
                }
                break;
            }
        }
        if (!$validVideo || !is_finite($duration) || $duration <= 0 || $duration > MAX_VIDEO_SECONDS) {
            throw new MediaUploadException('Video must be decodable, under 10 minutes, and no larger than 4K.', 400);
        }

        // Produce MP4 for browser/mobile playback. Scale preserves portrait/landscape.
        // Restrict CPU/thread use, resources and execution time at the hosting layer as well.
        @set_time_limit(300);
        $filter = 'fps=30,scale=1920:1080:force_original_aspect_ratio=decrease:force_divisible_by=2,setsar=1,format=yuv420p';
        $args = ['ffmpeg', '-hide_banner', '-loglevel', 'error', '-nostdin', '-y',
            '-protocol_whitelist', 'file,pipe', '-i', $staged,
            '-map', '0:v:0', '-map', '0:a:0?', '-map_metadata', '-1', '-map_chapters', '-1',
            '-vf', $filter, '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23',
            '-profile:v', 'main', '-level:v', '4.1', '-c:a', 'aac', '-b:a', '128k',
            '-ar', '48000', '-ac', '2', '-movflags', '+faststart',
            '-max_muxing_queue_size', '1024', '-f', 'mp4', $output];
        $ignored = '';
        if (media_command($args, $ignored) !== 0 || !is_file($output) || filesize($output) === 0) {
            throw new MediaUploadException('Video conversion failed. Try a different source video.', 422);
        }
        $completed = true;
        return [basename($output), 'video'];
    } finally {
        @unlink($staged);
        if (!$completed) {
            @unlink($output);
        }
    }
}
