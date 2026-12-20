<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';
require_once '../../core/uploads.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

$rawFile = validateString($_GET['file'] ?? '', 1, 255);
if ($rawFile === null) {
    http_response_code(400);
    exit('Invalid photo reference');
}

$basename = basename(str_replace('\\', '/', $rawFile));
if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $basename)) {
    http_response_code(400);
    exit('Invalid photo filename');
}

$stmt = $conn->prepare(
    "SELECT 1 FROM body_measurements
     WHERE user_id = ? AND (photo_front LIKE ? OR photo_side LIKE ? OR photo_back LIKE ?)
     LIMIT 1"
);
$like = '%' . escapeLikePattern($basename);
$stmt->bind_param('isss', $userId, $like, $like, $like);
$stmt->execute();
$ownsRow = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$ownsRow && !str_starts_with($basename, $userId . '_')) {
    http_response_code(403);
    exit('Forbidden');
}

$baseDir = realpath(FLEXZONE_ROOT . '/assets/progress_photos');
$targetPath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $basename) : false;

if (!$baseDir || !$targetPath || !str_starts_with($targetPath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($targetPath)) {
    http_response_code(404);
    exit('Not found');
}

$mime = detectImageMime($targetPath) ?? 'application/octet-stream';
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
    http_response_code(403);
    exit('Unsupported media type');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($targetPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
readfile($targetPath);
exit;
