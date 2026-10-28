<?php
require_once __DIR__ . '/schedule_override.php';
require_once __DIR__ . '/schedule_parse_lib.php';
require_once __DIR__ . '/weather_lib.php';
require_once __DIR__ . '/field_status_lib.php';
require_once __DIR__ . '/standings_h2h_lib.php';
require_once __DIR__ . '/games_lib.php';

/**
 * Head-to-head from DB: games vs $opponent strictly before $beforeDatetime.
 * Names are compared by standings_team_key() (lowercase, letters and digits
 * only), so the league's "Chelsea F.C" matches our "Chelsea FC".
 * @return array{played:int,wins:int,draws:int,losses:int,goals_for:int,goals_against:int}
 */
function compute_h2h_before_kickoff(mysqli $con, string $opponent, string $beforeDatetime): array {
    $beforeEsc = mysqli_real_escape_string($con, $beforeDatetime);
    $oppKey = standings_team_key($opponent);

    $h2hQuery = "SELECT opponent, result, our_score, their_score, date FROM games 
                 WHERE date < '$beforeEsc' 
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
            if ($oppKey === '' || standings_team_key((string) $row['opponent']) !== $oppKey) {
                continue;
            }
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
        ['next' => $next, 'source' => $source, 'similar_weather' => compute_similar_weather_record($con, (string) $next['date'])],
        $h2h
    );
}

/** Broad sky buckets for "similar weather": clear, cloudy, wet, snow. */
function weather_sky_group(?int $code): ?string {
    return match (true) {
        $code === null => null,
        $code <= 1 => 'clear',
        $code <= 3, $code === 45, $code === 48 => 'cloudy',
        ($code >= 71 && $code <= 77) || $code === 85 || $code === 86 => 'snow',
        default => 'wet',
    };
}

/**
 * Our record in past games with weather like this game's forecast: kickoff
 * within 5°F and the same sky bucket. With fewer than 3 such games, it falls
 * back to temperature alone, so there's usually something to show.
 *
 * @return array{w:int,d:int,l:int,lo:int,hi:int,sky:?string}|null
 */
function compute_similar_weather_record(mysqli $con, string $nextDate): ?array {
    $cache = weather_load_cache();
    $forecast = weather_for_game($cache, $nextDate);
    if ($forecast === null || $forecast['temp_f'] === null) {
        return null;
    }
    $temp = (int) round($forecast['temp_f']);
    $sky = weather_sky_group($forecast['code']);

    $played = [];
    // Forfeits are skipped: the weather had nothing to do with them.
    $result = mysqli_query($con, 'SELECT date, result FROM games WHERE ' . (games_has_forfeit_column($con) ? 'forfeit = 0' : '1'));
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $w = weather_for_game($cache, (string) $row['date']);
        if ($w !== null && $w['temp_f'] !== null && abs((int) round($w['temp_f']) - $temp) <= 5) {
            $played[] = ['result' => (string) $row['result'], 'sky' => weather_sky_group($w['code'])];
        }
    }
    $sameSky = array_filter($played, static fn($g) => $g['sky'] === $sky);
    if (count($sameSky) >= 3) {
        $played = $sameSky;
    } else {
        $sky = null;
    }
    if (count($played) < 3) {
        return null;
    }

    $rec = ['w' => 0, 'd' => 0, 'l' => 0, 'lo' => $temp - 5, 'hi' => $temp + 5, 'sky' => $sky];
    foreach ($played as $g) {
        $rec[$g['result'] === '3' ? 'w' : ($g['result'] === '1' ? 'd' : 'l')]++;
    }

    return $rec;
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
            return $field !== '' ? htmlspecialchars(schedule_field_label($field)) : 'TBD';
    }
}

