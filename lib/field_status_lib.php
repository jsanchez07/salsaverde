<?php

/**
 * Onion Creek field status from the league's own page
 * (austinmenssoccer.com/fields), cached in data/field_status.json.
 *
 * A closure only flags games on the homepage (schedule card + "Up next"
 * card) as rained out. It deliberately does NOT feed the real rainout flag
 * that hides the shareable lineup and drops the week from attendance stats —
 * that stays a manual call from the admin page (or ACSA's own schedule),
 * since a hand-typed status can be wrong or partial.
 *
 * The status is a line of free text under the "Onion Creek Soccer Complex
 * (OCSC)" heading, e.g. "STATUS: Fields closed 10/3. Pending 10/4." — so it
 * names its own dates. A game counts as closed only when its date appears in
 * a sentence that says closed/cancelled ("Pending 10/4" doesn't count, and
 * neither does a closure for some other day).
 *
 * The site sits behind Cloudflare, which blocked a request from a home
 * connection. If it blocks the server too, the cron log says so
 * ("site blocked the request") rather than reporting the fields as open.
 */

const FIELD_STATUS_FEED_URL = 'https://austinmenssoccer.com/fields/';
// Where notifications and the Resources page link to (same page).
const FIELD_STATUS_PAGE_URL = 'https://austinmenssoccer.com/fields/';
const FIELD_STATUS_VENUE = 'Onion Creek';
// Under the cron's 10-minute interval, so a run a few seconds early never skips a check.
const FIELD_STATUS_TTL = 5 * 60;

function field_status_cache_path(): string {
    return dirname(__DIR__) . '/data/field_status.json';
}

/** @return array{fetched_at:int,read_at:int,text:?string,closed_dates:list<string>,open_dates:list<string>,error:string} */
function field_status_load_cache(): array {
    $path = field_status_cache_path();
    $j = is_readable($path) ? json_decode((string) @file_get_contents($path), true) : null;

    return [
        'fetched_at' => (int) ($j['fetched_at'] ?? 0),
        // Last time the status was actually read (fetched_at also counts failed tries).
        'read_at' => (int) ($j['read_at'] ?? 0),
        'text' => isset($j['text']) ? (string) $j['text'] : null,
        'closed_dates' => is_array($j['closed_dates'] ?? null) ? array_values($j['closed_dates']) : [],
        'open_dates' => is_array($j['open_dates'] ?? null) ? array_values($j['open_dates']) : [],
        'error' => (string) ($j['error'] ?? ''),
    ];
}

/**
 * Onion Creek's status line, e.g. "Fields closed 10/3. Pending 10/4.".
 *
 * @return array{text:?string,error:string}
 */
function field_status_fetch(): array {
    $ch = curl_init(FIELD_STATUS_FEED_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        // Says plainly who's asking, so the league can see (and allow or block) it.
        CURLOPT_USERAGENT => 'SalsaVerdeFC field-status check (salsaverdefc.com; every 10 min on game days)',
    ]);
    $html = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($html === false) {
        return ['text' => null, 'error' => 'could not reach the site (' . $curlError . ')'];
    }
    if ($status === 403 || stripos((string) $html, 'you have been blocked') !== false) {
        return ['text' => null, 'error' => 'site blocked the request (Cloudflare, HTTP ' . $status . ')'];
    }
    if ($status !== 200) {
        return ['text' => null, 'error' => 'site returned HTTP ' . $status];
    }

    return field_status_parse_html((string) $html);
}

/**
 * Pulls Onion Creek's status line out of the fields page HTML.
 *
 * @return array{text:?string,error:string}
 */
