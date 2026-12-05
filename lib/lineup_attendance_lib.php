<?php

/**
 * Attendance vs. result: for each player, how the team did in games they
 * were marked present for vs. games they were marked unavailable for, using
 * the full weekly attendance list (not just starters) since late arrivals
 * get added to available_player_ids the same as everyone else. Only games
 * with both a saved weekly lineup (lineup_appearances) and an entered result
 * (games) count — most of the season predates this feature, so early games
 * are simply absent from the split until more weeks accumulate.
 */

require_once __DIR__ . '/weekly_lineup_lib.php';
require_once __DIR__ . '/games_lib.php';

/**
 * Same season buckets statistics.js uses for its filters: spring = Jan-Jun,
 * fall = Aug-Dec, values like "fall-2026". Anything unrecognized (including
 * 'all') means no filtering.
 *
 * @return array{start:string,end:string}|null Y-m-d bounds, or null for all seasons
 */
function lineup_attendance_season_bounds(string $season): ?array {
    if (!preg_match('/^(spring|fall)-(\d{4})$/', $season, $m)) {
        return null;
    }

    return $m[1] === 'spring'
        ? ['start' => $m[2] . '-01-01', 'end' => $m[2] . '-06-30']
        : ['start' => $m[2] . '-08-01', 'end' => $m[2] . '-12-31'];
}

/**
 * SQL condition for weeks whose game day has arrived (America/Chicago).
 * Players keep flipping in/out all week, so until game day a week's
 * attendance is a moving target — counting it early makes streaks and the
 * depth chart swing around on RSVPs rather than who actually showed up.
 */
function lineup_attendance_game_day_condition(string $column = 'week_key'): string {
    return "$column <= '" . schedule_now_chicago()->format('Ymd') . "_2359'";
}

/**
 * SQL condition limiting a week_key column (Ymd_Hi) to a season, minus
 * weeks whose game day hasn't come yet (see
 * lineup_attendance_game_day_condition()) and rained-out weeks — a lineup sent out for a game that never happened
 * shouldn't break anyone's streak or show up as a week in the depth chart.
 * Their lineup_appearances rows are left alone, so un-marking a rainout
 * brings the week straight back. Safe to interpolate — built only from
 * validated digits.
 */
function lineup_attendance_week_condition(string $season, string $column = 'week_key'): string {
    $conditions = [lineup_attendance_game_day_condition($column)];

    $bounds = lineup_attendance_season_bounds($season);
    if ($bounds !== null) {
        $start = str_replace('-', '', $bounds['start']) . '_0000';
        $end = str_replace('-', '', $bounds['end']) . '_2359';
        $conditions[] = "$column BETWEEN '$start' AND '$end'";
    }

    // Forfeited weeks too: nobody was supposed to show up.
    $rainedOut = [];
    foreach (weekly_lineup_all_weeks() as $w) {
        if (($w['rained_out'] || $w['forfeit']) && preg_match('/^\d{8}_\d{4}$/', $w['week_key'])) {
            $rainedOut[] = "'" . $w['week_key'] . "'";
        }
    }
    if ($rainedOut !== []) {
        $conditions[] = "$column NOT IN (" . implode(', ', $rainedOut) . ')';
    }

    return implode(' AND ', $conditions);
}

/**
 * Seasons that actually have tracked attendance, latest first (fall before
 * spring within a year, matching the other filters).
 *
 * @return list<array{value:string,label:string}>
 */
function lineup_attendance_available_seasons(mysqli $con): array {
    $result = mysqli_query($con, 'SELECT DISTINCT week_key FROM lineup_appearances WHERE ' . lineup_attendance_game_day_condition());
    $seasons = [];
    while ($row = mysqli_fetch_assoc($result)) {
        if (!preg_match('/^(\d{4})(\d{2})\d{2}_/', $row['week_key'], $m)) {
            continue;
        }
        $month = (int) $m[2];
        if ($month >= 1 && $month <= 6) {
            $seasons['spring-' . $m[1]] = ['year' => (int) $m[1], 'fall' => 0, 'label' => 'Spring ' . $m[1]];
        } elseif ($month >= 8 && $month <= 12) {
            $seasons['fall-' . $m[1]] = ['year' => (int) $m[1], 'fall' => 1, 'label' => 'Fall ' . $m[1]];
        }
    }
    uasort($seasons, static fn($a, $b) => $b['year'] <=> $a['year'] ?: $b['fall'] <=> $a['fall']);

    $list = [];
    foreach ($seasons as $value => $s) {
        $list[] = ['value' => $value, 'label' => $s['label']];
    }

    return $list;
}

/**
 * Played games only: a forfeit's result says nothing about who was on the
 * field, so it's left out of every "how did we do when…" comparison
 * (attendance impact, squad size). Attendance itself still counts.
 *
 * @return array<string,array{our_score:int,their_score:int,result:string}>
 */
