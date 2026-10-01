<?php

/**
 * Brings data/game_weather.json (and, on game days, data/field_status.json)
 * up to date for every game we know about:
 * this season's schedule plus everything already in the games table. The
 * homepage and stats page ping this in the background after they load; it
 * can also run from cron (php refresh_weather.php). weather_refresh() itself
 * decides whether there's anything to do and throttles retries, so being
 * hit on every page view is fine — nearly all of those return immediately.
 */

require_once __DIR__ . '/schedule_parse_lib.php';
require_once __DIR__ . '/weather_lib.php';
require_once __DIR__ . '/field_status_lib.php';
require __DIR__ . '/dbConfig.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json');
    // The browser doesn't wait around for this, so let the backfill finish
    // even after it disconnects.
    ignore_user_abort(true);
}
set_time_limit(120);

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

weather_refresh(array_values(array_filter($datetimes)));
// Same background ping keeps the Onion Creek field status fresh on game days.
field_status_refresh(array_values(array_filter($datetimes)));

echo json_encode(['ok' => true]) . (PHP_SAPI === 'cli' ? "\n" : '');
