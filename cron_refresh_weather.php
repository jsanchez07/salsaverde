<?php

/**
 * Game weather (data/game_weather.json): forecasts for upcoming games,
 * locking in kickoff weather once a game starts, and backfilling every game
 * in the games table. Cron only, e.g. once a day plus during games:
 *
 *   0 6 * * *       /usr/local/bin/php /home/.../cron_refresh_weather.php >> .../cron_weather.log 2>&1
 *
 * One line per run goes to the log, e.g.
 *   [2026-10-02 6:00 AM CDT] Weather: updated 1 of 1 game(s)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/schedule_parse_lib.php';
require_once __DIR__ . '/weather_lib.php';
require __DIR__ . '/dbConfig.php';

set_time_limit(300);

$datetimes = array_map(static fn($g) => (string) ($g['datetime'] ?? ''), load_all_from_parsed_schedule());

mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if ($con) {
    $result = mysqli_query($con, 'SELECT date FROM games');
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $datetimes[] = (string) $row['date'];
    }
    mysqli_close($con);
}

$weatherLog = weather_refresh(array_values(array_filter($datetimes)));

echo '[' . (new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->format('Y-m-d g:i A T') . '] '
    . 'Weather: ' . $weatherLog . ($con ? '' : ' | DB unreachable, past games skipped') . "\n";
