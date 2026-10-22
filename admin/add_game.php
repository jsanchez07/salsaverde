<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login();
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
    require __DIR__ . '/../dbConfig.php';
    require_once __DIR__ . '/../lib/games_lib.php';
  
    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if(!$con){
        echo("Failed to connect to the database");
    }

    // Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize form inputs
    $game_id = mysqli_real_escape_string($con, $_POST['game_id']);
    $date = mysqli_real_escape_string($con, $_POST['date']);
    $time = mysqli_real_escape_string($con, $_POST['time']);
    $opponent = mysqli_real_escape_string($con, $_POST['opponent']);
    //$result = mysqli_real_escape_string($con, $_POST['result']);
    $our_score = mysqli_real_escape_string($con, $_POST['our_score']);
    $their_score = mysqli_real_escape_string($con, $_POST['their_score']);
    $field = mysqli_real_escape_string($con, $_POST['field']);

    // Combine date and time into a single datetime value
    $datetime = $date . ' ' . $time;

    if ($our_score > $their_score) {
        $result = '3';
    } elseif ($our_score < $their_score) {
        $result = '0';
    } else {
        $result = '1';
    }
  
    // Forfeit: enter the league's score (e.g. 2-0) and tick the box.
    $forfeit = !empty($_POST['forfeit']) ? 1 : 0;
    if ($forfeit && !games_has_forfeit_column($con)) {
        die('Forfeits need a one-time database update first: run migrations/003_games_forfeit.sql in phpMyAdmin, then add the game again.');
    }
    $forfeitCol = games_has_forfeit_column($con) ? ', forfeit' : '';
    $forfeitVal = games_has_forfeit_column($con) ? ", $forfeit" : '';

    // Insert data into the database
    $sql = "INSERT INTO games (game_id, date, result, our_score, their_score, field, opponent$forfeitCol) 
            VALUES ('$game_id', '$datetime', '$result', '$our_score', '$their_score', '$field', '$opponent'$forfeitVal)";

    if (mysqli_query($con, $sql)) {
        header("Location: index.php");
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . mysqli_error($con);
    }
}

mysqli_close($con);

    ?>