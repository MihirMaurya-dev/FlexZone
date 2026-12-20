<?php
declare(strict_types=1);

if (!defined('FLEXZONE_APP')) {
    define('FLEXZONE_APP', true);
}

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/validation.php';

/**
 * Legacy compatibility wrapper kept only for callers not yet using typed validation helpers.
 */
function sanitizeInput(mixed $data, string $type = 'string'): mixed {
    if ($data === null || $data === '' || is_array($data)) {
        return null;
    }
    return match ($type) {
        'email' => validateEmail($data),
        'int' => validateInt($data),
        'float' => validateFloat($data),
        default => validateString($data, 0, 1000),
    };
}
