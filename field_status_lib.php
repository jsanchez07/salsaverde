<?php

/**
 * Onion Creek field status from Ateamo — the same page the Resources tab
 * embeds — cached in data/field_status.json.
 *
 * A CLOSED status only flags games on the homepage (schedule card + "Up
 * next" card) as rained out. It deliberately does NOT feed the real rainout
 * flag that hides the shareable lineup and drops the week from attendance
 * stats — that stays a manual call from the admin page (or ACSA's own
 * schedule), since a field status can be wrong or partial.
 *
 * The status is complex-wide, with no date of its own beyond "Last Updated:
 * 6/27 6:42 AM". So a CLOSED only counts for a game at an OCSC field when it
 * was posted on game day, or from 3 PM the day before (the league often
 * calls it the afternoon before) — a CLOSED left up from some earlier day
 * can't mark anything.
 */

const FIELD_STATUS_URL = 'https://app.ateamo.com/assets/svc/venue.cfm?grpId=3';
const FIELD_STATUS_VENUE = 'Onion Creek';
// Under the cron's 10-minute interval, so a run a few seconds early never skips a check.
const FIELD_STATUS_TTL = 5 * 60;
// From this hour the day before, a CLOSED already counts for tomorrow's game.
const FIELD_STATUS_DAY_BEFORE_HOUR = 15;

function field_status_cache_path(): string {
    return __DIR__ . '/data/field_status.json';
}

/** @return array{fetched_at:int,status:?string,notes:string,last_updated:string} */
function field_status_load_cache(): array {
    $path = field_status_cache_path();
    $j = is_readable($path) ? json_decode((string) @file_get_contents($path), true) : null;

    return [
        'fetched_at' => (int) ($j['fetched_at'] ?? 0),
        'status' => isset($j['status']) ? (string) $j['status'] : null,
        'notes' => (string) ($j['notes'] ?? ''),
        'last_updated' => (string) ($j['last_updated'] ?? ''),
    ];
}

/** Onion Creek's row from the Ateamo page, or null if it couldn't be read. */
function field_status_fetch(): ?array {
    $ch = curl_init(FIELD_STATUS_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
    ]);
    $html = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($html === false || $status !== 200) {
        return null;
    }

    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
    $xpath = new DOMXPath($doc);
    $value = static function (DOMNode $venue, string $class) use ($xpath): string {
        $node = $xpath->query(".//*[contains(@class,'$class')]/*[contains(@class,'ATContent')]", $venue)->item(0);

        return $node ? trim($node->textContent) : '';
    };
    foreach ($xpath->query("//*[contains(concat(' ', @class, ' '), ' ATVenue ')]") as $venue) {
        if (stripos($value($venue, 'ATVenueName'), FIELD_STATUS_VENUE) === false) {
            continue;
        }

        return [
            'status' => strtoupper($value($venue, 'ATVenueStatus')),
            'notes' => $value($venue, 'ATVenueMemoText'),
            'last_updated' => $value($venue, 'ATVenueLastUpdate'),
        ];
    }

    return null;
}

/**
 * Re-reads the status if a CLOSED could matter right now (a game today, or
 * one tomorrow once it's past 3 PM) and the cache is stale. Other days never
 * hit Ateamo at all.
 *
 * @param list<string> $datetimes "Y-m-d H:i:s" kickoffs
 * @return string one-line summary for the cron log
 */
function field_status_refresh(array $datetimes): string {
    $now = new DateTimeImmutable('now', new DateTimeZone('America/Chicago'));
    $watchDays = [$now->format('Y-m-d')];
    if ((int) $now->format('G') >= FIELD_STATUS_DAY_BEFORE_HOUR) {
        $watchDays[] = $now->modify('+1 day')->format('Y-m-d');
    }
    $relevant = false;
    foreach ($datetimes as $dt) {
        if (in_array(substr($dt, 0, 10), $watchDays, true)) {
            $relevant = true;
            break;
        }
    }
    $cache = field_status_load_cache();
    if (!$relevant) {
        return 'not checked (no game today, or tomorrow after 3 PM)';
    }
    if (time() - $cache['fetched_at'] < FIELD_STATUS_TTL) {
        return 'checked ' . (int) ceil((time() - $cache['fetched_at']) / 60) . ' min ago: ' . field_status_describe($cache);
    }

    $fresh = field_status_fetch();
    // Even a failed read bumps fetched_at, so an Ateamo outage is retried
    // every few minutes rather than on every page view.
    $cache = ($fresh ?? $cache) + ['fetched_at' => 0];
    $cache['fetched_at'] = time();

    $path = field_status_cache_path();
    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0755, true);
    }
    @file_put_contents($path, json_encode($cache, JSON_PRETTY_PRINT));

    return $fresh === null
        ? 'Ateamo read FAILED, keeping last known: ' . field_status_describe($cache)
        : 'checked: ' . field_status_describe($cache);
}

/** e.g. "OPEN (updated 6/27 6:42 AM)" */
function field_status_describe(array $cache): string {
    return ($cache['status'] ?? 'unknown') . ' (updated ' . ($cache['last_updated'] !== '' ? $cache['last_updated'] : '?') . ')';
}

/**
 * "6/27 6:42 AM" as a Chicago datetime. No year on the page, so it's taken as
 * this year unless that would put it in the future (posted last December).
 */
function field_status_updated_at(string $lastUpdated, DateTimeImmutable $now): ?DateTimeImmutable {
    if (!preg_match('#^(\d{1,2})/(\d{1,2})\s+(\d{1,2}):(\d{2})\s*([AP]M)#i', trim($lastUpdated), $m)) {
        return null;
    }
    $hour = (int) $m[3] % 12 + (strtoupper($m[5]) === 'PM' ? 12 : 0);
    $at = $now->setDate((int) $now->format('Y'), (int) $m[1], (int) $m[2])->setTime($hour, (int) $m[4]);

    return $at > $now->modify('+1 day') ? $at->modify('-1 year') : $at;
}

/**
 * True when Onion Creek is posted CLOSED for this game: an OCSC field, a game
 * that hasn't happened yet (today or later), and the CLOSED posted on game
 * day or from 3 PM the day before.
 */
function field_status_closes_game(array $cache, string $datetime, string $field): bool {
    if (stripos($cache['status'] ?? '', 'CLOSED') === false || stripos($field, 'OCSC') !== 0) {
        return false;
    }
    $tz = new DateTimeZone('America/Chicago');
    $now = new DateTimeImmutable('now', $tz);
    $gameDay = substr($datetime, 0, 10);
    if ($gameDay < $now->format('Y-m-d')) {
        return false;
    }
    $updated = field_status_updated_at($cache['last_updated'], $now);
    if ($updated === null) {
        return false;
    }
    $dayBefore = (new DateTimeImmutable($gameDay, $tz))->modify('-1 day')->format('Y-m-d');

    return $updated->format('Y-m-d') === $gameDay
        || ($updated->format('Y-m-d') === $dayBefore && (int) $updated->format('G') >= FIELD_STATUS_DAY_BEFORE_HOUR);
}
