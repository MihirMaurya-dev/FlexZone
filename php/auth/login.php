<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
requireApiAuth(['POST'], false, $jsonBody);

$emailRaw = $jsonBody['email'] ?? $_POST['email'] ?? '';
$passwordRaw = $jsonBody['password'] ?? $_POST['password'] ?? '';

$email = validateEmail($emailRaw);
$password = is_string($passwordRaw) ? $passwordRaw : '';

if (!$email || $password === '' || strlen($password) > 72) {
    sendJsonResponse('error', null, 'Valid email and password are required', 400);
}

$conn = getVerifiedConnection();

try {
    $ip = getClientIp();
    $attemptKey = hash('sha256', strtolower($email) . '|' . $ip);
    $limitWindow = 15 * 60;
    $maxAttempts = 5;

    // Prune stale attempts older than 24h occasionally
    if (random_int(1, 20) === 1) {
        $conn->query("DELETE FROM login_attempts WHERE last_attempt < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)");
    }

    $stmt = $conn->prepare("SELECT attempts, UNIX_TIMESTAMP(last_attempt) AS last_ts FROM login_attempts WHERE attempt_key = ?");
    $stmt->bind_param('s', $attemptKey);
    $stmt->execute();
    $attemptRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($attemptRow) {
        $elapsed = time() - (int)$attemptRow['last_ts'];
        if ((int)$attemptRow['attempts'] >= $maxAttempts && $elapsed < $limitWindow) {
            $remaining = (int)ceil(($limitWindow - $elapsed) / 60);
            sendJsonResponse('error', null, "Too many failed login attempts. Try again in {$remaining} minute(s).", 429);
        }
        if ($elapsed >= $limitWindow) {
            $resetOld = $conn->prepare("UPDATE login_attempts SET attempts = 0 WHERE attempt_key = ?");
            $resetOld->bind_param('s', $attemptKey);
            $resetOld->execute();
            $resetOld->close();
        }
    }

    $userStmt = $conn->prepare("SELECT id, username, password, height_cm, weight_kg FROM users WHERE email = ? LIMIT 1");
    $userStmt->bind_param('s', $email);
    $userStmt->execute();
    $user = $userStmt->get_result()->fetch_assoc();
    $userStmt->close();

    if (!$user || !password_verify($password, (string)$user['password'])) {
        $incStmt = $conn->prepare(
            "INSERT INTO login_attempts (attempt_key, ip_address, attempts, last_attempt)
             VALUES (?, ?, 1, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE attempts = attempts + 1, ip_address = VALUES(ip_address), last_attempt = UTC_TIMESTAMP()"
        );
        $incStmt->bind_param('ss', $attemptKey, $ip);
        $incStmt->execute();
        $incStmt->close();

        sendJsonResponse('error', null, 'Invalid email or password', 401);
    }

    $delStmt = $conn->prepare("DELETE FROM login_attempts WHERE attempt_key = ?");
    $delStmt->bind_param('s', $attemptKey);
    $delStmt->execute();
    $delStmt->close();

    session_regenerate_id(true);
    $_SESSION['userid'] = (int)$user['id'];
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['created'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $needsOnboarding = empty($user['height_cm']) || empty($user['weight_kg']);

    sendJsonResponse('success', [
        'userid' => $_SESSION['userid'],
        'username' => $_SESSION['username'],
        'csrf_token' => $_SESSION['csrf_token'],
        'redirect' => $needsOnboarding ? 'onboarding.php' : 'home.php',
    ], 'Login successful');
} catch (Throwable $e) {
    error_log('Login error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'An error occurred during login', 500);
}
