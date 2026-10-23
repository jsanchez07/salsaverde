<?php
/**
 * Parse pasted schedule text (from league site, email, or spreadsheet copy).
 * Saves all extracted future rows to data/schedule_parsed.json. The home
 * banner uses the earliest game whose “window” has not ended: America/Chicago
 * kickoff + 1.5 hours (see schedule_pick_next_banner_row).
 */

/**
 * ACSA's venue cell also holds the division ("OCSC 3\n   Division 4"):
 * keep just the field, with the whitespace collapsed → "OCSC 3".
 */
function schedule_clean_field(string $field): string {
    $field = preg_replace('/\bDivision\s+\S+/i', '', $field);

    return trim(preg_replace('/\s+/', ' ', $field), " \t\n\r\0\x0B,-|");
}

/** What the site shows for a field: "OCSC 3" → "OCSC Field #3"; anything else as is. */
function schedule_field_label(string $field): string {
    $field = schedule_clean_field($field);

    return preg_match('/^OCSC\s*(?:Field\s*)?#?\s*(\d+)$/i', $field, $m) ? 'OCSC Field #' . $m[1] : $field;
}

/** Cleans every game's field (the saved schedule may predate schedule_clean_field()). */
function schedule_clean_game_fields(array $games): array {
    foreach ($games as &$g) {
        if (isset($g['field'])) {
            $g['field'] = schedule_clean_field((string) $g['field']);
        }
    }
    unset($g);

    return $games;
}

function schedule_parsed_json_path(): string {
    return dirname(__DIR__) . '/data/schedule_parsed.json';
}

/**
 * @param list<array{datetime:string,opponent:string,line?:string}> $games
 * @return list<array{datetime:string,opponent:string,line?:string}>
 */
function schedule_dedup_and_sort_games(array $games): array {
    usort($games, static function ($a, $b) {
        return strcmp($a['datetime'], $b['datetime']);
    });

    $dedup = [];
    $seen = [];
    foreach ($games as $row) {
        $k = $row['datetime'] . '|' . strtolower($row['opponent']);
        if (isset($seen[$k])) {
            continue;
        }
        $seen[$k] = true;
        $dedup[] = $row;
    }

    return $dedup;
}

function schedule_month_num_from_name(string $name): ?int {
    $k = strtolower(trim($name));
    static $map = [
        'january' => 1, 'jan' => 1,
        'february' => 2, 'feb' => 2,
        'march' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'may' => 5,
        'june' => 6, 'jun' => 6,
        'july' => 7, 'jul' => 7,
        'august' => 8, 'aug' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'october' => 10, 'oct' => 10,
        'november' => 11, 'nov' => 11,
        'december' => 12, 'dec' => 12,
    ];

    return $map[$k] ?? null;
}

/**
 * "Week 2 - Saturday, February 14" or with optional year at end.
 */
function schedule_parse_week_banner_line(string $line, ?int $forcedYear): ?int {
    if (!preg_match(
        '/^\s*Week\s+\d+\s*-\s*[A-Za-z]+,?\s+([A-Za-z]+)\s+(\d{1,2})(?:,\s*(\d{4}))?\s*$/u',
        $line,
        $m
    )) {
        return null;
    }
    $monthNum = schedule_month_num_from_name($m[1]);
    if ($monthNum === null) {
        return null;
    }
    $day = (int) $m[2];
    $y = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null;
    if ($y !== null && $y >= 2000 && $y <= 2100) {
        $ts = mktime(12, 0, 0, $monthNum, $day, $y);

        return $ts > 0 ? $ts : null;
    }
    if ($forcedYear !== null && $forcedYear >= 2000 && $forcedYear <= 2100) {
        $ts = mktime(12, 0, 0, $monthNum, $day, $forcedYear);

        return $ts > 0 ? $ts : null;
    }
    $cy = (int) date('Y');
    $ts = mktime(12, 0, 0, $monthNum, $day, $cy);
    if ($ts !== false && $ts < time() - 86400 * 150) {
        $ts = mktime(12, 0, 0, $monthNum, $day, $cy + 1);
    }

    return $ts !== false && $ts > 0 ? $ts : null;
}

/**
 * @return array{0:int,1:int}|null hour, minute 24h
 */
