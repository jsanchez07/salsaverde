<?php
/**
 * Optional next-match source: data/schedule_next_override.json
 *
 * Browsers cannot read cross-origin iframes (your league schedule embed).
 * The league schedule page is also mostly empty in raw HTML—games load in JS—
 * so PHP cannot reliably scrape it either. This file lets you mirror the next
 * game from the iframe (copy date/opponent) without adding it to the DB.
 *
 * JSON shape: opponent (required), datetime or date (required), field (optional).
 */

function schedule_override_json_path(): string {
    return __DIR__ . '/data/schedule_next_override.json';
}

/** @return array{opponent:string,date:string,field:string,game_id:string,source:string}|null */
function load_schedule_next_override(): ?array {
    $path = schedule_override_json_path();
    if (!is_readable($path)) {
        return null;
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return null;
    }
    $j = json_decode($raw, true);
    if (!is_array($j) || empty($j['opponent'])) {
        return null;
    }
    $opponent = trim((string) $j['opponent']);
    $dtRaw = $j['datetime'] ?? $j['date'] ?? '';
    if ($dtRaw === '') {
        return null;
    }
    $ts = strtotime((string) $dtRaw);
    if ($ts === false) {
        return null;
    }
    if ($ts <= time()) {
        return null;
    }
    $field = isset($j['field']) ? (string) $j['field'] : '';

    return [
        'game_id' => 'override-json',
        'opponent' => $opponent,
        'date' => date('Y-m-d H:i:s', $ts),
        'field' => $field,
        'source' => 'override',
    ];
}
