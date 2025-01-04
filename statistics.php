<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salsa Verde Statistics</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="others.css">
    <script src="scripts.js"></script>
</head>
<?php
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
    require('dbConfig.php');
  
    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if(!$con){
        echo("Failed to connect to the database");
    }

    $gamesQuery = "SELECT game_id, date, result, our_score, their_score, field from games ORDER BY date";
    $gamesResult = mysqli_query($con, $gamesQuery);
    $numGames = mysqli_num_rows($gamesResult);

    $playersQuery = "SELECT player_id, player_name from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);

    $statsAllQuery =    "SELECT g.stat_id, g.player_name, g.date, g.type_of_stat, t.player_name AS assist_player_name
                                FROM (
                                    SELECT stats.stat_id, players.player_name, games.date, stats.type_of_stat, stats.assisted_by_player_id
                                    FROM stats 
                                    LEFT OUTER JOIN players ON (players.player_id = stats.player_id) 
                                    LEFT OUTER JOIN games ON (stats.game_id = games.game_id)
                                    WHERE players.status != '0'
                                    )
                                    AS g
                                LEFT OUTER JOIN players AS t ON g.assisted_by_player_id = t.player_id
                                ORDER BY g.date";
    $statsAllResult = mysqli_query($con, $statsAllQuery);

    //Put games data into an array
    $gamesData = array();
    while ($row = mysqli_fetch_assoc($gamesResult)) {
        $gamesData[] = $row;
    }

    // Fetch the results into an array
    $statsData = array();
    while ($row = mysqli_fetch_assoc($statsAllResult)) {
        $statsData[] = $row;
    }

    // Convert the results into a JSON object
    $statsJson = json_encode($statsData);
    ?>
    <script>
        var gamesData = <?php echo json_encode($gamesData); ?>;
        var statsData = <?php echo $statsJson; ?>;
        console.log(gamesData);
        console.log(statsData);
    </script>

<body>
    <nav class="side-menu">
        <img src="images/logo.png" alt="Salsa Verde Soccer Team Logo" class="logo">
        <div class="hamburger" onclick="toggleMenu()">&#9776;</div>
        <div class="menu-items">
            <a href="index.html#home">Home</a>
            <a href="index.html#about">About</a>
            <a href="index.html#schedule">Schedule</a>
            <a href="index.html#gallery">Gallery</a>
            <a href="standings.html">Standings</a>
            <a href="roster.html">Roster</a>
            <a href="statistics.html">Statistics</a>
            <a href="contact.html">Resources</a>
        </div>
    </nav>
    <main>
        <section id="statistics">
            <div class="section-header">
            <h1>STATS</h1>
            </div>

            <table border = '1'>
                <tr>
                    <th>Date</th>
                    <th>Result</th>
                    <th>Our Score</th>
                    <th>Their Score</th>
                    <th>Field</th>
                </tr>
            <?php
            while($row = mysqli_fetch_assoc($gamesResult)) {
                echo "<tr>";
               
                echo "<td>".$row['date']."</td>";
                echo "<td>".$row['result']."</td>";
                echo "<td>".$row['our_score']."</td>";
                echo "<td>".$row['their_score']."</td>";
                echo "<td>".$row['field']."</td>";
                echo "</tr>";
            }
            ?>
            </table>";

            <table border = '1'>";
            <tr>
                <th>Player Name</th>
                <th>Total Goals</th>
                <th>Total Assists</th>
                <th>Total Yellow Cards</th>
                <th>Total Red Cards</th>
            </tr>
            <?php
            while($row = mysqli_fetch_assoc($playersResult)) {
                echo "<tr>";    
                echo "<td>".$row['player_name']."</td>";
                echo "<td>".$row['total_goals']."</td>";
                echo "<td>".$row['total_assists']."</td>";
                echo "<td>".$row['total_yellow_cards']."</td>";
                echo "<td>".$row['total_red_cards']."</td>";
                echo "</tr>";
            }
            ?>
            </table>

        </section>
    </main>
</body>
</html>