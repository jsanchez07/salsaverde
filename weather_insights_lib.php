<?php

/**
 * "Weather patterns": perfect records (every game a win, or every game a
 * loss) across combinations of time slot, sky conditions and kickoff
 * temperature range, from every played game with weather.
 *
 * Temperature ranges aren't fixed bands — for each time/conditions combo the
 * games are sorted by temperature and every maximal run of all-wins (or
 * all-losses) becomes a range, from the coldest to the warmest game in it.
 * A pattern is dropped when a broader one already covers the same games, so
 * "Clear, 36–52°" shows rather than also "10 AM + Clear, 36–52°".
 *
 * Everything is computed with the same rounding the stats-page filters use
 * (nearest-hour time slot, whole-degree temperature), so each pattern's
 * filters reproduce exactly its games.
 */

const WEATHER_PATTERN_MIN_GAMES = 3;

const WEATHER_PATTERN_SLOTS = [8 => '8am', 10 => '10am', 12 => '12pm', 14 => '2pm', 16 => '4pm'];

/**
 * @param list<array<string,mixed>> $gamesData rows from statistics.php (date, result,
 *        our_score, their_score, weather_temp_f, weather_label)
 * @return list<array{type:string,slot:?string,sky:?string,lo:?int,hi:?int,games:list<array>,gf:int,ga:int}>
 */
function compute_weather_patterns(array $gamesData): array {
    $games = [];
    foreach ($gamesData as $g) {
        if (($g['weather_temp_f'] ?? null) === null || ($g['weather_label'] ?? '') === '') {
            continue;
        }
        $ts = strtotime((string) $g['date']);
        $hour = (int) round((int) date('G', $ts) + (int) date('i', $ts) / 60);
        $games[] = $g + [
            'slot' => WEATHER_PATTERN_SLOTS[$hour] ?? null,
            'temp' => (int) round((float) $g['weather_temp_f']),
        ];
    }

    $slots = array_merge([null], array_values(array_unique(array_filter(array_column($games, 'slot')))));
    $skies = array_merge([null], array_values(array_unique(array_column($games, 'weather_label'))));

    $found = [];
    foreach ($slots as $slot) {
        foreach ($skies as $sky) {
            $subset = array_values(array_filter($games, static fn($g) =>
                ($slot === null || $g['slot'] === $slot) && ($sky === null || $g['weather_label'] === $sky)));
            if (count($subset) < WEATHER_PATTERN_MIN_GAMES) {
                continue;
            }
            $byTemp = [];
            foreach ($subset as $i => $g) {
                $byTemp[$g['temp']][] = $i;
            }
            ksort($byTemp);

            foreach (['wins' => '3', 'losses' => '0'] as $type => $result) {
                $run = [];
                $flush = static function () use (&$run, &$found, $byTemp, $subset, $slot, $sky, $type): void {
                    $ids = $run === [] ? [] : array_merge(...array_map(static fn($t) => $byTemp[$t], $run));
                    if (count($ids) >= WEATHER_PATTERN_MIN_GAMES) {
                        $whole = count($ids) === count($subset);
                        $found[] = [
                            'type' => $type,
                            'slot' => $slot,
                            'sky' => $sky,
                            'lo' => $whole ? null : $run[0],
                            'hi' => $whole ? null : end($run),
                            'games' => array_map(static fn($i) => $subset[$i], $ids),
                        ];
                    }
                    $run = [];
                };
                foreach ($byTemp as $temp => $ids) {
                    $all = true;
                    foreach ($ids as $i) {
                        $all = $all && (string) $subset[$i]['result'] === $result;
                    }
                    if ($all) {
                        $run[] = $temp;
                    } else {
                        $flush();
                    }
                }
                $flush();
            }
        }
    }

    // Keep only the broadest pattern for any set of games: drop one whose
    // games are all inside another of the same type that's bigger, or the
    // same size with fewer filters.
    $key = static fn($p) => array_map(static fn($g) => (string) $g['date'], $p['games']);
    $filterCount = static fn($p) => ($p['slot'] !== null) + ($p['sky'] !== null) + ($p['lo'] !== null);
    $patterns = [];
    foreach ($found as $a => $pa) {
        foreach ($found as $b => $pb) {
            if ($a === $b || $pa['type'] !== $pb['type'] || array_diff($key($pa), $key($pb))) {
                continue;
            }
            $na = count($pa['games']);
            $nb = count($pb['games']);
            if ($nb > $na || ($nb === $na && ($filterCount($pb) < $filterCount($pa) || ($filterCount($pb) === $filterCount($pa) && $b < $a)))) {
                continue 2;
            }
        }
        $pa['gf'] = array_sum(array_map(static fn($g) => (int) $g['our_score'], $pa['games']));
        $pa['ga'] = array_sum(array_map(static fn($g) => (int) $g['their_score'], $pa['games']));
        $patterns[] = $pa;
    }

    usort($patterns, static fn($a, $b) => [count($b['games']), $b['gf'] - $b['ga']] <=> [count($a['games']), $a['gf'] - $a['ga']]);

    return $patterns;
}

