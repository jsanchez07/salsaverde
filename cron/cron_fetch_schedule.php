<?php

/**
 * Run on a schedule (cron) to replace the manual paste step in
 * import_schedule_paste.php: pulls the season schedule from acsasoccer.org
 * and writes it to data/schedule_parsed.json, which opponent_h2h.php already
 * reads for the "Up next" banner.
 *
 * CLI only — not reachable over HTTP, so it can't be triggered by visitors.
 * Set up on the host as, e.g.: php /path/to/salsaverde/cron_fetch_schedule.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../lib/schedule_source_config.php';
require_once __DIR__ . '/../lib/schedule_fetch_acsa.php';

$timestamp = '[' . date('Y-m-d H:i:s') . '] ';

$games = fetch_and_parse_acsa_schedule($acsaSeasonId, $acsaGroupIds, $acsaOurTeam);

if ($games === []) {
    fwrite(STDERR, $timestamp . "No games parsed from ACSA — leaving existing schedule_parsed.json untouched.\n");
    exit(1);
}

if (!save_parsed_schedule_games($games)) {
    fwrite(STDERR, $timestamp . "Failed to write data/schedule_parsed.json — check it's writable.\n");
    exit(1);
}

echo $timestamp . 'Saved ' . count($games) . " game(s) to data/schedule_parsed.json\n";
