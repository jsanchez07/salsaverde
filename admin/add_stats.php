<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login();
error_reporting(E_ALL);
ini_set('display_errors', 'on');

require __DIR__ . '/../dbConfig.php';

$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if (!$con) {
    die("Failed to connect to the database: " . mysqli_connect_error());
}
//echo "<pre>";
//print_r($_POST);
//echo "</pre>";

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize form inputs
    $statId = mysqli_real_escape_string($con, $_POST['stat_id']);
    $gameStat = mysqli_real_escape_string($con, $_POST['game_stat']);    
    $playerStat = mysqli_real_escape_string($con, $_POST['player_stat']);
    $stat = mysqli_real_escape_string($con, $_POST['stat']);
    $assistedBy = mysqli_real_escape_string($con, $_POST['assisted_by']);
    $saves = mysqli_real_escape_string($con, $_POST['goalkeeper_saves']);

    // Combine date and time into a single datetime value
    
    echo "statID: ".$statId."<br>";
    echo "gameStat: ".$gameStat."<br>";
    echo "playerStat: ".$playerStat."<br>";
    echo "stat: ".$stat."<br>";
    echo "assistedBy: ".$assistedBy."<br>";
    echo "saves: ".$saves."<br>";

    // Retrieve Players from database
    $playersQuery = "SELECT player_id, player_name, status from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);
    $players = array();
    while($row = mysqli_fetch_assoc($playersResult)) {
        $players[] = (object) $row;
    }

    //echo "<pre>";
    //print_r($players);
   // echo "</pre>";

    // Retrieve Games from database
    $gamesQuery = "SELECT game_id, date from games ORDER BY date";
    $gamesResult = mysqli_query($con, $gamesQuery);
    $numGames = mysqli_num_rows($gamesResult);
    $games = array();
    while($row = mysqli_fetch_assoc($gamesResult)) {
        $games[$row['game_id']] = $row['date'];
    }

    // Update data in the database
    if($stat === '1') {
        $sql = "INSERT INTO stats (stat_id, game_id, player_id, type_of_stat, assisted_by_player_id, entered_at) VALUES ('$statId', '$gameStat', '$playerStat', '$stat', '$assistedBy', NOW(6))";
    } 
    else if($stat === '5') {
        for($i = 0; $i < $saves; $i++) {
            $statId = generateRandomString();
            echo "in the loop";
            $microOffset = (int) $i * 1000;
            echo "INSERT INTO stats (stat_id, game_id, player_id, type_of_stat, assisted_by_player_id, entered_at) VALUES ('$statId', '$gameStat', '$playerStat', '$stat', '0', DATE_ADD(NOW(6), INTERVAL $microOffset MICROSECOND))<br>";
            $sql = "INSERT INTO stats (stat_id, game_id, player_id, type_of_stat, assisted_by_player_id, entered_at) VALUES ('$statId', '$gameStat', '$playerStat', '$stat', '0', DATE_ADD(NOW(6), INTERVAL $microOffset MICROSECOND))";
            if(mysqli_query($con, $sql)) {
                echo "New record created successfully"; 
            } else {
                echo "Error: " . $sql . "<br>" . mysqli_error($con);
            }
        }
        header("Location: index.php");
        exit();
    }    
    else {
        $sql = "INSERT INTO stats (stat_id, game_id, player_id, type_of_stat, assisted_by_player_id, entered_at) VALUES ('$statId', '$gameStat', '$playerStat', '$stat', '0', NOW(6))";
    }
    if (mysqli_query($con, $sql)) {
        // Redirect back to the admin page after successful update
        echo "New record created successfully"; 
        header("Location: index.php");
        exit();
    } else {
        /*echo "<pre>";
        echo "Error: " . $sql . "<br>" . mysqli_error($con);
        echo "</pre>";
        */
    }
}

function generateRandomString($length = 12) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

mysqli_close($con);
?>