<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login();
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
 
    require __DIR__ . '/../dbConfig.php';
  
    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if(!$con){
        echo("Failed to connect to the database");
    }


    // Check if the form is submitted
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Retrieve and sanitize the game_id
        $game_id = mysqli_real_escape_string($con, $_POST['game_id']);

        // Delete the game entry from the database
        $sql = "DELETE FROM games WHERE game_id = '$game_id'";
        $statsSql = "DELETE FROM stats WHERE game_id = '$game_id'";

        if (mysqli_query($con, $sql)) {
            echo "Record deleted successfully";
        } else {
            echo "Error: " . $sql . "<br>" . mysqli_error($con);
        }

        if (mysqli_query($con, $statsSql)) {
            echo "Record also delete from stats successfully";
            header("Location: index.php");
            exit();
        } else {
            echo "Error: " . $statsSql . "<br>" . mysqli_error($con);
        }
    }

    mysqli_close($con);

?>