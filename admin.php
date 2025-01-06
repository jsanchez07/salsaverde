<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=0.87">
    <title>Admin - Salsa Verde Soccer Team</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="others.css">
    <script src="scripts.js" defer></script>

    <?php
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
    require('dbConfig.php');
  
    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if(!$con){
        echo("Failed to connect to the database");
    }


    $gamesQuery = "SELECT game_id, date, result, our_score, their_score, field from games ORDER BY date DESC";
    $gamesResult = mysqli_query($con, $gamesQuery);
    $numGames = mysqli_num_rows($gamesResult);

    $playersQuery = "SELECT player_id, player_name from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);

    ?>
</head>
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
        <section id="admin">
            <div class="section-header">
                <h1>ADMIN</h1>
            </div>
            <div id="add-player-stats-form-header">
                <h2>Add a Game</h2>
            </div>
            <div id="add-game-form">
                <form id="add-game" action="add_game.php" method="post">
                    <input type="hidden" id="game_id" name="game_id">

                    <label for="date">Date:</label>
                    <input type="date" id="date" name="date" required>

                    <label for="time">Time:</label>
                    <select id="time" name="time">
                        <option value="08:00">08:00 AM</option>
                        <option value="10:00">10:00 AM</option>
                        <option value="12:00">12:00 PM</option>
                        <option value="14:00">2:00 PM</option>
                        <option value="16:00">4:00 PM</option>
                        <!-- Add more times as needed -->
                    </select>

                    <label for="our_score">Our Score:</label>
                    <input type="text" id="our_score" name="our_score" required>

                    <label for="their_score">Their Score:</label>
                    <input type="text" id="their_score" name="their_score" required>

                    <label for="field">Field:</label>
                    <select id="field" name="field">
                        <option value="1">Onion Creek Soccer Complex</option>
                        <option value="2">North East Metropolitan Park</option>
                        <option value="3">East Metropolitan Park</option>
                    </select>

                    <div id="add-game-submit-container">
                        <input id="add-game-submit" type="submit" value="Submit">
                    </div>
                </form>
            </div>
            <div id="games-list-header">
                <h1>List of Games</h1>
            </div>
            <div id="filter-date-range-container">
                <label for="filter-date-range">Filter by Date:</label>
                <select id="filter-date-range">
                    <option value="all">All Dates</option>
                    <?php
                    $yearsQuery = "SELECT DISTINCT YEAR(date) as game_year FROM games ORDER BY game_year";
                    $yearsResult = mysqli_query($con, $yearsQuery);
                    while ($yearRow = mysqli_fetch_assoc($yearsResult)) {
                        $year = $yearRow['game_year'];
                        echo "<option value='spring-$year'>Spring $year</option>";
                        echo "<option value='fall-$year'>Fall $year</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class='games_table_container'>
            <table id='games_table' border='1'>
                <tr>
                    <th>Game ID</th>
                    <th>Date</th>
                    <th>Result</th>
                    <th>Our Score</th>
                    <th>Their Score</th>
                    <th>Field</th>
                    <th>Action</th>
                </tr>
            <?php 
            while($row = mysqli_fetch_assoc($gamesResult)) {
                echo "<tr>";
                echo "<td>".$row['game_id']."</td>";
                echo "<td>".$row['date']."</td>";
                if($row['result'] == 3){
                    echo "<td>Win</td>";
                } elseif($row['result'] == 1){
                    echo "<td>Draw</td>";
                } else {
                    echo "<td>Loss</td>";
                }
                echo "<td>".$row['our_score']."</td>";
                echo "<td>".$row['their_score']."</td>";
                echo "<td>".$row['field']."</td>";
                echo "<td><button class='edit-button' data-game-id='".$row['game_id']."' data-date='".$row['date']."'
                      data-our-score='".$row['our_score']."' data-their-score='".$row['their_score']."' data-field='".$row['field']."'>
                      Edit</button></td>";
                echo "</tr>";
            }
            ?>
            </table>
            </div>
            
            
            <div id="add-player-stats-form-header">
                <h2>Add Stats</h2>
            </div>
            <div id="add-player-stats-form">
                <form id="add-player-stats" action="add_stats.php" method="post">
                    <input type="hidden" id="stat_id" name="stat_id">

                    <div class="add-player-stats-form-fields">
                        <label for="game_stat">Game: </label>
                        <select id="game_stat" name="game_stat" required>
                            <option value="" selected disabled>Select a game</option>
                            <?php
                            // Fetch game dates from the database
                            $gamesQuery = "SELECT game_id, date FROM games ORDER BY date DESC";
                            $gamesResult = mysqli_query($con, $gamesQuery);
                            while ($gamesRow = mysqli_fetch_assoc($gamesResult)) {
                                echo "<option value='".$gamesRow['game_id']."'>".$gamesRow['date']."</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="add-player-stats-form-fields">
                        <label for="player_stat">Player Name: </label>
                        <select id="player_stat" name="player_stat" required>
                            <option value="" selected disabled>Select a player</option>
                            <?php
                            // Fetch player names from the database
                            $statsQuery = "SELECT player_id, player_name FROM players WHERE status ='1' ORDER BY player_name";
                            $statsResult = mysqli_query($con, $statsQuery);
                            while ($statsRow = mysqli_fetch_assoc($statsResult)) {
                                echo "<option value='".$statsRow['player_id']."'>".$statsRow['player_name']."</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="add-player-stats-form-fields">
                        <label for="stat">Stat: </label>
                        <select id="type_of_stat" name="stat" required>
                            <option value="" selected disabled>Select a stat</option>
                            <option value="1">goal</option>
                            <option value="2">penalty kick</option>
                            <option value="3">yellow card</option>
                            <option value="4">red card</option>
                        </select>
                    </div>
                    <div class="add-player-stats-form-fields">
                        <div id="assisted-by-container" style="display: none;">
                            <label for="assisted_by">Assisted by: </label>
                            <select id="assisted_by" name="assisted_by">
                                <option value = "0">None</option>
                                <?php
                                // Fetch player names from the database
                                
                                $statsResult = mysqli_query($con, $statsQuery);
                                while ($statsRow = mysqli_fetch_assoc($statsResult)) {
                                    echo "<option value='".$statsRow['player_id']."'>".$statsRow['player_name']."</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div id="add-player-stats-submit-container">
                        <input id="add-player-stats-submit" type="submit" value="Submit">
                    </div>
                </form>
            </div>

            <?php 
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

            // Fetch the results into an array
            $statsData = array();
            while ($row = mysqli_fetch_assoc($statsAllResult)) {
                $statsData[] = $row;
            }

            // Convert the results into a JSON object
            $statsJson = json_encode($statsData);

            ?>
            <script>
                // Pass the JSON object to JavaScript
                const statsData = <?php echo $statsJson; ?>;
                console.log(statsData);
            </script>

            <div id="stats-list-header">
                <h1>Player Stats</h1>
            </div>
            <div class='players_table_container'>
                <table id='stats_table' border='1'>
                    <tr>
                        <th>Player Name</th>
                        <th>Total Goals</th>
                        <th>Total Assists</th>
                        <th>Total Yellow Cards</th>
                        <th>Total Red Cards</th>
                    </tr>
                </table>
            </div>

        <div id="manage-players">
            <h1>Manage Players</h1>
            <div id="add-player-form">
                <form id="manage-players-form" action="manage_players.php" method="post">
                    <input type="hidden" id="new-player-id" name="new-player-id">
                    <div class="manage-players-fields">
                        <label for="new-player_name">Add Player:</label>
                        <input type="text" name="new-player-name">
                        <input type="submit" value="Add Player" name="add-player" id="add-player-submit">
                    </div>
                    <div class="manage-players-fields">
                        <label for="remove-player">Remove Player:</label>
                        <select id="remove-player" name="delete-player-id">
                            <option value="" selected disabled>Select a player</option>
                            <?php
                            // Fetch player names from the database
                            $playersQuery = "SELECT player_id, player_name FROM players WHERE status ='1' ORDER BY player_name";
                            $playersResult = mysqli_query($con, $playersQuery);
                            while ($playersRow = mysqli_fetch_assoc($playersResult)) {
                                echo "<option value='".$playersRow['player_id']."'>".$playersRow['player_name']."</option>";
                            }
                            ?>
                        </select>
                        <input type="submit" value="Remove Player" name="delete-player" id="delete-player-submit">
                    </div>
                    <div class="manage-players-fields">
                        <label for="resurrect-player">Resurrect Player:</label>
                        <select id="resurrect-player" name="resurrect-player-id">
                            <option value="" selected disabled>Select a player</option>
                            <?php
                            // Fetch player names from the database
                            $playersQuery = "SELECT player_id, player_name FROM players WHERE status ='0' ORDER BY player_name";
                            $playersResult = mysqli_query($con, $playersQuery);
                            while ($playersRow = mysqli_fetch_assoc($playersResult)) {
                                echo "<option value='".$playersRow['player_id']."'>".$playersRow['player_name']."</option>";
                            }
                            ?>
                        </select>
                        <input type="submit" value="Resurrect Player" name="resurrect-player" id="resurrect-player-submit">
                    </div>
                </form>
            
            </div>
        </div>

        <div id="manage-stats-list-header">
            <h2>Manage Stats</h2>
        </div>

        <div id="manage-stats-list">
            <table id="stats-table" border="1">
                <tr>
                    <th>Stat ID</th>
                    <th>Player Name</th>
                    <th>Date and Time</th>
                    <th>Stat</th>
                    <th>Assisted By</th>
                    <th>Action</th>
                </tr>
                <?php 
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
                                    ORDER BY g.date DESC";
                $statsAllResult = mysqli_query($con, $statsAllQuery);
                while($row = mysqli_fetch_assoc($statsAllResult)) {
                    echo "<tr>";
                    echo "<td>".$row['stat_id']."</td>";
                    echo "<td>".$row['player_name']."</td>";
                    echo "<td>".$row['date']."</td>";
                    if($row['type_of_stat'] == 1){
                        echo "<td>Goal</td>";
                    } else if($row['type_of_stat'] == 3){
                        echo "<td>Yellow Card</td>";
                    } else if($row['type_of_stat'] == 4){
                        echo "<td>Red Card</td>";
                    } else {
                        echo "<td>Unknown</td>";
                    }
                    echo "<td>".$row['assist_player_name']."</td>";
                    echo "<td>
                            <form action='delete_stat.php' method='POST' style='display:inline;'>
                                <input type='hidden' name='stat_id' value='".$row['stat_id']."'>
                                <input type='submit' value='Delete'>
                            </form>
                          </td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>

        <!----------------------------- Modal ------------------------------------------>
        <div id="edit-modal" class="modal" style="display:none">
            <div class="modal-content">
                <span class="close">&times;</span>
                <form id="edit-game" action="edit_game.php" method="post">
                    <input type="hidden" id="edit_game_id" name="game_id">

                    <div class = "edit-modal-fields">
                        <label for="edit_date">Date:</label>
                        <input type="date" id="edit_date" name="date" required>
                    </div>

                    <div class = "edit-modal-fields">
                        <label for="edit_time">Time:</label>
                        <select id="edit_time" name="time">
                            <option value="08:00">8:00 AM</option>
                            <option value="10:00">10:00 AM</option>
                            <option value="12:00">12:00 PM</option>
                            <option value="14:00">2:00 PM</option>
                            <option value="16:00">4:00 PM</option>
                            <!-- Add more times as needed -->
                        </select>
                    </div>

                    <div class = "edit-modal-fields">
                        <label for="edit_our_score">Our Score:</label>
                        <input type="text" id="edit_our_score" name="our_score" required>
                    </div>  

                    <div class = "edit-modal-fields">
                        <label for="edit_their_score">Their Score:</label>
                        <input type="text" id="edit_their_score" name="their_score" required>
                    </div>

                    <div class = "edit-modal-fields">
                        <label for="edit_field">Field:</label>
                        <select id="edit_field" name="field">
                            <option value="1">Onion Creek Soccer Complex</option>
                            <option value="2">North East Metropolitan Park</option>
                            <option value="3">East Metropolitan Park</option>
                        </select>
                    </div>

                    
                    <div id="edit-game-submit-container">
                        <input id="edit-game-submit" type="submit" value="Save Changes" onclick="setFormAction('edit_game.php')">
                        <input id="delete-game-submit" type="submit" value="Delete" onclick="setFormAction('delete_game.php')">
                    </div>
                </form>
                
            </div>
        </div>
        </section>
    </main>
</body>
</html>