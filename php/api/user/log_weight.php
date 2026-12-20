<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST'], $jsonBody);

$unit = validateEnum($jsonBody['unit'] ?? $_POST['unit'] ?? 'kg', ['kg', 'lbs']) ?? 'kg';
$rawWeight = validateFloat($jsonBody['weight'] ?? $_POST['weight'] ?? null, 20.0, 1100.0);
$date = validateDateYmd($jsonBody['date'] ?? $_POST['date'] ?? gmdate('Y-m-d'));

if ($rawWeight === null) {
    sendJsonResponse('error', null, 'Please enter a valid positive weight', 400);
}
if ($date === null) {
    sendJsonResponse('error', null, 'Invalid date (expected YYYY-MM-DD)', 400);
}

$weightKg = $unit === 'lbs' ? round($rawWeight / 2.20462, 2) : round($rawWeight, 2);
if ($weightKg < 20.0 || $weightKg > 500.0) {
    sendJsonResponse('error', null, 'Weight must be between 20 kg and 500 kg', 400);
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare(
        "INSERT INTO weight_log (user_id, weight_kg, log_day, log_date)
         VALUES (?, ?, ?, UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg), log_date = UTC_TIMESTAMP()"
    );
    $stmt->bind_param('ids', $userId, $weightKg, $date);
    $stmt->execute();
    $stmt->close();

    $uStmt = $conn->prepare("UPDATE users SET weight_kg = ? WHERE id = ?");
    $uStmt->bind_param('di', $weightKg, $userId);
    $uStmt->execute();
    $uStmt->close();

    $conn->commit();
    sendJsonResponse('success', ['weight_kg' => $weightKg, 'log_day' => $date], 'Weight logged successfully!');
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable) {
    }
    error_log('Log weight error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to log weight', 500);
}