function lineup_attendance_games_by_week_key(mysqli $con): array {
    $result = mysqli_query($con, 'SELECT date, our_score, their_score, result, ' . games_forfeit_select($con) . ' FROM games');
    $byWeekKey = [];
    while ($row = mysqli_fetch_assoc($result)) {
        if ((string) $row['forfeit'] === '1') {
            continue;
        }
        // Lineups are saved under the DST-adjusted kickoff the site shows
        // (e.g. 11:50), while results are usually entered with ACSA's posted
        // time (12:00) — shift the result's time the same way so they match.
        // A time already entered as the adjusted one is left as is.
        $adjusted = schedule_apply_dst_time_adjustment([['datetime' => (string) $row['date']]])[0]['datetime'];
        $weekKey = weekly_lineup_week_key($adjusted);
        if ($weekKey === null) {
            continue;
        }
        $byWeekKey[$weekKey] = [
            'our_score'   => (int) $row['our_score'],
            'their_score' => (int) $row['their_score'],
            'result'      => (string) $row['result'],
        ];
    }

    return $byWeekKey;
}

/**
 * @return list<array{
 *   player_id:string, player_name:string,
 *   present:array{games:int,wins:int,draws:int,losses:int,goals_for:int,goals_against:int},
 *   unavailable:array{games:int,wins:int,draws:int,losses:int,goals_for:int,goals_against:int}
 * }>
 */
function compute_lineup_attendance_impact(mysqli $con, string $season = 'all'): array {
    $gamesByWeekKey = lineup_attendance_games_by_week_key($con);
    if ($gamesByWeekKey === []) {
        return [];
    }

    $blank = static fn() => ['games' => 0, 'wins' => 0, 'draws' => 0, 'losses' => 0, 'goals_for' => 0, 'goals_against' => 0];

    $byPlayer = [];
    $weekKeys = [];
    $result = mysqli_query($con, 'SELECT week_key, player_id, status FROM lineup_appearances WHERE ' . lineup_attendance_week_condition($season) . ' ORDER BY week_key ASC');
    while ($row = mysqli_fetch_assoc($result)) {
        if (!isset($gamesByWeekKey[$row['week_key']])) {
            continue;
        }
        $weekKeys[$row['week_key']] = true;
        $byPlayer[$row['player_id']][$row['week_key']] = $row['status'];
    }

    // A week with no row for a player counts as missed. Former players only
    // get a row when they're added to a lineup (i.e. when they come), so
    // otherwise every game they skipped would be invisible here — they're
    // charged with every tracked week. Roster players get a row every week
    // from when they joined, so for them missing rows only come before their
    // first week; those are left out, so a newcomer isn't charged with games
    // from before they were on the team.
    $rosterIds = array_column(weekly_lineup_active_players($con), 'player_id');

    $stats = [];
    foreach ($byPlayer as $playerId => $byWeek) {
        $stats[$playerId] = ['present' => $blank(), 'unavailable' => $blank()];
        $started = !in_array($playerId, $rosterIds, true);
        foreach (array_keys($weekKeys) as $weekKey) {
            $status = $byWeek[$weekKey] ?? null;
            if ($status !== null) {
                $started = true;
            }
            if (!$started) {
                continue;
            }
            $game = $gamesByWeekKey[$weekKey];
            $bucket = $status === 'present' ? 'present' : 'unavailable';
            $stats[$playerId][$bucket]['games']++;
            $stats[$playerId][$bucket]['goals_for'] += $game['our_score'];
            $stats[$playerId][$bucket]['goals_against'] += $game['their_score'];
            if ($game['result'] === '3') {
                $stats[$playerId][$bucket]['wins']++;
            } elseif ($game['result'] === '1') {
                $stats[$playerId][$bucket]['draws']++;
            } else {
                $stats[$playerId][$bucket]['losses']++;
            }
        }
    }

    if ($stats === []) {
        return [];
    }

    $ids = "'" . implode("','", array_map(static fn($id) => mysqli_real_escape_string($con, $id), array_keys($stats))) . "'";
    $namesResult = mysqli_query($con, "SELECT player_id, player_name FROM players WHERE player_id IN ($ids)");
    $names = [];
    while ($row = mysqli_fetch_assoc($namesResult)) {
        $names[$row['player_id']] = $row['player_name'];
    }

    $rows = [];
    foreach ($stats as $playerId => $splits) {
        $rows[] = [
            'player_id'   => $playerId,
            'player_name' => $names[$playerId] ?? $playerId,
            'present'     => $splits['present'],
            'unavailable' => $splits['unavailable'],
        ];
    }
    usort($rows, static fn($a, $b) => strcmp($a['player_name'], $b['player_name']));

    return $rows;
}