function schedule_parse_time_cell(?string $cell): ?array {
    if ($cell === null || trim($cell) === '') {
        return null;
    }
    $cell = trim($cell);
    $hour = 10;
    $minute = 0;
    if (preg_match('/\b(\d{1,2}):(\d{2})\s*([AP]M)\b/i', $cell, $tm)) {
        $hour = (int) $tm[1];
        $minute = (int) $tm[2];
        $ap = strtoupper($tm[3]);
        if ($ap === 'PM' && $hour < 12) {
            $hour += 12;
        }
        if ($ap === 'AM' && $hour === 12) {
            $hour = 0;
        }

        return [$hour, $minute];
    }
    if (preg_match('/\b(\d{1,2}):(\d{2})\b/', $cell, $tm)) {
        return [(int) $tm[1], (int) $tm[2]];
    }

    return null;
}

function schedule_opponent_from_home_visitor(string $home, string $visitor, string $ourTeam): ?string {
    $home = trim($home);
    $visitor = trim($visitor);
    if ($home === '' || $visitor === '') {
        return null;
    }
    $h = stripos($home, $ourTeam) !== false;
    $v = stripos($visitor, $ourTeam) !== false;
    if ($h && !$v) {
        return $visitor;
    }
    if ($v && !$h) {
        return $home;
    }
    if ($h && $v) {
        return null;
    }

    return null;
}

/**
 * ACSA-style table: tab-separated Time, Home, Result, Visitor, Venue, Type with
 * "Week N - Saturday, February 14" lines between blocks.
 *
 * @return list<array{datetime:string,opponent:string,line:string}>
 */
function parse_schedule_paste_acsa_table(
    string $raw,
    string $ourTeamFilter,
    bool $requireOurTeamInLine,
    ?int $scheduleBaseYear,
    ?string $firstBlockDateYmd
): array {
    if (strpos($raw, "\t") === false) {
        return [];
    }

    $normalized = $raw;
    $normalized = preg_replace('/<br\s*\/?>/i', "\n", $normalized);
    $normalized = html_entity_decode(strip_tags($normalized), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lines = preg_split('/\R/u', $normalized);

    $dayBaseTs = null;
    if ($firstBlockDateYmd !== null && $firstBlockDateYmd !== '') {
        $trial = strtotime($firstBlockDateYmd . ' 12:00:00');
        if ($trial !== false) {
            $dayBaseTs = $trial;
        }
    }

    $found = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        $weekTs = schedule_parse_week_banner_line($line, $scheduleBaseYear);
        if ($weekTs !== null) {
            $dayBaseTs = $weekTs;
            continue;
        }

        $cells = array_map('trim', explode("\t", $line));
        if (count($cells) < 5) {
            continue;
        }

        if (strcasecmp($cells[0], 'Time') === 0 && strcasecmp($cells[1], 'Home') === 0) {
            continue;
        }

        $timeCell = $cells[0];
        $home = $cells[1];
        $visitor = $cells[3];
        $venue = '';
        if (isset($cells[4]) && trim((string) $cells[4]) !== '') {
            $venue = trim((string) $cells[4]);
        }

        if ($ourTeamFilter === '') {
            continue;
        }

        if ($requireOurTeamInLine) {
            $hay = $home . "\n" . $visitor;
            if (stripos($hay, $ourTeamFilter) === false) {
                continue;
            }
        }

        $opponent = schedule_opponent_from_home_visitor($home, $visitor, $ourTeamFilter);
        if ($opponent === null || $opponent === '') {
            continue;
        }

        if ($dayBaseTs === null) {
            continue;
        }

        $hm = schedule_parse_time_cell($timeCell);
        if ($hm === null) {
            continue;
        }
        [$hour, $minute] = $hm;
        $m = (int) date('n', $dayBaseTs);
        $d = (int) date('j', $dayBaseTs);
        $y = (int) date('Y', $dayBaseTs);
        $ts = mktime($hour, $minute, 0, $m, $d, $y);
        if ($ts === false || $ts <= 0) {
            continue;
        }

        $found[] = [
            'datetime' => date('Y-m-d H:i:s', $ts),
            'opponent' => $opponent,
            'field' => $venue,
            'line' => $line,
        ];
    }

    return $found;
}

/**
 * A team name as it appears in the ACSA grid-card view, copy-pasted as plain
 * text, shows up doubled (once for the badge's alt text, once for the
 * visible label) — e.g. "Thunder BunniesThunder Bunnies". Undo that.
 */
