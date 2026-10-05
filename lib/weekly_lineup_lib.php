<?php

/**
 * Weekly lineup: a per-game starting XI + subs, separate from the random
 * shuffle-based lineup on roster.php. Each week is keyed off a game already
 * present in the synced schedule (data/schedule_parsed.json) — there's no
 * separate "create a week" step, the upcoming games list IS the week list.
 */

require_once __DIR__ . '/schedule_parse_lib.php';

const WEEKLY_LINEUP_FORMATIONS = [
    '4-4-2' => [
        ['pos' => 'GK', 'x' => 50, 'y' => 84],
        ['pos' => 'LB', 'x' => 12, 'y' => 65],
        ['pos' => 'CB', 'x' => 37, 'y' => 65],
        ['pos' => 'CB', 'x' => 63, 'y' => 65],
        ['pos' => 'RB', 'x' => 88, 'y' => 65],
        ['pos' => 'LM', 'x' => 12, 'y' => 41],
        ['pos' => 'CM', 'x' => 37, 'y' => 41],
        ['pos' => 'CM', 'x' => 63, 'y' => 41],
        ['pos' => 'RM', 'x' => 88, 'y' => 41],
        ['pos' => 'ST', 'x' => 33, 'y' => 16],
        ['pos' => 'ST', 'x' => 67, 'y' => 16],
    ],
    '4-3-3' => [
        ['pos' => 'GK', 'x' => 50, 'y' => 84],
        ['pos' => 'LB', 'x' => 12, 'y' => 65],
        ['pos' => 'CB', 'x' => 37, 'y' => 65],
        ['pos' => 'CB', 'x' => 63, 'y' => 65],
        ['pos' => 'RB', 'x' => 88, 'y' => 65],
        ['pos' => 'CM', 'x' => 25, 'y' => 43],
        ['pos' => 'CM', 'x' => 50, 'y' => 43],
        ['pos' => 'CM', 'x' => 75, 'y' => 43],
        ['pos' => 'LW', 'x' => 14, 'y' => 17],
        ['pos' => 'ST', 'x' => 50, 'y' => 14],
        ['pos' => 'RW', 'x' => 86, 'y' => 17],
    ],
    '4-2-3-1' => [
        ['pos' => 'GK',  'x' => 50, 'y' => 88],
        ['pos' => 'LB',  'x' => 12, 'y' => 70],
        ['pos' => 'CB',  'x' => 37, 'y' => 70],
        ['pos' => 'CB',  'x' => 63, 'y' => 70],
        ['pos' => 'RB',  'x' => 88, 'y' => 70],
        ['pos' => 'CDM', 'x' => 38, 'y' => 52],
        ['pos' => 'CDM', 'x' => 62, 'y' => 52],
        ['pos' => 'LW',  'x' => 14, 'y' => 33],
        ['pos' => 'CAM', 'x' => 50, 'y' => 33],
        ['pos' => 'RW',  'x' => 86, 'y' => 33],
        ['pos' => 'ST',  'x' => 50, 'y' => 14],
    ],
    '5-3-2' => [
        ['pos' => 'GK', 'x' => 50, 'y' => 84],
        ['pos' => 'LB', 'x' =>  9, 'y' => 65],
        ['pos' => 'CB', 'x' => 28, 'y' => 65],
        ['pos' => 'CB', 'x' => 50, 'y' => 65],
        ['pos' => 'CB', 'x' => 72, 'y' => 65],
        ['pos' => 'RB', 'x' => 91, 'y' => 65],
        ['pos' => 'CM', 'x' => 25, 'y' => 42],
        ['pos' => 'CM', 'x' => 50, 'y' => 42],
        ['pos' => 'CM', 'x' => 75, 'y' => 42],
        ['pos' => 'ST', 'x' => 33, 'y' => 16],
        ['pos' => 'ST', 'x' => 67, 'y' => 16],
    ],
];

function weekly_lineup_dir(): string {
    return dirname(__DIR__) . '/data/weekly_lineups';
}

/** e.g. "2026-09-12 14:00:00" -> "20260912_1400" — stable across schedule re-syncs. */
function weekly_lineup_week_key(string $datetime): ?string {
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', trim($datetime));
    if ($dt === false) {
        return null;
    }

    return $dt->format('Ymd_Hi');
}

