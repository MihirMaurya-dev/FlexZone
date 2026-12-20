<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST'], $jsonBody);

$aliasMap = [
    'Bench Press' => 'Barbell Bench Press',
    'Squat' => 'Barbell Squat',
    'Deadlift' => 'Barbell Deadlift',
    'Overhead Press' => 'Barbell Military Press',
    'Barbell Row' => 'Bent Over Rows',
    'Pull-up' => 'Pull-ups',
    'Pull-up (Weighted)' => 'Pull-ups',
];

$rawExercise = validateString($jsonBody['exercise_name'] ?? $_POST['exercise_name'] ?? '', 1, 100);
$rawWeight = validateFloat($jsonBody['weight'] ?? $_POST['weight'] ?? null, 0.5, 2000.0);
$reps = validateInt($jsonBody['reps'] ?? $_POST['reps'] ?? null, 1, 200);
$unit = validateEnum($jsonBody['unit'] ?? $_POST['unit'] ?? 'kg', ['kg', 'lbs']) ?? 'kg';

if ($rawExercise === null || $rawWeight === null || $reps === null) {
    sendJsonResponse('error', null, 'Valid exercise name, positive weight, and reps (1–200) are required.', 400);
}

$exerciseName = $aliasMap[$rawExercise] ?? $rawExercise;
$weightKg = $unit === 'lbs' ? round($rawWeight / 2.20462, 2) : round($rawWeight, 2);

if ($weightKg <= 0 || $weightKg > 1000) {
    sendJsonResponse('error', null, 'Weight must be between 0.5 kg and 1000 kg.', 400);
}

// Epley formula (at 1 rep, estimated 1RM equals weight lifted)
$estimated1rm = $reps === 1 ? $weightKg : round($weightKg * (1 + ($reps / 30)), 2);
$estimated1rm = min($estimated1rm, 9999.99);

try {
    $exStmt = $conn->prepare("SELECT id FROM exercises WHERE LOWER(exercise_name) = LOWER(?) LIMIT 1");
    $exStmt->bind_param('s', $exerciseName);
    $exStmt->execute();
    $exRow = $exStmt->get_result()->fetch_assoc();
    $exStmt->close();
    $exerciseId = $exRow ? (int)$exRow['id'] : null;

    $stmt = $conn->prepare(
        "INSERT INTO progressive_overload (user_id, exercise_id, exercise_name, weight, reps, estimated_1rm)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('iisdid', $userId, $exerciseId, $exerciseName, $weightKg, $reps, $estimated1rm);
    $stmt->execute();
    $entryId = (int)$stmt->insert_id;
    $stmt->close();

    sendJsonResponse('success', [
        'id' => $entryId,
        'exercise_name' => $exerciseName,
        'weight_kg' => $weightKg,
        'estimated_1rm' => $estimated1rm,
    ], 'Progressive overload entry saved!', 201);
} catch (Throwable $e) {
    error_log('Save overload error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to save progressive overload entry', 500);
}
