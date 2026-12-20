<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../config/db_connection.php';

$jsonBody = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? readJsonBody() : null;
requireApiAuth(['POST'], false, $jsonBody);

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool)$params['secure'],
        (bool)$params['httponly']
    );
}
session_destroy();

if (str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') || $jsonBody !== null || !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
    sendJsonResponse('success', ['redirect' => '../index.php'], 'Logged out');
}

header('Location: ../../index.php');
exit;