/** HTML block for home / stats pages; empty string if no upcoming game */
/** $footerHtml: extra line at the bottom of the card (the homepage's "Full statistics" link). */
/** $compact: the homepage's card over the hero photo — leaves out the "in weather like this" record so it stays small. */
function render_next_match_insight_html(?array $h2h, string $footerHtml = '', bool $compact = false): string {
    if ($h2h === null) {
        return '';
    }
    $next = $h2h['next'];
    $dt = strtotime($next['date']);
    $when = $dt ? date('M j, Y \a\t g:i A', $dt) : htmlspecialchars($next['date']);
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
        // Each phrase is kept on one line (insight-card__nw), so on a phone it
        // wraps between phrases instead of splitting "0-1-0" across lines.
        $h2hBody = '<p class="insight-card__body"><span class="insight-card__nw">Prior meetings: <strong>' . $played . '</strong>.</span> '
            . '<span class="insight-card__nw">Record (W-D-L): <strong>' . $w . '-' . $d . '-' . $l . '</strong>.</span> '
            . '<span class="insight-card__nw">Goals <strong>' . $gf . '</strong>–<strong>' . $ga . '</strong> '
            . '(diff <strong>' . htmlspecialchars($diffStr) . '</strong>).</span></p>';
    }

    $weather = weather_for_game(weather_load_cache(), (string) $next['date']);
    $weatherText = weather_summary($weather);
    $weatherHtml = $weatherText === '' ? '' : '<p class="insight-card__meta insight-card__weather">'
        . (empty($weather['final']) ? 'Forecast: ' : '') . htmlspecialchars($weatherText) . '</p>';

    if (!empty($next['forfeit'])) {
        return render_forfeit_insight_html($next, $when, $field, $footerHtml);
    }

    $closed = !empty($next['rained_out'])
        || field_status_closes_game(field_status_load_cache(), (string) $next['date'], (string) ($next['field'] ?? ''));
    // Rained out: a purple "Rained out" strip across the top in place of the
    // "Up next" title, the date/time crossed out, and the rest faded — still
    // readable, so you can see which game it was and what the weather was.
    $closedHtml = $closed
        ? '<div class="insight-card__rained-out" aria-label="Rained out — Onion Creek fields are closed"><span>Rained out</span></div>'
        : '';
    // League confirmed this date open: a small green pill under "Up next".
    $openHtml = !$closed && field_status_opens_game(field_status_load_cache(), (string) $next['date'], (string) ($next['field'] ?? ''))
        ? '<span class="fields-open-pill" title="Onion Creek lists this date as open">Fields open</span>'
        : '';
    $titleHtml = '<h2 class="insight-card__title">Up next</h2>' . $openHtml;
    $metaText = $when . ' · <span class="insight-card__nw">' . htmlspecialchars(strip_tags($field)) . '</span>';
    $metaHtml = '<p class="insight-card__meta">'
        . ($closed ? '<span class="insight-card__struck">' . $metaText . '</span>' : $metaText) . '</p>';
    // On a rainout, also show the rain that led up to it — the kickoff
    // forecast alone ("19% rain") doesn't explain why the fields are closed.
    $similar = $h2h['similar_weather'] ?? null;
    // Shown after the head-to-head record (stats page only — see $compact).
    $similarHtml = '';
    if (!$closed && !$compact && $similar !== null) {
        $similarHtml = '<p class="insight-card__meta insight-card__weather"><span class="insight-card__nw">In weather like this</span> '
            . '<span class="insight-card__nw">(' . $similar['lo'] . '–' . $similar['hi'] . '°' . ($similar['sky'] !== null ? ', ' . $similar['sky'] : '') . ')</span> '
            . '<span class="insight-card__nw">we\'re <strong>' . $similar['w'] . '-' . $similar['d'] . '-' . $similar['l'] . '</strong></span></p>';
    }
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
        . $similarHtml
        . $footerHtml
        . '</div>';
}

/**
 * "Up next" for a game the other team forfeited: a green "Forfeit win" strip
 * in place of the title (same layout as a rainout), the date struck through,
 * and one line saying there's no game, so nobody heads out.
 */
function render_forfeit_insight_html(array $next, string $when, string $field, string $footerHtml): string {
    $opp = htmlspecialchars(trim((string) $next['opponent']));

    return '<div class="insight-card insight-card--next insight-card--rained-out insight-card--forfeit" role="region" aria-label="Upcoming opponent">'
        . '<div class="insight-card__rained-out" aria-label="Forfeit win, no game"><span>Forfeit win</span></div>'
        . '<h2 class="insight-card__title">Up next</h2>'
        . '<p class="insight-card__opponent">vs <strong>' . $opp . '</strong></p>'
        . '<p class="insight-card__meta"><span class="insight-card__struck">' . $when . ' · <span class="insight-card__nw">' . htmlspecialchars(strip_tags($field)) . '</span></span></p>'
        . '<p class="insight-card__body insight-card__forfeit-note">' . $opp . ' forfeited. No game this week, no need to come out.</p>'
        . $footerHtml
        . '</div>';
}
