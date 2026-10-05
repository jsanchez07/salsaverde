<?php
require dirname(__DIR__) . '/dbConfig.php';
require_once dirname(__DIR__) . '/lib/lineup_attendance_lib.php';
require_once dirname(__DIR__) . '/lib/lineup_insights_lib.php';

header('Content-Type: text/html; charset=UTF-8');

$season = (string) ($_GET['season'] ?? 'all');
if ($season !== 'all' && lineup_attendance_season_bounds($season) === null) {
    http_response_code(400);
    echo '<p class="insight-card__body">Unknown season.</p>';
    exit;
}

$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if (!$con) {
    http_response_code(500);
    echo '<p class="insight-card__body">Couldn\'t reach the database.</p>';
    exit;
}

echo lineup_attendance_stats_cards_html($con, $season);
mysqli_close($con);
