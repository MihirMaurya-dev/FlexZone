<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$data = readJsonBody();
$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST'], $data);

$duration = validateInt($data['duration'] ?? null, 1, 43200);
$calories = validateFloat($data['calories'] ?? 0, 0.0, 10000.0);
$workoutName = validateString($data['name'] ?? 'General Workout', 1, 255);
$localDate = validateDateYmd($data['local_date'] ?? date('Y-m-d')) ?? date('Y-m-d');
$localHour = validateInt($data['local_hour'] ?? (int)date('G'), 0, 23) ?? (int)date('G');
$overloadEntries = isset($data['overload_entries']) && is_array($data['overload_entries']) ? $data['overload_entries'] : [];

if ($duration === null) {
    sendJsonResponse('error', null, 'Invalid workout duration', 400);
}
if ($calories === null) {
    $calories = 0.0;
}
if ($workoutName === null) {
    $workoutName = 'General Workout';
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare(
        "INSERT INTO workout_log (user_id, workout_name, duration_seconds, calories_burned, log_date)
         VALUES (?, ?, ?, ?, UTC_TIMESTAMP())"
    );
    $stmt->bind_param('isid', $userId, $workoutName, $duration, $calories);
    $stmt->execute();
    $logId = (int)$stmt->insert_id;
    $stmt->close();

    // Compute streak and true total workouts
    $statsStmt = $conn->prepare(
        "SELECT u.streak_current, u.streak_max,
                (SELECT COUNT(*) FROM workout_log WHERE user_id = u.id) AS true_total,
                (SELECT DATE(log_date) FROM workout_log WHERE user_id = ? AND log_id != ? ORDER BY log_date DESC LIMIT 1) AS last_date
         FROM users u WHERE u.id = ? LIMIT 1 FOR UPDATE"
    );
    $statsStmt->bind_param('iii', $userId, $logId, $userId);
    $statsStmt->execute();
    $statsRow = $statsStmt->get_result()->fetch_assoc();
    $statsStmt->close();

    $newStreak = 1;
    $newMaxStreak = 1;
    $totalWorkouts = 1;

    if ($statsRow) {
        $currentStreak = (int)$statsRow['streak_current'];
        $totalWorkouts = (int)$statsRow['true_total'];
        $lastDate = $statsRow['last_date'];
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        if ($lastDate === $yesterday) {
            $newStreak = max(1, $currentStreak) + 1;
        } elseif ($lastDate === $today) {
            $newStreak = max(1, $currentStreak);
        } else {
            $newStreak = 1;
        }
        $newMaxStreak = max($newStreak, (int)$statsRow['streak_max']);

        $updStmt = $conn->prepare("UPDATE users SET streak_current = ?, streak_max = ?, total_workouts = ? WHERE id = ?");
        $updStmt->bind_param('iiii', $newStreak, $newMaxStreak, $totalWorkouts, $userId);
        $updStmt->execute();
        $updStmt->close();

        if ($totalWorkouts >= 1) {
            awardBadge($conn, $userId, 'first_workout');
        }
        if ($newStreak >= 3) {
            awardBadge($conn, $userId, 'streak_3');
        }
        if ($totalWorkouts >= 100) {
            awardBadge($conn, $userId, 'workouts_100');
        }
        if ($localHour < 8) {
            awardBadge($conn, $userId, 'early_bird');
        }
    }

    // Optional progressive overload quick-logs from the HUD player
    if (!empty($overloadEntries)) {
        $poStmt = $conn->prepare(
            "INSERT INTO progressive_overload (user_id, exercise_id, exercise_name, weight, reps, estimated_1rm)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        foreach (array_slice($overloadEntries, 0, 20) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $exName = validateString($entry['exercise_name'] ?? '', 1, 100);
            $exId = validateInt($entry['exercise_id'] ?? null, 1, 100000);
            $weightKg = validateFloat($entry['weight_kg'] ?? null, 0.5, 1000.0);
            $reps = validateInt($entry['reps'] ?? null, 1, 200);
            if ($exName === null || $weightKg === null || $reps === null) {
                continue;
            }
            $est1rm = $reps === 1 ? $weightKg : round($weightKg * (1 + ($reps / 30)), 2);
            $poStmt->bind_param('iisdid', $userId, $exId, $exName, $weightKg, $reps, $est1rm);
            $poStmt->execute();
        }
        $poStmt->close();
    }

    $conn->commit();

    sendJsonResponse('success', [
        'log_id' => $logId,
        'streak_current' => $newStreak,
        'streak_max' => $newMaxStreak,
        'total_workouts' => $totalWorkouts,
        'local_date' => $localDate,
    ], 'Workout saved!', 201);
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable) {
    }
    error_log('Save workout error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to save workout', 500);
}

function awardBadge(mysqli $conn, int $userId, string $badgeType): void {
    $stmt = $conn->prepare("INSERT IGNORE INTO user_badges (user_id, badge_type) VALUES (?, ?)");
    $stmt->bind_param('is', $userId, $badgeType);
    $stmt->execute();
    $stmt->close();
}
