<?php

/**
 * Game-time weather from Open-Meteo (free, no API key), cached per game in
 * data/game_weather.json keyed by the same datetime string the schedule and
 * games table use.
 *
 * - Upcoming games within Open-Meteo's 16-day window get the forecast for
 *   the kickoff hour, refreshed every few hours as it firms up.
 * - Once kickoff has passed, the kickoff hour's weather is written one last
 *   time and marked final — it never changes after that.
 * - Past games (e.g. everything already in the games table) are backfilled
 *   the same way: recent ones from the forecast API's past_days, older ones
 *   from the historical archive.
 *
 * Pages only ever read the cache. Fetching happens in refresh_game_data.php,
 * which the homepage and stats page ping in the background after loading
 * (and which can also run from cron) — a full backfill takes a while, far
 * too long to hold up a page.
 */

// Onion Creek Soccer Complex ("OCSC" fields), Austin — every game is there
// or close enough that the weather's the same.
const WEATHER_LAT = 30.1752;
const WEATHER_LON = -97.7399;
const WEATHER_TZ = 'America/Chicago';

const WEATHER_FORECAST_DAYS = 16;
const WEATHER_PAST_DAYS = 92;
const WEATHER_FORECAST_TTL = 3 * 3600;
const WEATHER_RETRY_AFTER = 30 * 60;

function weather_cache_path(): string {
    return __DIR__ . '/data/game_weather.json';
}

/** @return array{last_attempt_at:int,games:array<string,array<string,mixed>>} */
function weather_load_cache(): array {
    $path = weather_cache_path();
    $j = is_readable($path) ? json_decode((string) @file_get_contents($path), true) : null;

    return [
        'last_attempt_at' => (int) ($j['last_attempt_at'] ?? 0),
        'games' => is_array($j['games'] ?? null) ? $j['games'] : [],
    ];
}

function weather_save_cache(array $cache): bool {
    $path = weather_cache_path();
    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0755, true);
    }
    ksort($cache['games']);

    return @file_put_contents($path, json_encode($cache, JSON_PRETTY_PRINT)) !== false;
}

/** Kickoff rounded to the nearest hour, in Open-Meteo's local "Y-m-d\TH:00" format. */
function weather_hour_key(string $datetime): ?string {
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', trim($datetime), new DateTimeZone(WEATHER_TZ));
    if ($dt === false) {
        return null;
    }
    if ((int) $dt->format('i') >= 30) {
        $dt = $dt->modify('+1 hour');
    }

    return $dt->format('Y-m-d\TH:00');
}

/**
 * @return array<string,array{temp_f:?float,code:?int,precip_prob:?int,precip_in:?float,wind_mph:?float}>|null
 *         hour key => values, or null if the request failed
 */
function weather_fetch_hourly(string $url, array $params): ?array {
    $params += [
        'latitude' => WEATHER_LAT,
        'longitude' => WEATHER_LON,
        'timezone' => WEATHER_TZ,
        'temperature_unit' => 'fahrenheit',
        'wind_speed_unit' => 'mph',
        'precipitation_unit' => 'inch',
    ];
    $ch = curl_init($url . '?' . http_build_query($params));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $status !== 200) {
        return null;
    }
    $h = json_decode((string) $body, true)['hourly'] ?? null;
    if (!is_array($h) || !is_array($h['time'] ?? null)) {
        return null;
    }

    $num = static fn($list, $i) => isset($list[$i]) ? (float) $list[$i] : null;
    $out = [];
    foreach ($h['time'] as $i => $time) {
        $out[$time] = [
            'temp_f' => $num($h['temperature_2m'] ?? [], $i),
            'code' => isset($h['weather_code'][$i]) ? (int) $h['weather_code'][$i] : null,
            'precip_prob' => isset($h['precipitation_probability'][$i]) ? (int) $h['precipitation_probability'][$i] : null,
            'precip_in' => $num($h['precipitation'] ?? [], $i),
            'wind_mph' => $num($h['wind_speed_10m'] ?? [], $i),
        ];
    }

    return $out;
}

/**
 * Brings the cache up to date for these game datetimes: forecasts for
 * upcoming games that are missing or stale, and final weather for any game
 * whose kickoff has passed but isn't locked in yet. No-op if nothing needs
 * doing, or if the last attempt was too recent (so an outage doesn't add a
 * timeout to every page load).
 *
 * @param list<string> $datetimes "Y-m-d H:i:s" kickoffs
 * @return string one-line summary of what happened, for the cron log
 */
