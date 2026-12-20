<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';
require_once '../../core/WorkoutGenerator.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

try {
    $stmt = $conn->prepare("SELECT activity_level, fitness_goal, garage FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $userProfile = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    $generator = new WorkoutGenerator($conn);
    $type = validateEnum($_GET['type'] ?? 'beginner', ['beginner', 'intermediate', 'advanced', 'custom']) ?? 'beginner';

    if ($type === 'custom') {
        $rawEquip = validateString($_GET['equipment'] ?? '', 0, 500) ?? '';
        $equipment = $rawEquip !== '' ? array_filter(array_map('trim', explode(',', $rawEquip))) : [];
        if (empty($equipment)) {
            $garage = decodeJsonColumn($userProfile['garage'] ?? null, []);
            $equipment = is_array($garage) ? $garage : ['None'];
        }
        $muscle = validateString($_GET['muscle'] ?? '', 0, 60);
        if ($muscle !== null && strcasecmp($muscle, 'Full Body') === 0) {
            $muscle = null;
        }
        $category = validateEnum($_GET['category'] ?? '', ['Strength', 'Cardio']);
        $duration = validateInt($_GET['duration'] ?? 30, 5, 180);
        if ($duration === null) {
            sendJsonResponse('error', null, 'Duration must be an integer between 5 and 180 minutes.', 400);
        }
        $difficulty = validateEnum($_GET['difficulty'] ?? 'intermediate', ['beginner', 'intermediate', 'advanced']) ?? 'intermediate';
        $workout = $generator->generateCustom($equipment, $muscle, $duration, $category, $difficulty);
    } else {
        $workout = $generator->generatePreset($type, $userProfile);
    }

    if (empty($workout)) {
        sendJsonResponse('error', null, 'No exercises found matching criteria.', 404);
    }

    sendJsonResponse('success', [
        'workout' => $workout,
        'count' => count($workout),
        'estimated_seconds' => $generator->estimateBlockSeconds($workout),
    ]);
} catch (Throwable $e) {
    error_log('generate_workout error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to generate workout plan', 500);
}
