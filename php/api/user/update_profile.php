<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST'], $jsonBody);

$src = $jsonBody ?? $_POST;

$height = isset($src['height_cm']) && $src['height_cm'] !== '' ? validateFloat($src['height_cm'], 50.0, 260.0) : null;
if (isset($src['height_cm']) && $src['height_cm'] !== '' && $height === null) {
    sendJsonResponse('error', null, 'Height must be between 50 and 260 cm', 400);
}

$unit = validateEnum($src['unit'] ?? 'kg', ['kg', 'lbs']) ?? 'kg';
$rawWeight = isset($src['weight_kg']) && $src['weight_kg'] !== '' ? validateFloat($src['weight_kg'], 20.0, 1100.0) : null;
if (isset($src['weight_kg']) && $src['weight_kg'] !== '' && $rawWeight === null) {
    sendJsonResponse('error', null, 'Invalid weight value', 400);
}
$weight = $rawWeight !== null ? ($unit === 'lbs' ? round($rawWeight / 2.20462, 2) : round($rawWeight, 2)) : null;
if ($weight !== null && ($weight < 20.0 || $weight > 500.0)) {
    sendJsonResponse('error', null, 'Weight must be between 20 kg and 500 kg', 400);
}

$age = isset($src['age']) && $src['age'] !== '' ? validateInt($src['age'], 13, 110) : null;
if (isset($src['age']) && $src['age'] !== '' && $age === null) {
    sendJsonResponse('error', null, 'Age must be between 13 and 110', 400);
}

$goal = isset($src['goal']) && $src['goal'] !== ''
    ? validateEnum($src['goal'], ['lose_weight', 'build_muscle', 'improve_endurance', 'stay_fit', 'maintain'])
    : null;
if (isset($src['goal']) && $src['goal'] !== '' && $goal === null) {
    sendJsonResponse('error', null, 'Invalid fitness goal', 400);
}

$gender = isset($src['gender']) && $src['gender'] !== ''
    ? validateEnum($src['gender'], ['male', 'female', 'other', 'prefer_not_to_say'])
    : null;
if (isset($src['gender']) && $src['gender'] !== '' && $gender === null) {
    sendJsonResponse('error', null, 'Invalid gender selection', 400);
}

$activityLevel = isset($src['activity']) && $src['activity'] !== ''
    ? validateEnum($src['activity'], ['sedentary', 'light', 'moderate', 'active', 'extra_active'])
    : null;
if (isset($src['activity']) && $src['activity'] !== '' && $activityLevel === null) {
    sendJsonResponse('error', null, 'Invalid activity level', 400);
}

$dob = $age !== null ? ((int)gmdate('Y') - $age) . '-01-01' : null;
$today = gmdate('Y-m-d');

try {
    $conn->begin_transaction();

    $sql = "UPDATE users SET
                height_cm = COALESCE(?, height_cm),
                weight_kg = COALESCE(?, weight_kg),
                fitness_goal = COALESCE(?, fitness_goal),
                gender = COALESCE(?, gender),
                activity_level = COALESCE(?, activity_level),
                dob = COALESCE(?, dob)
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ddssssi', $height, $weight, $goal, $gender, $activityLevel, $dob, $userId);
    $stmt->execute();
    $stmt->close();

    if ($weight !== null) {
        $wStmt = $conn->prepare(
            "INSERT INTO weight_log (user_id, weight_kg, log_day, log_date)
             VALUES (?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg), log_date = UTC_TIMESTAMP()"
        );
        $wStmt->bind_param('ids', $userId, $weight, $today);
        $wStmt->execute();
        $wStmt->close();
    }

    // If user chose imperial/metric during onboarding, persist units into settings
    if (!empty($src['unit'])) {
        $uStmt = $conn->prepare("SELECT settings FROM users WHERE id = ? LIMIT 1");
        $uStmt->bind_param('i', $userId);
        $uStmt->execute();
        $row = $uStmt->get_result()->fetch_assoc();
        $uStmt->close();

        $settings = decodeJsonColumn($row['settings'] ?? null, ['units' => 'kg', 'theme' => 'dark', 'reminder_days' => 3]);
        $settings['units'] = $unit;
        $encoded = json_encode($settings, JSON_UNESCAPED_SLASHES);

        $sStmt = $conn->prepare("UPDATE users SET settings = ? WHERE id = ?");
        $sStmt->bind_param('si', $encoded, $userId);
        $sStmt->execute();
        $sStmt->close();
    }

    $conn->commit();
    sendJsonResponse('success', null, 'Profile updated successfully');
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable) {
    }
    error_log('Update profile error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to update profile', 500);
}
