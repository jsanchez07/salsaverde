<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salsa Verde Statistics</title>
    <link rel="stylesheet" href="styles.css">'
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

    $playersQuery = "SELECT player_id, player_name, total_goals, total_assists, total_yellow_cards, total_red_cards from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);

    ?>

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
            
            <?php
            echo "<table border = '1'>";
            echo "<tr>";
            echo "<th>Game ID</th>";
            echo "<th>Date</th>";
            echo "<th>Result</th>";
            echo "<th>Our Score</th>";
            echo "<th>Their Score</th>";
            echo "<th>Field</th>";
            echo "</tr>";
            while($row = mysqli_fetch_assoc($gamesResult)) {
                echo "<tr>";
                echo "<td>".$row['game_id']."</td>";
                echo "<td>".$row['date']."</td>";
                echo "<td>".$row['result']."</td>";
                echo "<td>".$row['our_score']."</td>";
                echo "<td>".$row['their_score']."</td>";
                echo "<td>".$row['field']."</td>";
                echo "</tr>";
            }
            echo "</table>";

            echo "<table border = '1'>";
            echo "<tr>";
            echo "<th>Player ID</th>";
            echo "<th>Player Name</th>";
            echo "<th>Total Goals</th>";
            echo "<th>Total Assists</th>";
            echo "<th>Total Yellow Cards</th>";
            echo "<th>Total Red Cards</th>";
            echo "</tr>";
            while($row = mysqli_fetch_assoc($playersResult)) {
                echo "<tr>";
                echo "<td>".$row['player_id']."</td>";
                echo "<td>".$row['player_name']."</td>";
                echo "<td>".$row['total_goals']."</td>";
                echo "<td>".$row['total_assists']."</td>";
                echo "<td>".$row['total_yellow_cards']."</td>";
                echo "<td>".$row['total_red_cards']."</td>";
                echo "</tr>";
            }
            echo "</table>";




            ?>
        </section>
    </main>
</body>
</html>