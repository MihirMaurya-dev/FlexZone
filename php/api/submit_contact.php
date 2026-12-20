<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
requireApiAuth(['POST'], false, $jsonBody);

$name = validateString($jsonBody['name'] ?? $_POST['name'] ?? '', 2, 100);
$email = validateEmail($jsonBody['email'] ?? $_POST['email'] ?? '');
$subject = validateString($jsonBody['subject'] ?? $_POST['subject'] ?? 'Support Request', 2, 160);
$message = validateString($jsonBody['message'] ?? $_POST['message'] ?? '', 10, 3000);
$source = validateEnum($jsonBody['source'] ?? $_POST['source'] ?? 'contact', ['contact', 'help']) ?? 'contact';

if ($name === null || $email === null || $subject === null || $message === null) {
    sendJsonResponse('error', null, 'Please provide a valid name, email, subject, and message (at least 10 characters).', 400);
}

$conn = getVerifiedConnection();
$userId = getCurrentUserId();

try {
    $ip = getClientIp();
    $rateKey = hash('sha256', 'contact|' . $ip);

    $rateStmt = $conn->prepare("SELECT attempts, UNIX_TIMESTAMP(last_attempt) AS last_ts FROM login_attempts WHERE attempt_key = ?");
    $rateStmt->bind_param('s', $rateKey);
    $rateStmt->execute();
    $rateRow = $rateStmt->get_result()->fetch_assoc();
    $rateStmt->close();

    if ($rateRow && (int)$rateRow['attempts'] >= 5 && (time() - (int)$rateRow['last_ts']) < 900) {
        sendJsonResponse('error', null, 'Too many messages sent recently. Please try again in a few minutes.', 429);
    }

    $incStmt = $conn->prepare(
        "INSERT INTO login_attempts (attempt_key, ip_address, attempts, last_attempt)
         VALUES (?, ?, 1, UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE attempts = IF(TIMESTAMPDIFF(SECOND, last_attempt, UTC_TIMESTAMP()) > 900, 1, attempts + 1), last_attempt = UTC_TIMESTAMP()"
    );
    $incStmt->bind_param('ss', $rateKey, $ip);
    $incStmt->execute();
    $incStmt->close();

    $stmt = $conn->prepare(
        "INSERT INTO support_messages (user_id, name, email, subject, message, source) VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('isssss', $userId, $name, $email, $subject, $message, $source);
    $stmt->execute();
    $msgId = (int)$stmt->insert_id;
    $stmt->close();

    sendJsonResponse('success', ['id' => $msgId], 'Thanks! Your message has been received by the FlexZone team.', 201);
} catch (Throwable $e) {
    error_log('Submit contact error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Unable to submit your message right now.', 500);
}