function schedule_dedupe_doubled_team_name(string $s): string {
    $s = trim($s);
    $len = strlen($s);
    if ($len > 0 && $len % 2 === 0) {
        $half = $len / 2;
        $a = trim(substr($s, 0, $half));
        $b = trim(substr($s, $half));
        if ($a !== '' && $a === $b) {
            return $a;
        }
    }
    if (preg_match('/^(.+?)\s+\1$/u', $s, $m)) {
        return $m[1];
    }

    return $s;
}

/**
 * ACSA grid-card view, copy-pasted as plain text (e.g. selecting the whole
 * schedule page and copying): repeating blocks of
 *   Saturday, September 12, 2026
 *   Thunder BunniesThunder Bunnies
 *   Salsa VerdeSalsa Verde
 *   2:00 pm
 *   OCSC 4
 *   Division 4
 *   Match
 * with blank lines in between that browsers may or may not preserve.
 *
 * @return list<array{datetime:string,opponent:string,field:string,line:string}>
 */
function parse_schedule_paste_acsa_card_text(string $raw, string $ourTeamFilter): array {
    $normalized = $raw;
    $normalized = preg_replace('/<br\s*\/?>/i', "\n", $normalized);
    $normalized = html_entity_decode(strip_tags($normalized), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lines = array_values(array_filter(
        array_map('trim', preg_split('/\R/u', $normalized)),
        static fn ($l) => $l !== ''
    ));

    $dateLineRe = '/^(?:Sunday|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday),\s*([A-Za-z]+)\s+(\d{1,2}),\s*(\d{4})\s*$/i';
    $timeLineRe = '/^(\d{1,2}):(\d{2})\s*([AaPp][Mm])$/';

    $found = [];
    $n = count($lines);
    $i = 0;
    while ($i < $n) {
        if (!preg_match($dateLineRe, $lines[$i], $dm)) {
            $i++;
            continue;
        }
        $monthNum = schedule_month_num_from_name($dm[1]);
        $day = (int) $dm[2];
        $year = (int) $dm[3];
        $dateLine = $lines[$i];
        $i++;

        if ($monthNum === null) {
            continue;
        }

        $teamLines = [];
        while ($i < $n && !preg_match($timeLineRe, $lines[$i]) && !preg_match($dateLineRe, $lines[$i])) {
            $teamLines[] = $lines[$i];
            $i++;
        }

        if ($i >= $n || !preg_match($timeLineRe, $lines[$i], $tm)) {
            continue;
        }
        $hour = (int) $tm[1];
        $minute = (int) $tm[2];
        $ap = strtoupper($tm[3]);
        if ($ap === 'PM' && $hour < 12) {
            $hour += 12;
        }
        if ($ap === 'AM' && $hour === 12) {
            $hour = 0;
        }
        $i++;

        $venue = '';
        if ($i < $n && !preg_match($dateLineRe, $lines[$i])) {
            $venue = $lines[$i];
            $i++;
        }
        while ($i < $n && !preg_match($dateLineRe, $lines[$i])) {
            $i++;
        }

        if (count($teamLines) < 2 || $ourTeamFilter === '') {
            continue;
        }
        $home = schedule_dedupe_doubled_team_name($teamLines[0]);
        $visitor = schedule_dedupe_doubled_team_name($teamLines[1]);
        $opponent = schedule_opponent_from_home_visitor($home, $visitor, $ourTeamFilter);
        if ($opponent === null || $opponent === '') {
            continue;
        }

        $ts = mktime($hour, $minute, 0, $monthNum, $day, $year);
        if ($ts === false || $ts <= 0) {
            continue;
        }

        $found[] = [
            'datetime' => date('Y-m-d H:i:s', $ts),
            'opponent' => $opponent,
            'field' => $venue,
            'line' => $dateLine,
        ];
    }

    return $found;
}

/**
 * @return list<array{datetime:string,opponent:string,line:string}>
 */
function parse_schedule_paste(
    string $raw,
    string $ourTeamFilter = '',
    bool $requireOurTeamInLine = true,
    ?int $scheduleBaseYear = null,
    ?string $firstBlockDateYmd = null
): array {
    $cardText = parse_schedule_paste_acsa_card_text($raw, $ourTeamFilter);
    if ($cardText !== []) {
        return schedule_dedup_and_sort_games($cardText);
    }

    $acsa = parse_schedule_paste_acsa_table($raw, $ourTeamFilter, $requireOurTeamInLine, $scheduleBaseYear, $firstBlockDateYmd);
    if ($acsa !== []) {
        return schedule_dedup_and_sort_games($acsa);
    }

    $normalized = $raw;
    $normalized = preg_replace('/<br\s*\/?>/i', "\n", $normalized);
    $normalized = html_entity_decode(strip_tags($normalized), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lines = preg_split('/\R/u', $normalized);

    $found = [];
    foreach ($lines as $line) {
        $line = trim(preg_replace('/[ \t]+/u', ' ', $line));
        if ($line === '') {
            continue;
        }
        if ($requireOurTeamInLine && $ourTeamFilter !== '' && stripos($line, $ourTeamFilter) === false) {
            continue;
        }

        $ts = schedule_extract_timestamp_from_line($line);
        if ($ts === null) {
            continue;
        }

        $opponent = schedule_extract_opponent_from_line($line, $ourTeamFilter);
        if ($opponent === null || $opponent === '') {
            continue;
        }

        $found[] = [
            'datetime' => date('Y-m-d H:i:s', $ts),
            'opponent' => $opponent,
            'line' => $line,
        ];
    }

    return schedule_dedup_and_sort_games($found);
}

function schedule_extract_timestamp_from_line(string $line): ?int {
    $hour = 10;
    $minute = 0;

    if (preg_match('/\b(\d{1,2}):(\d{2})\s*([AP]M)\b/i', $line, $tm)) {
        $hour = (int) $tm[1];
        $minute = (int) $tm[2];
        $ap = strtoupper($tm[3]);
        if ($ap === 'PM' && $hour < 12) {
            $hour += 12;
        }
        if ($ap === 'AM' && $hour === 12) {
            $hour = 0;
        }
    }

    if (preg_match('/\b(\d{1,2})\/(\d{1,2})\/(\d{2,4})\b/', $line, $md)) {
        $m = (int) $md[1];
        $d = (int) $md[2];
        $y = (int) $md[3];
        if ($y < 100) {
            $y += 2000;
        }
        $ts = mktime($hour, $minute, 0, $m, $d, $y);

        return $ts > 0 ? $ts : null;
    }

    if (preg_match(
        '/\b(Jan(?:uary)?|Feb(?:ruary)?|Mar(?:ch)?|Apr(?:il)?|May|Jun(?:e)?|Jul(?:y)?|Aug(?:ust)?|Sep(?:t(?:ember)?)?|Oct(?:ober)?|Nov(?:ember)?|Dec(?:ember)?)\s+(\d{1,2}),?\s+(\d{4})\b/i',
        $line,
        $mo
    )) {
        $trial = $mo[1] . ' ' . $mo[2] . ' ' . $mo[3] . ' ' . sprintf('%02d:%02d', $hour, $minute);
        $ts = strtotime($trial);

        return $ts !== false ? $ts : null;
    }

    if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $line, $iso)) {
        $y = (int) $iso[1];
        $m = (int) $iso[2];
        $d = (int) $iso[3];
        $ts = mktime($hour, $minute, 0, $m, $d, $y);

        return $ts > 0 ? $ts : null;
    }

    return null;
}

