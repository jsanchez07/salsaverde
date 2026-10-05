<?php

/**
 * Run on a schedule (cron) to keep data/standings_parsed.json fresh, which
 * standings.php reads to render the table. See standings_fetch_acsa.php for
 * why this fetches directly instead of embedding ACSA's own widget.
 *
 * CLI only — not reachable over HTTP, so it can't be triggered by visitors.
 * Set up on the host as, e.g.: php /path/to/salsaverde/cron_fetch_standings.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../lib/schedule_source_config.php';
require_once __DIR__ . '/../lib/standings_fetch_acsa.php';

$timestamp = '[' . date('Y-m-d H:i:s') . '] ';

$rows = fetch_and_parse_acsa_standings($acsaSeasonId, $acsaStandingsDivisionId, $acsaStandingsRoundId);

if ($rows === []) {
    fwrite(STDERR, $timestamp . "No standings parsed from ACSA — leaving existing standings_parsed.json untouched.\n");
    exit(1);
}

if (!save_parsed_standings($rows)) {
    fwrite(STDERR, $timestamp . "Failed to write data/standings_parsed.json — check it's writable.\n");
    exit(1);
}

echo $timestamp . 'Saved ' . count($rows) . " team row(s) to data/standings_parsed.json\n";
