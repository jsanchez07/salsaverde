<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salsa Verde Statistics</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="others.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="scripts.js"></script>
    <script src="statistics.js"></script>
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

    // Fetch unique years from the games table
    $yearsQuery = "SELECT DISTINCT YEAR(date) as game_year FROM games ORDER BY game_year";
    $yearsResult = mysqli_query($con, $yearsQuery);
    $years = [];
    while ($yearRow = mysqli_fetch_assoc($yearsResult)) {
        $years[] = $yearRow['game_year'];
    }

    //games Query
    $gamesQuery = "SELECT game_id, date, result, our_score, their_score, field from games ORDER BY date";
    $gamesResult = mysqli_query($con, $gamesQuery);
    $numGames = mysqli_num_rows($gamesResult);

    //players Query
    $playersQuery = "SELECT player_id, player_name from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);

    //ALL stats Query
    $statsAllQuery =    "SELECT g.stat_id, g.player_name, g.game_id, g.date, g.type_of_stat, t.player_name AS assist_player_name
                                FROM (
                                    SELECT stats.stat_id, players.player_name, games.date, games.game_id, stats.type_of_stat, stats.assisted_by_player_id
                                    FROM stats 
                                    LEFT OUTER JOIN players ON (players.player_id = stats.player_id) 
                                    LEFT OUTER JOIN games ON (stats.game_id = games.game_id)
                                    WHERE players.status != '0'
                                    )
                                    AS g
                                LEFT OUTER JOIN players AS t ON g.assisted_by_player_id = t.player_id
                                ORDER BY g.date";
    $statsAllResult = mysqli_query($con, $statsAllQuery);

    //Query for Best Connection
    $bestConnectionQuery = "SELECT 
                                stats.player_id,
                                player.player_name AS player_name,
                                stats.assisted_by_player_id,
                                assist_player.player_name AS assist_player_name,
                                COUNT(*) AS assist_count
                            FROM 
                                stats
                            LEFT JOIN 
                                players AS player ON stats.player_id = player.player_id
                            LEFT JOIN 
                                players AS assist_player ON stats.assisted_by_player_id = assist_player.player_id
                            WHERE 
                                stats.type_of_stat = '1'
                                AND stats.assisted_by_player_id != '0'
                            GROUP BY 
                                stats.player_id, 
                                player.player_name,
                                stats.assisted_by_player_id, 
                                assist_player.player_name
                            ORDER BY 
                                assist_count DESC;";
    $bestConnectionResult = mysqli_query($con, $bestConnectionQuery);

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
    $gamesJson = json_encode($gamesData);

    // Function to check if there are games in a given season
    function hasGamesInSeason($year, $season) {
        global $con;
        if ($season == 'spring') {
            $startDate = "$year-01-01";
            $endDate = "$year-06-30";
        } else if ($season == 'fall') {
            $startDate = "$year-08-01";
            $endDate = "$year-12-31";
        } else {
            return false;
        }
        $query = "SELECT COUNT(*) as game_count FROM games WHERE date BETWEEN '$startDate' AND '$endDate'";
        $result = mysqli_query($con, $query);
        $row = mysqli_fetch_assoc($result);
        return $row['game_count'] > 0;
    }
    ?>
    <script>
        var gamesData = <?php echo $gamesJson; ?>;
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

            <div id="games-filter-container"  class="list-filter">
                <label for="games-filter">Games Results by Season:</label>
                <select id="games-filter">
                    <option value="all">All Seasons</option>
                    <?php
                    foreach ($years as $year) {
                        if (hasGamesInSeason($year, 'spring')) {
                            echo "<option value='spring-$year'>Spring $year</option>";
                        }
                        if (hasGamesInSeason($year, 'fall')) {
                            echo "<option value='fall-$year'>Fall $year</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            <div id="games-container">
                <div id="games-data-table-container">
                    <table id="games-data">
                        <tr>
                            <th>Date</th>
                            <th>Result</th>
                            <th>Our Score</th>
                            <th>Their Score</th>
                            <th>Field</th>
                        </tr>
                    </table>
                </div>
                <!-- Canvas for Line Chart -->
                <div id="line-chart-container">
                    <canvas id="game-stats-line-chart" style="min-height: 400px; min-width: 300px;"></canvas>
                </div>
            </div>
                <div id="season-filter-container"  class="list-filter">
                    <label for="season-filter">Player Stats by Season:</label>
                    <select id="season-filter">
                        <option value="all">All Seasons</option>
                        <?php
                        foreach ($years as $year) {
                            if (hasGamesInSeason($year, 'spring')) {
                                echo "<option value='spring-$year'>Spring $year</option>";
                            }
                            if (hasGamesInSeason($year, 'fall')) {
                                echo "<option value='fall-$year'>Fall $year</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div id="all-stats-filter-container" class="big-container">
                    <div id="stats-and-first-chart">
                        <div id="player-total-stats-container">
                            <table id="player-total-stats">
                                <tr cellspacing="1">
                                    <th>Player Name</th>
                                    <th>Goals</th>
                                    <th>Assists</th>
                                    <th>Yellow Cards</th>
                                    <th>Red Cards</th>
                                </tr>
                            </table>
                        </div>
                    <!-- Canvas for all charts Chart -->
                        <div id="goal-chart-container" class="chart-container">
                            <canvas id="player-goals-chart"></canvas>
                        </div>
                    </div>
                    <div id="assists-and-yellow-cards-chart">
                        <div id="assist-chart-container" class="chart-container">
                            <canvas id="player-assists-chart"></canvas>
                        </div>
                        <div id="yellow-card-chart-container" class="chart-container">
                            <canvas id="player-yellow-cards-chart"></canvas>
                    </div>
                </div>
            <div id="best-connection-container">
                <h2>Best Connection</h2>
        </section>
    </main>
</body>
</html>