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
    // Retrieve and sanitize form inputs
    $statId = mysqli_real_escape_string($con, $_POST['stat_id']);
    $gameStat = mysqli_real_escape_string($con, $_POST['game_stat']);    
    $playerStat = mysqli_real_escape_string($con, $_POST['player_stat']);
    $stat = mysqli_real_escape_string($con, $_POST['stat']);
    $assistedBy = mysqli_real_escape_string($con, $_POST['assisted_by']);

    // Combine date and time into a single datetime value
    echo "statID: ".$statId."<br>";
    echo "gameStat: ".$gameStat."<br>";
    echo "playerStat: ".$playerStat."<br>";
    echo "stat: ".$stat."<br>";
    echo "assistedBy: ".$assistedBy."<br>";

    // Retrieve Players from database
    $playersQuery = "SELECT player_id, player_name, total_goals, total_assists, total_yellow_cards, total_red_cards from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);
    $players = array();
    while($row = mysqli_fetch_assoc($playersResult)) {
        $players[] = (object) $row;
    }

    echo "<pre>";
    print_r($players);
    echo "</pre>";




    // Retrieve Games from database
    $gamesQuery = "SELECT game_id, date from games ORDER BY date";
    $gamesResult = mysqli_query($con, $gamesQuery);
    $numGames = mysqli_num_rows($gamesResult);
    $games = array();
    while($row = mysqli_fetch_assoc($gamesResult)) {
        $games[$row['game_id']] = $row['date'];
    }

    // Update data in the database
    //$sql = "UPDATE games SET date='$datetime', result='$result', our_score='$our_score', their_score='$their_score', field='$field' WHERE game_id='$game_id'";

    if (mysqli_query($con, $sql)) {
        // Redirect back to the admin page after successful update
        //header("Location: admin.php");
        //exit();
    } else {
        echo "<pre>";
        echo "Error: " . $sql . "<br>" . mysqli_error($con);
        echo "</pre>";
    }
}

mysqli_close($con);
?>