<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login(true);
header('Content-Type: application/json');
require_once __DIR__ . '/../lib/weekly_lineup_lib.php';
require __DIR__ . '/../dbConfig.php';

$weekKey = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['week'] ?? '');
if ($weekKey === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing week']);
    exit;
}

$week = weekly_lineup_find_week($weekKey);
if ($week === null) {
    http_response_code(404);
    echo json_encode(['error' => 'Unknown week']);
    exit;
}

$saved = load_weekly_lineup($weekKey);
$savedAvailableIds = $saved['available_player_ids'] ?? [];

$players = [];
$inactivePlayers = [];
$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if ($con) {
    $players = weekly_lineup_active_players($con);
    foreach ($players as &$p) {
        $p['is_former'] = false;
    }
    unset($p);

    $allInactive = weekly_lineup_inactive_players($con);
    mysqli_close($con);

    // A former player already added to this game (from a previous save) needs
    // to stay resolvable even though they're not on the active roster; anyone
    // else inactive is only offered through the "add a former player" picker.
    // is_former marks them so the admin UI can offer a direct "remove" action
    // instead of the normal available/not-available toggle.
    foreach ($allInactive as $p) {
        if (in_array($p['player_id'], $savedAvailableIds, true)) {
            $p['is_former'] = true;
            $players[] = $p;
        } else {
            $inactivePlayers[] = $p;
        }
    }
}

$formation = $saved['formation'] ?? '4-4-2';
if (!isset(WEEKLY_LINEUP_FORMATIONS[$formation])) {
    $formation = '4-4-2';
}

echo json_encode([
    'week_key'             => $weekKey,
    'datetime'             => $week['datetime'],
    'opponent'             => $week['opponent'],
    'field'                => $week['field'],
    'rained_out'           => $week['rained_out'],
    'rained_out_manual'    => $week['rained_out_manual'],
    'forfeit'              => $week['forfeit'],
    'formation'            => $formation,
    'available_player_ids' => $savedAvailableIds,
    'slots'                => $saved['slots'] ?? weekly_lineup_default_slots($formation),
    'players'              => $players,
    'inactive_players'     => $inactivePlayers,
]);