function schedule_extract_opponent_from_line(string $line, string $ourTeam): ?string {
    $work = preg_replace('/\b\d{1,2}\/\d{1,2}\/\d{2,4}\b/', ' ', $line);
    $work = preg_replace('/\b\d{4}-\d{2}-\d{2}\b/', ' ', $work);
    $work = preg_replace('/\b(Jan(?:uary)?|Feb(?:ruary)?|Mar(?:ch)?|Apr(?:il)?|May|Jun(?:e)?|Jul(?:y)?|Aug(?:ust)?|Sep(?:t(?:ember)?)?|Oct(?:ober)?|Nov(?:ember)?|Dec(?:ember)?)\s+\d{1,2},?\s+\d{4}\b/i', ' ', $work);
    $work = preg_replace('/\b\d{1,2}:\d{2}\s*[AP]M\b/i', ' ', $work);
    $work = trim(preg_replace('/\s+/', ' ', $work));

    if (preg_match('/\bvs\.?\s*(.+)$/i', $line, $x)) {
        $right = trim($x[1]);
        $right = preg_replace('/\s+(Field|Location).*$/i', '', $right);

        return trim($right, " \t\n\r\0\x0B,-—|");
    }

    if (preg_match('/\s@\s+(.+)$/i', $line, $x)) {
        return trim(preg_replace('/\s+(Field|Location).*$/i', '', trim($x[1])), " \t\n\r\0\x0B,-—|");
    }

    if (preg_match('/^(.+?)\bvs\.?\b(.+)$/i', $line, $x)) {
        $a = trim($x[1]);
        $b = trim($x[2]);
        if ($ourTeam !== '') {
            if (stripos($a, $ourTeam) !== false) {
                return trim(preg_replace('/\s+(Field|@).*$/i', '', $b), " \t,-");
            }
            if (stripos($b, $ourTeam) !== false) {
                return trim(preg_replace('/\s+(Field|@).*$/i', '', $a), " \t,-");
            }
        }

        return trim($b, " \t,-");
    }

    if ($ourTeam !== '' && stripos($work, $ourTeam) !== false) {
        $rest = trim(str_ireplace($ourTeam, '', $work));
        $rest = trim(preg_replace('/^[\s\-–@|]+/', '', $rest));

        return $rest !== '' ? $rest : null;
    }

    return null;
}

