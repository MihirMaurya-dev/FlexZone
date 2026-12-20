<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

try {
    $uStmt = $conn->prepare("SELECT settings FROM users WHERE id = ? LIMIT 1");
    $uStmt->bind_param('i', $userId);
    $uStmt->execute();
    $userRow = $uStmt->get_result()->fetch_assoc();
    $uStmt->close();

    $settings = decodeJsonColumn($userRow['settings'] ?? null, []);
    $thresholdDays = validateInt($settings['reminder_days'] ?? 3, 1, 30) ?? 3;

    $stmt = $conn->prepare("SELECT DATE(log_date) AS last_day FROM workout_log WHERE user_id = ? ORDER BY log_date DESC LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $remind = false;
    $daysSince = 0;
    $msg = '';

    if ($row && !empty($row['last_day'])) {
        $lastDay = new DateTimeImmutable($row['last_day'], new DateTimeZone('UTC'));
        $today = new DateTimeImmutable(gmdate('Y-m-d'), new DateTimeZone('UTC'));
        $diff = $lastDay->diff($today);
        if (!$diff->invert && $diff->days >= $thresholdDays) {
            $remind = true;
            $daysSince = (int)$diff->days;
            $msg = "It's been {$daysSince} days since your last session—ready for a quick 15-minute reset?";
        }
    } else {
        $remind = true;
        $msg = 'Ready to crush your first FlexZone session? Pick a quick workout to get started!';
    }

    sendJsonResponse('success', [
        'remind' => $remind,
        'days_since' => $daysSince,
        'message' => $msg,
    ]);
} catch (Throwable $e) {
    error_log('Check reminders error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to check reminders', 500);
}
