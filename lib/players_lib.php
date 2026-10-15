<?php

/**
 * Players: who's on the roster, who's a former player, and their photos.
 *
 * The players table is the one source of truth:
 *   status 1 = on the current roster
 *   status 0 = former player (still in the all-time roster, old stats, etc.)
 *   status 2 = memorial (Marisol) — her own card on the roster page, never in lineups
 *   status 3 = not a real person ("Own Goal") — only offered when adding stats
 *
 * Photos are one file per player, players/<player_id>.webp, 500×500, keyed by
 * ID — so renaming someone never breaks their photo. That folder is created
 * and owned by the server (uploads from the admin page), so it's gitignored
 * and the deploy leaves it alone. Until a player has one, their old photo
 * from all_time_roster/ or roster/ (matched by name, the old way) is used.
 *
 * Positions and gender stay in data/lineup.json, as before.
 */

const PLAYER_STATUS_FORMER = 0;
const PLAYER_STATUS_ROSTER = 1;
const PLAYER_STATUS_MEMORIAL = 2;
const PLAYER_STATUS_SYSTEM = 3;

const PLAYER_PHOTO_SIZE = 500;
const PLAYER_PHOTO_MAX_UPLOAD = 8 * 1024 * 1024;
const PLAYER_DEFAULT_PHOTO = 'images/player_default.jpg';

function players_site_root(): string {
    return dirname(__DIR__);
}

function players_photo_dir(): string {
    return players_site_root() . '/players';
}

function players_photo_path(string $playerId): string {
    return players_photo_dir() . '/' . preg_replace('/[^A-Za-z0-9]/', '', $playerId) . '.webp';
}

/**
 * Site-relative URL of a player's photo (prefix "../" from admin pages).
 * players/<id>.webp when there is one — with ?v=<modified time>, since a
 * replaced photo keeps the same file name and browsers would otherwise keep
 * showing the old one — else the old name-matched photo, else the default.
 */
function player_photo_url(string $playerId, string $playerName = ''): string {
    $path = players_photo_path($playerId);
    if (is_file($path)) {
        return 'players/' . basename($path) . '?v=' . filemtime($path);
    }
    if ($playerName !== '') {
        $legacy = players_legacy_photo($playerName);
        if ($legacy !== null) {
            return $legacy;
        }
    }

    return PLAYER_DEFAULT_PHOTO;
}

/** Old-style photo by name ("Ana C" → all_time_roster/Ana_C.webp), or null. */
function players_legacy_photo(string $playerName): ?string {
    static $index = null;
    if ($index === null) {
        $index = [];
        // roster/ first so all_time_roster/ wins when both exist (it's the complete set).
        foreach (['roster', 'all_time_roster'] as $dir) {
            $full = players_site_root() . '/' . $dir;
            if (!is_dir($full)) {
                continue;
            }
            foreach (scandir($full) as $file) {
                if (!preg_match('/^(.+)\.(webp|jpe?g|png)$/i', $file, $m)) {
                    continue;
                }
                $name = strtolower(str_replace('_', ' ', preg_replace('/^\d+/', '', $m[1])));
                if ($name !== 'default') {
                    $index[$name] = $dir . '/' . $file;
                }
            }
        }
    }

    return $index[strtolower(trim($playerName))] ?? null;
}

/** @return array<string,array{positions:list<string>,gender:string}> player_id => lineup.json data */
function players_lineup_data(): array {
    $j = json_decode((string) @file_get_contents(players_site_root() . '/data/lineup.json'), true);
    $out = [];
    foreach (is_array($j['players'] ?? null) ? $j['players'] : [] as $p) {
        if (!empty($p['player_id'])) {
            $out[$p['player_id']] = [
                'positions' => array_values(array_filter(array_map('trim', explode(',', (string) ($p['position'] ?? ''))))),
                'gender' => (string) ($p['gender'] ?? ''),
            ];
        }
    }

    return $out;
}

/** Saves one player's positions and gender into data/lineup.json (keeps everyone else's). */
function players_save_lineup_data(string $playerId, array $positions, string $gender): bool {
    $path = players_site_root() . '/data/lineup.json';
    $data = json_decode((string) @file_get_contents($path), true);
    if (!is_array($data)) {
        $data = ['formation' => '4-4-2', 'players' => []];
    }
    $data['players'] = is_array($data['players'] ?? null) ? $data['players'] : [];
    $entry = ['player_id' => $playerId, 'position' => implode(',', $positions), 'gender' => $gender];
    foreach ($data['players'] as $i => $p) {
        if (($p['player_id'] ?? '') === $playerId) {
            $data['players'][$i] = $entry + $p;
            $entry = null;
            break;
        }
    }
    if ($entry !== null) {
        $data['players'][] = $entry;
    }

    return @file_put_contents($path, json_encode($data), LOCK_EX) !== false;
}