/**
 * @param list<array{datetime:string,opponent:string,line?:string}> $games
 */
function save_parsed_schedule_games(array $games): bool {
    $path = schedule_parsed_json_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $payload = [
        'imported_at' => date('c'),
        'games' => array_map(static function ($g) {
            $row = [
                'datetime' => $g['datetime'],
                'opponent' => $g['opponent'],
            ];
            if (!empty($g['field'])) {
                $row['field'] = $g['field'];
            }
            if (!empty($g['status'])) {
                $row['status'] = $g['status'];
            }

            return $row;
        }, $games),
    ];

    return @file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/**
 * Parse a stored kickoff string as America/Chicago (handles DST as CDT).
 * Used so the “Up next” banner stays on today’s game until kickoff + 2 hours Central.
 */
function schedule_kickoff_chicago_from_string(string $raw): ?DateTimeImmutable {
    $tz = new DateTimeZone('America/Chicago');
    $t = trim($raw);
    if ($t === '') {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $t, $tz);
    if ($d !== false) {
        return $d;
    }
    $d = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', $t, $tz);
    if ($d !== false) {
        return $d;
    }
    try {
        return new DateTimeImmutable($t, $tz);
    } catch (Throwable $e) {
        return null;
    }
}

function schedule_now_chicago(): DateTimeImmutable {
    return new DateTimeImmutable('now', new DateTimeZone('America/Chicago'));
}

/**
 * True until kickoff + 1.5 hours in America/Chicago (banner still shows that
 * opponent). Games run ~1h45m, so this flips over to the next matchup about
 * 15 minutes before the current one actually ends — by full time, the site
 * already shows who's up next.
 */
function schedule_game_banner_still_active(?DateTimeImmutable $kickoffChicago): bool {
    if ($kickoffChicago === null) {
        return false;
    }
    $until = $kickoffChicago->add(new DateInterval('PT1H30M'));

    return schedule_now_chicago() < $until;
}

/**
 * A rained-out game (ACSA, the admin checkbox, or Onion Creek posted closed
 * for that date) stays as "Up next" — with the RAINED OUT band — through the
 * rest of its game day, and only hands over to the following game the next
 * morning. Jumping straight to next week's opponent the moment it's called
 * off made it look like the rainout had vanished.
 */
function schedule_row_is_rained_out(array $row, string $dateStr): bool {
    if (($row['status'] ?? null) === 'rained_out') {
        return true;
    }
    if (!function_exists('field_status_closes_game')) {
        require_once __DIR__ . '/field_status_lib.php';
    }

    return field_status_closes_game(field_status_load_cache(), $dateStr, (string) ($row['field'] ?? ''));
}

/**
 * Earliest game (rows must be sorted by kickoff ascending) whose banner window has not ended:
 * kickoff + 1.5h normally, end of game day if it was rained out.
 *
 * @param list<array<string,mixed>> $rows
 * @param callable(array<string,mixed>):string $getDateStr
 * @return array<string,mixed>|null
 */
function schedule_pick_next_banner_row(array $rows, callable $getDateStr): ?array {
    foreach ($rows as $row) {
        $ds = $getDateStr($row);
        if ($ds === null || $ds === '') {
            continue;
        }
        $kick = schedule_kickoff_chicago_from_string((string) $ds);
        if ($kick === null) {
            continue;
        }
        // Forfeits too: "Forfeit win — no game" stays up for the whole game day.
        $forfeit = !empty($row['forfeit']);
        if ($forfeit || schedule_row_is_rained_out($row, $kick->format('Y-m-d H:i:s'))) {
            if (schedule_now_chicago() < $kick->modify('tomorrow')) {
                return $forfeit ? $row : $row + ['rained_out' => true];
            }
            continue;
        }
        if (schedule_game_banner_still_active($kick)) {
            return $row;
        }
    }

    return null;
}

/**
 * ACSA's own posted schedule doesn't reflect this yet: starting 2026-11-01,
 * once DST ends, kickoff times shift a few minutes earlier at each later
 * slot so the last match of the day doesn't lose daylight (per the club's
 * own reminder about this — referees start clocks at the new times
 * regardless of what ACSA's page still says). Applied here on our end since
 * it's missing from the scraped data. Only matches the exact old kickoff
 * times, so it automatically stops doing anything once ACSA's own schedule
 * is updated to already show the adjusted ones — nothing left to match.
 *
 * @param list<array<string,mixed>> $games
 * @return list<array<string,mixed>>
 */
function schedule_apply_dst_time_adjustment(array $games): array {
    $cutoff = '2026-11-01 00:00:00';
    $map = [
        ' 10:00:00' => ' 09:55:00',
        ' 12:00:00' => ' 11:50:00',
        ' 14:00:00' => ' 13:45:00',
        ' 16:00:00' => ' 15:40:00',
    ];

    foreach ($games as &$g) {
        $dt = (string) ($g['datetime'] ?? '');
        if ($dt === '' || $dt < $cutoff) {
            continue;
        }
        foreach ($map as $old => $new) {
            if (str_ends_with($dt, $old)) {
                $g['datetime'] = substr($dt, 0, -strlen($old)) . $new;
                break;
            }
        }
    }
    unset($g);

    return $games;
}

function schedule_rainouts_json_path(): string {
    return dirname(__DIR__) . '/data/rained_out_games.json';
}

/**
 * Games marked rained out by hand from the admin page, keyed by the same
 * (DST-adjusted) datetime string the rest of the site shows. ACSA usually
 * posts "RAINED OUT" hours after the league calls it, and weekly lineups go
 * out before then, so this covers the gap.
 *
 * @return array<string,true>
 */
function load_manual_rainouts(): array {
    $path = schedule_rainouts_json_path();
    if (!is_readable($path)) {
        return [];
    }
    $j = json_decode((string) @file_get_contents($path), true);
    if (!is_array($j) || !isset($j['datetimes']) || !is_array($j['datetimes'])) {
        return [];
    }

    return array_fill_keys(array_map('strval', $j['datetimes']), true);
}

function save_manual_rainout(string $datetime, bool $rainedOut): bool {
    $set = load_manual_rainouts();
    if ($rainedOut) {
        $set[$datetime] = true;
    } else {
        unset($set[$datetime]);
    }
    $datetimes = array_keys($set);
    sort($datetimes);

    $path = schedule_rainouts_json_path();
    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0755, true);
    }

    return @file_put_contents($path, json_encode(['datetimes' => $datetimes], JSON_PRETTY_PRINT)) !== false;
}

