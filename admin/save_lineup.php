<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login(true);
header('Content-Type: application/json');

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !isset($data['formation'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$formation = preg_replace('/[^0-9\-]/', '', $data['formation']);
if (!$formation) $formation = '4-4-2';

$players = [];
foreach (($data['players'] ?? []) as $p) {
    $pid    = preg_replace('/[^a-zA-Z0-9]/', '', $p['player_id'] ?? '');
    $pos    = strtoupper(preg_replace('/[^A-Za-z0-9,]/', '', $p['position'] ?? ''));
    $gender = strtoupper(preg_replace('/[^MF]/', '', $p['gender'] ?? ''));
    if ($pid) {
        $players[] = ['player_id' => $pid, 'position' => $pos, 'gender' => $gender];
    }
}

$lineup = ['formation' => $formation, 'players' => $players];
$file   = dirname(__DIR__) . '/data/lineup.json';

if (file_put_contents($file, json_encode($lineup)) !== false) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Could not write lineup file — check data/ is writable']);
}
