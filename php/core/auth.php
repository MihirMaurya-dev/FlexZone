<?php
declare(strict_types=1);

if (!defined('FLEXZONE_APP')) {
    exit('Direct access forbidden');
}

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function isLoggedIn(): bool {
    return isset($_SESSION['userid'], $_SESSION['username']) && (int)$_SESSION['userid'] > 0;
}

function getCurrentUserId(): ?int {
    return isLoggedIn() ? (int)$_SESSION['userid'] : null;
}

function appUrl(string $relativePath): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $prefix = '';
    if (str_contains($script, '/pages/')) {
        $prefix = '../';
    } elseif (str_contains($script, '/php/api/user/') || str_contains($script, '/php/api/workouts/')) {
        $prefix = '../../../';
    } elseif (str_contains($script, '/php/api/') || str_contains($script, '/php/auth/')) {
        $prefix = '../../';
    }
    return $prefix . ltrim($relativePath, '/');
}

function requireLogin(?string $redirectTo = null): int {
    if (!isLoggedIn()) {
        $target = $redirectTo ?? appUrl('pages/join.php');
        header('Location: ' . $target);
        exit;
    }
    return (int)$_SESSION['userid'];
}

function verifyCsrfToken(?array $jsonBody = null): void {
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $postToken = $_POST['csrf_token'] ?? null;
    $jsonToken = ($jsonBody !== null && isset($jsonBody['_csrf']) && is_string($jsonBody['_csrf']))
        ? $jsonBody['_csrf']
        : (($jsonBody !== null && isset($jsonBody['csrf_token']) && is_string($jsonBody['csrf_token'])) ? $jsonBody['csrf_token'] : null);

    $token = is_string($headerToken) ? $headerToken : (is_string($postToken) ? $postToken : (is_string($jsonToken) ? $jsonToken : ''));

    if ($sessionToken === '' || $token === '' || !hash_equals($sessionToken, $token)) {
        sendJsonResponse('error', null, 'Invalid or missing CSRF token', 403);
    }
}

/**
 * Enforce HTTP method, authentication (optional), and CSRF on state-changing requests.
 */
function requireApiAuth(array $allowedMethods = ['GET'], bool $requireAuth = true, ?array $jsonBody = null): ?int {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $allowed = array_map('strtoupper', $allowedMethods);
    if (!in_array($method, $allowed, true)) {
        sendJsonResponse('error', null, 'Method not allowed', 405);
    }

    if ($requireAuth && !isLoggedIn()) {
        sendJsonResponse('error', null, 'Authentication required', 401);
    }

    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        verifyCsrfToken($jsonBody);
    }

    return getCurrentUserId();
}

function getRequiredUserId(array $allowedMethods = ['GET'], ?array $jsonBody = null): int {
    $userId = requireApiAuth($allowedMethods, true, $jsonBody);
    if (!$userId) {
        sendJsonResponse('error', null, 'Authentication required', 401);
    }
    return $userId;
}

function getClientIp(): string {
    $trustProxy = filter_var(getenv('TRUST_PROXY_HEADERS') ?: 'false', FILTER_VALIDATE_BOOLEAN);
    if ($trustProxy && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $cfIp = trim((string)$_SERVER['HTTP_CF_CONNECTING_IP']);
        if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
    }
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}
