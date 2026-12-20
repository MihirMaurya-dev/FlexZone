<?php
declare(strict_types=1);

if (!defined('FLEXZONE_APP')) {
    exit('Direct access forbidden');
}

/**
 * Safely detects an image's MIME type using getimagesize() and optional fileinfo extension.
 */
function detectImageMime(string $path): ?string {
    $imgInfo = @getimagesize($path);
    $mime = ($imgInfo !== false && !empty($imgInfo['mime'])) ? (string)$imgInfo['mime'] : null;

    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($path);
        if (is_string($detected) && $detected !== '') {
            $mime = $detected;
        }
    }

    return $mime;
}

/**
 * Validates, re-encodes (stripping EXIF/polyglot payloads), and saves an uploaded image as WebP (or JPEG fallback).
 */
function saveProcessedImage(
    array $file,
    string $destDir,
    string $filenamePrefix,
    int $maxBytes = 5242880,
    int $maxDimension = 1600
): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed with error code ' . (int)($file['error'] ?? -1));
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Invalid uploaded file');
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        throw new RuntimeException('File size must be under ' . round($maxBytes / 1048576, 1) . ' MB');
    }

    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
        throw new RuntimeException('Corrupted or invalid image dimensions');
    }

    $mime = detectImageMime($tmpPath);

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!is_string($mime) || !in_array($mime, $allowedMimes, true)) {
        throw new RuntimeException('Only JPG, PNG, WebP, and GIF images are allowed');
    }

    if (!extension_loaded('gd')) {
        throw new RuntimeException('Server GD image extension is required for safe upload processing');
    }

    if (!is_dir($destDir) && !@mkdir($destDir, 0755, true)) {
        throw new RuntimeException('Failed to create destination directory');
    }
    if (!is_writable($destDir)) {
        throw new RuntimeException('Upload directory is not writable');
    }

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmpPath),
        'image/png' => @imagecreatefrompng($tmpPath),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
        'image/gif' => @imagecreatefromgif($tmpPath),
        default => false,
    };

    if (!$src) {
        throw new RuntimeException('Unable to decode uploaded image');
    }

    $origW = imagesx($src);
    $origH = imagesy($src);
    $targetW = $origW;
    $targetH = $origH;

    if ($origW > $maxDimension || $origH > $maxDimension) {
        $ratio = min($maxDimension / $origW, $maxDimension / $origH);
        $targetW = max(1, (int)round($origW * $ratio));
        $targetH = max(1, (int)round($origH * $ratio));
    }

    $canvas = imagecreatetruecolor($targetW, $targetH);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefill($canvas, 0, 0, $transparent);
    imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filenamePrefix);
    $rand = bin2hex(random_bytes(6));

    if (function_exists('imagewebp')) {
        $filename = $safePrefix . '_' . $rand . '.webp';
        $destPath = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        $saved = imagewebp($canvas, $destPath, 86);
    } else {
        $filename = $safePrefix . '_' . $rand . '.jpg';
        $destPath = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        $saved = imagejpeg($canvas, $destPath, 88);
    }

    imagedestroy($src);
    imagedestroy($canvas);

    if (!$saved || !is_file($destPath)) {
        throw new RuntimeException('Failed to write processed image');
    }

    return $filename;
}
