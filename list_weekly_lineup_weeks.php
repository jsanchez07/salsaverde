<?php
header('Content-Type: application/json');
require_once __DIR__ . '/lib/weekly_lineup_lib.php';

$weeks = weekly_lineup_all_weeks();
foreach ($weeks as &$w) {
    $w['has_lineup'] = is_readable(weekly_lineup_file_path($w['week_key']));
}
unset($w);

echo json_encode($weeks);