function weekly_lineup_file_path(string $weekKey): string {
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $weekKey);

    return weekly_lineup_dir() . '/' . $safe . '.json';
}

/**
 * @return list<array{week_key:string,datetime:string,opponent:string,field:string,rained_out:bool,rained_out_manual:bool}>
 */
function weekly_lineup_all_weeks(): array {
    $path = schedule_parsed_json_path();
    if (!is_readable($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    $j = json_decode((string) $raw, true);
    if (!is_array($j) || !isset($j['games']) || !is_array($j['games'])) {
        return [];
    }

    $games = schedule_apply_manual_rainouts(schedule_apply_dst_time_adjustment($j['games']));

    $weeks = [];
    foreach ($games as $game) {
        $key = weekly_lineup_week_key((string) ($game['datetime'] ?? ''));
        if ($key === null) {
            continue;
        }
        $weeks[] = [
            'week_key' => $key,
            'datetime' => (string) $game['datetime'],
            'opponent' => (string) ($game['opponent'] ?? ''),
            'field'    => (string) ($game['field'] ?? ''),
            'rained_out'        => ($game['status'] ?? null) === 'rained_out',
            'rained_out_manual' => !empty($game['rained_out_manual']),
        ];
    }

    return $weeks;
}

function weekly_lineup_find_week(string $weekKey): ?array {
    foreach (weekly_lineup_all_weeks() as $w) {
        if ($w['week_key'] === $weekKey) {
            return $w;
        }
    }

    return null;
}

function load_weekly_lineup(string $weekKey): ?array {
    $path = weekly_lineup_file_path($weekKey);
    if (!is_readable($path)) {
        return null;
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return null;
    }
    $j = json_decode($raw, true);

    return is_array($j) ? $j : null;
}

function save_weekly_lineup(string $weekKey, array $data): bool {
    $dir = weekly_lineup_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $path = weekly_lineup_file_path($weekKey);

    return @file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/** @return list<array{pos:string,x:int,y:int,starter_player_id:string}> */
function weekly_lineup_default_slots(string $formation): array {
    $template = WEEKLY_LINEUP_FORMATIONS[$formation] ?? WEEKLY_LINEUP_FORMATIONS['4-4-2'];
    $slots = [];
    foreach ($template as $s) {
        $slots[] = [
            'pos' => $s['pos'], 'x' => $s['x'], 'y' => $s['y'],
            'starter_player_id' => '',
        ];
    }

    return $slots;
}

/**
 * Available-this-week players who aren't starting anywhere — the substitutes
 * list. Nothing extra is stored for this: a "sub" is just anyone available
 * but not currently placed on the pitch, so it can't drift out of sync with
 * the starters.
 *
 * @param list<array{starter_player_id:string}> $slots
 * @param list<string> $availablePlayerIds
 * @param list<array{player_id:string,player_name:string,photo:?string,positions:list<string>}> $players
 * @return list<array{player_id:string,player_name:string,photo:?string,positions:list<string>}>
 */
function weekly_lineup_substitutes(array $slots, array $availablePlayerIds, array $players): array {
    $startingIds = array_filter(array_map(static fn($s) => $s['starter_player_id'] ?? '', $slots));
    $subIds = array_diff($availablePlayerIds, $startingIds);

    return array_values(array_filter($players, static fn($p) => in_array($p['player_id'], $subIds, true)));
}

/**
 * player_id => ordered list of eligible positions (e.g. ['CB','RB']), reusing
 * the same priority-tagged position data the old Manage Lineup screen /
 * roster.php randomizer already maintains (data/lineup.json) — one source of
 * truth for "what can this person play" instead of a second copy just for
 * the weekly lineup.
 *
 * @return array<string,list<string>>
 */
function weekly_lineup_position_map(): array {
    $path = dirname(__DIR__) . '/data/lineup.json';
    if (!is_readable($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    $j = json_decode((string) $raw, true);
    if (!is_array($j) || !isset($j['players']) || !is_array($j['players'])) {
        return [];
    }

    $map = [];
    foreach ($j['players'] as $p) {
        $pid = $p['player_id'] ?? null;
        if (!$pid) {
            continue;
        }
        $map[$pid] = !empty($p['position'])
            ? array_values(array_filter(array_map('trim', explode(',', (string) $p['position']))))
            : [];
    }

    return $map;
}

/**
 * Upserts one player's eligible-position tags into data/lineup.json — the
 * same file the Manage Lineup screen edits. Used for former players added
 * through the "all-time roster" picker, since they never appear on that
 * screen (it only lists the active roster) and would otherwise always show
 * up with no positions set.
 */
function weekly_lineup_save_player_position(string $playerId, string $positionCsv): bool {
    $path = dirname(__DIR__) . '/data/lineup.json';
    $data = ['formation' => '4-4-2', 'players' => []];
    if (is_readable($path)) {
        $raw = @file_get_contents($path);
        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }
    if (!isset($data['players']) || !is_array($data['players'])) {
        $data['players'] = [];
    }

    $found = false;
    foreach ($data['players'] as &$p) {
        if (($p['player_id'] ?? '') === $playerId) {
            $p['position'] = $positionCsv;
            $found = true;
            break;
        }
    }
    unset($p);
    if (!$found) {
        $data['players'][] = ['player_id' => $playerId, 'position' => $positionCsv, 'gender' => ''];
    }

    return @file_put_contents($path, json_encode($data)) !== false;
}

/**
 * @return array<string,string> lowercase display name => roster/ filename
 */
function weekly_lineup_roster_photo_map(): array {
    $rosterMap = [];
    foreach (array_diff(scandir(dirname(__DIR__) . '/roster'), ['.', '..', '.DS_Store']) as $file) {
        if (preg_match('/\.webp$/i', $file)) {
            $base = preg_replace('/^\d+/', '', $file);
            $base = preg_replace('/\.webp$/i', '', $base);
            $displayName = str_replace('_', ' ', $base);
            $rosterMap[strtolower($displayName)] = $file;
        }
    }

    return $rosterMap;
}

/**
 * Players currently pictured in roster/ — this, not the DB status flag, is
 * what "on the roster" means everywhere else on the site (roster.php,
 * get_lineup.php). Any photo with no matching DB row gets one auto-created
 * here too, so dropping a photo in roster/ is enough to add someone
 * regardless of which page (roster.php or this one) they're first picked up
 * from. A DB row with status='1' but no current photo does NOT show up
 * here — see weekly_lineup_inactive_players() for everyone else.
 *
 * @return list<array{player_id:string,player_name:string,photo:?string,positions:list<string>}>
 */
function weekly_lineup_active_players(mysqli $con): array {
    $rosterMap = weekly_lineup_roster_photo_map();

    $result = mysqli_query($con, "SELECT player_id, player_name FROM players WHERE status='1' ORDER BY player_name");
    $dbPlayers = []; // lowercase name => row
    while ($row = mysqli_fetch_assoc($result)) {
        $dbPlayers[strtolower($row['player_name'])] = $row;
    }

    foreach ($rosterMap as $key => $file) {
        if (isset($dbPlayers[$key]) || $key === 'marisol') {
            continue;
        }
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        do {
            $newId = '';
            for ($i = 0; $i < 12; $i++) {
                $newId .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $check = mysqli_query($con, "SELECT 1 FROM players WHERE player_id='" . mysqli_real_escape_string($con, $newId) . "'");
        } while (mysqli_num_rows($check) > 0);

        $displayName = str_replace('_', ' ', preg_replace('/\.webp$/i', '', preg_replace('/^\d+/', '', $file)));
        $safeName = mysqli_real_escape_string($con, $displayName);
        mysqli_query($con, "INSERT INTO players (player_id, player_name, status) VALUES ('$newId', '$safeName', 1)");
        $dbPlayers[$key] = ['player_id' => $newId, 'player_name' => $displayName];
    }

    $positionMap = weekly_lineup_position_map();

    $players = [];
    foreach ($rosterMap as $key => $file) {
        if ($key === 'marisol') {
            continue;
        }
        $row = $dbPlayers[$key];
        $players[] = [
            'player_id'   => $row['player_id'],
            'player_name' => $row['player_name'],
            'photo'       => 'roster/' . $file,
            'positions'   => $positionMap[$row['player_id']] ?? [],
        ];
    }
    usort($players, fn($a, $b) => strcmp($a['player_name'], $b['player_name']));

    return $players;
}

/**
 * @return array<string,string> lowercase display name => all_time_roster/ filename
 */
function weekly_lineup_all_time_roster_photo_map(): array {
    $map = [];
    $dir = dirname(__DIR__) . '/all_time_roster';
    foreach (array_diff(scandir($dir), ['.', '..', '.DS_Store']) as $file) {
        if (!preg_match('/\.(webp|jpe?g|png)$/i', $file)) {
            continue;
        }
        $base = preg_replace('/\.(webp|jpe?g|png)$/i', '', $file);
        if (strtolower($base) === 'default') {
            continue;
        }
        $displayName = str_replace('_', ' ', $base);
        $map[strtolower($displayName)] = $file;
    }

    return $map;
}

/**
 * Same lookup statistics.js already does client-side for players who might
 * not be on the current active roster — all_time_roster/ has a photo for
 * (almost) everyone who's ever played, named the same way as roster/
 * (Player_Name.webp). Falls back to the folder's own Default.jpg, same as
 * statistics.js does on an image load error.
 */
function weekly_lineup_all_time_roster_photo(string $playerName): string {
    $map = weekly_lineup_all_time_roster_photo_map();
    $key = strtolower($playerName);

    return isset($map[$key]) ? 'all_time_roster/' . $map[$key] : 'all_time_roster/Default.jpg';
}

/**
 * Mirrors this week's available_player_ids into lineup_appearances: one row
 * per player in the attendance pool (active roster, plus any former player
 * already attached to this week via the "add a former player" picker),
 * marked present/unavailable. Full delete-and-reinsert per week so repeat
 * saves (including day-of edits for late arrivals) stay in sync without
 * needing to diff against the previous save.
 *
 * @param list<string> $availablePlayerIds
 */
function weekly_lineup_sync_appearances(mysqli $con, string $weekKey, array $availablePlayerIds): bool {
    $pool = weekly_lineup_active_players($con);
    $poolIds = array_column($pool, 'player_id');

    foreach ($availablePlayerIds as $id) {
        if (!in_array($id, $poolIds, true)) {
            $poolIds[] = $id;
        }
    }

    mysqli_query(
        $con,
        "DELETE FROM lineup_appearances WHERE week_key = '" . mysqli_real_escape_string($con, $weekKey) . "'"
    );

    if ($poolIds === []) {
        return true;
    }

    $stmt = mysqli_prepare($con, 'INSERT INTO lineup_appearances (week_key, player_id, status) VALUES (?, ?, ?)');
    if ($stmt === false) {
        return false;
    }

    $ok = true;
    foreach ($poolIds as $playerId) {
        $status = in_array($playerId, $availablePlayerIds, true) ? 'present' : 'unavailable';
        mysqli_stmt_bind_param($stmt, 'sss', $weekKey, $playerId, $status);
        $ok = mysqli_stmt_execute($stmt) && $ok;
    }
    mysqli_stmt_close($stmt);

    return $ok;
}

/**
 * Everyone in the players table who ISN'T currently pictured in roster/ —
 * former players (status='0') and any leftover status='1' rows with no
 * current photo alike. This is the "all-time roster" pool for the "add a
 * former player" picker; nobody in the DB is ever unreachable from it.
 *
 * @return list<array{player_id:string,player_name:string,photo:?string,positions:list<string>}>
 */
function weekly_lineup_inactive_players(mysqli $con): array {
    $rosterMap = weekly_lineup_roster_photo_map();
    $positionMap = weekly_lineup_position_map();

    $result = mysqli_query($con, "SELECT player_id, player_name FROM players ORDER BY player_name");
    $players = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $key = strtolower($row['player_name']);
        if (isset($rosterMap[$key]) || $key === 'marisol') {
            continue;
        }
        $players[] = [
            'player_id'   => $row['player_id'],
            'player_name' => $row['player_name'],
            'photo'       => weekly_lineup_all_time_roster_photo($row['player_name']),
            'positions'   => $positionMap[$row['player_id']] ?? [],
        ];
    }

    return $players;
}
