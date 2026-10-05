<?php
header('Content-Type: application/json');
require dirname(__DIR__) . '/dbConfig.php';

$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if (!$con) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

$lineupFile = dirname(__DIR__) . '/data/lineup.json';
$lineup = ['formation' => '4-4-2', 'players' => []];
if (file_exists($lineupFile)) {
    $decoded = json_decode(file_get_contents($lineupFile), true);
    if ($decoded) $lineup = $decoded;
}

// Build map of roster photo base-names → display name
// e.g. "Ana_C.webp" → key "ana c", display "Ana C"
$rosterMap = []; // lowercase key => display name
foreach (array_diff(scandir(dirname(__DIR__) . '/roster'), ['.', '..', '.DS_Store']) as $file) {
    if (preg_match('/\.webp$/i', $file)) {
        $base = preg_replace('/^\d+/', '', $file);
        $base = preg_replace('/\.webp$/i', '', $base);
        $displayName = str_replace('_', ' ', $base);
        $rosterMap[strtolower($displayName)] = $displayName;
    }
}

// Fetch all active players from DB
$result = mysqli_query($con, "SELECT player_id, player_name FROM players WHERE status='1' ORDER BY player_name");
$dbPlayers = [];
while ($row = mysqli_fetch_assoc($result)) {
    $dbPlayers[strtolower($row['player_name'])] = $row;
}

// Auto-insert roster photos that have no DB record yet
foreach ($rosterMap as $key => $displayName) {
    if (!isset($dbPlayers[$key])) {
        // Generate a random 12-char alphanumeric ID matching the existing ID format
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        do {
            $newId = '';
            for ($i = 0; $i < 12; $i++) $newId .= $chars[random_int(0, strlen($chars) - 1)];
            $check = mysqli_query($con, "SELECT 1 FROM players WHERE player_id='" . mysqli_real_escape_string($con, $newId) . "'");
        } while (mysqli_num_rows($check) > 0);

        $safeName = mysqli_real_escape_string($con, $displayName);
        mysqli_query($con, "INSERT INTO players (player_id, player_name, status) VALUES ('$newId', '$safeName', 1)");
        $dbPlayers[$key] = ['player_id' => $newId, 'player_name' => $displayName];
    }
}

$savedMap = [];
foreach ($lineup['players'] as $p) {
    $savedMap[$p['player_id']] = [
        'position' => $p['position'] ?? '',
        'gender'   => $p['gender']   ?? '',
    ];
}

$playersWithPositions = [];
foreach ($rosterMap as $key => $displayName) {
    // Skip Marisol — she's shown in the memorial section, not the active lineup
    if ($key === 'marisol') continue;

    $p     = $dbPlayers[$key];
    $saved = $savedMap[$p['player_id']] ?? ['position' => '', 'gender' => ''];
    $playersWithPositions[] = [
        'player_id'   => $p['player_id'],
        'player_name' => $p['player_name'],
        'position'    => $saved['position'],
        'gender'      => $saved['gender'],
    ];
}

// Sort by name for consistency
usort($playersWithPositions, fn($a, $b) => strcmp($a['player_name'], $b['player_name']));

echo json_encode([
    'formation' => $lineup['formation'],
    'players'   => $playersWithPositions,
]);
mysqli_close($con);
