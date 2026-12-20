<?php
declare(strict_types=1);

if (!defined('FLEXZONE_APP')) {
    exit('Direct access forbidden');
}

function readJsonBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        sendJsonResponse('error', null, 'Invalid JSON request body', 400);
    }
    return $decoded;
}

function validateString(mixed $value, int $minLen = 0, int $maxLen = 255): ?string {
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return null;
    }
    $clean = trim((string)$value);
    $len = mb_strlen($clean, 'UTF-8');
    if ($len < $minLen || $len > $maxLen) {
        return null;
    }
    return $clean;
}

function validateInt(mixed $value, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): ?int {
    if (is_array($value) || is_object($value) || is_bool($value)) {
        return null;
    }
    if (is_string($value)) {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
    }
    $filtered = filter_var($value, FILTER_VALIDATE_INT);
    if ($filtered === false || $filtered < $min || $filtered > $max) {
        return null;
    }
    return (int)$filtered;
}

function validateFloat(mixed $value, float $min = -INF, float $max = INF): ?float {
    if (is_array($value) || is_object($value) || is_bool($value)) {
        return null;
    }
    if (is_string($value)) {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
    }
    $filtered = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($filtered === false || !is_finite((float)$filtered) || $filtered < $min || $filtered > $max) {
        return null;
    }
    return (float)$filtered;
}

function validateEmail(mixed $value): ?string {
    if (!is_string($value)) {
        return null;
    }
    $email = trim($value);
    if (mb_strlen($email, 'UTF-8') > 100) {
        return null;
    }
    $valid = filter_var($email, FILTER_VALIDATE_EMAIL);
    return $valid !== false ? strtolower($valid) : null;
}

function validateUsername(mixed $value): ?string {
    if (!is_string($value)) {
        return null;
    }
    $username = trim($value);
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        return null;
    }
    return $username;
}

function validateDateYmd(mixed $value): ?string {
    if (!is_string($value)) {
        return null;
    }
    $trimmed = trim($value);
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed, new DateTimeZone('UTC'));
    if (!$dt || $dt->format('Y-m-d') !== $trimmed) {
        return null;
    }
    return $trimmed;
}

function validateEnum(mixed $value, array $allowed, bool $caseInsensitive = true): ?string {
    if (!is_string($value)) {
        return null;
    }
    $clean = trim($value);
    if ($caseInsensitive) {
        $lower = strtolower($clean);
        foreach ($allowed as $opt) {
            if (strtolower((string)$opt) === $lower) {
                return (string)$opt;
            }
        }
        return null;
    }
    return in_array($clean, $allowed, true) ? $clean : null;
}

function decodeJsonColumn(?string $raw, mixed $default): mixed {
    if ($raw === null || trim($raw) === '') {
        return $default;
    }
    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return $default;
    }
    return $decoded;
}

function escapeLikePattern(string $query): string {
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
}

function escapeCsvCell(mixed $value): string {
    $str = (string)$value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}