function schedule_forfeits_json_path(): string {
    return dirname(__DIR__) . '/data/forfeited_games.json';
}

/**
 * Games the other team forfeited, marked from the admin page ahead of time
 * so nobody shows up. Keyed by the same (DST-adjusted) datetime as manual
 * rainouts. The result itself (the league's 2-0) is entered like any game,
 * with the Forfeit box ticked.
 *
 * @return array<string,true>
 */
function load_manual_forfeits(): array {
    $path = schedule_forfeits_json_path();
    $j = is_readable($path) ? json_decode((string) @file_get_contents($path), true) : null;
    if (!is_array($j) || !isset($j['datetimes']) || !is_array($j['datetimes'])) {
        return [];
    }

    return array_fill_keys(array_map('strval', $j['datetimes']), true);
}

function save_manual_forfeit(string $datetime, bool $forfeit): bool {
    $set = load_manual_forfeits();
    if ($forfeit) {
        $set[$datetime] = true;
    } else {
        unset($set[$datetime]);
    }
    $datetimes = array_keys($set);
    sort($datetimes);

    $path = schedule_forfeits_json_path();
    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0755, true);
    }

    return @file_put_contents($path, json_encode(['datetimes' => $datetimes], JSON_PRETTY_PRINT)) !== false;
}

