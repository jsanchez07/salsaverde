<?php

/**
 * Downloadable calendar file for the homepage schedule — either one match
 * (?dt=<the game's raw datetime string>) or, with no dt param, the whole
 * remaining schedule as one .ics with an event per game.
 */

require_once __DIR__ . '/lib/schedule_parse_lib.php';
require_once __DIR__ . '/lib/ics_lib.php';

$games = load_all_from_parsed_schedule();

$dtParam = $_GET['dt'] ?? null;
if ($dtParam !== null) {
    $games = array_values(array_filter($games, static fn($g) => (string) ($g['datetime'] ?? '') === $dtParam));
    if ($games === []) {
        http_response_code(404);
        header('Content-Type: text/plain');
        exit('Game not found');
    }
}

$events = [];
foreach ($games as $game) {
    if (($game['status'] ?? null) === 'rained_out' || !empty($game['forfeit'])) {
        continue;
    }
    $kickoff = schedule_kickoff_chicago_from_string((string) ($game['datetime'] ?? ''));
    if ($kickoff === null) {
        continue;
    }
    $end = $kickoff->add(new DateInterval('PT1H45M'));
    $uid = 'salsaverdefc-' . preg_replace('/[^0-9]/', '', (string) $game['datetime']) . '@salsaverdefc.com';

    $events[] = ics_build_event(
        $uid,
        'Salsa Verde vs ' . (string) $game['opponent'],
        $kickoff,
        $end,
        (string) ($game['field'] ?? ''),
        'ACSA league match'
    );
}

if ($events === []) {
    http_response_code(404);
    header('Content-Type: text/plain');
    exit('No games to export');
}

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="' . ($dtParam !== null ? 'salsa-verde-match.ics' : 'salsa-verde-schedule.ics') . '"');
echo ics_build_calendar($events);
