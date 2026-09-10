<?php
header('Content-Type: application/json');
require_once __DIR__ . '/weekly_lineup_lib.php';

$playerId = preg_replace('/[^a-zA-Z0-9]/', '', $_POST['player_id'] ?? '');
if ($playerId === '') {
    echo json_encode(['success' => false, 'error' => 'Missing player_id']);
    exit;
}

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No photo uploaded']);
    exit;
}

$tmpPath = $_FILES['photo']['tmp_name'];
if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'Photo is too large (5MB max)']);
    exit;
}

$info = @getimagesize($tmpPath);
if ($info === false) {
    echo json_encode(['success' => false, 'error' => 'That file is not a valid image']);
    exit;
}

$extByType = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_WEBP => 'webp',
];
$ext = $extByType[$info[2]] ?? null;
if ($ext === null) {
    echo json_encode(['success' => false, 'error' => 'Photo must be JPEG, PNG, or WEBP']);
    exit;
}

$dir = weekly_lineup_photos_dir();
if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
}

// Only one photo per player_id — clear any previous one under a different extension.
foreach (['webp', 'jpg', 'jpeg', 'png'] as $oldExt) {
    $oldPath = $dir . '/' . $playerId . '.' . $oldExt;
    if (is_file($oldPath)) {
        @unlink($oldPath);
    }
}

$destPath = $dir . '/' . $playerId . '.' . $ext;
if (!move_uploaded_file($tmpPath, $destPath)) {
    echo json_encode(['success' => false, 'error' => 'Could not save the photo — check that data/weekly_lineup_photos is writable']);
    exit;
}

echo json_encode(['success' => true, 'photo' => 'data/weekly_lineup_photos/' . $playerId . '.' . $ext]);
