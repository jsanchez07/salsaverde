<?php

/**
 * Pulls the season schedule straight from acsasoccer.org instead of the
 * manual copy-paste flow in import_schedule_paste.php.
 *
 * The schedule page itself is a JS-rendered shell with no games in the raw
 * HTML, but it fills the table via a plain WordPress AJAX action
 * (send_schedule_table) that returns server-rendered HTML with no auth
 * required — so a normal server-side POST works.
 */

require_once __DIR__ . '/schedule_parse_lib.php';

const ACSA_SCHEDULE_AJAX_URL = 'https://www.acsasoccer.org/wp-admin/admin-ajax.php';

function fetch_acsa_schedule_html(string $seasonId, string $groupIds): ?string {
    $ch = curl_init(ACSA_SCHEDULE_AJAX_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'action' => 'send_schedule_table',
            'accessToken' => '',
            'roundId' => 0,
            'seasonId' => $seasonId,
            'timezoneOffset' => 'America/Chicago',
            'pageTake' => 200,
            'currentPage' => 1,
            'groupIds' => $groupIds,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => 'SalsaVerdeScheduleSync/1.0',
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $failed = $body === false || curl_errno($ch) !== 0;
    curl_close($ch);

    if ($failed || $status !== 200 || trim((string) $body) === '') {
        return null;
    }

    return (string) $body;
}

/**
 * @return list<array{datetime:string,opponent:string,field?:string}>
 */
function parse_acsa_schedule_html(string $html, string $ourTeam): array {
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
    libxml_clear_errors();
    $xpath = new DOMXPath($doc);

    $games = [];
    $tables = $xpath->query('//table[contains(@class,"ateamo-schedule--table-head")]');
    foreach ($tables as $table) {
        $titleNodes = $xpath->query('preceding-sibling::div[contains(@class,"schedule-title")][1]', $table);
        $dateAttr = $titleNodes->length > 0 ? $titleNodes->item(0)->getAttribute('data-schedule-date') : '';
        if ($dateAttr === '') {
            continue;
        }

        $rows = $xpath->query('.//tbody/tr', $table);
        foreach ($rows as $row) {
            $homeNode = $xpath->query('.//td[contains(@class,"ateamo-col-home")]', $row)->item(0);
            $visitorNode = $xpath->query('.//td[contains(@class,"ateamo-col-visitor")]', $row)->item(0);
            $venueNode = $xpath->query('.//td[contains(@class,"ateamo-col-venue")]', $row)->item(0);
            $resultNode = $xpath->query('.//td[contains(@class,"ateamo-col-result")]', $row)->item(0);
            if ($homeNode === null || $visitorNode === null) {
                continue;
            }

            $opponent = schedule_opponent_from_home_visitor(
                trim($homeNode->textContent),
                trim($visitorNode->textContent),
                $ourTeam
            );
            if ($opponent === null || $opponent === '') {
                continue;
            }

            // Rained-out games stay on their original date on ACSA's page —
            // no reschedule — with the result cell (normally just "vs" until
            // played) showing "RAINED OUT" instead.
            $resultText = $resultNode !== null ? trim($resultNode->textContent) : '';
            $status = stripos($resultText, 'rain') !== false ? 'rained_out' : null;

            $games[] = [
                'datetime' => $dateAttr,
                'opponent' => $opponent,
                'field' => $venueNode !== null ? schedule_clean_field($venueNode->textContent) : '',
                'status' => $status,
            ];
        }
    }

    return schedule_dedup_and_sort_games($games);
}

/**
 * @return list<array{datetime:string,opponent:string,field?:string}>
 */
function fetch_and_parse_acsa_schedule(string $seasonId, string $groupIds, string $ourTeam): array {
    $html = fetch_acsa_schedule_html($seasonId, $groupIds);
    if ($html === null) {
        return [];
    }

    return parse_acsa_schedule_html($html, $ourTeam);
}
