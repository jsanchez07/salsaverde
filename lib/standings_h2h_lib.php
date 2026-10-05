<?php

/**
 * Our all-time record against each team in the current standings (shown as "Our W-D-L"), and
 * split into teams currently above vs. below us in the table.
 *
 * Team names don't match exactly between ACSA's standings and our games
 * table ("Chelsea F.C" vs "Chelsea FC", "Shenanigans " with a trailing
 * space), so both sides are compared by standings_team_key(): lowercase,
 * letters and digits only.
 */

function standings_team_key(string $name): string {
    return preg_replace('/[^a-z0-9]/', '', strtolower($name));
}

/**
 * @return array<string,array{w:int,d:int,l:int,gf:int,ga:int}> team key => our record vs them
 */
function standings_h2h_by_team(mysqli $con): array {
    $out = [];
    $result = mysqli_query($con, 'SELECT opponent, result, our_score, their_score FROM games');
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $key = standings_team_key((string) $row['opponent']);
        $out[$key] ??= ['w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0];
        $res = (string) $row['result'];
        $out[$key][$res === '3' ? 'w' : ($res === '1' ? 'd' : 'l')]++;
        $out[$key]['gf'] += (int) $row['our_score'];
        $out[$key]['ga'] += (int) $row['their_score'];
    }

    return $out;
}

/**
 * @param list<array<string,mixed>> $rows standings rows (rank, team)
 * @return array{above:array,below:array,our_rank:?int}|null null when we're not in the table
 */
function standings_h2h_split(array $rows, array $h2h, string $ourTeam): ?array {
    $ourKey = standings_team_key($ourTeam);
    $ourRank = null;
    foreach ($rows as $row) {
        if (standings_team_key((string) $row['team']) === $ourKey) {
            $ourRank = (int) $row['rank'];
        }
    }
    if ($ourRank === null) {
        return null;
    }
    $blank = ['w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'teams' => 0];
    $split = ['above' => $blank, 'below' => $blank, 'our_rank' => $ourRank];
    foreach ($rows as $row) {
        $key = standings_team_key((string) $row['team']);
        if ($key === $ourKey) {
            continue;
        }
        $side = (int) $row['rank'] < $ourRank ? 'above' : 'below';
        $split[$side]['teams']++;
        foreach (['w', 'd', 'l', 'gf', 'ga'] as $f) {
            $split[$side][$f] += $h2h[$key][$f] ?? 0;
        }
    }

    return $split;
}

function standings_record_str(?array $r): string {
    return $r === null || ($r['w'] + $r['d'] + $r['l']) === 0 ? '—' : $r['w'] . '-' . $r['d'] . '-' . $r['l'];
}

function render_standings_h2h_html(?array $split): string {
    if ($split === null) {
        return '';
    }
    $tile = static function (string $label, array $r): string {
        $gp = $r['w'] + $r['d'] + $r['l'];
        $diff = $r['gf'] - $r['ga'];

        return '<div class="stat-spotlight__item">'
            . '<div class="stat-spotlight__label">' . htmlspecialchars($label) . '</div>'
            . '<div class="stat-spotlight__name">' . ($gp === 0 ? '—' : $r['w'] . '-' . $r['d'] . '-' . $r['l']) . '</div>'
            . '<div class="stat-spotlight__value">' . ($gp === 0
                ? ($r['teams'] === 0 ? 'no teams' : 'never played')
                : $gp . ' games · GD ' . ($diff > 0 ? '+' : '') . $diff) . '</div>'
            . '</div>';
    };

    return '<div class="insight-card standings-h2h">'
        . '<h2 class="insight-card__title">Our record vs. the table</h2>'
        . '<p class="insight-card__body">All-time record (W-D-L) against the teams currently above and below us — we\'re #'
        . $split['our_rank'] . '.</p>'
        . '<div class="stat-spotlight">'
        . $tile('Teams above us', $split['above'])
        . $tile('Teams below us', $split['below'])
        . '</div>'
        . '</div>';
}
