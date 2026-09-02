<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Admin - Salsa Verde Soccer Team</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="others.css">
    <link rel="stylesheet" href="admin.css">
    <script src="scripts.js" defer></script>
    <script src="admin.js" defer></script>

    <?php
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
    require('dbConfig.php');
  
    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if(!$con){
        echo("Failed to connect to the database");
    }


    $gamesQuery = "SELECT game_id, date, result, our_score, their_score, field, opponent from games ORDER BY date DESC";
    $gamesResult = mysqli_query($con, $gamesQuery);
    $numGames = mysqli_num_rows($gamesResult);

    $playersQuery = "SELECT player_id, player_name from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);

    $seasonsQuery = "
    SELECT DISTINCT 
        CASE 
            WHEN MONTH(date) BETWEEN 1 AND 6 THEN CONCAT('spring-', YEAR(date))
            WHEN MONTH(date) BETWEEN 8 AND 12 THEN CONCAT('fall-', YEAR(date))
        END AS season
    FROM games
    WHERE MONTH(date) BETWEEN 1 AND 6 OR MONTH(date) BETWEEN 8 AND 12
    ORDER BY season DESC";
    $seasonsResult = mysqli_query($con, $seasonsQuery);

    $statsAllQuery =    "SELECT g.stat_id, g.player_name, g.game_id, g.date, g.type_of_stat, g.entered_at, t.player_name AS assist_player_name
    FROM (
        SELECT stats.stat_id, players.player_name, stats.game_id, games.date, stats.type_of_stat, stats.assisted_by_player_id, stats.entered_at
        FROM stats 
        LEFT OUTER JOIN players ON (players.player_id = stats.player_id) 
        LEFT OUTER JOIN games ON (stats.game_id = games.game_id)
        )
        AS g
    LEFT OUTER JOIN players AS t ON g.assisted_by_player_id = t.player_id
    ORDER BY g.date DESC, g.game_id ASC, g.entered_at IS NULL, g.entered_at ASC, g.stat_id ASC";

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
    $gamesJson = json_encode($gamesData);

    ?>
<script>
    // Pass the JSON object to JavaScript
    const statsData = <?php echo $statsJson; ?>;
    console.log('statsData: ', statsData);

    const gamesData = <?php echo $gamesJson; ?>;
    console.log('gamesData: ', gamesData);
