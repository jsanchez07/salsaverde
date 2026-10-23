<?php

/**
 * Weekly lineup: a per-game starting XI + subs, separate from the random
 * shuffle-based lineup on roster.php. Each week is keyed off a game already
 * present in the synced schedule (data/schedule_parsed.json) — there's no
 * separate "create a week" step, the upcoming games list IS the week list.
 */

require_once __DIR__ . '/schedule_parse_lib.php';
require_once __DIR__ . '/players_lib.php';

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
 * @return list<array{week_key:string,datetime:string,opponent:string,field:string,rained_out:bool,rained_out_manual:bool,forfeit:bool}>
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

    $games = schedule_apply_manual_forfeits(schedule_apply_manual_rainouts(schedule_apply_dst_time_adjustment($j['games'])));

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
            // "OCSC Field #3", not "OCSC 3 Division 4" — same label as the Up next card.
            'field'    => schedule_field_label((string) ($game['field'] ?? '')),
            'rained_out'        => ($game['status'] ?? null) === 'rained_out',
            'rained_out_manual' => !empty($game['rained_out_manual']),
            'forfeit'           => !empty($game['forfeit']),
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
 * The current roster (players table status 1), with photo and positions.
 * The database is the source of truth now — see lib/players_lib.php; the
 * Players tab in admin adds people and moves them on and off the roster.
 *
 * @return list<array{player_id:string,player_name:string,photo:string,positions:list<string>}>
 */
function weekly_lineup_active_players(mysqli $con): array {
    return players_load($con, [PLAYER_STATUS_ROSTER]);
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
 * Former players (status 0) — the "add a former player" pool for a game.
 *
 * @return list<array{player_id:string,player_name:string,photo:string,positions:list<string>}>
 */
function weekly_lineup_inactive_players(mysqli $con): array {
    return players_load($con, [PLAYER_STATUS_FORMER]);
}
