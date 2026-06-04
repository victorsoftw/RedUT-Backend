<?php
/**
 * Railway PHP Router
 * Serves /storage/ files directly from the volume mount path,
 * bypassing PHP built-in server's symlink limitations.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve /storage/ files directly from the volume (no symlink needed)
if (strpos($uri, '/storage/') === 0) {
    // The volume is mounted at storage/app/public
    // Strip "/storage/" prefix and build real path
    $relativePath = substr($uri, strlen('/storage/'));
    $realPath = __DIR__ . '/../storage/app/public/' . $relativePath;
    $realPath = realpath($realPath);

    // Security: ensure the resolved path is within storage/app/public
    $allowedBase = realpath(__DIR__ . '/../storage/app/public');

    if ($realPath && $allowedBase && strpos($realPath, $allowedBase) === 0 && is_file($realPath)) {
        // Detect MIME type
        $ext = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
        $mimes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'svg'  => 'image/svg+xml',
            'pdf'  => 'application/pdf',
            'mp4'  => 'video/mp4',
            'webm' => 'video/webm',
            'mp3'  => 'audio/mpeg',
        ];
        $mime = $mimes[$ext] ?? mime_content_type($realPath) ?? 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($realPath));
        header('Cache-Control: public, max-age=31536000');
        readfile($realPath);
        exit;
    }

    // File not found in storage
    http_response_code(404);
    echo 'File not found.';
    exit;
}

// For all other requests, delegate to Laravel's index.php
require __DIR__ . '/index.php';
