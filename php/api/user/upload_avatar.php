<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';
require_once '../../core/uploads.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST']);

if (!isset($_FILES['avatar'])) {
    sendJsonResponse('error', null, 'No avatar file uploaded', 400);
}

$assetsDir = FLEXZONE_ROOT . '/assets';

try {
    // Check current avatar before overwriting so we can clean up stale files
    $oldStmt = $conn->prepare("SELECT avatar FROM users WHERE id = ? LIMIT 1");
    $oldStmt->bind_param('i', $userId);
    $oldStmt->execute();
    $oldRow = $oldStmt->get_result()->fetch_assoc();
    $oldStmt->close();
    $oldAvatar = $oldRow['avatar'] ?? null;

    $newFilename = saveProcessedImage($_FILES['avatar'], $assetsDir, "avatar_{$userId}", 5 * 1024 * 1024, 512);

    $updStmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $updStmt->bind_param('si', $newFilename, $userId);
    $updStmt->execute();
    $updStmt->close();

    if ($oldAvatar && $oldAvatar !== 'default_avatar.png' && $oldAvatar !== $newFilename) {
        $oldSafe = basename(str_replace('\\', '/', $oldAvatar));
        $oldPath = $assetsDir . DIRECTORY_SEPARATOR . $oldSafe;
        if (str_starts_with($oldSafe, "avatar_{$userId}_") && is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    sendJsonResponse('success', ['avatar' => $newFilename], 'Avatar updated!');
} catch (RuntimeException $uploadEx) {
    sendJsonResponse('error', null, $uploadEx->getMessage(), 400);
} catch (Throwable $e) {
    error_log('Upload avatar error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to save avatar', 500);
}