function lineup_attendance_record_str(array $split): string {
    return $split['wins'] . '-' . $split['draws'] . '-' . $split['losses'];
}

function lineup_attendance_diff_str(array $split): string {
    $diff = $split['goals_for'] - $split['goals_against'];

    return ($diff > 0 ? '+' : '') . $diff;
}

function lineup_attendance_points(array $split): int {
    return $split['wins'] * 3 + $split['draws'];
}

function lineup_attendance_ppg(array $split): ?float {
    return $split['games'] > 0 ? lineup_attendance_points($split) / $split['games'] : null;
}

/**
 * Picks two headline facts out of the full per-player breakdown: who's shown
 * up the most, and whose presence/absence correlates with the biggest swing
 * in points-per-game. Both are returned as a list of everyone tied for the
 * top spot — with a squad this small, ties are the common case, not an edge
 * case, so silently picking one name would misrepresent the data. The swing
 * pick only considers players with at least one game in both buckets —
 * otherwise "swing" is just "the one game they were in," which isn't a
 * comparison.
 *
 * Swing entries keep their signed delta (not just the row) since players
 * tied for the same *magnitude* of swing can point in opposite directions —
 * one where the team does better with them on the field, another where the
 * team actually does better without them — and those aren't the same fact.
 *
 * @param list<array> $rows from compute_lineup_attendance_impact()
 * @return array{leaders:list<array>,leader_games:int,best:list<array{row:array,delta:float}>,worst:list<array{row:array,delta:float}>,has_candidates:bool}
 */
function compute_lineup_attendance_highlights(array $rows): array {
    $leaderGames = 0;
    foreach ($rows as $row) {
        $leaderGames = max($leaderGames, $row['present']['games']);
    }
    $leaders = $leaderGames > 0
        ? array_values(array_filter($rows, static fn($row) => $row['present']['games'] === $leaderGames))
        : [];

    $candidates = [];
    foreach ($rows as $row) {
        $present = $row['present'];
        $missed = $row['unavailable'];
        if ($present['games'] === 0 || $missed['games'] === 0) {
            continue;
        }
        $candidates[] = ['row' => $row, 'delta' => lineup_attendance_ppg($present) - lineup_attendance_ppg($missed)];
    }

    // The biggest swing each way — team does best with them on the field,
    // and team does worst with them on the field — each with everyone tied
    // for it. Kept separate so one big swing doesn't hide the other side.
    $pick = static function (array $candidates, callable $keep, callable $better): array {
        $side = array_values(array_filter($candidates, static fn($c) => $keep($c['delta'])));
        if ($side === []) {
            return [];
        }
        $top = array_reduce($side, static fn($best, $c) => $best === null || $better($c['delta'], $best) ? $c['delta'] : $best);

        return array_values(array_filter($side, static fn($c) => abs($c['delta'] - $top) < 1e-9));
    };
    $best = $pick($candidates, static fn($d) => $d > 0, static fn($a, $b) => $a > $b);
    $worst = $pick($candidates, static fn($d) => $d < 0, static fn($a, $b) => $a < $b);

    return ['leaders' => $leaders, 'leader_games' => $leaderGames, 'best' => $best, 'worst' => $worst, 'has_candidates' => $candidates !== []];
}

/**
 * @param list<array> $rows
 */
function lineup_attendance_name_list(array $rows): string {
    return implode(', ', array_map(static fn($row) => $row['player_name'], $rows));
}

/**
 * One "spotlight" box: a small label, the featured name(s) large and bold,
 * and an optional metric line — for surfacing a single headline name instead
 * of burying it in a sentence. Ties beyond $inlineLimit collapse behind a
 * "N players" toggle instead of listing every name at full size.
 *
 * @param list<string> $playerNames
 */
function lineup_insight_spotlight_item(string $label, array $playerNames, ?string $value = null, int $inlineLimit = 3): string {
    if ($playerNames === []) {
        return '';
    }

    if (count($playerNames) <= $inlineLimit) {
        $nameHtml = implode(', ', array_map('htmlspecialchars', $playerNames));
    } else {
        $nameHtml = '<details class="attendance-inline-details"><summary>' . count($playerNames) . ' players</summary>'
            . implode(', ', array_map('htmlspecialchars', $playerNames)) . '</details>';
    }

    $valueHtml = $value !== null ? '<div class="stat-spotlight__value">' . htmlspecialchars($value) . '</div>' : '';

    return '<div class="stat-spotlight__item">'
        . '<div class="stat-spotlight__label">' . htmlspecialchars($label) . '</div>'
        . '<div class="stat-spotlight__name">' . $nameHtml . '</div>'
        . $valueHtml
        . '</div>';
}

