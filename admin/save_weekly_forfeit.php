<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login(true);
header('Content-Type: application/json');
require_once __DIR__ . '/../lib/weekly_lineup_lib.php';

// "Opponent forfeited" for an upcoming game: the homepage, schedule and
// shareable lineup say there's no game, and the week drops out of attendance.
$data = json_decode((string) file_get_contents('php://input'), true);

$weekKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($data['week_key'] ?? ''));
$week = $weekKey !== '' ? weekly_lineup_find_week($weekKey) : null;
if ($week === null) {
    echo json_encode(['success' => false, 'error' => 'Unknown week']);
    exit;
}

$ok = save_manual_forfeit($week['datetime'], !empty($data['forfeit']));

echo json_encode(['success' => $ok]);
