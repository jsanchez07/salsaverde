<?php

/**
 * Pulls the standings table straight from acsasoccer.org instead of
 * embedding their standings widget — that widget has no working way to
 * deep-link to a specific division via URL (verified: division_ids,
 * division_id, divisionId, groupId, groupIds in the query string are all
 * ignored, it always opens on the first division in the season). This uses
 * the same underlying WordPress AJAX action the widget itself calls, but
 * with the correct divisionId passed directly, so it can't show the wrong
 * division.
 */

const ACSA_STANDINGS_AJAX_URL = 'https://www.acsasoccer.org/wp-admin/admin-ajax.php';

function fetch_acsa_standings_html(string $seasonId, string $divisionId, string $roundId): ?string {
    $ch = curl_init(ACSA_STANDINGS_AJAX_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'action' => 'send_standings_table',
            'accessToken' => '',
            'seasonId' => $seasonId,
            'divisionId' => $divisionId,
            'roundId' => $roundId,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => 'SalsaVerdeStandingsSync/1.0',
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
 * @return list<array{rank:int,team:string,logo:string,w:int,d:int,l:int,gp:int,gf:int,ga:int,gd:int,pts:int,ppg:string,last5:list<array{result:string,label:string}>}>
 */
function parse_acsa_standings_html(string $html): array {
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
    libxml_clear_errors();
    $xpath = new DOMXPath($doc);

    $rows = [];
    $trs = $xpath->query('//tr[contains(@class,"at-row-")]');
    foreach ($trs as $tr) {
        $cell = static function (string $class) use ($xpath, $tr): string {
            $node = $xpath->query('.//td[contains(@class,"' . $class . '")]', $tr)->item(0);

            return $node !== null ? trim(preg_replace('/\s+/', ' ', $node->textContent)) : '';
        };

        $teamNode = $xpath->query('.//td[contains(@class,"at-stnd-team")]', $tr)->item(0);
        $team = '';
        $logo = '';
        if ($teamNode !== null) {
            $img = $xpath->query('.//img', $teamNode)->item(0);
            $team = $img !== null && $img->getAttribute('alt') !== ''
                ? trim($img->getAttribute('alt'))
                : trim(preg_replace('/\s+/', ' ', $teamNode->textContent));
            $logo = $img !== null ? trim($img->getAttribute('src')) : '';
        }

        if ($team === '') {
            continue;
        }

        $last5 = [];
        $last5Node = $xpath->query('.//td[contains(@class,"at-stnd-last_5")]', $tr)->item(0);
        if ($last5Node !== null) {
            $spans = $xpath->query('.//span', $last5Node);
            foreach ($spans as $span) {
                $classAttr = $span->getAttribute('class');
                if (strpos($classAttr, 'last-games-win') !== false) {
                    $result = 'win';
                } elseif (strpos($classAttr, 'last-games-draw') !== false) {
                    $result = 'draw';
                } elseif (strpos($classAttr, 'last-games-lose') !== false) {
                    $result = 'lose';
                } else {
                    continue;
                }
                $last5[] = ['result' => $result, 'label' => trim($span->textContent)];
            }
        }

        $w = (int) $cell('at-stnd-w');
        $d = (int) $cell('at-stnd-d');

        $rows[] = [
            'rank' => (int) $cell('at-stnd-nm'),
            'team' => $team,
            'logo' => $logo,
            'w' => $w,
            'd' => $d,
            'l' => (int) $cell('at-stnd-l'),
            'gp' => (int) $cell('at-stnd-gp'),
            'gf' => (int) $cell('at-stnd-gf'),
            'ga' => (int) $cell('at-stnd-ga'),
            'gd' => (int) $cell('at-stnd-gd'),
            // ACSA's table doesn't provide total points, only points-per-game
            // (ppg) — a win is 3 points, a draw is 1, a loss is 0.
            'pts' => ($w * 3) + $d,
            'ppg' => $cell('at-stnd-ppg'),
            'last5' => $last5,
        ];
    }

    return $rows;
}

/**
 * @return list<array{rank:int,team:string,logo:string,w:int,d:int,l:int,gp:int,gf:int,ga:int,gd:int,pts:int,ppg:string,last5:list<array{result:string,label:string}>}>
 */
function fetch_and_parse_acsa_standings(string $seasonId, string $divisionId, string $roundId): array {
    $html = fetch_acsa_standings_html($seasonId, $divisionId, $roundId);
    if ($html === null) {
        return [];
    }

    return parse_acsa_standings_html($html);
}

function standings_parsed_json_path(): string {
    return dirname(__DIR__) . '/data/standings_parsed.json';
}

/**
 * @param list<array{rank:int,team:string,logo:string,w:int,d:int,l:int,gp:int,gf:int,ga:int,gd:int,pts:int,ppg:string,last5:list<array{result:string,label:string}>}> $rows
 */
function save_parsed_standings(array $rows): bool {
    $path = standings_parsed_json_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $payload = [
        'imported_at' => date('c'),
        'rows' => $rows,
    ];

    return @file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/**
 * @return list<array{rank:int,team:string,logo:string,w:int,d:int,l:int,gp:int,gf:int,ga:int,gd:int,pts:int,ppg:string,last5:list<array{result:string,label:string}>}>
 */
function load_parsed_standings(): array {
    $path = standings_parsed_json_path();
    if (!is_readable($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return [];
    }
    $j = json_decode($raw, true);
    if (!is_array($j) || !isset($j['rows']) || !is_array($j['rows'])) {
        return [];
    }

    return $j['rows'];
}

/**
 * lowercase team name => crest URL, from the same synced standings data —
 * lets the schedule list show opponent crests without a second fetch.
 *
 * @return array<string,string>
 */
function load_team_logo_map(): array {
    $map = [];
    foreach (load_parsed_standings() as $row) {
        $team = trim((string) ($row['team'] ?? ''));
        $logo = trim((string) ($row['logo'] ?? ''));
        if ($team !== '' && $logo !== '') {
            $map[strtolower($team)] = $logo;
        }
    }

    return $map;
}
