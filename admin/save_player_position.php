<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login(true);
header('Content-Type: application/json');
require_once __DIR__ . '/../lib/weekly_lineup_lib.php';

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$playerId = preg_replace('/[^a-zA-Z0-9]/', '', $data['player_id'] ?? '');
if ($playerId === '') {
    echo json_encode(['success' => false, 'error' => 'Missing player_id']);
    exit;
}

$position = strtoupper(preg_replace('/[^A-Za-z0-9,]/', '', $data['position'] ?? ''));

$ok = weekly_lineup_save_player_position($playerId, $position);
echo json_encode(['success' => $ok]);
