<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

try {
    $stmt = $conn->prepare("SELECT id, username, avatar, settings FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        sendJsonResponse('error', null, 'User not found', 404);
    }

    $_SESSION['username'] = (string)$user['username'];

    sendJsonResponse('success', [
        'userid' => (int)$user['id'],
        'username' => (string)$user['username'],
        'avatar' => (string)($user['avatar'] ?: 'default_avatar.png'),
        'settings' => decodeJsonColumn($user['settings'] ?? null, ['units' => 'kg', 'theme' => 'dark', 'reminder_days' => 3]),
    ]);
} catch (Throwable $e) {
    error_log('get_user error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to verify user', 500);
}
