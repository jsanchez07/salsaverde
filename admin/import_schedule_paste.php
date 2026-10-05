<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login();
/**
 * POST: schedule_paste (textarea), our_team (optional), require_our_team (checkbox optional)
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../lib/schedule_parse_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$raw = isset($_POST['schedule_paste']) ? (string) $_POST['schedule_paste'] : '';
$ourTeam = isset($_POST['our_team']) ? trim((string) $_POST['our_team']) : 'Salsa Verde';
$requireOurTeam = empty($_POST['all_lines']);

$y = isset($_POST['schedule_base_year']) ? (int) trim((string) $_POST['schedule_base_year']) : 0;
$scheduleBaseYear = ($y >= 2000 && $y <= 2100) ? $y : null;

$firstBlock = isset($_POST['schedule_first_block_date']) ? trim((string) $_POST['schedule_first_block_date']) : '';
$firstBlockDateYmd = preg_match('/^\d{4}-\d{2}-\d{2}$/', $firstBlock) ? $firstBlock : null;

$schedHash = '#admin-schedule-import';

if (trim($raw) === '') {
    header('Location: index.php?schedule_import=empty' . $schedHash);
    exit;
}

$games = parse_schedule_paste($raw, $ourTeam, $requireOurTeam, $scheduleBaseYear, $firstBlockDateYmd);

if ($games === []) {
    header('Location: index.php?schedule_import=no_rows' . $schedHash);
    exit;
}

if (!save_parsed_schedule_games($games)) {
    header('Location: index.php?schedule_import=write_fail' . $schedHash);
    exit;
}

header('Location: index.php?schedule_import=ok&count=' . count($games) . $schedHash);
exit;
