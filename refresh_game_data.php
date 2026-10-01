<?php

/**
 * Background refresh for everything game-day related:
 *   1. Onion Creek field status (data/field_status.json) — only when a
 *      CLOSED could matter: a game today, or one tomorrow from 3 PM on.
 *   2. Rainout phone notifications (ntfy) when that status starts or stops
 *      closing an upcoming game — see rainout_notify_lib.php.
 *   3. Game weather (data/game_weather.json) for this season's schedule plus
 *      everything already in the games table.
 *
 * Runs two ways, both safe to repeat — each step decides for itself whether
 * there's anything to do and returns immediately if not:
 *   - Cron, e.g. every 10 minutes on Fridays and Saturdays:
 *       0,10,20,30,40,50 * * * 5,6  php /path/to/salsaverde/refresh_game_data.php
 *     This is what makes notifications reliable — without it, checks only
 *     happen when someone visits the site.
 *   - The homepage and stats page also ping it in the background after they
 *     load, which keeps things fresh between cron runs.
 *
 * php refresh_game_data.php --test-notify sends a test notification, to
 * check notify_config.php and the ntfy app subscription.
 */

require_once __DIR__ . '/schedule_parse_lib.php';
require_once __DIR__ . '/weather_lib.php';
require_once __DIR__ . '/field_status_lib.php';
require_once __DIR__ . '/rainout_notify_lib.php';
require __DIR__ . '/dbConfig.php';

if (PHP_SAPI === 'cli' && in_array('--test-notify', $argv, true)) {
    if (rainout_notify_topic_url() === null) {
        fwrite(STDERR, "No ntfy topic — copy notify_config.example.php to notify_config.php and set \$ntfyTopic.\n");
        exit(1);
    }
    $ok = rainout_notify_send('Salsa Verde test', 'Rainout notifications are working. Tap to open the field status page.', ['soccer']);
    echo $ok ? "Sent.\n" : "Failed to send.\n" . $GLOBALS['rainout_notify_last_error'] . "\n";
    exit($ok ? 0 : 1);
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json');
    // The browser doesn't wait around for this, so let the backfill finish
    // even after it disconnects.
    ignore_user_abort(true);
}
set_time_limit(120);

$schedule = load_all_from_parsed_schedule();
$datetimes = array_map(static fn($g) => (string) ($g['datetime'] ?? ''), $schedule);

// Time-sensitive part first, so a long weather backfill can't delay it.
$fieldLog = field_status_refresh(array_values(array_filter($datetimes)));
$notifyLog = rainout_notify_check($schedule);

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

if (PHP_SAPI === 'cli') {
    // One line per run in the cron log.
    echo '[' . (new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->format('Y-m-d g:i A T') . '] '
        . 'Field: ' . $fieldLog . ' | Notifications: ' . $notifyLog . ' | Weather: ' . $weatherLog
        . ($con ? '' : ' | DB unreachable, past games skipped') . "\n";
} else {
    echo json_encode(['ok' => true]);
}
