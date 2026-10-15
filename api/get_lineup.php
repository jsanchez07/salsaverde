<?php
/**
 * The current roster for roster.php (squad list + random lineup) and the
 * admin's Manage Lineup screen: everyone on the roster with photo, positions
 * and gender, plus the memorial entry (Marisol) shown separately.
 */
header('Content-Type: application/json');
require dirname(__DIR__) . '/dbConfig.php';
require_once dirname(__DIR__) . '/lib/players_lib.php';

try {
    $con = @mysqli_connect($localhost, $DBusername, $DBpassword, $database);
} catch (mysqli_sql_exception $e) {
    $con = false;
}
if (!$con) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

$lineup = json_decode((string) @file_get_contents(dirname(__DIR__) . '/data/lineup.json'), true);

$players = array_map(static fn($p) => [
    'player_id' => $p['player_id'],
    'player_name' => $p['player_name'],
    'position' => implode(',', $p['positions']),
    'gender' => $p['gender'],
    'photo' => $p['photo'],
], players_load($con, [PLAYER_STATUS_ROSTER]));

$memorial = players_load($con, [PLAYER_STATUS_MEMORIAL])[0] ?? null;
mysqli_close($con);

echo json_encode([
    'formation' => $lineup['formation'] ?? '4-4-2',
    'players' => $players,
    'memorial' => $memorial === null ? null : ['player_name' => $memorial['player_name'], 'photo' => $memorial['photo']],
]);