/**
 * Players with the given statuses, sorted by name, with photo URL,
 * positions and gender.
 *
 * @param list<int> $statuses
 * @return list<array{player_id:string,player_name:string,status:int,photo:string,positions:list<string>,gender:string}>
 */
function players_load(mysqli $con, array $statuses): array {
    $result = mysqli_query($con, 'SELECT player_id, player_name, status FROM players ORDER BY player_name');
    $lineup = players_lineup_data();
    $out = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        // Own Goal / Marisol always count as their special role, even before
        // the one-time setup has updated their status in the database.
        $status = players_special_status((string) $row['player_name']) ?? (int) $row['status'];
        if (!in_array($status, $statuses, true)) {
            continue;
        }
        $id = (string) $row['player_id'];
        $out[] = [
            'player_id' => $id,
            'player_name' => (string) $row['player_name'],
            'status' => $status,
            'photo' => player_photo_url($id, (string) $row['player_name']),
            'positions' => $lineup[$id]['positions'] ?? [],
            'gender' => $lineup[$id]['gender'] ?? '',
        ];
    }

    return $out;
}

/** Name → photo URL for everyone, for pages that only know names (the stats page). */
function players_photo_map_by_name(mysqli $con): array {
    $map = [];
    $result = mysqli_query($con, 'SELECT player_id, player_name FROM players');
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $map[(string) $row['player_name']] = player_photo_url((string) $row['player_id'], (string) $row['player_name']);
    }

    return $map;
}

function players_find(mysqli $con, string $playerId): ?array {
    $stmt = mysqli_prepare($con, 'SELECT player_id, player_name, status FROM players WHERE player_id = ?');
    mysqli_stmt_bind_param($stmt, 's', $playerId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

/** Another player (not $exceptId) already has this name, case-insensitively? */
function players_name_taken(mysqli $con, string $name, string $exceptId = ''): bool {
    $stmt = mysqli_prepare($con, 'SELECT 1 FROM players WHERE LOWER(player_name) = LOWER(?) AND player_id <> ?');
    mysqli_stmt_bind_param($stmt, 'ss', $name, $exceptId);
    mysqli_stmt_execute($stmt);
    $taken = mysqli_stmt_get_result($stmt)->num_rows > 0;
    mysqli_stmt_close($stmt);

    return $taken;
}

/** A new random 12-character ID in the same format as the existing ones. */
function players_new_id(mysqli $con): string {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    do {
        $id = '';
        for ($i = 0; $i < 12; $i++) {
            $id .= $chars[random_int(0, strlen($chars) - 1)];
        }
    } while (players_find($con, $id) !== null);

    return $id;
}

/**
 * Turns an uploaded image into the player's photo: checks it's really an
 * image, crops to a centered square, resizes to 500×500 and saves as WebP.
 * Re-encoding also throws away anything in the file that isn't picture data.
 *
 * @return string '' on success, otherwise what went wrong
 */
function players_save_photo(string $playerId, string $tmpFile): string {
    if (!is_file($tmpFile) || filesize($tmpFile) > PLAYER_PHOTO_MAX_UPLOAD) {
        return 'Photo is missing or larger than 8 MB.';
    }
    $info = @getimagesize($tmpFile);
    $src = match ($info[2] ?? null) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpFile),
        IMAGETYPE_PNG => @imagecreatefrompng($tmpFile),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmpFile),
        IMAGETYPE_GIF => @imagecreatefromgif($tmpFile),
        default => false,
    };
    if ($src === false) {
        return 'That file isn\'t a JPG, PNG, WebP or GIF image.';
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $side = min($w, $h);
    $dst = imagecreatetruecolor(PLAYER_PHOTO_SIZE, PLAYER_PHOTO_SIZE);
    imagecopyresampled($dst, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2),
        PLAYER_PHOTO_SIZE, PLAYER_PHOTO_SIZE, $side, $side);
    imagedestroy($src);

    if (!is_dir(players_photo_dir()) && !@mkdir(players_photo_dir(), 0755, true)) {
        imagedestroy($dst);
        return 'Couldn\'t create the players/ folder on the server.';
    }
    // Write to a temp name and rename, so a page never sees a half-written photo.
    $final = players_photo_path($playerId);
    $tmp = $final . '.tmp';
    $ok = imagewebp($dst, $tmp, 85);
    imagedestroy($dst);
    if (!$ok || !@rename($tmp, $final)) {
        @unlink($tmp);
        return 'Couldn\'t save the photo on the server.';
    }
    @chmod($final, 0644);

    return '';
}

/**
 * Status for the stats dropdown and the Players tab: Own Goal and Marisol
 * are recognized by name (they predate these statuses).
 */
function players_special_status(string $name): ?int {
    return match (strtolower(trim($name))) {
        'own goal' => PLAYER_STATUS_SYSTEM,
        'marisol' => PLAYER_STATUS_MEMORIAL,
        default => null,
    };
}

