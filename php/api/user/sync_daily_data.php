<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$data = readJsonBody();
$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST'], $data);

$updates = [];
$params = [];
$types = '';

if (isset($data['hydration_data'])) {
    if (!is_array($data['hydration_data'])) {
        sendJsonResponse('error', null, 'Invalid hydration_data format', 400);
    }
    $hDate = validateDateYmd($data['hydration_data']['date'] ?? '') ?? gmdate('Y-m-d');
    $hCount = validateInt($data['hydration_data']['count'] ?? 0, 0, 24) ?? 0;
    $updates[] = 'hydration_data = ?';
    $params[] = json_encode(['date' => $hDate, 'count' => $hCount], JSON_UNESCAPED_SLASHES);
    $types .= 's';
}

if (isset($data['challenge_data'])) {
    if (!is_array($data['challenge_data'])) {
        sendJsonResponse('error', null, 'Invalid challenge_data format', 400);
    }
    $cDate = validateDateYmd($data['challenge_data']['date'] ?? '') ?? gmdate('Y-m-d');
    $cText = validateString($data['challenge_data']['text'] ?? '', 0, 255) ?? '';
    $cCompleted = (bool)($data['challenge_data']['completed'] ?? false);
    $updates[] = 'challenge_data = ?';
    $params[] = json_encode(['date' => $cDate, 'text' => $cText, 'completed' => $cCompleted], JSON_UNESCAPED_SLASHES);
    $types .= 's';
}

if (empty($updates)) {
    sendJsonResponse('error', null, 'No daily data provided to sync', 400);
}

try {
    $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?';
    $params[] = $userId;
    $types .= 'i';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->close();

    sendJsonResponse('success', null, 'Daily data synced');
} catch (Throwable $e) {
    error_log('Sync daily data error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Database error syncing daily data', 500);
}
