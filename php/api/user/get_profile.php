<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

try {
    $sql = "SELECT id, username, avatar, height_cm, weight_kg, dob, fitness_goal, activity_level,
                   streak_current, streak_max, settings, garage, privacy_settings, hydration_data, challenge_data
            FROM users WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$profile) {
        sendJsonResponse('error', null, 'Profile not found', 404);
    }

    $profile['id'] = (int)$profile['id'];
    $profile['height_cm'] = $profile['height_cm'] !== null ? (float)$profile['height_cm'] : null;
    $profile['weight_kg'] = $profile['weight_kg'] !== null ? (float)$profile['weight_kg'] : null;
    $profile['streak_current'] = (int)$profile['streak_current'];
    $profile['streak_max'] = (int)$profile['streak_max'];
    $profile['avatar'] = $profile['avatar'] ?: 'default_avatar.png';
    $profile['settings'] = decodeJsonColumn($profile['settings'] ?? null, ['units' => 'kg', 'theme' => 'dark', 'reminder_days' => 3]);
    $profile['garage'] = decodeJsonColumn($profile['garage'] ?? null, []);
    $profile['privacy_settings'] = decodeJsonColumn($profile['privacy_settings'] ?? null, ['show_on_leaderboard' => true, 'share_stats' => false]);
    $profile['hydration_data'] = decodeJsonColumn($profile['hydration_data'] ?? null, null);
    $profile['challenge_data'] = decodeJsonColumn($profile['challenge_data'] ?? null, null);

    sendJsonResponse('success', ['profile' => $profile]);
} catch (Throwable $e) {
    error_log('Get profile error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to retrieve profile', 500);
}
