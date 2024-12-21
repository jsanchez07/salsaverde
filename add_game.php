<?php
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
    require('dbConfig.php');
  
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
    /*
    echo '<br>game_id'.$game_id."<br>";
    echo 'datetime'.$datetime."<br>";
    echo 'result'.$result."<br>";
    echo 'our_score'.$our_score."<br>";
    echo 'their_score'.$their_score."<br>";
    echo 'field'.$field;
    */

    // Insert data into the database
    $sql = "INSERT INTO games (game_id, date, result, our_score, their_score, field) VALUES ('$game_id', '$datetime', '$result', '$our_score', '$their_score', '$field')";

    if (mysqli_query($con, $sql)) {
        header("Location: admin.php");
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . mysqli_error($con);
    }
}

mysqli_close($con);

    ?>