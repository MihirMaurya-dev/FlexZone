<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

$range = validateInt($_GET['range'] ?? 7, 7, 90);
if ($range === null || !in_array($range, [7, 30, 90], true)) {
    $range = 7;
}

$filter = validateEnum($_GET['filter'] ?? 'all', ['all', '7', '30']) ?? 'all';
$filterCondition = match ($filter) {
    '7' => " AND log_date >= DATE_SUB(UTC_DATE(), INTERVAL 7 DAY)",
    '30' => " AND log_date >= DATE_SUB(UTC_DATE(), INTERVAL 30 DAY)",
    default => '',
};

try {
    $statsSql = "
        SELECT
            COALESCE(SUM(duration_seconds), 0) AS total_duration,
            COALESCE(SUM(calories_burned), 0) AS total_calories,
            COUNT(log_id) AS total_workouts,
            COALESCE(SUM(CASE WHEN YEARWEEK(log_date, 1) = YEARWEEK(UTC_DATE(), 1) THEN 1 ELSE 0 END), 0) AS workouts_this_week
        FROM workout_log
        WHERE user_id = ?{$filterCondition}
    ";
    $stmt = $conn->prepare($statsSql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $combinedStats = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    $uStmt = $conn->prepare("SELECT activity_level FROM users WHERE id = ? LIMIT 1");
    $uStmt->bind_param('i', $userId);
    $uStmt->execute();
    $userData = $uStmt->get_result()->fetch_assoc() ?: [];
    $uStmt->close();

    $activityLevel = strtolower(trim((string)($userData['activity_level'] ?? 'moderate')));
    $goals = [
        'sedentary' => 3,
        'light' => 3,
        'moderate' => 5,
        'active' => 6,
        'very active' => 6,
        'extra_active' => 7,
    ];
    $weeklyGoal = $goals[$activityLevel] ?? 5;

    $dailyStats = [];
    $daysBack = $range - 1;
    for ($i = $daysBack; $i >= 0; $i--) {
        $date = gmdate('Y-m-d', strtotime("-{$i} days"));
        $dailyStats[$date] = ['date' => $date, 'duration' => 0];
    }

    $dailySql = "SELECT DATE(log_date) AS date, COALESCE(SUM(duration_seconds), 0) AS duration
                 FROM workout_log
                 WHERE user_id = ? AND log_date >= DATE_SUB(UTC_DATE(), INTERVAL ? DAY)
                 GROUP BY DATE(log_date)
                 ORDER BY DATE(log_date) ASC";
    $dStmt = $conn->prepare($dailySql);
    $dStmt->bind_param('ii', $userId, $daysBack);
    $dStmt->execute();
    $dRes = $dStmt->get_result();
    while ($row = $dRes->fetch_assoc()) {
        if (isset($dailyStats[$row['date']])) {
            $dailyStats[$row['date']]['duration'] = (int)$row['duration'];
        }
    }
    $dStmt->close();

    sendJsonResponse('success', [
        'stats' => [
            'total_duration' => (int)($combinedStats['total_duration'] ?? 0),
            'total_calories' => round((float)($combinedStats['total_calories'] ?? 0), 1),
            'total_workouts' => (int)($combinedStats['total_workouts'] ?? 0),
            'workouts_this_week' => (int)($combinedStats['workouts_this_week'] ?? 0),
            'weekly_goal' => $weeklyGoal,
            'activity_data' => array_values($dailyStats),
        ],
    ]);
} catch (Throwable $e) {
    error_log('Get user stats error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to retrieve statistics', 500);
}