function field_status_parse_html(string $html): array {
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
    $xpath = new DOMXPath($doc);
    // The first paragraph after the Onion Creek heading that has "STATUS".
    $heading = null;
    foreach ($xpath->query('//h1|//h2|//h3|//h4') as $h) {
        if (stripos($h->textContent, FIELD_STATUS_VENUE) !== false) {
            $heading = $h;
            break;
        }
    }
    if ($heading === null) {
        return ['text' => null, 'error' => 'no Onion Creek heading found on the page (layout changed?)'];
    }
    foreach ($xpath->query('following-sibling::*[position() <= 4]', $heading) as $el) {
        $text = trim(preg_replace('/\s+/u', ' ', $el->textContent));
        if (stripos($text, 'status') !== false) {
            return ['text' => trim(preg_replace('/^\s*status\s*:?\s*/i', '', $text)), 'error' => ''];
        }
    }

    return ['text' => null, 'error' => 'no STATUS line under the Onion Creek heading (layout changed?)'];
}

/**
 * Dates a status line says are closed, as Y-m-d. Works sentence by sentence:
 * any date (m/d, "today", "tomorrow") in a sentence saying closed or
 * cancelled counts, so "Fields closed 10/3. Pending 10/4." gives only 10/3.
 * No year on the page — each m/d is taken as the nearest one to today.
 *
 * @return list<string>
 */
function field_status_closed_dates(string $text, DateTimeImmutable $now): array {
    return field_status_dates_where($text, $now, static fn(string $s): bool =>
        preg_match('/\b(closed|cancel+ed|rained out)\b/i', $s) && !preg_match('/\bnot\s+(closed|cancel)/i', $s));
}

/**
 * Dates a status line says are open, e.g. "Fields open 10/17 & 10/18.".
 * A sentence that also mentions closed/cancelled/pending is skipped, so a
 * mixed line ("Open 10/17, closed 10/18") never confirms either date as open.
 *
 * @return list<string>
 */
function field_status_open_dates(string $text, DateTimeImmutable $now): array {
    return field_status_dates_where($text, $now, static fn(string $s): bool =>
        preg_match('/\bopen\b/i', $s) && !preg_match('/\b(not\s+open|closed|cancel|rained|pending)/i', $s));
}

/**
 * The dates (Y-m-d) mentioned in the sentences $matches accepts.
 *
 * @param callable(string):bool $matches
 * @return list<string>
 */
function field_status_dates_where(string $text, DateTimeImmutable $now, callable $matches): array {
    $dates = [];
    foreach (preg_split('/(?<=[.!;])\s+|\n/', $text) as $sentence) {
        if (!$matches($sentence)) {
            continue;
        }
        if (preg_match_all('#\b(\d{1,2})/(\d{1,2})\b#', $sentence, $found, PREG_SET_ORDER)) {
            foreach ($found as $m) {
                $d = $now->setDate((int) $now->format('Y'), (int) $m[1], (int) $m[2]);
                // 12/31 read in early January is last year; 1/2 read in late December is next year.
                if ($d < $now->modify('-180 days')) {
                    $d = $d->modify('+1 year');
                } elseif ($d > $now->modify('+180 days')) {
                    $d = $d->modify('-1 year');
                }
                $dates[] = $d->format('Y-m-d');
            }
        }
        if (preg_match('/\btoday\b/i', $sentence)) {
            $dates[] = $now->format('Y-m-d');
        }
        if (preg_match('/\btomorrow\b/i', $sentence)) {
            $dates[] = $now->modify('+1 day')->format('Y-m-d');
        }
    }

    return array_values(array_unique($dates));
}

/**
 * Combines a fresh read with what earlier reads said. The page only talks
 * about the next day or two, and it's shared with the Sunday men's league:
 * on a Saturday it can go from "Fields closed 10/31" straight to "OPEN 11/1"
 * without ever saying Saturday reopened. So a date stays closed (or open)
 * until the page names that same date the other way; it isn't dropped just
 * because the page stopped mentioning it. Past dates are pruned.
 *
 * @param list<string> $closedNow dates the current text says are closed
 * @param list<string> $openNow dates the current text says are open
 * @return array{0:list<string>,1:list<string>} [closed_dates, open_dates]
 */
