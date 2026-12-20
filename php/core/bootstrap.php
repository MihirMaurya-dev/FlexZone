<?php
declare(strict_types=1);

if (!defined('FLEXZONE_APP')) {
    if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
        http_response_code(403);
        exit('Direct access forbidden');
    }
    define('FLEXZONE_APP', true);
}

if (!defined('FLEXZONE_ROOT')) {
    define('FLEXZONE_ROOT', dirname(__DIR__, 2));
}

/**
 * Load key=value pairs from .env into environment without overriding existing system variables.
 */
function loadEnvFile(string $path): void {
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));
        if ($key === '' || !preg_match('/^[A-Z0-9_]+$/i', $key)) {
            continue;
        }
        $len = strlen($val);
        if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
            $val = substr($val, 1, -1);
        }
        if (getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

loadEnvFile(FLEXZONE_ROOT . '/.env');

$localConfigFile = FLEXZONE_ROOT . '/php/config/local_config.php';
if (is_file($localConfigFile) && is_readable($localConfigFile)) {
    require_once $localConfigFile;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'flexzone');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') ? (int)getenv('DB_PORT') : 3306);
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

date_default_timezone_set('UTC');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$logDir = FLEXZONE_ROOT . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
ini_set('error_log', $logDir . '/php_errors.log');

function isHttpsRequest(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    $cfVisitor = (string)($_SERVER['HTTP_CF_VISITOR'] ?? '');
    return $cfVisitor !== '' && str_contains($cfVisitor, '"https"');
}

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_secure', isHttpsRequest() ? '1' : '0');
        ini_set('session.cookie_samesite', 'Lax');
        session_start();
    }

    $timeout = 1800;
    $now = time();

    if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['created'] = $now;
    } elseif (isset($_SESSION['created']) && ($now - (int)$_SESSION['created'] > $timeout)) {
        session_regenerate_id(true);
        $_SESSION['created'] = $now;
    } elseif (!isset($_SESSION['created'])) {
        $_SESSION['created'] = $now;
    }

    $_SESSION['last_activity'] = $now;

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function sendJsonResponse(string $status, ?array $data = null, ?string $message = null, int $httpCode = 200): never {
    if (!headers_sent()) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    $response = ['status' => $status];
    if ($message !== null && $message !== '') {
        $response['message'] = $message;
    }
    if ($data !== null) {
        $response = array_merge($response, $data);
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function getDbConnection(): ?mysqli {
    static $conn = null;
    if ($conn instanceof mysqli) {
        try {
            if (@$conn->stat() !== false) {
                return $conn;
            }
        } catch (Throwable) {
            $conn = null;
        }
    }

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $conn->set_charset(DB_CHARSET);
        $conn->query("SET time_zone = '+00:00'");
        return $conn;
    } catch (Throwable $e) {
        error_log('Database connection error: ' . $e->getMessage());
        $conn = null;
        return null;
    }
}

function getVerifiedConnection(): mysqli {
    $conn = getDbConnection();
    if (!$conn) {
        sendJsonResponse('error', null, 'Database connection failed', 500);
    }
    return $conn;
}

startSecureSession();
