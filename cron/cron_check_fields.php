<?php

/**
 * Onion Creek field status + rainout notifications. Cron only — every 10
 * minutes on Fridays and Saturdays (minute 0,10,20,30,40,50, weekday 5,6):
 *   /usr/local/bin/php /home/.../salsaverdefc.com/cron/cron_check_fields.php >> .../cron_fields.log 2>&1
 *
 * Only reads the league's page when there's a game today or tomorrow, so
 * running it every 10 minutes Friday/Saturday is all it needs. One line per
 * run goes to the log, e.g.
 *   [2026-10-02 11:40 AM CDT] Field: checked: "…" (closed: 10/3) | Notifications: sent "Rained out …"
 *
 * php cron_check_fields.php --test-notify sends a test notification, to check
 * notify_config.php and the ntfy app subscription.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../lib/schedule_parse_lib.php';
require_once __DIR__ . '/../lib/field_status_lib.php';
require_once __DIR__ . '/../lib/rainout_notify_lib.php';

if (in_array('--test-notify', $argv, true)) {
    if (rainout_notify_topic_url() === null) {
        fwrite(STDERR, "No ntfy topic — create notify_config.php and set \$ntfyTopic.\n");
        exit(1);
    }
    $ok = rainout_notify_send('Salsa Verde test', 'Rainout notifications are working. Tap to open the field status page.', ['soccer']);
    echo $ok ? "Sent.\n" : "Failed to send.\n" . $GLOBALS['rainout_notify_last_error'] . "\n";
    exit($ok ? 0 : 1);
}

$schedule = load_all_from_parsed_schedule();
$datetimes = array_values(array_filter(array_map(static fn($g) => (string) ($g['datetime'] ?? ''), $schedule)));

$fieldLog = field_status_refresh($datetimes);
$notifyLog = rainout_notify_check($schedule);

echo '[' . (new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->format('Y-m-d g:i A T') . '] '
    . 'Field: ' . $fieldLog . ' | Notifications: ' . $notifyLog . "\n";
