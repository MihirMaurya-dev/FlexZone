<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
requireApiAuth(['POST'], false, $jsonBody);

$usernameRaw = $jsonBody['username'] ?? $_POST['username'] ?? '';
$emailRaw = $jsonBody['email'] ?? $_POST['email'] ?? '';
$passwordRaw = $jsonBody['password'] ?? $_POST['password'] ?? '';

$username = validateUsername($usernameRaw);
$email = validateEmail($emailRaw);
$password = is_string($passwordRaw) ? $passwordRaw : '';

$errors = [];
if ($username === null) {
    $errors[] = 'Username must be 3–30 characters using letters, numbers, underscores, dots, or hyphens';
}
if ($email === null) {
    $errors[] = 'A valid email address is required';
}
if (strlen($password) < 8 || strlen($password) > 72) {
    $errors[] = 'Password must be between 8 and 72 characters';
}

if (!empty($errors)) {
    sendJsonResponse('error', null, implode('. ', $errors), 400);
}

$conn = getVerifiedConnection();

try {
    $ip = getClientIp();
    $rateKey = hash('sha256', 'signup|' . $ip);
    $stmt = $conn->prepare("SELECT attempts, UNIX_TIMESTAMP(last_attempt) AS last_ts FROM login_attempts WHERE attempt_key = ?");
    $stmt->bind_param('s', $rateKey);
    $stmt->execute();
    $rateRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($rateRow && (int)$rateRow['attempts'] >= 10 && (time() - (int)$rateRow['last_ts']) < 900) {
        sendJsonResponse('error', null, 'Too many signup attempts. Please wait a few minutes.', 429);
    }

    $incStmt = $conn->prepare(
        "INSERT INTO login_attempts (attempt_key, ip_address, attempts, last_attempt)
         VALUES (?, ?, 1, UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE attempts = IF(TIMESTAMPDIFF(SECOND, last_attempt, UTC_TIMESTAMP()) > 900, 1, attempts + 1), last_attempt = UTC_TIMESTAMP()"
    );
    $incStmt->bind_param('ss', $rateKey, $ip);
    $incStmt->execute();
    $incStmt->close();

    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
    $checkStmt->bind_param('ss', $email, $username);
    $checkStmt->execute();
    $exists = $checkStmt->get_result()->num_rows > 0;
    $checkStmt->close();

    if ($exists) {
        sendJsonResponse('error', null, 'Unable to create account with those credentials', 409);
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $defaultSettings = json_encode(['units' => 'kg', 'theme' => 'dark', 'reminder_days' => 3], JSON_UNESCAPED_SLASHES);
    $defaultPrivacy = json_encode(['show_on_leaderboard' => true, 'share_stats' => false], JSON_UNESCAPED_SLASHES);
    $defaultGarage = json_encode([], JSON_UNESCAPED_SLASHES);

    $insertStmt = $conn->prepare(
        "INSERT INTO users (username, email, password, garage, settings, privacy_settings) VALUES (?, ?, ?, ?, ?, ?)"
    );
    $insertStmt->bind_param('ssssss', $username, $email, $hashedPassword, $defaultGarage, $defaultSettings, $defaultPrivacy);
    $insertStmt->execute();
    $newId = (int)$insertStmt->insert_id;
    $insertStmt->close();

    // Log user in seamlessly and send straight to onboarding
    session_regenerate_id(true);
    $_SESSION['userid'] = $newId;
    $_SESSION['username'] = $username;
    $_SESSION['created'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    sendJsonResponse('success', [
        'userid' => $newId,
        'username' => $username,
        'csrf_token' => $_SESSION['csrf_token'],
        'redirect' => 'onboarding.php',
    ], 'Account created! Let’s dial in your training profile.', 201);
} catch (Throwable $e) {
    error_log('Signup error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'An error occurred during registration', 500);
}
