<?php

/**
 * Draft batch of "what else can weekly lineup data tell us" ideas — meant to
 * be looked at together and pruned, not a finished feature set. All of these
 * read from lineup_appearances (present/unavailable) joined against games.
 */

require_once __DIR__ . '/weekly_lineup_lib.php';
require_once __DIR__ . '/lineup_attendance_lib.php';

/**
 * @param list<string> $playerIds
 * @return array<string,string> player_id => player_name
 */
function lineup_insight_player_names(mysqli $con, array $playerIds): array {
    if ($playerIds === []) {
        return [];
    }
    $ids = "'" . implode("','", array_map(static fn($id) => mysqli_real_escape_string($con, $id), $playerIds)) . "'";
    $result = mysqli_query($con, "SELECT player_id, player_name FROM players WHERE player_id IN ($ids)");
    $names = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $names[$row['player_id']] = $row['player_name'];
    }

    return $names;
}

// ---------------------------------------------------------------------
// 1. Reliability streaks
// ---------------------------------------------------------------------

/**
 * @return list<array{player_id:string,player_name:string,current:int,longest:int}>
 */
function compute_attendance_streaks(mysqli $con, string $season = 'all'): array {
    $result = mysqli_query($con, 'SELECT week_key, player_id, status FROM lineup_appearances WHERE ' . lineup_attendance_week_condition($season) . ' ORDER BY week_key ASC');
    $byPlayer = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $byPlayer[$row['player_id']][] = $row['status'];
    }
    if ($byPlayer === []) {
        return [];
    }

    $names = lineup_insight_player_names($con, array_keys($byPlayer));

    $rows = [];
    foreach ($byPlayer as $playerId => $statuses) {
        $longest = 0;
        $running = 0;
        foreach ($statuses as $status) {
            if ($status === 'present') {
                $running++;
                $longest = max($longest, $running);
            } else {
                $running = 0;
            }
        }
        $current = 0;
        for ($i = count($statuses) - 1; $i >= 0; $i--) {
            if ($statuses[$i] !== 'present') {
                break;
            }
            $current++;
        }
        $rows[] = [
            'player_id'   => $playerId,
            'player_name' => $names[$playerId] ?? $playerId,
            'current'     => $current,
            'longest'     => $longest,
        ];
    }
    usort($rows, static fn($a, $b) => strcmp($a['player_name'], $b['player_name']));

    return $rows;
}

function render_attendance_streaks_html(array $rows): string {
    $rows = array_values(array_filter($rows, static fn($r) => $r['longest'] > 0));
    if ($rows === []) {
        return lineup_insight_card('Reliability streaks', '<p class="insight-card__body">No streak data yet — needs a couple of consecutive tracked weeks.</p>');
    }

    $maxCurrent = max(array_column($rows, 'current'));
    $currentLeaders = $maxCurrent > 0 ? array_filter($rows, static fn($r) => $r['current'] === $maxCurrent) : [];

    $body = '<p class="insight-card__body">Consecutive tracked weeks each player has shown up for, most recent streak first.</p>';
    if ($currentLeaders !== []) {
        $body .= lineup_insight_spotlight_row(
            lineup_insight_spotlight_item('On a streak', array_column(array_values($currentLeaders), 'player_name'), $maxCurrent . ' straight weeks')
        );
    }

    usort($rows, static fn($a, $b) => $b['longest'] <=> $a['longest']);
    $tableRows = '';
    foreach ($rows as $row) {
        $tableRows .= '<tr><td>' . htmlspecialchars($row['player_name']) . '</td><td>' . $row['current'] . '</td><td>' . $row['longest'] . '</td></tr>';
    }

    $body .= lineup_insight_details('See all players', '<div class="attendance-impact-table-wrap"><table class="attendance-impact-table">'
        . '<thead><tr><th>Player</th><th>Current streak</th><th>Longest streak</th></tr></thead><tbody>' . $tableRows . '</tbody></table></div>');

    return lineup_insight_card('Reliability streaks', $body);
}

// ---------------------------------------------------------------------
// 2. Squad depth over time
// ---------------------------------------------------------------------

/**
 * @return list<array{week_key:string,datetime:string,present:int,unavailable:int}>
 */
