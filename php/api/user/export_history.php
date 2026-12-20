<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

try {
    $stmt = $conn->prepare("SELECT workout_name, duration_seconds, calories_burned, log_date FROM workout_log WHERE user_id = ? ORDER BY log_date DESC");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($workoutName, $durationSeconds, $caloriesBurned, $logDate);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="flexzone_workout_history.csv"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date (UTC)', 'Workout Name', 'Duration (Minutes)', 'Calories Burned']);

    while ($stmt->fetch()) {
        $mins = round(((int)$durationSeconds) / 60, 2);
        fputcsv($output, [
            escapeCsvCell($logDate),
            escapeCsvCell($workoutName),
            $mins,
            round((float)$caloriesBurned, 1),
        ]);
    }

    fclose($output);
    $stmt->close();
    exit;
} catch (Throwable $e) {
    error_log('Export history error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to export workout history', 500);
}
