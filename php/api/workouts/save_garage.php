<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';
require_once '../../core/WorkoutGenerator.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST'], $jsonBody);

$rawEquipment = $jsonBody['equipment'] ?? $_POST['equipment'] ?? null;
if (is_string($rawEquipment)) {
    $decoded = json_decode($rawEquipment, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        sendJsonResponse('error', null, 'Invalid equipment JSON array', 400);
    }
    $rawEquipment = $decoded;
}

if (!is_array($rawEquipment)) {
    sendJsonResponse('error', null, 'Equipment must be an array', 400);
}

$allowedIds = ['kettlebell', 'bench', 'barbell', 'dumbbells', 'pullup_bar', 'treadmill', 'bike', 'resistance_band'];
$legacyMap = ['dumbbell' => 'dumbbells', 'bands' => 'resistance_band'];

$cleaned = [];
foreach ($rawEquipment as $item) {
    if (!is_string($item)) {
        continue;
    }
    $slug = strtolower(trim($item));
    $slug = $legacyMap[$slug] ?? $slug;
    if (in_array($slug, $allowedIds, true) && !in_array($slug, $cleaned, true)) {
        $cleaned[] = $slug;
    }
}

$encoded = json_encode($cleaned, JSON_UNESCAPED_SLASHES);

try {
    $stmt = $conn->prepare("UPDATE users SET garage = ? WHERE id = ?");
    $stmt->bind_param('si', $encoded, $userId);
    $stmt->execute();
    $stmt->close();

    sendJsonResponse('success', ['garage' => $cleaned], 'Garage equipment saved');
} catch (Throwable $e) {
    error_log('Save garage error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to save garage equipment', 500);
}
