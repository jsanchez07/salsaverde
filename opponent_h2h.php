<?php
require_once __DIR__ . '/schedule_override.php';
require_once __DIR__ . '/schedule_parse_lib.php';
require_once __DIR__ . '/weather_lib.php';
require_once __DIR__ . '/field_status_lib.php';

/**
 * Head-to-head from DB: games vs $opponent strictly before $beforeDatetime.
 * @return array{played:int,wins:int,draws:int,losses:int,goals_for:int,goals_against:int}
 */
function compute_h2h_before_kickoff(mysqli $con, string $opponent, string $beforeDatetime): array {
    $oppEsc = mysqli_real_escape_string($con, $opponent);
    $beforeEsc = mysqli_real_escape_string($con, $beforeDatetime);

    $h2hQuery = "SELECT result, our_score, their_score, date FROM games 
                 WHERE opponent = '$oppEsc' AND date < '$beforeEsc' 
                 ORDER BY date DESC";
    $h2hResult = mysqli_query($con, $h2hQuery);

    $wins = 0;
    $draws = 0;
    $losses = 0;
    $goalsFor = 0;
    $goalsAgainst = 0;
    $played = 0;

    if ($h2hResult) {
        while ($row = mysqli_fetch_assoc($h2hResult)) {
            $played++;
            $goalsFor += (int) $row['our_score'];
            $goalsAgainst += (int) $row['their_score'];
            if ($row['result'] === '3') {
                $wins++;
            } elseif ($row['result'] === '1') {
                $draws++;
            } else {
                $losses++;
            }
        }
    }

    return [
        'played' => $played,
        'wins' => $wins,
        'draws' => $draws,
        'losses' => $losses,
        'goals_for' => $goalsFor,
        'goals_against' => $goalsAgainst,
    ];
}

/**
 * Next match: pasted schedule file → single override JSON → DB.
 * @return array{next:array,played:int,wins:int,draws:int,losses:int,goals_for:int,goals_against:int,source:string}|null
 */
function get_next_match_h2h(mysqli $con): ?array {
    $next = load_next_from_parsed_schedule();
    $source = 'paste';

    if ($next === null) {
        $next = load_schedule_next_override();
        $source = 'override';
    }

    if ($next === null) {
        $nextQuery = "SELECT game_id, date, opponent, field FROM games
                      WHERE date >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                      ORDER BY date ASC
                      LIMIT 100";
        $nextResult = mysqli_query($con, $nextQuery);
        if (!$nextResult) {
            return null;
        }
        $rows = [];
        while ($row = mysqli_fetch_assoc($nextResult)) {
            $rows[] = $row;
        }
        $picked = schedule_pick_next_banner_row($rows, static function ($r) {
            return (string) ($r['date'] ?? '');
        });
        if ($picked === null) {
            $fallback = mysqli_query($con, "SELECT game_id, date, opponent, field FROM games WHERE date > NOW() ORDER BY date ASC LIMIT 1");
            if (!$fallback || mysqli_num_rows($fallback) === 0) {
                return null;
            }
            $picked = mysqli_fetch_assoc($fallback);
        }
        $next = $picked;
        $source = 'database';
    }

    $h2h = compute_h2h_before_kickoff($con, $next['opponent'], $next['date']);

    return array_merge(
        ['next' => $next, 'source' => $source],
        $h2h
    );
}

function format_field_label(?string $field): string {
    $field = $field ?? '';
    switch ($field) {
        case '1':
            return 'Onion Creek';
        case '2':
            return 'NEMP';
        case '3':
            return 'EMP';
        default:
            return $field !== '' ? htmlspecialchars($field) : 'TBD';
    }
}

/** HTML block for home / stats pages; empty string if no upcoming game */
function render_next_match_insight_html(?array $h2h): string {
    if ($h2h === null) {
        return '';
    }
    $next = $h2h['next'];
    $dt = strtotime($next['date']);
    $when = $dt ? date('l, M j, Y \a\t g:i A', $dt) : htmlspecialchars($next['date']);
    $opp = htmlspecialchars($next['opponent']);
    $field = format_field_label($next['field'] ?? '');

    $played = (int) $h2h['played'];
    if ($played === 0) {
        $h2hBody = '<p class="insight-card__body">No prior meetings with this opponent yet—first time facing them.</p>';
    } else {
        $w = (int) $h2h['wins'];
        $d = (int) $h2h['draws'];
        $l = (int) $h2h['losses'];
        $gf = (int) $h2h['goals_for'];
        $ga = (int) $h2h['goals_against'];
        $diff = $gf - $ga;
        $diffStr = ($diff > 0 ? '+' : '') . $diff;
        $h2hBody = '<p class="insight-card__body">Prior meetings: <strong>' . $played . '</strong>. '
            . 'Record (W-D-L): <strong>' . $w . '-' . $d . '-' . $l . '</strong>. '
            . 'Goals <strong>' . $gf . '</strong>–<strong>' . $ga . '</strong> '
            . '(diff <strong>' . htmlspecialchars($diffStr) . '</strong>).</p>';
    }

    $weather = weather_for_game(weather_load_cache(), (string) $next['date']);
    $weatherText = weather_summary($weather);
    $weatherHtml = $weatherText === '' ? '' : '<p class="insight-card__meta insight-card__weather">'
        . (empty($weather['final']) ? 'Forecast: ' : '') . htmlspecialchars($weatherText) . '</p>';

    $closed = !empty($next['rained_out'])
        || field_status_closes_game(field_status_load_cache(), (string) $next['date'], (string) ($next['field'] ?? ''));
    // Rained out: a purple "Rained out" strip across the top in place of the
    // "Up next" title, the date/time crossed out, and the rest faded — still
    // readable, so you can see which game it was and what the weather was.
    $closedHtml = $closed
        ? '<div class="insight-card__rained-out" aria-label="Rained out — Onion Creek fields are closed"><span>Rained out</span></div>'
        : '';
    $titleHtml = '<h2 class="insight-card__title">Up next</h2>';
    $metaText = $when . ' · ' . htmlspecialchars(strip_tags($field));
    $metaHtml = '<p class="insight-card__meta">'
        . ($closed ? '<span class="insight-card__struck">' . $metaText . '</span>' : $metaText) . '</p>';
    // On a rainout, also show the rain that led up to it — the kickoff
    // forecast alone ("19% rain") doesn't explain why the fields are closed.
    $rainBefore = $closed ? weather_rain_before_summary($weather) : '';
    if ($rainBefore !== '') {
        $weatherHtml .= '<p class="insight-card__meta insight-card__weather">' . htmlspecialchars($rainBefore) . '</p>';
    }

    return '<div class="insight-card insight-card--next' . ($closed ? ' insight-card--rained-out' : '') . '" role="region" aria-label="Upcoming opponent">'
        . $closedHtml
        . $titleHtml
        . '<p class="insight-card__opponent">vs <strong>' . $opp . '</strong></p>'
        . $metaHtml
        . $weatherHtml
        . $h2hBody
        . '</div>';
}
