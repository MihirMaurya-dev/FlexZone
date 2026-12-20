<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

$months = validateInt($_GET['months'] ?? 6, 1, 12);
if ($months === null) {
    sendJsonResponse('error', null, 'Months must be an integer between 1 and 12', 400);
}

try {
    $sql = "SELECT DATE(log_date) AS date, COUNT(*) AS count, COALESCE(SUM(duration_seconds), 0) AS duration
            FROM workout_log
            WHERE user_id = ? AND log_date >= DATE_SUB(UTC_DATE(), INTERVAL ? MONTH)
            GROUP BY DATE(log_date)
            ORDER BY date ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $userId, $months);
    $stmt->execute();
    $result = $stmt->get_result();

    $heatmap = [];
    while ($row = $result->fetch_assoc()) {
        $heatmap[$row['date']] = [
            'count' => (int)$row['count'],
            'duration' => (int)$row['duration'],
        ];
    }
    $stmt->close();

    sendJsonResponse('success', ['heatmap' => $heatmap]);
} catch (Throwable $e) {
    error_log('Get heatmap error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to load heatmap data', 500);
}
