<?php
declare(strict_types=1);

define('FLEXZONE_APP', true);
require_once '../../config/db_connection.php';

$conn = getVerifiedConnection();
$userId = getRequiredUserId(['GET']);

$limit = validateInt($_GET['limit'] ?? 30, 1, 100);
if ($limit === null) {
    sendJsonResponse('error', null, 'Limit must be between 1 and 100', 400);
}

$formatPhotoUrl = static function (?string $storedPath): ?string {
    if ($storedPath === null || trim($storedPath) === '') {
        return null;
    }
    $basename = basename(str_replace('\\', '/', $storedPath));
    return '../php/api/user/get_progress_photo.php?file=' . rawurlencode($basename);
};

try {
    $sql = "SELECT id, log_date, weight_kg, chest_cm, waist_cm, arms_cm, thighs_cm,
                   photo_front, photo_side, photo_back, notes
            FROM body_measurements
            WHERE user_id = ?
            ORDER BY log_date DESC, id DESC
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $res = $stmt->get_result();

    $entries = [];
    while ($row = $res->fetch_assoc()) {
        $entries[] = [
            'id' => (int)$row['id'],
            'log_date' => (string)$row['log_date'],
            'weight_kg' => $row['weight_kg'] !== null ? (float)$row['weight_kg'] : null,
            'chest_cm' => $row['chest_cm'] !== null ? (float)$row['chest_cm'] : null,
            'waist_cm' => $row['waist_cm'] !== null ? (float)$row['waist_cm'] : null,
            'arms_cm' => $row['arms_cm'] !== null ? (float)$row['arms_cm'] : null,
            'thighs_cm' => $row['thighs_cm'] !== null ? (float)$row['thighs_cm'] : null,
            'photo_front' => $formatPhotoUrl($row['photo_front']),
            'photo_side' => $formatPhotoUrl($row['photo_side']),
            'photo_back' => $formatPhotoUrl($row['photo_back']),
            'notes' => (string)($row['notes'] ?? ''),
        ];
    }
    $stmt->close();

    sendJsonResponse('success', ['progress' => $entries]);
} catch (Throwable $e) {
    error_log('Get progress error: ' . $e->getMessage());
    sendJsonResponse('error', null, 'Failed to load progress history', 500);
}
