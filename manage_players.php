<?php
error_reporting(E_ALL);
ini_set('display_errors', 'on');

require('dbConfig.php');

$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if (!$con) {
    die("Failed to connect to the database: " . mysqli_connect_error());
}

echo "<pre>";
print_r($_POST);
echo "</pre>";

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if(isset($_POST['add-player'])) {
        $newPlayerId = mysqli_real_escape_string($con, $_POST['new-player-id']);
        $newPlayerName = mysqli_real_escape_string($con, $_POST['new-player-name']);
        
        $addSql = "INSERT INTO players (player_id, player_name, status) VALUES ('$newPlayerId', '$newPlayerName', '1')";
        if (mysqli_query($con, $sql)) {
            // Redirect back to the admin page after successful update
            header("Location: admin.php");
            exit();
        } else {
            echo "Error: " . $sql . "<br>" . mysqli_error($con);
        }
    }
    else if(isset($_POST['delete-player'])) {
        $deletePlayerId = mysqli_real_escape_string($con, $_POST['delete-player-id']);

        $removeSql = "UPDATE players SET status='0' WHERE player_id='$deletePlayerId'";
        if (mysqli_query($con, $sql)) {
            // Redirect back to the admin page after successful update
            header("Location: admin.php");
            exit();
        } else {
            echo "Error: " . $sql . "<br>" . mysqli_error($con);
        }
    }
    // Retrieve and sanitize form inputs
    //$game_id = mysqli_real_escape_string($con, $_POST['game_id']);
    //$date = mysqli_real_escape_string($con, $_POST['date']);
    //$time = mysqli_real_escape_string($con, $_POST['time']);
    //$result = mysqli_real_escape_string($con, $_POST['result']);
    //$our_score = mysqli_real_escape_string($con, $_POST['our_score']);
    //$their_score = mysqli_real_escape_string($con, $_POST['their_score']);
    //$field = mysqli_real_escape_string($con, $_POST['field']);

    // Update data in the database
    //$sql = "UPDATE games SET date='$datetime', result='$result', our_score='$our_score', their_score='$their_score', field='$field' WHERE game_id='$game_id'";

    //if (mysqli_query($con, $sql)) {
        // Redirect back to the admin page after successful update
        //header("Location: admin.php");
        //exit();
    //} else {
        //echo "Error: " . $sql . "<br>" . mysqli_error($con);
   // }
}

mysqli_close($con);
?>