<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

$startDate = !empty($_GET['start_date']) ? validateDateYmd($_GET['start_date']) : null;
$endDate = !empty($_GET['end_date']) ? validateDateYmd($_GET['end_date']) : null;
if (!empty($_GET['start_date']) && $startDate === null) {
    sendJsonResponse('error', null, 'Invalid start_date (expected YYYY-MM-DD)', 400);
}
if (!empty($_GET['end_date']) && $endDate === null) {
    sendJsonResponse('error', null, 'Invalid end_date (expected YYYY-MM-DD)', 400);
}

$limit = validateInt($_GET['limit'] ?? 30, 1, 365) ?? 30;

try {
    $sql = "SELECT weight_kg, log_day, log_date FROM weight_log WHERE user_id = ?";
    $params = [$userId];
    $types = 'i';

    if ($startDate !== null && $endDate !== null) {
        $sql .= " AND log_day BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
        $types .= 'ss';
    } else {
        $sql .= " ORDER BY log_day DESC, log_date DESC LIMIT ?";
        $params[] = $limit;
        $types .= 'i';
    }

    if ($startDate !== null && $endDate !== null) {
        $sql .= " ORDER BY log_day ASC, log_date ASC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $history = [];
    while ($row = $res->fetch_assoc()) {
        $history[] = [
            'weight_kg' => (float)$row['weight_kg'],
            'log_day' => (string)$row['log_day'],
            'log_date' => gmdate('c', strtotime((string)$row['log_date'])),
        ];
    }
    $stmt->close();

    if ($startDate === null || $endDate === null) {
        $history = array_reverse($history);
    }

    sendJsonResponse('success', ['history' => $history]);
} catch (Throwable $e) {
    error_log('Get weight history error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to fetch weight history', 500);
}
