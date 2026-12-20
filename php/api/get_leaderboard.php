<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../config/db_connection.php';

$conn = getVerifiedConnection();
requireApiAuth(['GET'], false);

$limit = validateInt($_GET['limit'] ?? 50, 1, 100);
if ($limit === null) {
    sendJsonResponse('error', null, 'Limit must be an integer between 1 and 100', 400);
}

$timeFrame = validateEnum($_GET['timeframe'] ?? 'all_time', ['week', 'month', 'year', 'all_time']);
if ($timeFrame === null) {
    sendJsonResponse('error', null, 'Invalid timeframe', 400);
}

$dateCondition = match ($timeFrame) {
    'week' => " AND wl.log_date >= DATE_SUB(UTC_DATE(), INTERVAL WEEKDAY(UTC_DATE()) DAY)",
    'month' => " AND wl.log_date >= DATE_FORMAT(UTC_DATE(), '%Y-%m-01')",
    'year' => " AND wl.log_date >= DATE_FORMAT(UTC_DATE(), '%Y-01-01')",
    default => '',
};

try {
    $sql = "SELECT
                u.id,
                u.username,
                u.avatar,
                u.privacy_settings,
                SUM(wl.duration_seconds) AS total_duration,
                COUNT(wl.log_id) AS total_workouts,
                SUM(wl.calories_burned) AS total_calories
            FROM users u
            INNER JOIN workout_log wl ON u.id = wl.user_id
            WHERE wl.duration_seconds > 0{$dateCondition}
            GROUP BY u.id, u.username, u.avatar, u.privacy_settings
            HAVING total_duration > 0
            ORDER BY total_duration DESC, total_workouts DESC, u.id ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $res = $stmt->get_result();

    $rankedAll = [];
    $currentUserId = getCurrentUserId();
    $userRank = null;
    $userHidden = false;

    $rank = 0;
    $prevDuration = null;
    $position = 0;

    while ($row = $res->fetch_assoc()) {
        $privacy = decodeJsonColumn($row['privacy_settings'] ?? null, ['show_on_leaderboard' => true]);
        $visible = !is_array($privacy) || ($privacy['show_on_leaderboard'] ?? true) !== false;

        if (!$visible) {
            if ($currentUserId !== null && (int)$row['id'] === $currentUserId) {
                $userHidden = true;
            }
            continue;
        }

        $position++;
        $dur = (int)$row['total_duration'];
        if ($prevDuration === null || $dur < $prevDuration) {
            $rank = $position;
            $prevDuration = $dur;
        }

        if ($currentUserId !== null && (int)$row['id'] === $currentUserId) {
            $userRank = $rank;
        }

        if (count($rankedAll) < $limit) {
            $rankedAll[] = [
                'rank' => $rank,
                'username' => (string)$row['username'],
                'avatar' => (string)($row['avatar'] ?: 'default_avatar.png'),
                'total_duration' => $dur,
                'total_workouts' => (int)$row['total_workouts'],
                'total_calories' => round((float)$row['total_calories'], 1),
                'is_current_user' => ($currentUserId !== null && (int)$row['id'] === $currentUserId),
            ];
        }
    }
    $stmt->close();

    sendJsonResponse('success', [
        'leaderboard' => $rankedAll,
        'timeframe' => $timeFrame,
        'user_rank' => $userRank,
        'user_hidden' => $userHidden,
    ]);
} catch (Throwable $e) {
    error_log('Get leaderboard error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to retrieve leaderboard', 500);
}
