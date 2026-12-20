<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

$page = validateInt($_GET['page'] ?? 1, 1, 10000);
$limit = validateInt($_GET['limit'] ?? 20, 1, 100);
if ($page === null || $limit === null) {
    sendJsonResponse('error', null, 'Invalid pagination parameters', 400);
}
$offset = ($page - 1) * $limit;

$filterDate = null;
if (!empty($_GET['date'])) {
    $filterDate = validateDateYmd($_GET['date']);
    if ($filterDate === null) {
        sendJsonResponse('error', null, 'Invalid date filter (expected YYYY-MM-DD)', 400);
    }
}

$filterType = validateString($_GET['type'] ?? '', 0, 60) ?? '';
$searchQuery = validateString($_GET['search'] ?? '', 0, 100) ?? '';

try {
    $whereClauses = ['user_id = ?'];
    $params = [$userId];
    $types = 'i';

    if ($filterDate !== null) {
        $whereClauses[] = 'DATE(log_date) = ?';
        $params[] = $filterDate;
        $types .= 's';
    }

    if ($filterType !== '' && strcasecmp($filterType, 'all') !== 0) {
        $whereClauses[] = "workout_name LIKE ? ESCAPE '\\\\'";
        $params[] = '%' . escapeLikePattern($filterType) . '%';
        $types .= 's';
    }

    if ($searchQuery !== '') {
        $whereClauses[] = "workout_name LIKE ? ESCAPE '\\\\'";
        $params[] = '%' . escapeLikePattern($searchQuery) . '%';
        $types .= 's';
    }

    $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

    $countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM workout_log $whereSql");
    $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $total = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $countStmt->close();

    $sql = "SELECT log_id, workout_name, duration_seconds, calories_burned, log_date
            FROM workout_log
            $whereSql
            ORDER BY log_date DESC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    $queryParams = array_merge($params, [$limit, $offset]);
    $stmt->bind_param($types . 'ii', ...$queryParams);
    $stmt->execute();
    $res = $stmt->get_result();

    $history = [];
    while ($row = $res->fetch_assoc()) {
        $history[] = [
            'log_id' => (int)$row['log_id'],
            'workout_name' => (string)$row['workout_name'],
            'duration_seconds' => (int)$row['duration_seconds'],
            'calories_burned' => round((float)$row['calories_burned'], 1),
            'log_date' => gmdate('c', strtotime((string)$row['log_date'])),
        ];
    }
    $stmt->close();

    sendJsonResponse('success', [
        'history' => $history,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
        ],
    ]);
} catch (Throwable $e) {
    error_log('Get workout history error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to load workout history', 500);
}