function weather_refresh(array $datetimes): string {
    $cache = weather_load_cache();
    $now = new DateTimeImmutable('now', new DateTimeZone(WEATHER_TZ));
    $forecastHorizon = $now->modify('+' . (WEATHER_FORECAST_DAYS - 1) . ' days')->format('Y-m-d\T23:00');
    $recentCutoff = $now->modify('-' . (WEATHER_PAST_DAYS - 1) . ' days')->format('Y-m-d\T00:00');
    $nowKey = $now->format('Y-m-d\TH:00');

    $needForecastApi = [];
    $needArchive = [];
    foreach (array_unique($datetimes) as $dt) {
        $entry = $cache['games'][$dt] ?? null;
        $hour = weather_hour_key($dt);
        if ($hour === null || !empty($entry['final'])) {
            continue;
        }
        if ($hour < $nowKey) {
            // Played (or at least kicked off) — lock in the kickoff-hour weather.
            if ($hour >= $recentCutoff) {
                $needForecastApi[$dt] = $hour;
            } else {
                $needArchive[$dt] = $hour;
            }
        } elseif ($hour <= $forecastHorizon && (time() - (int) ($entry['fetched_at'] ?? 0)) > WEATHER_FORECAST_TTL) {
            $needForecastApi[$dt] = $hour;
        }
    }

    $cachedCount = count($cache['games']);
    if ($needForecastApi === [] && $needArchive === []) {
        return "up to date ($cachedCount games cached)";
    }
    if (time() - $cache['last_attempt_at'] < WEATHER_RETRY_AFTER) {
        $wait = (int) ceil((WEATHER_RETRY_AFTER - (time() - $cache['last_attempt_at'])) / 60);
        return count($needForecastApi) + count($needArchive) . " game(s) due, waiting {$wait} min since the last attempt";
    }

    // Two visitors landing at once shouldn't both run the same fetch.
    $lock = @fopen(weather_cache_path() . '.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
        return 'another refresh is already running';
    }
    $cache['last_attempt_at'] = time();
    weather_save_cache($cache);

    $updated = 0;
    $failedRequests = 0;
    $store = static function (array $wanted, ?array $hourly) use (&$cache, $nowKey, &$updated, &$failedRequests): void {
        if ($hourly === null) {
            $failedRequests++;
            return;
        }
        foreach ($wanted as $dt => $hour) {
            $w = $hourly[$hour] ?? null;
            if ($w === null || $w['temp_f'] === null) {
                continue;
            }
            $cache['games'][$dt] = $w + ['final' => $hour < $nowKey, 'fetched_at' => time()];
            $updated++;
        }
    };

    if ($needForecastApi !== []) {
        $store($needForecastApi, weather_fetch_hourly('https://api.open-meteo.com/v1/forecast', [
            'hourly' => 'temperature_2m,weather_code,precipitation_probability,precipitation,wind_speed_10m',
            'past_days' => WEATHER_PAST_DAYS,
            'forecast_days' => WEATHER_FORECAST_DAYS,
        ]));
    }
    // One archive request per season-sized span: years of hourly data in a
    // single request times out, and one request per game is needlessly many.
    asort($needArchive);
    $chunk = [];
    $flush = static function () use (&$chunk, $store): void {
        if ($chunk === []) {
            return;
        }
        $hours = array_values($chunk);
        $store($chunk, weather_fetch_hourly('https://archive-api.open-meteo.com/v1/archive', [
            'hourly' => 'temperature_2m,weather_code,precipitation,wind_speed_10m',
            'start_date' => substr($hours[0], 0, 10),
            'end_date' => substr(end($hours), 0, 10),
        ]));
        $chunk = [];
    };
    foreach ($needArchive as $dt => $hour) {
        if ($chunk !== [] && strtotime(substr($hour, 0, 10)) - strtotime(substr(reset($chunk), 0, 10)) > 190 * 86400) {
            $flush();
        }
        $chunk[$dt] = $hour;
    }
    $flush();

    weather_save_cache($cache);
    flock($lock, LOCK_UN);
    fclose($lock);

    $requested = count($needForecastApi) + count($needArchive);
    return "updated $updated of $requested game(s)" . ($failedRequests > 0 ? ", $failedRequests Open-Meteo request(s) failed" : '');
}

/** Cached weather for one game, or null if there isn't any (yet). */
function weather_for_game(array $cache, string $datetime): ?array {
    return $cache['games'][$datetime] ?? null;
}

/** @return array{0:string,1:string} [emoji, label] for a WMO weather code */
function weather_code_label(?int $code): array {
    return match (true) {
        $code === null => ['', ''],
        $code === 0 => ['☀️', 'Clear'],
        $code === 1 => ['🌤️', 'Mostly clear'],
        $code === 2 => ['⛅', 'Partly cloudy'],
        $code === 3 => ['☁️', 'Overcast'],
        $code === 45, $code === 48 => ['🌫️', 'Fog'],
        $code >= 51 && $code <= 57 => ['🌦️', 'Drizzle'],
        $code >= 61 && $code <= 67 => ['🌧️', $code >= 65 ? 'Heavy rain' : 'Rain'],
        $code >= 71 && $code <= 77 => ['❄️', 'Snow'],
        $code >= 80 && $code <= 82 => ['🌦️', 'Showers'],
        $code >= 85 && $code <= 86 => ['❄️', 'Snow showers'],
        $code >= 95 => ['⛈️', 'Thunderstorms'],
        default => ['', ''],
    };
}

/** e.g. "⛅ 78°F · Partly cloudy · 20% rain" (forecast) or "🌧️ 64°F · Rain · 0.12 in" (final). */
function weather_summary(?array $w): string {
    if ($w === null || $w['temp_f'] === null) {
        return '';
    }
    [$emoji, $label] = weather_code_label($w['code']);
    $parts = [trim($emoji . ' ' . round($w['temp_f']) . '°F')];
    if ($label !== '') {
        $parts[] = $label;
    }
    if (empty($w['final']) && $w['precip_prob'] !== null && $w['precip_prob'] > 0) {
        $parts[] = $w['precip_prob'] . '% rain';
    } elseif (!empty($w['final']) && $w['precip_in'] !== null && $w['precip_in'] >= 0.01) {
        $parts[] = number_format($w['precip_in'], 2) . ' in';
    }
    if ($w['wind_mph'] !== null && $w['wind_mph'] >= 15) {
        $parts[] = round($w['wind_mph']) . ' mph wind';
    }

    return implode(' · ', $parts);
}

/** Compact form for table cells, e.g. "☀️ 94°". */
function weather_short(?array $w): string {
    if ($w === null || $w['temp_f'] === null) {
        return '';
    }

    return trim(weather_code_label($w['code'])[0] . ' ' . round($w['temp_f']) . '°');
}