function compute_squad_depth_trend(mysqli $con, string $season = 'all'): array {
    $result = mysqli_query($con, 'SELECT week_key, status, COUNT(*) c FROM lineup_appearances WHERE ' . lineup_attendance_week_condition($season) . ' GROUP BY week_key, status');
    $byWeek = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $byWeek[$row['week_key']][$row['status']] = (int) $row['c'];
    }

    $weeks = [];
    foreach ($byWeek as $weekKey => $counts) {
        $week = weekly_lineup_find_week($weekKey);
        $weeks[] = [
            'week_key'    => $weekKey,
            'datetime'    => $week['datetime'] ?? $weekKey,
            'present'     => $counts['present'] ?? 0,
            'unavailable' => $counts['unavailable'] ?? 0,
        ];
    }
    usort($weeks, static fn($a, $b) => strcmp($a['week_key'], $b['week_key']));

    return $weeks;
}

function render_squad_depth_trend_html(array $weeks): string {
    if (count($weeks) < 2) {
        return lineup_insight_card('Squad depth over time', '<p class="insight-card__body">Needs at least two tracked weeks to show a trend.</p>');
    }

    $labels = array_map(static function ($w) {
        $ts = strtotime($w['datetime']);

        return $ts ? date('n/j', $ts) : $w['week_key'];
    }, $weeks);
    $present = array_map(static fn($w) => $w['present'], $weeks);
    $avg = round(array_sum($present) / count($present), 1);

    $json = json_encode(['labels' => $labels, 'present' => $present], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    $body = '<p class="insight-card__body">Players marked available each tracked week (season average: <strong>' . $avg . '</strong>).</p>'
        . '<canvas id="squad-depth-chart" height="140" role="img" aria-label="Available players per week line chart"></canvas>'
        . '<script>(function(){var d=' . $json . ';var ctx=document.getElementById("squad-depth-chart");'
        . 'new Chart(ctx,{type:"line",data:{labels:d.labels,datasets:[{label:"Available players",data:d.present,'
        . 'borderColor:"#228B22",backgroundColor:"rgba(34,139,34,0.15)",tension:0.25,fill:true}]},'
        . 'options:{scales:{y:{beginAtZero:true,ticks:{stepSize:1}}},plugins:{legend:{display:false}}}});})();</script>';

    return lineup_insight_card('Squad depth over time', $body);
}

// ---------------------------------------------------------------------
// 3. Scoring impact: goals for/against per player, present vs. overall
// ---------------------------------------------------------------------

/**
 * How many goals the team actually scored/conceded, on average, in games
 * each player showed up for — split into offense and defense instead of one
 * merged win/loss record, since a player can correlate with a strong attack
 * without it showing up in the record (e.g. high-scoring draws) or vice
 * versa. Reuses compute_lineup_attendance_impact()'s per-player present
 * split rather than re-querying.
 *
 * @param list<array> $attendanceRows from compute_lineup_attendance_impact()
 * @return list<array{player_id:string,player_name:string,games:int,avg_for:float,avg_against:float}>
 */
function compute_scoring_impact(array $attendanceRows): array {
    $rows = [];
    foreach ($attendanceRows as $row) {
        $present = $row['present'];
        if ($present['games'] === 0) {
            continue;
        }
        $rows[] = [
            'player_id'   => $row['player_id'],
            'player_name' => $row['player_name'],
            'games'       => $present['games'],
            'avg_for'     => $present['goals_for'] / $present['games'],
            'avg_against' => $present['goals_against'] / $present['games'],
        ];
    }

    return $rows;
}

function render_scoring_impact_html(array $rows): string {
    if ($rows === []) {
        return lineup_insight_card('Scoring impact', '<p class="insight-card__body">Not enough games with both a saved lineup and an entered result yet.</p>');
    }

    $maxFor = max(array_column($rows, 'avg_for'));
    $offenseLeaders = array_values(array_filter($rows, static fn($r) => $r['avg_for'] === $maxFor));
    $minAgainst = min(array_column($rows, 'avg_against'));
    $defenseLeaders = array_values(array_filter($rows, static fn($r) => $r['avg_against'] === $minAgainst));

    $body = '<p class="insight-card__body">Team\'s average goals for/against in games each player showed up for.</p>'
        . lineup_insight_spotlight_row(
            lineup_insight_spotlight_item('Offense spark', array_column($offenseLeaders, 'player_name'), round($maxFor, 1) . ' goals/game')
            . lineup_insight_spotlight_item('Defense lock', array_column($defenseLeaders, 'player_name'), round($minAgainst, 1) . ' conceded/game')
        );

    usort($rows, static fn($a, $b) => $b['avg_for'] <=> $a['avg_for']);
    $tableRows = '';
    foreach ($rows as $row) {
        $tableRows .= '<tr><td>' . htmlspecialchars($row['player_name']) . '</td><td>' . $row['games']
            . '</td><td>' . round($row['avg_for'], 1) . '</td><td>' . round($row['avg_against'], 1) . '</td></tr>';
    }
    $body .= lineup_insight_details('See all players', '<div class="attendance-impact-table-wrap"><table class="attendance-impact-table">'
        . '<thead><tr><th>Player</th><th>GP present</th><th>Avg goals for</th><th>Avg goals against</th></tr></thead><tbody>' . $tableRows . '</tbody></table></div>');

    return lineup_insight_card('Scoring impact', $body);
}

// ---------------------------------------------------------------------
// 5. Full-squad vs. short-squad performance
// ---------------------------------------------------------------------

/**
 * @return array{average:?float,above:array,below:array}|null
 */
function compute_squad_size_split(mysqli $con, string $season = 'all'): ?array {
    $gamesByWeekKey = lineup_attendance_games_by_week_key($con);
    $depth = compute_squad_depth_trend($con, $season);
    $playedWeeks = array_values(array_filter($depth, static fn($w) => isset($gamesByWeekKey[$w['week_key']])));
    if (count($playedWeeks) < 2) {
        return null;
    }

    $avg = array_sum(array_column($playedWeeks, 'present')) / count($playedWeeks);
    $blank = ['games' => 0, 'wins' => 0, 'draws' => 0, 'losses' => 0, 'goals_for' => 0, 'goals_against' => 0];
    $buckets = ['above' => $blank, 'below' => $blank];

    foreach ($playedWeeks as $w) {
        $game = $gamesByWeekKey[$w['week_key']];
        $bucket = $w['present'] >= $avg ? 'above' : 'below';
        $buckets[$bucket]['games']++;
        $buckets[$bucket]['goals_for'] += $game['our_score'];
        $buckets[$bucket]['goals_against'] += $game['their_score'];
        if ($game['result'] === '3') {
            $buckets[$bucket]['wins']++;
        } elseif ($game['result'] === '1') {
            $buckets[$bucket]['draws']++;
        } else {
            $buckets[$bucket]['losses']++;
        }
    }

    return ['average' => round($avg, 1), 'above' => $buckets['above'], 'below' => $buckets['below']];
}

function render_squad_size_split_html(?array $split): string {
    if ($split === null) {
        return lineup_insight_card('Full squad vs. short squad', '<p class="insight-card__body">Needs at least two played weeks of tracked attendance to compare.</p>');
    }

    $canvasId = 'squad-size-split-chart';
    $json = json_encode([
        'above' => [$split['above']['wins'], $split['above']['draws'], $split['above']['losses']],
        'below' => [$split['below']['wins'], $split['below']['draws'], $split['below']['losses']],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    $body = '<p class="insight-card__body">Games split around the season-average headcount (<strong>' . $split['average'] . '</strong> available players/week).</p>'
        . '<div style="position:relative;height:220px;"><canvas id="' . $canvasId . '" role="img" aria-label="Wins, draws, losses at/above vs. below average headcount bar chart"></canvas></div>'
        . '<script>(function(){var d=' . $json . ';var ctx=document.getElementById("' . $canvasId . '");'
        . 'new Chart(ctx,{type:"bar",data:{labels:["Wins","Draws","Losses"],datasets:['
        . '{label:"At/above avg",data:d.above,backgroundColor:"#228B22"},'
        . '{label:"Below avg",data:d.below,backgroundColor:"#d1d5db"}'
        . ']},options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true,ticks:{stepSize:1}}}}});})();</script>'
        . '<div class="attendance-impact-table-wrap"><table class="attendance-impact-table">'
        . '<thead><tr><th></th><th>GP</th><th>Record</th><th>Diff</th></tr></thead><tbody>'
        . '<tr><td>At/above average</td><td>' . $split['above']['games'] . '</td><td>' . lineup_attendance_record_str($split['above']) . '</td><td>' . lineup_attendance_diff_str($split['above']) . '</td></tr>'
        . '<tr><td>Below average</td><td>' . $split['below']['games'] . '</td><td>' . lineup_attendance_record_str($split['below']) . '</td><td>' . lineup_attendance_diff_str($split['below']) . '</td></tr>'
        . '</tbody></table></div>';

    return lineup_insight_card('Full squad vs. short squad', $body);
}

// ---------------------------------------------------------------------
// 6. Top scorer's presence vs. team output
// ---------------------------------------------------------------------

/**
 * Finds the team's all-time leading scorer (from the stats table, same
 * goal+penalty definition the main statistics page uses) and reuses their
 * row from compute_lineup_attendance_impact() to show what share of the
 * team's (tracked-window) goals came in games they were actually present
 * for — connecting the existing goals leaderboard to attendance instead of
 * re-deriving individual scoring from scratch.
 *
 * @param list<array> $attendanceRows from compute_lineup_attendance_impact()
 * @return array{player_name:string,career_goals:int,present_goals:int,total_goals:int,share:float}|null
 */
function compute_top_scorer_presence(mysqli $con, array $attendanceRows, string $season = 'all'): ?array {
    $bounds = lineup_attendance_season_bounds($season);
    if ($bounds === null) {
        $sql = "SELECT player_id, COUNT(*) c FROM stats WHERE type_of_stat IN (1, 2) GROUP BY player_id ORDER BY c DESC LIMIT 1";
    } else {
        $sql = "SELECT s.player_id, COUNT(*) c FROM stats s JOIN games g ON g.game_id = s.game_id"
            . " WHERE s.type_of_stat IN (1, 2) AND g.date BETWEEN '{$bounds['start']} 00:00:00' AND '{$bounds['end']} 23:59:59'"
            . " GROUP BY s.player_id ORDER BY c DESC LIMIT 1";
    }
    $result = mysqli_query($con, $sql);
    $topScorer = mysqli_fetch_assoc($result);
    if ($topScorer === null) {
        return null;
    }

    $row = null;
    foreach ($attendanceRows as $r) {
        if ($r['player_id'] === $topScorer['player_id']) {
            $row = $r;
            break;
        }
    }
    if ($row === null) {
        return null;
    }

    $totalGoals = $row['present']['goals_for'] + $row['unavailable']['goals_for'];
    if ($totalGoals === 0) {
        return null;
    }

    return [
        'player_name'    => $row['player_name'],
        'goals'          => (int) $topScorer['c'],
        'scoped'         => $bounds !== null,
        'present_goals'  => $row['present']['goals_for'],
        'total_goals'    => $totalGoals,
        'share'          => $row['present']['goals_for'] / $totalGoals,
    ];
}

function render_top_scorer_presence_html(?array $data): string {
    if ($data === null) {
        return lineup_insight_card('Top scorer\'s presence', '<p class="insight-card__body">Not enough tracked, played weeks yet to connect the goals leaderboard to attendance.</p>');
    }

    $scope = $data['scoped'] ? 'this season\'s' : 'all-time';
    $goalsLabel = $data['goals'] . ($data['scoped'] ? ' goals this season' : ' career goals');
    $body = '<p class="insight-card__body">The team\'s ' . $scope . ' leading scorer, cross-referenced with the tracked weeks\' attendance data.</p>'
        . lineup_insight_spotlight_row(lineup_insight_spotlight_item(
            'Team\'s top scorer',
            [$data['player_name']],
            round($data['share'] * 100) . '% of tracked goals scored while present (' . $goalsLabel . ')'
        ));

    return lineup_insight_card('Top scorer\'s presence', $body);
}

// ---------------------------------------------------------------------
// The whole "Attendance Stats" section for one season
// ---------------------------------------------------------------------

/**
 * Every attendance card for a season ('all' or e.g. 'fall-2026'), in display
 * order. Shared by statistics.php's first render and the AJAX fragment the
 * season dropdown reloads, so both always show the same thing.
 */
function lineup_attendance_stats_cards_html(mysqli $con, string $season): string {
    $attendanceImpact = compute_lineup_attendance_impact($con, $season);

    return render_lineup_attendance_html($attendanceImpact)
        . render_squad_depth_trend_html(compute_squad_depth_trend($con, $season))
        . render_squad_size_split_html(compute_squad_size_split($con, $season))
        . render_scoring_impact_html(compute_scoring_impact($attendanceImpact))
        . render_attendance_streaks_html(compute_attendance_streaks($con, $season))
        . render_top_scorer_presence_html(compute_top_scorer_presence($con, $attendanceImpact, $season));
}

// ---------------------------------------------------------------------
// Shared rendering helpers
// ---------------------------------------------------------------------

function lineup_insight_card(string $title, string $bodyHtml): string {
    return '<div class="insight-card insight-card--attendance" role="region" aria-label="' . htmlspecialchars($title) . '">'
        . '<h2 class="insight-card__title">' . htmlspecialchars($title) . '</h2>'
        . $bodyHtml
        . '</div>';
}

function lineup_insight_details(string $summary, string $innerHtml): string {
    return '<details class="attendance-impact-details"><summary>' . htmlspecialchars($summary) . '</summary>' . $innerHtml . '</details>';
}
