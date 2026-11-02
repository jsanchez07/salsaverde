<?php

/**
 * Phone notification (via ntfy — https://ntfy.sh) the first time a game
 * starts counting as closed under field_status_closes_game(), and again if
 * the field goes back to OPEN before kickoff. Also one the first time the
 * league's status names the game's date as open ("Fields open 10/17 &
 * 10/18.") — the all-clear for that weekend. Tapping the notification opens
 * the Ateamo field status page so you can check it yourself.
 *
 * The topic lives in notify_config.php (gitignored — anyone who knows the
 * topic name can read and post to it). Without that file, nothing is sent.
 * Sent notifications are remembered in data/rainout_notified.json so each
 * game is announced once, not every 10 minutes.
 */

require_once __DIR__ . '/field_status_lib.php';
require_once __DIR__ . '/schedule_parse_lib.php';

function rainout_notify_topic_url(): ?string {
    $path = dirname(__DIR__) . '/notify_config.php';
    if (!is_readable($path)) {
        return null;
    }
    $ntfyServer = 'https://ntfy.sh';
    $ntfyTopic = '';
    require $path;
    if (trim((string) $ntfyTopic) === '') {
        return null;
    }

    return rtrim($ntfyServer, '/') . '/' . rawurlencode(trim($ntfyTopic));
}

function rainout_notified_path(): string {
    return dirname(__DIR__) . '/data/rainout_notified.json';
}

/** @return array<string,string> game datetime => 'closed' | 'open' (what we last told you) */
function rainout_notified_load(): array {
    $path = rainout_notified_path();
    $j = is_readable($path) ? json_decode((string) @file_get_contents($path), true) : null;

    return is_array($j) ? $j : [];
}

/** Why the last rainout_notify_send() failed, for --test-notify to print. */
$GLOBALS['rainout_notify_last_error'] = '';

function rainout_notify_send(string $title, string $message, array $tags): bool {
    $url = rainout_notify_topic_url();
    if ($url === null) {
        return false;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $message,
        CURLOPT_HTTPHEADER => [
            'Title: ' . $title,
            'Tags: ' . implode(',', $tags),
            'Priority: high',
            'Click: ' . FIELD_STATUS_PAGE_URL,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    $GLOBALS['rainout_notify_last_error'] = $status === 200 ? '' : sprintf(
        'URL: %s | HTTP status: %s | curl error: %s | response: %s',
        $url,
        $status ?: 'none',
        $curlError !== '' ? $curlError : 'none',
        $body === false ? 'none' : substr(trim((string) $body), 0, 300)
    );

    return $status === 200;
}

/**
 * Compares each upcoming game's closed/open state against what we last sent
 * and notifies on changes. Games already flagged rained out (ACSA or the
 * admin checkbox) are skipped — that's already official, nothing to tell.
 *
 * @param list<array<string,mixed>> $games schedule rows (datetime, opponent, field, status)
 * @return string one-line summary for the cron log
 */
function rainout_notify_check(array $games): string {
    if (rainout_notify_topic_url() === null) {
        return 'off (no notify_config.php)';
    }
    $log = [];
    $cache = field_status_load_cache();
    $notified = rainout_notified_load();
    $today = (new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->format('Y-m-d');
    $changed = false;

    foreach ($games as $game) {
        $dt = (string) ($game['datetime'] ?? '');
        if ($dt === '' || substr($dt, 0, 10) < $today || ($game['status'] ?? null) === 'rained_out' || !empty($game['forfeit'])) {
            continue;
        }
        $closed = field_status_closes_game($cache, $dt, (string) ($game['field'] ?? ''));
        $open = !$closed && field_status_opens_game($cache, $dt, (string) ($game['field'] ?? ''));
        $last = $notified[$dt] ?? null;
        // closed → "Rained out"; was closed and the page now says that date
        // is open → "Back ON" (the page moving on to Sunday's games doesn't
        // count); first time the date is listed as open → "Fields open".
        // Each once.
        if ($closed && $last !== 'closed') {
            $kind = 'Rained out';
        } elseif ($open && $last === 'closed') {
            $kind = 'Back ON';
        } elseif ($open && $last === null) {
            $kind = 'Fields open';
        } else {
            continue;
        }

        $when = date('D M j, g:i A', strtotime($dt));
        $vs = 'vs ' . ($game['opponent'] ?? '') . ' — ' . $when . ', ' . schedule_field_label((string) ($game['field'] ?? ''));
        $sent = match ($kind) {
            'Rained out' => rainout_notify_send(
                'Rained out: ' . $vs,
                'Onion Creek status: "' . $cache['text'] . '" Tap to check the field status page.',
                ['cloud_with_rain']
            ),
            'Back ON' => rainout_notify_send(
                'Back ON: ' . $vs,
                'Onion Creek now lists this date as open. Status now: "' . $cache['text'] . '" Tap to check.',
                ['white_check_mark']
            ),
            default => rainout_notify_send(
                'Fields open: ' . $vs,
                'Onion Creek status: "' . $cache['text'] . '" Game is on.',
                ['white_check_mark', 'soccer']
            ),
        };
        $log[] = ($sent ? 'sent ' : 'FAILED to send ') . '"' . $kind . ' ' . $vs . '"'
            . ($sent ? '' : ' (' . $GLOBALS['rainout_notify_last_error'] . ')');
        if ($sent) {
            // After "Back ON" it's 'open' too, so no extra "Fields open" follows.
            $notified[$dt] = $kind === 'Rained out' ? 'closed' : 'open';
            $changed = true;
        }
    }

    if ($changed) {
        @file_put_contents(rainout_notified_path(), json_encode($notified, JSON_PRETTY_PRINT));
    }

    return $log === [] ? 'nothing to send' : implode('; ', $log);
}
