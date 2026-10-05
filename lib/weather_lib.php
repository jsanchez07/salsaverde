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
 * Pages only ever read the cache. Fetching happens in cron_refresh_weather.php
 * (cron) — a full backfill takes a while, far too long to hold up a page.
 */

// Onion Creek Soccer Complex ("OCSC" fields), Austin — every game is there
// or close enough that the weather's the same.
const WEATHER_LAT = 30.1752;
const WEATHER_LON = -97.7399;
const WEATHER_TZ = 'America/Chicago';

const WEATHER_FORECAST_DAYS = 16;
// Forecasts average these three models instead of trusting one: they can
// disagree a lot (e.g. 22% vs 64% vs 68% rain for the same hour), and the
// American model alone tended to run dry next to weather.com.
const WEATHER_FORECAST_MODELS = ['gfs_seamless', 'ecmwf_ifs025', 'icon_seamless'];
// How far back "rain before the game" looks (shown on rained-out games).
const WEATHER_RAIN_BEFORE_HOURS = 72;
const WEATHER_PAST_DAYS = 92;

function weather_cache_path(): string {
    return dirname(__DIR__) . '/data/game_weather.json';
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
 * Hourly values from Open-Meteo. With $params['models'] set to several
 * models, each value is the average across them (ignoring any model with no
 * data for that hour), and the weather code is the one most of them agree
 * on — ties go to the wetter/stormier code, so two dry models and one
 * showery one don't erase a real chance of rain.
 *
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
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 5,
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

    // One model: plain keys ("temperature_2m"). Several: suffixed ("temperature_2m_gfs_seamless").
    $models = isset($params['models']) ? explode(',', (string) $params['models']) : [];
    $suffixes = count($models) > 1 ? array_map(static fn($m) => '_' . $m, $models) : [''];
    $values = static function (string $var, int $i) use ($h, $suffixes): array {
        $vals = [];
        foreach ($suffixes as $sfx) {
            if (isset($h[$var . $sfx][$i])) {
                $vals[] = (float) $h[$var . $sfx][$i];
            }
        }

        return $vals;
    };
    $avg = static fn(array $vals) => $vals === [] ? null : array_sum($vals) / count($vals);

    $out = [];
    foreach ($h['time'] as $i => $time) {
        $codes = array_map('intval', $values('weather_code', $i));
        $code = null;
        if ($codes !== []) {
            $counts = array_count_values($codes);
            arsort($counts);
            $top = max($counts);
            $code = max(array_keys(array_filter($counts, static fn($c) => $c === $top)));
        }
        $prob = $avg($values('precipitation_probability', $i));
        $out[$time] = [
            'temp_f' => $avg($values('temperature_2m', $i)),
            'code' => $code,
            'precip_prob' => $prob === null ? null : (int) round($prob),
            'precip_in' => $avg($values('precipitation', $i)),
            'wind_mph' => $avg($values('wind_speed_10m', $i)),
        ];
    }

    return $out;
}

/** Total rain (inches) in the WEATHER_RAIN_BEFORE_HOURS before $hour, or null if that data isn't in $hourly. */
function weather_rain_before(array $hourly, string $hour): ?float {
    $start = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $hour, new DateTimeZone(WEATHER_TZ));
    if ($start === false) {
        return null;
    }
    $total = 0.0;
    $seen = 0;
    for ($k = 1; $k <= WEATHER_RAIN_BEFORE_HOURS; $k++) {
        $key = $start->modify("-$k hours")->format('Y-m-d\TH:00');
        if (isset($hourly[$key]['precip_in'])) {
            $total += $hourly[$key]['precip_in'];
            $seen++;
        }
    }

    return $seen < WEATHER_RAIN_BEFORE_HOURS / 2 ? null : round($total, 2);
}

/**
 * Brings the cache up to date for these game datetimes: a fresh forecast for
 * every upcoming game in Open-Meteo's range (every run — the cron schedule
 * decides how often), and final weather for any game whose kickoff has
 * passed but isn't locked in yet. A failed request just leaves the old data
 * in place until the next run.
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
        } elseif ($hour <= $forecastHorizon) {
            $needForecastApi[$dt] = $hour;
        }
    }

    $cachedCount = count($cache['games']);
    if ($needForecastApi === [] && $needArchive === []) {
        return "up to date ($cachedCount games cached)";
    }
    // Two runs overlapping (a slow backfill still going when the next cron
    // fires) shouldn't both fetch and overwrite each other.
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
            $cache['games'][$dt] = $w + [
                'rain_before_in' => weather_rain_before($hourly, $hour),
                'final' => $hour < $nowKey,
                'fetched_at' => time(),
            ];
            $updated++;
        }
    };

    if ($needForecastApi !== []) {
        $store($needForecastApi, weather_fetch_hourly('https://api.open-meteo.com/v1/forecast', [
            'hourly' => 'temperature_2m,weather_code,precipitation_probability,precipitation,wind_speed_10m',
            'past_days' => WEATHER_PAST_DAYS,
            'forecast_days' => WEATHER_FORECAST_DAYS,
            'models' => implode(',', WEATHER_FORECAST_MODELS),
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
            // A few days early, so the rain before the first game is in range too.
            'start_date' => date('Y-m-d', strtotime(substr($hours[0], 0, 10) . ' -' . (int) ceil(WEATHER_RAIN_BEFORE_HOURS / 24) . ' days')),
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

/**
 * e.g. "🌧️ 3.14 in of rain in the 3 days before" — for rained-out games,
 * where the kickoff forecast alone doesn't explain why (fields close because
 * the ground is soaked, not because it's raining at kickoff).
 */
function weather_rain_before_summary(?array $w): string {
    $in = $w['rain_before_in'] ?? null;
    if ($in === null || $in < 0.1) {
        return '';
    }

    return '🌧️ ' . number_format($in, 2) . ' in of rain in the ' . (WEATHER_RAIN_BEFORE_HOURS / 24) . ' days before';
}

/**
 * Log text for the next game that hasn't kicked off, e.g.
 * "Sat 10/3 8:00 AM vs The Vicious Turtles: 🌦️ 74°F · Showers · 51% rain · 3.87 in rain in prior 3 days".
 *
 * @param list<array<string,mixed>> $schedule rows with datetime + opponent
 */
function weather_next_game_log(array $schedule): string {
    $cache = weather_load_cache();
    $nowStr = (new DateTimeImmutable('now', new DateTimeZone(WEATHER_TZ)))->format('Y-m-d H:i:s');
    usort($schedule, static fn($a, $b) => strcmp((string) ($a['datetime'] ?? ''), (string) ($b['datetime'] ?? '')));
    foreach ($schedule as $g) {
        $dt = (string) ($g['datetime'] ?? '');
        if ($dt <= $nowStr) {
            continue;
        }
        $w = weather_for_game($cache, $dt);
        $label = date('D n/j g:i A', strtotime($dt)) . ' vs ' . ($g['opponent'] ?? '?');
        if ($w === null) {
            return $label . ': no forecast yet (more than ' . WEATHER_FORECAST_DAYS . ' days out)';
        }
        $rain = $w['rain_before_in'] ?? null;

        return $label . ': ' . weather_summary($w)
            . ($rain !== null ? ' · ' . number_format($rain, 2) . ' in rain in prior ' . (WEATHER_RAIN_BEFORE_HOURS / 24) . ' days' : '');
    }

    return 'no upcoming games on the schedule';
}