</script>
</head>
<body class="admin-page">
    <nav class="side-menu">
        <img src="images/logo.png" alt="Salsa Verde Soccer Team Logo" class="logo">
        <button type="button" class="nav-menu-toggle" onclick="toggleMenu()" aria-expanded="false" aria-controls="primary-navigation" aria-label="Open menu">
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
        </button>
        <div class="menu-items" id="primary-navigation">
            <a href="index.php">Home</a>
            <a href="index.php#about">About</a>
            <a href="index.php#schedule">Schedule</a>
            <a href="gallery.html">Gallery</a>
            <a href="standings.html">Standings</a>
            <a href="roster.php">Roster</a>
            <a href="statistics.php">Statistics</a>
            <a href="contact.html">Resources</a>
        </div>
    </nav>
    <main>
        <section id="admin">
            <div class="section-header admin-hero">
                <h1>Admin</h1>
                <p class="admin-hero__tagline">Games, stats & roster</p>
            </div>
            <div id="add-game-stats-form-header">
                <h1>Add a Game</h1>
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

                    <label for="game_opponent_input">Opponent:</label>
                    <input type="text" id="game_opponent_input" name="opponent" list="opponent-datalist" autocomplete="off" placeholder="Type or pick a team" required>
                        <datalist id="opponent-datalist"></datalist>

                    <div id="add-game-submit-container">
                        <input id="add-game-submit" type="submit" value="Submit">
                    </div>
                </form>
                <div id="add-game-error-message" style="color: red; display: none;"></div>
            </div>
            <div id="games-list-header">
                <h2>List of Games</h2>
            </div>
            <div id="games-filter-date-range-container">
                <label for="games-filter-date-range">Filter by Date:</label>
                <select id="games-filter-date-range">
                    <option value="all">All Dates</option>
                    <?php
                    $seasons = [];
                    while ($seasonRow = mysqli_fetch_assoc($seasonsResult)) {
                        $seasons[] = $seasonRow['season'];
                    }

                    // Sort seasons by year and then by season (Spring before Fall) in descending order
                    usort($seasons, function($a, $b) {
                        list($seasonA, $yearA) = explode('-', $a);
                        list($seasonB, $yearB) = explode('-', $b);

                        if ($yearA != $yearB) {
                            return $yearB - $yearA; // Descending order by year
                        }

                        // Assuming "Spring" should come before "Fall"
                        return $seasonA === 'Spring' ? -1 : 1;
                    });

                    // Output sorted seasons
                    foreach ($seasons as $season) {
                        echo "<option value='$season'>" . ucfirst(str_replace('-', ' ', $season)) . "</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class='games_table_container'>
            <table id='games_table'>
                <tr>
                   <!--  <th>Game ID</th> -->
                    <th>Date</th>
                    <th>Result</th>
                    <th>Our Score</th>
                    <th>Their Score</th>
                    <th>Opponent</th>
                    <th>Action</th>
                </tr>
            </table>
            </div>
            
            
            <div id="add-player-stats-form-header">
                <h1>Add Stats</h1>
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
                    <div class="add-player-stats-form-fields add-player-stats-form-fields--player">
                        <label for="player_stat">Player</label>
                        <input type="search" id="player_stat_filter" class="admin-combobox-filter" autocomplete="off" placeholder="Type to filter the list…" aria-label="Filter players by name" title="Narrows the dropdown; pick from the list below">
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
                            <option value="5">save</option>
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
                        <div id="goalkeeper-saves-container" style="display: none;">
                            <label for="goalkeeper_saves">Goalkeeper Saves: </label>
                            <input type="number" id="goalkeeper_saves" name="goalkeeper_saves" min="0" max="99">
                        </div>
                    </div>

                    <div id="add-player-stats-submit-container">
                        <input id="add-player-stats-submit" type="submit" value="Submit">
                    </div>
                </form>
            </div>

            <div id="manage-stats-big-container">
            <div id="manage-stats-list-header">
                <h2>Manage Stats</h2>
            </div>

            <div id="manage-stats-filter-game-container">
                    <label for="manage-stats-filter-game">Filter by Game:</label>
                    <select id="manage-stats-filter-game">
                        <option value="all">All Games</option>
                        <?php /*
                        foreach ($gamesData as $game) {
                            echo "<option value='{$game['game_id']}'>Date: {$game['date']}</option>";
                        }*/
                        ?>
                    </select>
            </div>
            
            <div id="manage-stats-list">
                <table id="manage-stats-table">
                    <tr>
                        <!-- <th>Stat ID</th> -->
                        <th>Player Name</th>
                        <th>Date</th>
                        <th>Stat</th>
                        <th>Assisted By</th>
                        <th>Action</th>
                    </tr>
                    
                </table>
            </div>
        </div>
        <!--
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
        -->

        
        <div id="manage-players">
            <div id="manage-players-list-header">
                <h2>Manage Players</h2>
            </div>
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
            <div id="admin-schedule-import" class="admin-schedule-import">
                <h2>Import schedule (paste)</h2>
                <p class="admin-schedule-import__help">Select the schedule on the ACSA site and copy it as plain text (works straight from the grid view — team names may show up doubled, that's fine), or paste a tabbed table. Paste the <strong>whole season</strong> once — we keep future kickoffs and show the <strong>next</strong> game on the home/stats preview until that time passes. Re-pasting replaces the saved list.</p>
                <form action="import_schedule_paste.php" method="post" class="admin-schedule-import__form">
                    <label for="schedule_paste">Schedule text</label>
                    <textarea id="schedule_paste" name="schedule_paste" rows="12" cols="80" placeholder="Copy/paste straight from the ACSA schedule page (e.g. Saturday, September 12, 2026 / Thunder Bunnies / Salsa Verde / 2:00 pm / OCSC 4 / Division 4 / Match). Or tabbed rows: Time, Home, Result, Visitor, … with Week N - Saturday, February 14 lines between weeks. Or one line per game: 03/22/2025 10:00 AM Salsa Verde vs Opponent FC"></textarea>
                    <div class="admin-schedule-import__row">
                        <label for="our_team">Our team (for table paste — picks the other club as opponent):</label>
                        <input type="text" id="our_team" name="our_team" value="Salsa Verde" size="32">
                    </div>
                    <div class="admin-schedule-import__row">
                        <label for="schedule_base_year">Season year (optional):</label>
                        <input type="number" id="schedule_base_year" name="schedule_base_year" min="2000" max="2100" step="1" placeholder="e.g. 2026" size="8">
                        <span class="admin-schedule-import__hint">Used for <code>Week … February 14</code> lines that have no year.</span>
                    </div>
                    <div class="admin-schedule-import__row">
                        <label for="schedule_first_block_date">First block date (optional):</label>
                        <input type="date" id="schedule_first_block_date" name="schedule_first_block_date">
                        <span class="admin-schedule-import__hint">If the first game rows appear <em>above</em> the first <code>Week N - …</code> line, set that Saturday’s date here.</span>
                    </div>
                    <div class="admin-schedule-import__row">
                        <label>
                            <input type="checkbox" name="all_lines" value="1" id="all_lines">
                            Parse <strong>all</strong> table rows (ignore “line must mention our team” — still uses Home/Visitor + team name above to find the opponent)
                        </label>
                    </div>
                    <button type="submit" class="admin-schedule-import__submit">Parse and save</button>
                </form>
            <?php
            if (!empty($_GET['schedule_import'])) {
                $si = $_GET['schedule_import'];
                $cnt = isset($_GET['count']) ? (int) $_GET['count'] : 0;
                if ($si === 'ok') {
                    echo '<p class="admin-schedule-flash admin-schedule-flash--ok">Saved <strong>' . $cnt . '</strong> game(s). The next upcoming match on the home page will use this list until that kickoff passes.</p>';
                } elseif ($si === 'empty') {
                    echo '<p class="admin-schedule-flash admin-schedule-flash--err">Paste was empty.</p>';
                } elseif ($si === 'no_rows') {
                    echo '<p class="admin-schedule-flash admin-schedule-flash--err">No games could be parsed. For <strong>table paste</strong>, use tab-separated rows with <strong>Week … Month D</strong> lines. If the first rows are above the first Week line, set <strong>First block date</strong>. Or paste one line per game with a date and <strong>vs Opponent</strong>.</p>';
                } elseif ($si === 'write_fail') {
                    echo '<p class="admin-schedule-flash admin-schedule-flash--err">Could not save the schedule file. Check that the <code>data</code> folder is writable on the server.</p>';
                }
            }
            ?>
            </div>
        <!----------------------------- Manage Lineup ---------------------------------->
        <div id="manage-lineup-header">
            <h2>Manage Lineup</h2>
        </div>
        <div id="manage-lineup">
            <div class="manage-lineup-formation-row">
                <label for="lineup-formation-select" class="manage-lineup-label">Formation</label>
                <select id="lineup-formation-select" class="manage-lineup-formation-select">
                    <option value="4-4-2">4-4-2</option>
                    <option value="4-3-3">4-3-3</option>
                    <option value="4-2-3-1">4-2-3-1</option>
                    <option value="5-3-2">5-3-2</option>
                </select>
            </div>
            <p class="manage-lineup-hint">Click positions in order of priority — ① = primary (almost always), ② = secondary (sometimes), ③ = occasional. Click an active position again to remove it. The pitch uses weighted random selection, so primary positions win most of the time.</p>
            <div id="manage-lineup-players-table-wrap">
                <table id="manage-lineup-players-table">
                    <thead>
                        <tr>
                            <th>Player</th>
                            <th>Gender</th>
                            <th>Position(s)</th>
                        </tr>
                    </thead>
                    <tbody id="manage-lineup-players-body"></tbody>
                </table>
            </div>
            <div class="manage-lineup-save-row">
                <button type="button" id="manage-lineup-save-btn">Save Lineup</button>
                <span id="manage-lineup-status" class="manage-lineup-status" aria-live="polite"></span>
            </div>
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
                    <div class = "edit-modal-fields">
                        <label for="edit_opponent">Opponent:</label>
                        <input list="edit_opponent" id="edit_opponent_input" name="opponent">
                            <datalist id="edit_opponent">
                                <script>
                                    const opponentDatalist = document.getElementById('edit_opponent');
                                    const opponents = [...new Set(gamesData.map(game => game.opponent))].sort();

                                    opponents.forEach(opponent => {
                                        const option = document.createElement('option');
                                        option.value = opponent;
                                        opponentDatalist.appendChild(option);
                                    });
                                </script>
                                
                            </datalist>

                    
                    <div id="edit-game-submit-container">
                        <input id="edit-game-submit" type="submit" value="Save Changes" onclick="setFormAction('edit_game.php')">
                        <input id="delete-game-submit" type="submit" value="Delete" onclick="setFormAction('delete_game.php')">
                    </div>
                </form>
                
            </div>
        </div>
        </section>
    </main>

    <script>
    (function () {
        const POSITIONS = ['GK', 'RB', 'CB', 'LB', 'CDM', 'CM', 'CAM', 'RM', 'LM', 'RW', 'LW', 'ST', 'CF'];

        async function loadLineup() {
            const res  = await fetch('get_lineup.php');
            const data = await res.json();

            const formationSel = document.getElementById('lineup-formation-select');
            if (data.formation) {
                const opt = [...formationSel.options].find(o => o.value === data.formation);
                if (opt) formationSel.value = data.formation;
            }

            const tbody = document.getElementById('manage-lineup-players-body');
            tbody.innerHTML = '';

            (data.players || []).forEach(player => {
                const tr = document.createElement('tr');

                const tdName = document.createElement('td');
                tdName.textContent = player.player_name;
                tdName.className   = 'manage-lineup-player-name';

                const tdPos  = document.createElement('td');
                const chips  = document.createElement('div');
                chips.className        = 'pos-chips';
                chips.dataset.playerId = player.player_id;

                // Ordered array — index 0 = primary (highest weight)
                let activePositions = player.position
                    ? player.position.split(',').map(s => s.trim()).filter(Boolean)
                    : [];

                const RANK = ['①','②','③','④','⑤'];

                function refreshChips() {
                    chips.querySelectorAll('.pos-chip').forEach(btn => {
                        const idx = activePositions.indexOf(btn.dataset.pos);
                        if (idx >= 0) {
                            btn.classList.add('pos-chip--active');
                            btn.textContent = btn.dataset.pos + (RANK[idx] || '');
                        } else {
                            btn.classList.remove('pos-chip--active');
                            btn.textContent = btn.dataset.pos;
                        }
                    });
                }

                POSITIONS.forEach(pos => {
                    const btn = document.createElement('button');
                    btn.type         = 'button';
                    btn.className    = 'pos-chip';
                    btn.dataset.pos  = pos;
                    btn.addEventListener('click', () => {
                        const idx = activePositions.indexOf(pos);
                        if (idx >= 0) activePositions.splice(idx, 1);
                        else          activePositions.push(pos);
                        // Store current order back onto the chips container for save to read
                        chips.dataset.positions = activePositions.join(',');
                        refreshChips();
                    });
                    chips.appendChild(btn);
                });

                chips.dataset.positions = activePositions.join(',');
                refreshChips();

                // Gender column
                const tdGender  = document.createElement('td');
                const genderWrap = document.createElement('div');
                genderWrap.className        = 'gender-chips';
                genderWrap.dataset.playerId = player.player_id;

                ['F', 'M'].forEach(g => {
                    const btn = document.createElement('button');
                    btn.type      = 'button';
                    btn.className = 'gender-chip' + (player.gender === g ? ' gender-chip--active' : '');
                    btn.textContent = g;
                    btn.dataset.gender = g;
                    btn.addEventListener('click', () => {
                        genderWrap.querySelectorAll('.gender-chip').forEach(b => b.classList.remove('gender-chip--active'));
                        btn.classList.add('gender-chip--active');
                    });
                    genderWrap.appendChild(btn);
                });

                tdGender.appendChild(genderWrap);
                tdPos.appendChild(chips);
                tr.appendChild(tdName);
                tr.appendChild(tdGender);
                tr.appendChild(tdPos);
                tbody.appendChild(tr);
            });
        }

        document.getElementById('manage-lineup-save-btn').addEventListener('click', async function () {
            const formation = document.getElementById('lineup-formation-select').value;
            const groups    = document.querySelectorAll('.pos-chips');
            const players   = [...groups].map(posGroup => {
                const pid         = posGroup.dataset.playerId;
                const position    = posGroup.dataset.positions || '';
                const genderGroup = document.querySelector(`.gender-chips[data-player-id="${pid}"]`);
                const genderActive = genderGroup?.querySelector('.gender-chip--active');
                return { player_id: pid, position, gender: genderActive?.dataset.gender || '' };
            });

            const statusEl = document.getElementById('manage-lineup-status');
            statusEl.textContent = 'Saving…';
            statusEl.className   = 'manage-lineup-status';

            try {
                const res  = await fetch('save_lineup.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ formation, players }),
                });
                const data = await res.json();
                if (data.success) {
                    statusEl.textContent = 'Saved!';
                    statusEl.className   = 'manage-lineup-status manage-lineup-status--ok';
                } else {
                    statusEl.textContent = 'Error: ' + (data.error || 'unknown');
                    statusEl.className   = 'manage-lineup-status manage-lineup-status--err';
                }
            } catch (e) {
                statusEl.textContent = 'Failed to save.';
                statusEl.className   = 'manage-lineup-status manage-lineup-status--err';
            }

            setTimeout(() => { statusEl.textContent = ''; }, 3500);
        });

        loadLineup();
    })();
    </script>
</body>
</html>