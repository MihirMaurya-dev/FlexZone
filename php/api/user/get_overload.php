<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

$aliasMap = [
    'Bench Press' => 'Barbell Bench Press',
    'Squat' => 'Barbell Squat',
    'Deadlift' => 'Barbell Deadlift',
    'Overhead Press' => 'Barbell Military Press',
    'Barbell Row' => 'Bent Over Rows',
    'Pull-up' => 'Pull-ups',
    'Pull-up (Weighted)' => 'Pull-ups',
];

$rawExercise = validateString($_GET['exercise'] ?? 'Barbell Bench Press', 1, 100);
if ($rawExercise === null) {
    sendJsonResponse('error', null, 'Invalid exercise name', 400);
}
$canonical = $aliasMap[$rawExercise] ?? $rawExercise;

// Also match legacy alias if unmigrated rows exist
$aliases = [$canonical];
foreach ($aliasMap as $short => $target) {
    if (strcasecmp($target, $canonical) === 0 || strcasecmp($short, $rawExercise) === 0) {
        $aliases[] = $short;
    }
}
$aliases = array_values(array_unique($aliases));

try {
    $placeholders = implode(',', array_fill(0, count($aliases), '?'));
    $sql = "SELECT weight, reps, estimated_1rm, DATE(log_date) AS log_day, log_date
            FROM progressive_overload
            WHERE user_id = ? AND exercise_name IN ($placeholders)
            ORDER BY log_date ASC";

    $stmt = $conn->prepare($sql);
    $types = 'i' . str_repeat('s', count($aliases));
    $params = array_merge([$userId], $aliases);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $history = [];
    while ($row = $res->fetch_assoc()) {
        $history[] = [
            'weight' => (float)$row['weight'],
            'reps' => (int)$row['reps'],
            'estimated_1rm' => (float)$row['estimated_1rm'],
            'log_date' => (string)$row['log_day'],
            'timestamp' => gmdate('c', strtotime((string)$row['log_date'])),
        ];
    }
    $stmt->close();

    sendJsonResponse('success', ['history' => $history, 'exercise' => $canonical]);
} catch (Throwable $e) {
    error_log('Get overload error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to load progressive overload data', 500);
}