/** @param string $itemsHtml one or more lineup_insight_spotlight_item() results, concatenated */
function lineup_insight_spotlight_row(string $itemsHtml): string {
    return '<div class="stat-spotlight">' . $itemsHtml . '</div>';
}

/**
 * @param list<array> $rows from compute_lineup_attendance_impact()
 */
/**
 * GP / Record / Diff cells for one side of the table. A side with no games
 * shows dashes — "0-0-0, 0" reads like the team broke even, when really
 * there's nothing to report.
 */
function lineup_attendance_split_cells(array $split): string {
    if ($split['games'] === 0) {
        return '<td>0</td><td>&mdash;</td><td>&mdash;</td>';
    }

    return '<td>' . $split['games'] . '</td><td>' . lineup_attendance_record_str($split) . '</td><td>' . lineup_attendance_diff_str($split) . '</td>';
}

function render_lineup_attendance_html(array $rows): string {
    if ($rows === []) {
        return '<div class="insight-card insight-card--attendance" role="region" aria-label="Attendance impact">'
            . '<h2 class="insight-card__title">Attendance impact</h2>'
            . '<p class="insight-card__body">Not enough weeks with both a saved lineup and an entered result yet — this fills in as more weeks are recorded.</p>'
            . '</div>';
    }

    $highlights = compute_lineup_attendance_highlights($rows);
    $body = '';

    if ($highlights['leaders'] !== []) {
        $leaders = $highlights['leaders'];
        $names = array_map(static fn($row) => htmlspecialchars($row['player_name']), $leaders);
        if (count($leaders) === 1) {
            $body .= '<p class="insight-card__body">Most weeks shown up: <strong>' . $names[0]
                . '</strong> (' . $highlights['leader_games'] . ' games).</p>';
        } else {
            $body .= '<div class="insight-card__body">Tied for most weeks shown up (' . $highlights['leader_games'] . ' games): '
                . '<details class="attendance-inline-details"><summary>' . count($leaders) . ' players</summary>' . implode(', ', $names) . '</details></div>';
        }
    }

    $swingHtml = static function (array $group, string $direction): string {
        if ($group === []) {
            return '';
        }
        if (count($group) === 1) {
            $row = $group[0]['row'];
            $present = $row['present'];
            $missed = $row['unavailable'];

            return '<p class="insight-card__body">Team plays <strong>' . $direction . '</strong> with <strong>'
                . htmlspecialchars($row['player_name']) . '</strong> on the field — <strong>' . lineup_attendance_record_str($present)
                . '</strong> (diff ' . lineup_attendance_diff_str($present) . ') present, vs <strong>' . lineup_attendance_record_str($missed)
                . '</strong> (diff ' . lineup_attendance_diff_str($missed) . ') missed.</p>';
        }
        $list = implode('; ', array_map(static function ($s) {
            $row = $s['row'];

            return htmlspecialchars($row['player_name']) . ' (' . lineup_attendance_record_str($row['present'])
                . ' present vs ' . lineup_attendance_record_str($row['unavailable']) . ' missed)';
        }, $group));

        return '<div class="insight-card__body">Team plays <strong>' . $direction . '</strong> with these players on the field: '
            . '<details class="attendance-inline-details"><summary>' . count($group) . ' players</summary>' . $list . '</details></div>';
    };

    if ($highlights['has_candidates']) {
        $body .= $swingHtml($highlights['best'], 'best');
        $body .= $swingHtml($highlights['worst'], 'worst');
    } else {
        $body .= '<p class="insight-card__body">Not enough games yet where a player was both present and absent to compare a swing — check back after a few more weeks.</p>';
    }

    $body .= '<p class="insight-card__hint">Small sample sizes early in the season — treat these as a trend, not a verdict.</p>';

    $tableRows = '';
    foreach ($rows as $row) {
        $present = $row['present'];
        $missed = $row['unavailable'];
        if ($present['games'] === 0 && $missed['games'] === 0) {
            continue;
        }
        $tableRows .= '<tr>'
            . '<td>' . htmlspecialchars($row['player_name']) . '</td>'
            . lineup_attendance_split_cells($present)
            . lineup_attendance_split_cells($missed)
            . '</tr>';
    }

    return '<div class="insight-card insight-card--attendance" role="region" aria-label="Attendance impact">'
        . '<h2 class="insight-card__title">Attendance impact</h2>'
        . $body
        . '<details class="attendance-impact-details">'
        . '<summary>See all players</summary>'
        . '<div class="attendance-impact-table-wrap"><table class="attendance-impact-table">'
        . '<thead><tr>'
        . '<th>Player</th>'
        . '<th>Present (GP)</th><th>Record</th><th>Diff</th>'
        . '<th>Missed (GP)</th><th>Record</th><th>Diff</th>'
        . '</tr></thead><tbody>' . $tableRows . '</tbody></table></div>'
        . '</details>'
        . '</div>';
}
