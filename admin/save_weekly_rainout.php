<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login(true);
header('Content-Type: application/json');
require_once __DIR__ . '/../lib/weekly_lineup_lib.php';

$data = json_decode((string) file_get_contents('php://input'), true);

$weekKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($data['week_key'] ?? ''));
$week = $weekKey !== '' ? weekly_lineup_find_week($weekKey) : null;
if ($week === null) {
    echo json_encode(['success' => false, 'error' => 'Unknown week']);
    exit;
}

// ACSA already flagged this one — nothing of ours to add or take back.
if ($week['rained_out'] && !$week['rained_out_manual']) {
    echo json_encode(['success' => false, 'error' => 'ACSA already lists this game as rained out']);
    exit;
}

$ok = save_manual_rainout($week['datetime'], !empty($data['rained_out']));

echo json_encode(['success' => $ok]);
