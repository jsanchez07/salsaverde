<?php

/**
 * Game weather (data/game_weather.json): forecasts for upcoming games,
 * locking in kickoff weather once a game starts, and backfilling every game
 * in the games table. Cron only, e.g. once a day plus during games:
 *
 *   0 6 * * *       /usr/local/bin/php /home/.../salsaverdefc.com/cron/cron_refresh_weather.php >> .../cron_weather.log 2>&1
 *
 * One line per run goes to the log, e.g.
 *   [2026-10-02 6:00 AM CDT] Weather: updated 2 of 2 game(s) | Next: Sat 10/3 8:00 AM vs …: 🌦️ 74°F · Showers · 51% rain · 3.87 in rain in prior 3 days
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../lib/schedule_parse_lib.php';
require_once __DIR__ . '/../lib/weather_lib.php';
require __DIR__ . '/../dbConfig.php';

set_time_limit(300);

$schedule = load_all_from_parsed_schedule();
$datetimes = array_map(static fn($g) => (string) ($g['datetime'] ?? ''), $schedule);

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
    . 'Weather: ' . $weatherLog . ($con ? '' : ' | DB unreachable, past games skipped')
    . ' | Next: ' . weather_next_game_log($schedule) . "\n";
