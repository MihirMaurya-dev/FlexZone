<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
$conn = getVerifiedConnection();
$userId = getRequiredUserId(['POST'], $jsonBody);

$rawSettings = $jsonBody['settings'] ?? $_POST['settings'] ?? null;
if (is_string($rawSettings)) {
    $decoded = json_decode($rawSettings, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        sendJsonResponse('error', null, 'Invalid settings JSON payload', 400);
    }
    $rawSettings = $decoded;
}

if (!is_array($rawSettings)) {
    sendJsonResponse('error', null, 'Settings must be an object', 400);
}

$units = validateEnum($rawSettings['units'] ?? 'kg', ['kg', 'lbs']) ?? 'kg';
$theme = validateEnum($rawSettings['theme'] ?? 'dark', ['dark', 'light', 'oled']) ?? 'dark';
$reminderDays = validateInt($rawSettings['reminder_days'] ?? 3, 1, 30) ?? 3;
$remindersEnabled = isset($rawSettings['reminders']) ? (bool)$rawSettings['reminders'] : true;

$cleanSettings = [
    'units' => $units,
    'theme' => $theme,
    'reminders' => $remindersEnabled,
    'reminder_days' => $reminderDays,
];
$encodedSettings = json_encode($cleanSettings, JSON_UNESCAPED_SLASHES);

$rawPrivacy = $jsonBody['privacy_settings'] ?? $_POST['privacy_settings'] ?? null;
if (is_string($rawPrivacy)) {
    $decodedPriv = json_decode($rawPrivacy, true);
    $rawPrivacy = is_array($decodedPriv) ? $decodedPriv : null;
}

try {
    if (is_array($rawPrivacy)) {
        $cleanPrivacy = [
            'show_on_leaderboard' => isset($rawPrivacy['show_on_leaderboard']) ? (bool)$rawPrivacy['show_on_leaderboard'] : true,
            'share_stats' => isset($rawPrivacy['share_stats']) ? (bool)$rawPrivacy['share_stats'] : false,
        ];
        $encodedPrivacy = json_encode($cleanPrivacy, JSON_UNESCAPED_SLASHES);
        $stmt = $conn->prepare("UPDATE users SET settings = ?, privacy_settings = ? WHERE id = ?");
        $stmt->bind_param('ssi', $encodedSettings, $encodedPrivacy, $userId);
    } else {
        $cleanPrivacy = null;
        $stmt = $conn->prepare("UPDATE users SET settings = ? WHERE id = ?");
        $stmt->bind_param('si', $encodedSettings, $userId);
    }

    $stmt->execute();
    $stmt->close();

    sendJsonResponse('success', [
        'settings' => $cleanSettings,
        'privacy_settings' => $cleanPrivacy,
    ], 'Settings saved successfully!');
} catch (Throwable $e) {
    error_log('Save settings error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to save settings', 500);
}