/* ---------------------------------------------------------------------------
 * One-time setup (Players tab → "Finish setup"): brings the database in line
 * with the photo folders, then copies every photo into players/<id>.webp.
 * Must run on the live server — its roster/ folder is the real roster (it
 * has photos uploaded there by hand that a local copy doesn't). Safe to run
 * again: it only changes what's still out of line.
 * ------------------------------------------------------------------------- */

/**
 * @return array{status_changes:list<array{player_id:string,name:string,from:int,to:int}>,
 *               new_players:list<array{name:string,status:int}>, photos:list<array{player_id:string,name:string,source:string}>}
 */
function players_setup_plan(mysqli $con): array {
    $root = players_site_root();
    $nameOf = static fn(string $file) => strtolower(str_replace('_', ' ', preg_replace('/^\d+/', '', preg_replace('/\.(webp|jpe?g|png)$/i', '', $file))));
    $onRoster = [];
    foreach (is_dir("$root/roster") ? scandir("$root/roster") : [] as $f) {
        if (preg_match('/\.(webp|jpe?g|png)$/i', $f)) {
            $onRoster[$nameOf($f)] = true;
        }
    }
    $allTime = [];
    foreach (is_dir("$root/all_time_roster") ? scandir("$root/all_time_roster") : [] as $f) {
        if (preg_match('/\.(webp|jpe?g|png)$/i', $f) && $nameOf($f) !== 'default') {
            $allTime[$nameOf($f)] = str_replace('_', ' ', preg_replace('/\.(webp|jpe?g|png)$/i', '', $f));
        }
    }

    $plan = ['status_changes' => [], 'new_players' => [], 'photos' => []];
    $known = [];
    $result = mysqli_query($con, 'SELECT player_id, player_name, status FROM players ORDER BY player_name');
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $key = strtolower(trim($row['player_name']));
        $known[$key] = true;
        $want = players_special_status($row['player_name'])
            ?? (isset($onRoster[$key]) ? PLAYER_STATUS_ROSTER : PLAYER_STATUS_FORMER);
        if ((int) $row['status'] !== $want) {
            $plan['status_changes'][] = ['player_id' => $row['player_id'], 'name' => $row['player_name'], 'from' => (int) $row['status'], 'to' => $want];
        }
        if (!is_file(players_photo_path($row['player_id']))) {
            $legacy = players_legacy_photo($row['player_name']);
            if ($legacy !== null) {
                $plan['photos'][] = ['player_id' => $row['player_id'], 'name' => $row['player_name'], 'source' => $legacy];
            }
        }
    }
    // Pictured in a photo folder but never added to the database (no stats yet).
    foreach ($allTime as $key => $display) {
        if (!isset($known[$key])) {
            $plan['new_players'][] = ['name' => $display, 'status' => players_special_status($display)
                ?? (isset($onRoster[$key]) ? PLAYER_STATUS_ROSTER : PLAYER_STATUS_FORMER)];
        }
    }

    return $plan;
}

/** Applies players_setup_plan(). @return list<string> what it did, one line each */
function players_setup_apply(mysqli $con): array {
    $log = [];
    $plan = players_setup_plan($con);
    foreach ($plan['new_players'] as $np) {
        $id = players_new_id($con);
        $stmt = mysqli_prepare($con, 'INSERT INTO players (player_id, player_name, status) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'ssi', $id, $np['name'], $np['status']);
        $log[] = (mysqli_stmt_execute($stmt) ? 'Added ' : 'FAILED to add ') . $np['name'] . ' (' . players_status_label($np['status']) . ')';
        mysqli_stmt_close($stmt);
    }
    foreach ($plan['status_changes'] as $c) {
        $stmt = mysqli_prepare($con, 'UPDATE players SET status = ? WHERE player_id = ?');
        mysqli_stmt_bind_param($stmt, 'is', $c['to'], $c['player_id']);
        $log[] = (mysqli_stmt_execute($stmt) ? '' : 'FAILED: ') . $c['name'] . ': ' . players_status_label($c['from']) . ' → ' . players_status_label($c['to']);
        mysqli_stmt_close($stmt);
    }
    // Re-plan so the players just added get their photos too.
    foreach (players_setup_plan($con)['photos'] as $p) {
        $err = players_save_photo($p['player_id'], players_site_root() . '/' . $p['source']);
        $log[] = $err === '' ? 'Photo: ' . $p['name'] : 'Photo FAILED for ' . $p['name'] . ': ' . $err;
    }

    return $log;
}

function players_status_label(int $status): string {
    return match ($status) {
        PLAYER_STATUS_ROSTER => 'roster',
        PLAYER_STATUS_FORMER => 'former',
        PLAYER_STATUS_MEMORIAL => 'memorial',
        PLAYER_STATUS_SYSTEM => 'stats-only',
        default => 'status ' . $status,
    };
}