function render_weather_patterns_html(array $patterns): string {
    $slotLabels = ['8am' => '8 AM', '10am' => '10 AM', '12pm' => '12 PM', '2pm' => '2 PM', '4pm' => '4 PM'];
    $section = static function (string $title, array $rows) use ($slotLabels): string {
        if ($rows === []) {
            return '<h3 class="weather-patterns__heading">' . $title . '</h3>'
                . '<p class="insight-card__body">None yet with at least ' . WEATHER_PATTERN_MIN_GAMES . ' games.</p>';
        }
        $html = '<h3 class="weather-patterns__heading">' . $title . '</h3><ul class="weather-patterns__list">';
        foreach ($rows as $p) {
            $n = count($p['games']);
            $parts = array_filter([
                $p['slot'] !== null ? $slotLabels[$p['slot']] : null,
                $p['sky'],
                $p['lo'] !== null ? ($p['lo'] === $p['hi'] ? $p['lo'] . '°' : $p['lo'] . '–' . $p['hi'] . '°') : null,
            ]);
            $diff = $p['gf'] - $p['ga'];
            $dates = implode(', ', array_map(static fn($g) => date('n/j/y', strtotime((string) $g['date'])), $p['games']));
            $html .= '<li class="weather-patterns__item">'
                . '<div class="weather-patterns__what">' . htmlspecialchars(implode(' · ', $parts)) . '</div>'
                . '<div class="weather-patterns__record weather-patterns__record--' . $p['type'] . '">'
                . ($p['type'] === 'wins' ? "$n-0-0" : "0-0-$n") . '</div>'
                . '<div class="weather-patterns__diff">GD ' . ($diff > 0 ? '+' : '') . $diff . '</div>'
                . '<button type="button" class="weather-patterns__show"'
                . ' data-slot="' . htmlspecialchars((string) $p['slot']) . '"'
                . ' data-sky="' . htmlspecialchars((string) $p['sky']) . '"'
                . ' data-lo="' . htmlspecialchars((string) $p['lo']) . '"'
                . ' data-hi="' . htmlspecialchars((string) $p['hi']) . '"'
                . ' title="' . htmlspecialchars($dates) . '">Show games</button>'
                . '</li>';
        }

        return $html . '</ul>';
    };

    $wins = array_values(array_filter($patterns, static fn($p) => $p['type'] === 'wins'));
    $losses = array_values(array_filter($patterns, static fn($p) => $p['type'] === 'losses'));

    return '<details class="insight-card insight-card--attendance weather-patterns">'
        . '<summary class="insight-card__title">Weather patterns</summary>'
        . '<p class="insight-card__body">Time slots, conditions and kickoff temperatures where we\'ve won every game — or lost every one. '
        . 'At least ' . WEATHER_PATTERN_MIN_GAMES . ' games each, all seasons. "Show games" sets the filters above to that pattern.</p>'
        . $section('Won every game', $wins)
        . $section('Lost every game', $losses)
        . '<p class="insight-card__hint">Small samples — fun patterns, not predictions. Any of these can break next game.</p>'
        . '</details>';
}