/**
 * Sets 'forfeit' => true on games marked forfeited. Like manual rainouts,
 * must run after schedule_apply_dst_time_adjustment().
 *
 * @param list<array<string,mixed>> $games
 * @return list<array<string,mixed>>
 */
function schedule_apply_manual_forfeits(array $games): array {
    $manual = load_manual_forfeits();
    foreach ($games as &$g) {
        if (isset($manual[(string) ($g['datetime'] ?? '')])) {
            $g['forfeit'] = true;
        }
    }
    unset($g);

    return $games;
}

/**
 * Marks manually rained-out games with the same status ACSA's own scrape
 * uses, so everything already checking status === 'rained_out' (homepage,
 * banner, calendar) handles them too. rained_out_manual tells the admin UI
 * which ones it's allowed to un-mark — an ACSA-flagged one isn't ours to undo.
 * Must run after schedule_apply_dst_time_adjustment(), since that's the
 * datetime the manual list is keyed by.
 *
 * @param list<array<string,mixed>> $games
 * @return list<array<string,mixed>>
 */
function schedule_apply_manual_rainouts(array $games): array {
    $manual = load_manual_rainouts();
    if ($manual === []) {
        return $games;
    }
    foreach ($games as &$g) {
        if (($g['status'] ?? null) !== 'rained_out' && isset($manual[(string) ($g['datetime'] ?? '')])) {
            $g['status'] = 'rained_out';
            $g['rained_out_manual'] = true;
        }
    }
    unset($g);

    return $games;
}

/** Next row from pasted schedule for the home banner (through kickoff + 2h America/Chicago). */
function load_next_from_parsed_schedule(): ?array {
    $path = schedule_parsed_json_path();
    if (!is_readable($path)) {
        return null;
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return null;
    }
    $j = json_decode($raw, true);
    if (!is_array($j) || empty($j['games']) || !is_array($j['games'])) {
        return null;
    }
    $games = schedule_apply_manual_forfeits(schedule_apply_manual_rainouts(schedule_apply_dst_time_adjustment(schedule_clean_game_fields($j['games']))));
    usort($games, static function ($a, $b) {
        return strcmp((string) ($a['datetime'] ?? ''), (string) ($b['datetime'] ?? ''));
    });

    $picked = schedule_pick_next_banner_row($games, static function ($g) {
        return (string) ($g['datetime'] ?? '');
    });

    if ($picked === null || empty($picked['opponent'])) {
        return null;
    }

    $kick = schedule_kickoff_chicago_from_string((string) $picked['datetime']);
    $dateOut = $kick !== null ? $kick->format('Y-m-d H:i:s') : date('Y-m-d H:i:s', strtotime((string) $picked['datetime']));

    return [
        'game_id' => 'schedule-paste',
        'opponent' => trim((string) $picked['opponent']),
        'date' => $dateOut,
        'field' => isset($picked['field']) ? (string) $picked['field'] : '',
        'source' => 'paste',
        'rained_out' => !empty($picked['rained_out']),
        'forfeit' => !empty($picked['forfeit']),
    ];
}

/**
 * Every game from the synced schedule, sorted chronologically, for rendering
 * the site's own schedule list instead of the ACSA iframe. Deliberately
 * shows the whole season, past and future — the "Up next" card elsewhere
 * already highlights the current one, and this list is meant to be the full
 * picture, not a shrinking to-do list.
 *
 * @return list<array{datetime:string,opponent:string,field:string}>
 */
function load_all_from_parsed_schedule(): array {
    $path = schedule_parsed_json_path();
    if (!is_readable($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return [];
    }
    $j = json_decode($raw, true);
    if (!is_array($j) || empty($j['games']) || !is_array($j['games'])) {
        return [];
    }

    $games = schedule_apply_manual_forfeits(schedule_apply_manual_rainouts(schedule_apply_dst_time_adjustment(schedule_clean_game_fields($j['games']))));
    usort($games, static function ($a, $b) {
        return strcmp((string) ($a['datetime'] ?? ''), (string) ($b['datetime'] ?? ''));
    });

    return $games;
}
