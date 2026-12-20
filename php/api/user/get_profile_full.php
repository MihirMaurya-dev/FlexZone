<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';
require_once '../../core/WorkoutGenerator.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

try {
    $sql = "SELECT u.id, u.username, u.email, u.avatar, u.garage, u.settings, u.privacy_settings,
                   u.streak_current, u.streak_max, u.height_cm, u.weight_kg, u.dob, u.gender,
                   u.activity_level, u.fitness_goal,
                   (SELECT COUNT(*) FROM workout_log WHERE user_id = u.id) AS true_total
            FROM users u WHERE u.id = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $userData = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$userData) {
        sendJsonResponse('error', null, 'User account not found', 404);
    }

    $rawGarage = decodeJsonColumn($userData['garage'] ?? null, []);
    $garageMap = ['dumbbell' => 'dumbbells', 'bands' => 'resistance_band'];
    $normalizedGarage = [];
    if (is_array($rawGarage)) {
        foreach ($rawGarage as $item) {
            if (!is_string($item)) {
                continue;
            }
            $slug = $garageMap[strtolower(trim($item))] ?? strtolower(trim($item));
            if ($slug !== '' && !in_array($slug, $normalizedGarage, true)) {
                $normalizedGarage[] = $slug;
            }
        }
    }

    $settings = decodeJsonColumn($userData['settings'] ?? null, ['units' => 'kg', 'theme' => 'dark', 'reminder_days' => 3]);
    if (!is_array($settings)) {
        $settings = ['units' => 'kg', 'theme' => 'dark', 'reminder_days' => 3];
    }
    $settings['units'] = ($settings['units'] ?? 'kg') === 'lbs' ? 'lbs' : 'kg';

    $privacy = decodeJsonColumn($userData['privacy_settings'] ?? null, ['show_on_leaderboard' => true, 'share_stats' => false]);
    if (!is_array($privacy)) {
        $privacy = ['show_on_leaderboard' => true, 'share_stats' => false];
    }

    $response = [
        'user' => [
            'id' => (int)$userData['id'],
            'username' => (string)$userData['username'],
            'email' => (string)$userData['email'],
            'avatar' => (string)($userData['avatar'] ?: 'default_avatar.png'),
            'height_cm' => $userData['height_cm'] !== null ? (float)$userData['height_cm'] : null,
            'weight_kg' => $userData['weight_kg'] !== null ? (float)$userData['weight_kg'] : null,
            'dob' => $userData['dob'],
            'gender' => $userData['gender'],
            'activity_level' => $userData['activity_level'],
            'fitness_goal' => $userData['fitness_goal'],
        ],
        'stats' => [
            'streak_current' => (int)($userData['streak_current'] ?? 0),
            'streak_max' => (int)($userData['streak_max'] ?? 0),
            'total_workouts' => (int)($userData['true_total'] ?? 0),
            'last_workout' => null,
            'last_workout_name' => null,
        ],
        'garage' => $normalizedGarage,
        'settings' => $settings,
        'privacy_settings' => $privacy,
        'weight_history' => [],
        'activity' => (object)[],
        'badges' => [],
    ];

    $lwStmt = $conn->prepare("SELECT log_date, workout_name FROM workout_log WHERE user_id = ? ORDER BY log_date DESC LIMIT 1");
    $lwStmt->bind_param('i', $userId);
    $lwStmt->execute();
    if ($row = $lwStmt->get_result()->fetch_assoc()) {
        $response['stats']['last_workout'] = gmdate('c', strtotime((string)$row['log_date']));
        $response['stats']['last_workout_name'] = (string)$row['workout_name'];
    }
    $lwStmt->close();

    $wStmt = $conn->prepare("SELECT weight_kg, log_day, log_date FROM weight_log WHERE user_id = ? ORDER BY log_day DESC, log_date DESC LIMIT 30");
    $wStmt->bind_param('i', $userId);
    $wStmt->execute();
    $wRes = $wStmt->get_result();
    $weights = [];
    while ($row = $wRes->fetch_assoc()) {
        $weights[] = [
            'weight_kg' => (float)$row['weight_kg'],
            'log_day' => (string)$row['log_day'],
            'log_date' => gmdate('c', strtotime((string)$row['log_date'])),
        ];
    }
    $wStmt->close();
    $response['weight_history'] = array_reverse($weights);

    $actStmt = $conn->prepare("SELECT DATE(log_date) AS date, COUNT(*) AS count FROM workout_log WHERE user_id = ? AND log_date >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 YEAR) GROUP BY DATE(log_date)");
    $actStmt->bind_param('i', $userId);
    $actStmt->execute();
    $actRes = $actStmt->get_result();
    $activityMap = [];
    while ($row = $actRes->fetch_assoc()) {
        $activityMap[(string)$row['date']] = (int)$row['count'];
    }
    $actStmt->close();
    $response['activity'] = empty($activityMap) ? (object)[] : $activityMap;

    $bStmt = $conn->prepare("SELECT b.badge_type, b.name, b.icon, b.description, (ub.id IS NOT NULL) AS unlocked FROM badges b LEFT JOIN user_badges ub ON b.badge_type = ub.badge_type AND ub.user_id = ? ORDER BY b.id ASC");
    $bStmt->bind_param('i', $userId);
    $bStmt->execute();
    $bRes = $bStmt->get_result();
    while ($row = $bRes->fetch_assoc()) {
        $row['unlocked'] = (bool)$row['unlocked'];
        $response['badges'][] = $row;
    }
    $bStmt->close();

    sendJsonResponse('success', $response);
} catch (Throwable $e) {
    error_log('Get full profile error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to load profile data', 500);
}
