<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';
require_once '../../core/uploads.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST']);

$logDate = validateDateYmd($_POST['log_date'] ?? gmdate('Y-m-d'));
if ($logDate === null) {
    sendJsonResponse('error', null, 'Invalid log date (expected YYYY-MM-DD)', 400);
}

$unit = validateEnum($_POST['unit'] ?? 'kg', ['kg', 'lbs']) ?? 'kg';
$rawWeight = isset($_POST['weight_kg']) && $_POST['weight_kg'] !== '' ? validateFloat($_POST['weight_kg'], 20.0, 1100.0) : null;
if (isset($_POST['weight_kg']) && $_POST['weight_kg'] !== '' && $rawWeight === null) {
    sendJsonResponse('error', null, 'Weight must be a valid number', 400);
}
$weightKg = $rawWeight !== null ? ($unit === 'lbs' ? round($rawWeight / 2.20462, 2) : round($rawWeight, 2)) : null;
if ($weightKg !== null && ($weightKg < 20.0 || $weightKg > 500.0)) {
    sendJsonResponse('error', null, 'Weight must be between 20 kg and 500 kg', 400);
}

$parseMeasure = static function (string $key, float $min, float $max): ?float {
    if (!isset($_POST[$key]) || trim((string)$_POST[$key]) === '') {
        return null;
    }
    $val = validateFloat($_POST[$key], $min, $max);
    if ($val === null) {
        sendJsonResponse('error', null, "Invalid measurement value for {$key}", 400);
    }
    return round($val, 2);
};

$chest = $parseMeasure('chest_cm', 30.0, 250.0);
$waist = $parseMeasure('waist_cm', 30.0, 250.0);
$arms = $parseMeasure('arms_cm', 10.0, 100.0);
$thighs = $parseMeasure('thighs_cm', 20.0, 150.0);
$notes = validateString($_POST['notes'] ?? '', 0, 1000) ?? '';

$uploadDir = FLEXZONE_ROOT . '/assets/progress_photos';
$uploadedFiles = ['front' => null, 'side' => null, 'back' => null];
$savedPaths = [];

try {
    foreach (['photo_front' => 'front', 'photo_side' => 'side', 'photo_back' => 'back'] as $field => $shortKey) {
        if (isset($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $filename = saveProcessedImage(
                $_FILES[$field],
                $uploadDir,
                "{$userId}_{$logDate}_{$shortKey}",
                6 * 1024 * 1024,
                1600
            );
            $uploadedFiles[$shortKey] = $filename;
            $savedPaths[] = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        }
    }

    $conn->begin_transaction();

    $stmt = $conn->prepare(
        "INSERT INTO body_measurements
         (user_id, log_date, weight_kg, chest_cm, waist_cm, arms_cm, thighs_cm, photo_front, photo_side, photo_back, notes, is_private)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
    );
    $stmt->bind_param(
        'isdddddssss',
        $userId,
        $logDate,
        $weightKg,
        $chest,
        $waist,
        $arms,
        $thighs,
        $uploadedFiles['front'],
        $uploadedFiles['side'],
        $uploadedFiles['back'],
        $notes
    );
    $stmt->execute();
    $entryId = (int)$stmt->insert_id;
    $stmt->close();

    if ($weightKg !== null) {
        $wStmt = $conn->prepare(
            "INSERT INTO weight_log (user_id, weight_kg, log_day, log_date)
             VALUES (?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg), log_date = UTC_TIMESTAMP()"
        );
        $wStmt->bind_param('ids', $userId, $weightKg, $logDate);
        $wStmt->execute();
        $wStmt->close();

        // Only update users.weight_kg if this log_date is today or newer than latest log
        $uStmt = $conn->prepare("UPDATE users SET weight_kg = ? WHERE id = ? AND ? >= COALESCE((SELECT MAX(log_day) FROM weight_log WHERE user_id = ?), '1970-01-01')");
        $uStmt->bind_param('disi', $weightKg, $userId, $logDate, $userId);
        $uStmt->execute();
        $uStmt->close();
    }

    $conn->commit();
    sendJsonResponse('success', ['id' => $entryId], 'Progress saved successfully!', 201);
} catch (RuntimeException $uploadEx) {
    foreach ($savedPaths as $p) {
        if (is_file($p)) {
            @unlink($p);
        }
    }
    sendJsonResponse('error', null, $uploadEx->getMessage(), 400);
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable) {
    }
    foreach ($savedPaths as $p) {
        if (is_file($p)) {
            @unlink($p);
        }
    }
    error_log('Save progress error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to save progress entry', 500);
}
