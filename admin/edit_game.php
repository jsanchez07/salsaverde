<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login();
error_reporting(E_ALL);
ini_set('display_errors', 'on');

require __DIR__ . '/../dbConfig.php';
require_once __DIR__ . '/../lib/games_lib.php';

$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if (!$con) {
    die("Failed to connect to the database: " . mysqli_connect_error());
}

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize form inputs
    $game_id = mysqli_real_escape_string($con, $_POST['game_id']);
    $date = mysqli_real_escape_string($con, $_POST['date']);
    $time = mysqli_real_escape_string($con, $_POST['time']);
    //$result = mysqli_real_escape_string($con, $_POST['result']);
    $our_score = mysqli_real_escape_string($con, $_POST['our_score']);
    $their_score = mysqli_real_escape_string($con, $_POST['their_score']);
    $field = mysqli_real_escape_string($con, $_POST['field']);
    $opponent = mysqli_real_escape_string($con, $_POST['opponent']);

    // Combine date and time into a single datetime value
    $datetime = $date . ' ' . $time;

    if ($our_score > $their_score) {
        $result = '3';
    } elseif ($our_score < $their_score) {
        $result = '0';
    } else {
        $result = '1';
    }

    $forfeit = !empty($_POST['forfeit']) ? 1 : 0;
    if ($forfeit && !games_has_forfeit_column($con)) {
        die('Forfeits need a one-time database update first: run migrations/003_games_forfeit.sql in phpMyAdmin, then save the game again.');
    }
    $forfeitSet = games_has_forfeit_column($con) ? ", forfeit=$forfeit" : '';

    // Update data in the database
    $sql = "UPDATE games SET date='$datetime', result='$result', our_score='$our_score', their_score='$their_score', field='$field', opponent='$opponent'$forfeitSet WHERE game_id='$game_id'";

    if (mysqli_query($con, $sql)) {
        // Redirect back to the admin page after successful update
        header("Location: index.php");
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . mysqli_error($con);
    }
}

mysqli_close($con);
?>