function field_status_merge_dates(array $cache, array $closedNow, array $openNow, string $today): array {
    $keep = static fn(array $dates, array $flipped): array => array_values(array_filter(
        $dates,
        static fn($d) => $d >= $today && !in_array($d, $flipped, true)
    ));
    $closed = array_values(array_unique(array_merge($keep($cache['closed_dates'], $openNow), $closedNow)));
    $open = array_values(array_unique(array_merge($keep($cache['open_dates'], $closedNow), $openNow)));
    sort($closed);
    sort($open);

    return [$closed, $open];
}

/**
 * Re-reads the status if a closure could matter right now (a game today or
 * tomorrow) and the cache is stale. Other days never hit the site at all.
 *
 * @param list<string> $datetimes "Y-m-d H:i:s" kickoffs
 * @return string one-line summary for the cron log
 */
function field_status_refresh(array $datetimes): string {
    $now = new DateTimeImmutable('now', new DateTimeZone('America/Chicago'));
    $watchDays = [$now->format('Y-m-d'), $now->modify('+1 day')->format('Y-m-d')];
    $relevant = false;
    foreach ($datetimes as $dt) {
        if (in_array(substr($dt, 0, 10), $watchDays, true)) {
            $relevant = true;
            break;
        }
    }
    $cache = field_status_load_cache();
    if (!$relevant) {
        return 'not checked (no game today or tomorrow)';
    }
    if (time() - $cache['fetched_at'] < FIELD_STATUS_TTL) {
        return 'checked ' . (int) ceil((time() - $cache['fetched_at']) / 60) . ' min ago: ' . field_status_describe($cache);
    }

    $fresh = field_status_fetch();
    // A failed read keeps the last good status, and still bumps fetched_at so
    // an outage is retried every few minutes rather than on every page view.
    if ($fresh['text'] !== null) {
        $cache['text'] = $fresh['text'];
        [$cache['closed_dates'], $cache['open_dates']] = field_status_merge_dates(
            $cache,
            field_status_closed_dates($fresh['text'], $now),
            field_status_open_dates($fresh['text'], $now),
            $now->format('Y-m-d')
        );
        $cache['read_at'] = time();
    }
    $cache['error'] = $fresh['error'];
    $cache['fetched_at'] = time();

    $path = field_status_cache_path();
    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0755, true);
    }
    @file_put_contents($path, json_encode($cache, JSON_PRETTY_PRINT));

    return $fresh['text'] === null
        ? 'read FAILED: ' . $fresh['error'] . ($cache['text'] !== null ? ' | last known: ' . field_status_describe($cache) : '')
        : 'checked: ' . field_status_describe($cache);
}

/** e.g. "\"Fields closed 10/3. Pending 10/4.\" (closed: 10/3)" or "\"Fields open 10/17 & 10/18.\" (open: 10/17, 10/18)" */
function field_status_describe(array $cache): string {
    if ($cache['text'] === null) {
        return 'unknown';
    }
    $md = static fn(array $dates): string => implode(', ', array_map(static fn($d) => date('n/j', strtotime($d)), $dates));
    $parts = [];
    if ($cache['closed_dates'] !== []) {
        $parts[] = 'closed: ' . $md($cache['closed_dates']);
    }
    if (($cache['open_dates'] ?? []) !== []) {
        $parts[] = 'open: ' . $md($cache['open_dates']);
    }

    return '"' . $cache['text'] . '" (' . ($parts !== [] ? implode('; ', $parts) : 'no closures') . ')';
}

/** True when the Onion Creek status says this game's date is closed and the game is at an OCSC field. */
function field_status_closes_game(array $cache, string $datetime, string $field): bool {
    return stripos($field, 'OCSC') === 0 && in_array(substr($datetime, 0, 10), $cache['closed_dates'], true);
}

/** True when the Onion Creek status says this game's date is open and the game is at an OCSC field. */
function field_status_opens_game(array $cache, string $datetime, string $field): bool {
    return stripos($field, 'OCSC') === 0 && in_array(substr($datetime, 0, 10), $cache['open_dates'], true);
}
