<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login(true);
header('Content-Type: application/json');
require_once __DIR__ . '/../lib/weekly_lineup_lib.php';
require __DIR__ . '/../dbConfig.php';

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$weekKey = preg_replace('/[^a-zA-Z0-9_]/', '', $data['week_key'] ?? '');
$week = $weekKey !== '' ? weekly_lineup_find_week($weekKey) : null;
if ($week === null) {
    echo json_encode(['success' => false, 'error' => 'Unknown week']);
    exit;
}

$formation = preg_replace('/[^0-9\-]/', '', $data['formation'] ?? '');
if (!isset(WEEKLY_LINEUP_FORMATIONS[$formation])) {
    $formation = '4-4-2';
}

$availableIds = array_values(array_unique(array_filter(array_map(
    static fn($id) => preg_replace('/[^a-zA-Z0-9]/', '', (string) $id),
    $data['available_player_ids'] ?? []
))));

$template = WEEKLY_LINEUP_FORMATIONS[$formation];
$slotsIn  = is_array($data['slots'] ?? null) ? $data['slots'] : [];
$slots = [];
foreach ($template as $i => $t) {
    $s = $slotsIn[$i] ?? [];
    $slots[] = [
        'pos' => $t['pos'], 'x' => $t['x'], 'y' => $t['y'],
        'starter_player_id' => preg_replace('/[^a-zA-Z0-9]/', '', (string) ($s['starter_player_id'] ?? '')),
    ];
}

$ok = save_weekly_lineup($weekKey, [
    'week_key'             => $weekKey,
    'datetime'             => $week['datetime'],
    'opponent'             => $week['opponent'],
    'field'                => $week['field'],
    'formation'            => $formation,
    'available_player_ids' => $availableIds,
    'slots'                => $slots,
]);

if ($ok) {
    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if ($con) {
        weekly_lineup_sync_appearances($con, $weekKey, $availableIds);
        mysqli_close($con);
    }
}

echo json_encode(['success' => $ok]);
