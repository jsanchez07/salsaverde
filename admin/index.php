<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login();
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Admin - Salsa Verde Soccer Team</title>
    <link rel="stylesheet" href="../css/styles.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/styles.css'); ?>">
    <link rel="stylesheet" href="../css/others.css?v=<?php echo filemtime(dirname(__DIR__) . '/css/others.css'); ?>">
    <link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__ . '/admin.css'); ?>">
    <script src="../js/scripts.js?v=<?php echo filemtime(dirname(__DIR__) . '/js/scripts.js'); ?>" defer></script>
    <script src="admin.js?v=<?php echo filemtime(__DIR__ . '/admin.js'); ?>" defer></script>

    <?php
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
    require __DIR__ . '/../dbConfig.php';
    require_once __DIR__ . '/../lib/weekly_lineup_lib.php';
    require_once __DIR__ . '/../lib/games_lib.php';

    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if(!$con){
        echo("Failed to connect to the database");
    }

    // Players for the stats dropdowns and the Players tab (lib/players_lib.php).
    $statPlayerGroups = [
        'On the roster' => players_load($con, [PLAYER_STATUS_ROSTER]),
        'Former players' => players_load($con, [PLAYER_STATUS_FORMER]),
        'Other' => players_load($con, [PLAYER_STATUS_SYSTEM]),
    ];
    /** <optgroup>s of players; "Other" (Own Goal) only where it makes sense — scorer, not assister. */
    function admin_player_options(array $groups, bool $includeOther): string {
        $html = '';
        foreach ($groups as $label => $players) {
            if ($players === [] || ($label === 'Other' && !$includeOther)) {
                continue;
            }
            $html .= '<optgroup label="' . htmlspecialchars($label) . '">';
            foreach ($players as $p) {
                $html .= '<option value="' . htmlspecialchars($p['player_id']) . '">' . htmlspecialchars($p['player_name']) . '</option>';
            }
            $html .= '</optgroup>';
        }

        return $html;
    }

    $weeklyLineupWeeks = weekly_lineup_all_weeks();


    $gamesQuery = "SELECT game_id, date, result, our_score, their_score, " . games_forfeit_select($con) . ", field, opponent from games ORDER BY date DESC";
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
        <img src="../images/logo.png" alt="Salsa Verde Soccer Team Logo" class="logo">
        <button type="button" class="nav-menu-toggle" onclick="toggleMenu()" aria-expanded="false" aria-controls="primary-navigation" aria-label="Open menu">
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
        </button>
        <div class="menu-items" id="primary-navigation">
            <a href="../index.php">Home</a>
            <a href="../index.php#about">About</a>
            <a href="../index.php#schedule">Schedule</a>
            <a href="../gallery.html">Gallery</a>
            <a href="../standings.php">Standings</a>
            <a href="../roster.php">Roster</a>
            <a href="../statistics.php">Statistics</a>
            <a href="../contact.php">Resources</a>
        </div>
    </nav>
    <main>
        <section id="admin">
            <div class="section-header admin-hero">
                <h1>Admin</h1>
                <p class="admin-hero__tagline">Games, stats & roster</p>
                <a class="admin-hero__logout" href="admin_logout.php">Sign out</a>
            </div>
            <!-- Tabs: each admin area in its own panel instead of one long page.
                 The last-used tab is remembered, so saving a form (which reloads
                 the page) brings you back to the same tab. -->
            <nav class="admin-tabs" role="tablist" aria-label="Admin sections">
                <button type="button" class="admin-tabs__tab" role="tab" data-tab="games">Games</button>
                <button type="button" class="admin-tabs__tab" role="tab" data-tab="stats">Stats</button>
                <button type="button" class="admin-tabs__tab" role="tab" data-tab="players">Players</button>
                <button type="button" class="admin-tabs__tab" role="tab" data-tab="lineups">Lineups</button>
            </nav>
            <div class="admin-tab-panel" id="tab-games" role="tabpanel" data-tab="games">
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

                    <label class="forfeit-check"><input type="checkbox" id="forfeit" name="forfeit" value="1"> Forfeit &mdash; enter the league's score (e.g. 2&ndash;0), no goals/assists</label>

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
            
            
            <div id="admin-schedule-import-trigger">
                <button type="button" id="schedule-import-open-btn" class="admin-schedule-import__open-link">Import schedule (backup) &rarr;</button>
                <span class="admin-schedule-import__open-hint">The schedule normally updates on its own overnight — this is only for pasting it in by hand if that ever breaks.</span>
            </div>
            </div><!-- /tab-games -->
            <div class="admin-tab-panel" id="tab-stats" role="tabpanel" data-tab="stats">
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
                            // e.g. "10/3/26 · 8 AM · vs The Vicious Turtles" (newest first; every game is a Saturday)
                            $gamesQuery = "SELECT game_id, date, opponent FROM games ORDER BY date DESC";
                            $gamesResult = mysqli_query($con, $gamesQuery);
                            while ($gamesRow = mysqli_fetch_assoc($gamesResult)) {
                                $ts = strtotime($gamesRow['date']);
                                $label = date('n/j/y', $ts) . ' · ' . date(date('i', $ts) === '00' ? 'g A' : 'g:i A', $ts)
                                    . ' · vs ' . $gamesRow['opponent'];
                                echo '<option value="' . htmlspecialchars($gamesRow['game_id']) . '">' . htmlspecialchars($label) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="add-player-stats-form-fields add-player-stats-form-fields--player">
                        <label for="player_stat">Player</label>
                        <input type="search" id="player_stat_filter" class="admin-combobox-filter" autocomplete="off" placeholder="Type to filter the list…" aria-label="Filter players by name" title="Narrows the dropdown; pick from the list below">
                        <select id="player_stat" name="player_stat" required>
                            <option value="" selected disabled>Select a player</option>
                            <?php echo admin_player_options($statPlayerGroups, true); ?>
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
                                <?php echo admin_player_options($statPlayerGroups, false); ?>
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

        
            </div><!-- /tab-stats -->
            <div class="admin-tab-panel" id="tab-players" role="tabpanel" data-tab="players">
        <!-- Players: the roster and former players, from the players table
             (lib/players_lib.php). Add, edit (name / photo / positions) and move
             people on and off the roster here; JS below renders the lists. -->
        <div id="players-admin" class="players-admin">
            <div id="players-setup" class="players-setup" hidden>
                <h3>Finish the player setup</h3>
                <p>Run this once on the live site after deploying: it lines the database up with the photo folders and copies every photo into the new player-photo folder.</p>
                <div id="players-setup-details" class="players-setup__details"></div>
                <button type="button" id="players-setup-apply">Finish setup</button>
                <pre id="players-setup-log" class="players-setup__log" hidden></pre>
            </div>

            <div class="players-admin__head">
                <h2>Players</h2>
                <button type="button" id="player-add-btn" class="players-admin__add">+ Add player</button>
            </div>

            <h3 class="players-admin__group">On the roster <span id="players-roster-count"></span></h3>
            <div id="players-roster" class="players-list"></div>

            <h3 class="players-admin__group">Former players <span id="players-former-count"></span></h3>
            <input type="search" id="players-former-filter" class="players-admin__filter" placeholder="Search former players…" aria-label="Search former players">
            <div id="players-former" class="players-list players-list--former"></div>
        </div>

        <!-- Delete confirmation: the name has to be typed to enable Delete -->
        <div id="player-delete-modal" class="modal" style="display:none">
            <div class="modal-content player-modal player-delete">
                <span class="close" id="player-delete-close">&times;</span>
                <h2>Delete player?</h2>
                <div class="player-delete__who">
                    <img id="player-delete-photo" alt="">
                    <strong id="player-delete-name"></strong>
                </div>
                <p>This permanently removes them from the site — their photo and positions too. <strong>It can't be undone.</strong></p>
                <p class="player-delete__note">If they might play again, use <em>Bring back</em> later instead of deleting.</p>
                <label for="player-delete-confirm">Type <strong id="player-delete-name-hint"></strong> to confirm</label>
                <input type="text" id="player-delete-confirm" autocomplete="off" spellcheck="false">
                <p id="player-delete-error" class="player-form__error" hidden></p>
                <div class="player-delete__buttons">
                    <button type="button" id="player-delete-cancel" class="player-delete__cancel">Cancel</button>
                    <button type="button" id="player-delete-go" class="player-delete__go" disabled>Delete</button>
                </div>
            </div>
        </div>

        <!-- Add / edit player window -->
        <div id="player-modal" class="modal" style="display:none">
            <div class="modal-content player-modal">
                <span class="close" id="player-modal-close">&times;</span>
                <h2 id="player-modal-title">Add player</h2>
                <form id="player-form" class="player-form">
                    <input type="hidden" name="player_id" id="player-form-id">
                    <label for="player-form-name">Name (as it should appear on the site)</label>
                    <input type="text" id="player-form-name" name="name" maxlength="40" required autocomplete="off">

                    <label>Positions they can play (click in priority order)</label>
                    <div id="player-form-positions" class="pos-chips"></div>

                    <label for="player-form-gender">Gender (used to balance the random lineup on the roster page)</label>
                    <select id="player-form-gender" name="gender">
                        <option value="">—</option>
                        <option value="F">F</option>
                        <option value="M">M</option>
                    </select>

                    <label>Photo</label>
                    <div class="player-photo">
                        <img id="player-photo-current" class="player-photo__current" alt="" hidden>
                        <div id="player-photo-cropper" class="player-photo__cropper" hidden>
                            <canvas id="player-photo-canvas" width="500" height="500"></canvas>
                            <label class="player-photo__zoom">Zoom <input type="range" id="player-photo-zoom" min="1" max="3" step="0.01" value="1"></label>
                            <p class="player-photo__hint">Drag the photo to frame the face. It's saved as a 500×500 square, like everyone else's.</p>
                        </div>
                        <label class="player-photo__pick">
                            <input type="file" id="player-photo-input" accept="image/*">
                            <span id="player-photo-pick-label">Choose photo…</span>
                        </label>
                    </div>

                    <p id="player-form-error" class="player-form__error" hidden></p>
                    <button type="submit" id="player-form-save">Save</button>
                </form>
            </div>
        </div>
            </div><!-- /tab-players -->
            <div class="admin-tab-panel" id="tab-lineups" role="tabpanel" data-tab="lineups">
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

        <!----------------------------- Weekly Lineup ---------------------------------->
        <div id="weekly-lineup-header">
            <h2>Weekly Lineup</h2>
        </div>
        <div id="weekly-lineup-admin">
            <p class="manage-lineup-hint">Pick a game, mark who's available that week, then tap a player below and tap a spot on the pitch to place them as starter (tap again to replace). Tap a filled spot with no one selected to clear it. Anyone available but not starting shows up automatically as a substitute, with their eligible positions (set on the Manage Lineup screen above) shown next to their name.</p>

            <div class="wl-admin-controls">
                <div class="wl-admin-field">
                    <label for="wl-week-select">Game</label>
                    <select id="wl-week-select">
                        <option value="">— select a game —</option>
                        <?php foreach ($weeklyLineupWeeks as $w) { ?>
                        <option value="<?php echo htmlspecialchars($w['week_key']); ?>"><?php echo htmlspecialchars(date('M j', strtotime($w['datetime'])) . ' vs ' . $w['opponent'] . ($w['rained_out'] ? ' (rained out)' : '') . ($w['forfeit'] ? ' (forfeit)' : '')); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="wl-admin-field">
                    <label for="wl-formation-select">Formation</label>
                    <select id="wl-formation-select">
                        <option value="4-4-2">4-4-2</option>
                        <option value="4-3-3">4-3-3</option>
                        <option value="4-2-3-1">4-2-3-1</option>
                        <option value="5-3-2">5-3-2</option>
                    </select>
                </div>
            </div>

            <div id="wl-admin-body" class="wl-admin-body" style="display:none">
                <div class="wl-rainout">
                    <label><input type="checkbox" id="wl-rainout-toggle"> Rained out</label>
                    <span id="wl-rainout-hint" class="wl-empty-hint">Hides the lineup on the shareable page and leaves this week out of attendance stats. Saves right away.</span>
                </div>
                <div class="wl-rainout">
                    <label><input type="checkbox" id="wl-forfeit-toggle"> Opponent forfeited</label>
                    <span class="wl-empty-hint">Shows "Forfeit win — no game" on the homepage, schedule and shareable page, and leaves this week out of attendance stats. Saves right away. Enter the league's score (e.g. 2&ndash;0) under Games with Forfeit ticked.</span>
                </div>
                <div class="wl-availability">
                    <h3 class="wl-subheading">Available this week</h3>
                    <div id="wl-availability-list" class="wl-chip-list"></div>
                    <div class="wl-add-former">
                        <label for="wl-inactive-select">Not on the roster? Add a former player for this game</label>
                        <div class="wl-add-former__row">
                            <select id="wl-inactive-select">
                                <option value="">— pick a player —</option>
                            </select>
                            <button type="button" id="wl-inactive-add-btn">Add</button>
                        </div>
                        <div id="wl-inactive-pos-wrap" class="wl-inactive-pos-wrap" style="display:none">
                            <span class="wl-inactive-pos-label">Positions they can play (click in priority order) — required:</span>
                            <span id="wl-inactive-pos-hint" class="wl-inactive-pos-hint" hidden>Pick at least one position first.</span>
                            <div id="wl-inactive-pos-chips" class="pos-chips"></div>
                        </div>
                    </div>
                </div>

                <div class="wl-builder">
                    <div class="wl-pitch-wrap">
                        <div class="pitch" id="wl-pitch" aria-label="Weekly lineup builder pitch">
                            <div class="pitch__center-line"></div>
                            <div class="pitch__center-circle"></div>
                            <div class="pitch__center-dot"></div>
                            <div class="pitch__penalty-area pitch__penalty-area--top"></div>
                            <div class="pitch__goal-area pitch__goal-area--top"></div>
                            <div class="pitch__penalty-area pitch__penalty-area--bottom"></div>
                            <div class="pitch__goal-area pitch__goal-area--bottom"></div>
                        </div>
                    </div>
                    <div class="wl-assign-panel">
                        <h3 class="wl-subheading">Tap a player, then tap a pitch spot</h3>
                        <div id="wl-assign-list" class="wl-chip-list"></div>
                    </div>
                </div>

                <div class="wl-subs-section">
                    <h3 class="wl-subheading">Substitutes</h3>
                    <div id="wl-subs-preview" class="wl-subs-list"></div>
                </div>

                <div class="manage-lineup-save-row">
                    <button type="button" id="wl-save-btn">Save Lineup</button>
                    <span id="wl-status" class="manage-lineup-status" aria-live="polite"></span>
                </div>
                <a id="wl-view-link" class="wl-view-link" href="#" target="_blank" rel="noopener" style="display:none"></a>
            </div>
        </div>

            </div><!-- /tab-lineups -->

            <div id="schedule-import-modal" class="modal" style="<?php echo !empty($_GET['schedule_import']) ? 'display:block;' : 'display:none;'; ?>">
                <div class="modal-content">
                    <span class="close" id="schedule-import-close">&times;</span>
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
                </div>
            </div>

            <script>
            (function () {
                const modal   = document.getElementById('schedule-import-modal');
                const openBtn = document.getElementById('schedule-import-open-btn');
                const closeEl = document.getElementById('schedule-import-close');
                openBtn.addEventListener('click', () => { modal.style.display = 'block'; });
                closeEl.addEventListener('click', () => { modal.style.display = 'none'; });
                window.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
            })();
            </script>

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
                        <label class="forfeit-check"><input type="checkbox" id="edit_forfeit" name="forfeit" value="1"> Forfeit</label>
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
            const res  = await fetch('../api/get_lineup.php');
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

    <script>
    (function () {
        const WL_FORMATIONS = {
            '4-4-2': [
                { pos: 'GK', x: 50, y: 84 }, { pos: 'LB', x: 12, y: 65 }, { pos: 'CB', x: 37, y: 65 },
                { pos: 'CB', x: 63, y: 65 }, { pos: 'RB', x: 88, y: 65 }, { pos: 'LM', x: 12, y: 41 },
                { pos: 'CM', x: 37, y: 41 }, { pos: 'CM', x: 63, y: 41 }, { pos: 'RM', x: 88, y: 41 },
                { pos: 'ST', x: 33, y: 16 }, { pos: 'ST', x: 67, y: 16 },
            ],
            '4-3-3': [
                { pos: 'GK', x: 50, y: 84 }, { pos: 'LB', x: 12, y: 65 }, { pos: 'CB', x: 37, y: 65 },
                { pos: 'CB', x: 63, y: 65 }, { pos: 'RB', x: 88, y: 65 }, { pos: 'CM', x: 25, y: 43 },
                { pos: 'CM', x: 50, y: 43 }, { pos: 'CM', x: 75, y: 43 }, { pos: 'LW', x: 14, y: 17 },
                { pos: 'ST', x: 50, y: 14 }, { pos: 'RW', x: 86, y: 17 },
            ],
            '4-2-3-1': [
                { pos: 'GK', x: 50, y: 88 }, { pos: 'LB', x: 12, y: 70 }, { pos: 'CB', x: 37, y: 70 },
                { pos: 'CB', x: 63, y: 70 }, { pos: 'RB', x: 88, y: 70 }, { pos: 'CDM', x: 38, y: 52 },
                { pos: 'CDM', x: 62, y: 52 }, { pos: 'LW', x: 14, y: 33 }, { pos: 'CAM', x: 50, y: 33 },
                { pos: 'RW', x: 86, y: 33 }, { pos: 'ST', x: 50, y: 14 },
            ],
            '5-3-2': [
                { pos: 'GK', x: 50, y: 84 }, { pos: 'LB', x: 9, y: 65 }, { pos: 'CB', x: 28, y: 65 },
                { pos: 'CB', x: 50, y: 65 }, { pos: 'CB', x: 72, y: 65 }, { pos: 'RB', x: 91, y: 65 },
                { pos: 'CM', x: 25, y: 42 }, { pos: 'CM', x: 50, y: 42 }, { pos: 'CM', x: 75, y: 42 },
                { pos: 'ST', x: 33, y: 16 }, { pos: 'ST', x: 67, y: 16 },
            ],
        };

        const weekSelect      = document.getElementById('wl-week-select');
        const formationSelect = document.getElementById('wl-formation-select');
        const adminBody       = document.getElementById('wl-admin-body');
        const availabilityList = document.getElementById('wl-availability-list');
        const assignList      = document.getElementById('wl-assign-list');
        const pitch           = document.getElementById('wl-pitch');
        const saveBtn         = document.getElementById('wl-save-btn');
        const statusEl        = document.getElementById('wl-status');
        const viewLink        = document.getElementById('wl-view-link');
        const subsPreview     = document.getElementById('wl-subs-preview');
        const inactiveSelect  = document.getElementById('wl-inactive-select');
        const inactiveAddBtn  = document.getElementById('wl-inactive-add-btn');
        const inactivePosWrap  = document.getElementById('wl-inactive-pos-wrap');
        const inactivePosChips = document.getElementById('wl-inactive-pos-chips');
        const inactivePosHint  = document.getElementById('wl-inactive-pos-hint');
        const rainoutToggle   = document.getElementById('wl-rainout-toggle');
        const rainoutHint     = document.getElementById('wl-rainout-hint');
        const forfeitToggle   = document.getElementById('wl-forfeit-toggle');

        const POSITIONS = ['GK', 'RB', 'CB', 'LB', 'CDM', 'CM', 'CAM', 'RM', 'LM', 'RW', 'LW', 'ST', 'CF'];
        const RANK = ['①','②','③','④','⑤'];

        let current = null;
        let selectedPlayerId = null;
        let inactivePositions = [];

        function startingIds() {
            const s = new Set();
            current.slots.forEach(sl => { if (sl.starter_player_id) s.add(sl.starter_player_id); });
            return s;
        }

        function positionsLabel(p) {
            return (p.positions && p.positions.length) ? p.positions.join(' · ') : '';
        }

        function appendPositionsBadge(chip, p) {
            const label = positionsLabel(p);
            if (!label) return;
            const span = document.createElement('span');
            span.className = 'wl-chip__positions';
            span.textContent = label;
            chip.appendChild(span);
        }

        function removeFormerPlayer(p) {
            const idx = current.players.findIndex(x => x.player_id === p.player_id);
            if (idx >= 0) current.players.splice(idx, 1);
            const availIdx = current.available_player_ids.indexOf(p.player_id);
            if (availIdx >= 0) current.available_player_ids.splice(availIdx, 1);
            current.slots.forEach(sl => {
                if (sl.starter_player_id === p.player_id) sl.starter_player_id = '';
            });
            if (selectedPlayerId === p.player_id) selectedPlayerId = null;

            const { is_former, ...forDropdown } = p;
            current.inactive_players = current.inactive_players || [];
            current.inactive_players.push(forDropdown);
            current.inactive_players.sort((a, b) => a.player_name.localeCompare(b.player_name));

            renderAll();
        }

        function renderAvailability() {
            availabilityList.innerHTML = '';
            current.players.forEach(p => {
                const chip = document.createElement('button');
                chip.type = 'button';

                if (p.is_former) {
                    // Former players only exist in this game's list because they were
                    // deliberately added — "click to remove" is more useful here than
                    // "click to mark unavailable but leave them cluttering the list".
                    chip.className = 'wl-chip wl-chip--active wl-chip--former';
                    chip.append(p.player_name + ' ');
                    const removeMark = document.createElement('span');
                    removeMark.className = 'wl-chip__remove';
                    removeMark.textContent = '✕';
                    chip.appendChild(removeMark);
                    chip.title = 'Remove ' + p.player_name + ' from this game';
                    chip.addEventListener('click', () => removeFormerPlayer(p));
                } else {
                    chip.className = 'wl-chip' + (current.available_player_ids.includes(p.player_id) ? ' wl-chip--active' : '');
                    chip.textContent = p.player_name;
                    chip.addEventListener('click', () => {
                        const idx = current.available_player_ids.indexOf(p.player_id);
                        if (idx >= 0) {
                            current.available_player_ids.splice(idx, 1);
                            current.slots.forEach(sl => {
                                if (sl.starter_player_id === p.player_id) sl.starter_player_id = '';
                            });
                            if (selectedPlayerId === p.player_id) selectedPlayerId = null;
                        } else {
                            current.available_player_ids.push(p.player_id);
                        }
                        renderAll();
                    });
                }

                availabilityList.appendChild(chip);
            });
        }

        function renderAssignList() {
            assignList.innerHTML = '';
            const starting = startingIds();
            const available = current.players.filter(p => current.available_player_ids.includes(p.player_id));
            if (!available.length) {
                assignList.innerHTML = '<p class="wl-empty-hint">Mark players available above first.</p>';
                return;
            }
            available.forEach(p => {
                const chip = document.createElement('button');
                chip.type = 'button';
                const isUsed = starting.has(p.player_id);
                chip.className = 'wl-chip' + (isUsed ? ' wl-chip--used' : '') + (selectedPlayerId === p.player_id ? ' wl-chip--selected' : '');
                chip.textContent = p.player_name;
                appendPositionsBadge(chip, p);
                chip.disabled = isUsed;
                chip.addEventListener('click', () => {
                    selectedPlayerId = (selectedPlayerId === p.player_id) ? null : p.player_id;
                    renderAssignList();
                    renderPitch();
                });
                assignList.appendChild(chip);
            });
        }

        // A player already starting elsewhere can't also be placed as a starter
        // or sub here; a player already subbing elsewhere can still cover more
        // than one position, so subs are never disabled for being "used".
        function handleSlotClick(idx) {
            const slot = current.slots[idx];
            if (selectedPlayerId) {
                if (startingIds().has(selectedPlayerId)) { selectedPlayerId = null; renderAll(); return; }
                slot.starter_player_id = selectedPlayerId;
                selectedPlayerId = null;
            } else {
                slot.starter_player_id = '';
            }
            renderAll();
        }

        function renderPitch() {
            pitch.querySelectorAll('.pitch__player').forEach(el => el.remove());

            current.slots.forEach((slot, idx) => {
                const starter = current.players.find(p => p.player_id === slot.starter_player_id) || null;

                const wrap = document.createElement('div');
                wrap.style.left = slot.x + '%';
                wrap.style.top  = slot.y + '%';
                wrap.className = 'pitch__player' + (starter ? '' : ' pitch__player--empty');

                const img = document.createElement('img');
                img.src = (starter && starter.photo) ? '../' + starter.photo : '../images/salsa_verde_logo_tiny.webp';
                img.alt = starter ? starter.player_name : slot.pos;
                wrap.appendChild(img);

                const nameEl = document.createElement('span');
                nameEl.className = 'pitch__player-name';
                nameEl.textContent = starter ? starter.player_name.split(' ')[0] : '—';
                wrap.appendChild(nameEl);

                const badge = document.createElement('span');
                badge.className = 'pitch__player-pos-badge';
                badge.textContent = slot.pos;
                wrap.appendChild(badge);

                wrap.addEventListener('click', () => handleSlotClick(idx));

                pitch.appendChild(wrap);
            });
        }

        function renderSubsPreview() {
            const starting = startingIds();
            const subs = current.players.filter(p =>
                current.available_player_ids.includes(p.player_id) && !starting.has(p.player_id)
            );
            subsPreview.innerHTML = '';
            if (!subs.length) {
                subsPreview.innerHTML = '<p class="wl-empty-hint">No subs yet — anyone available but not starting shows up here.</p>';
                return;
            }
            subs.forEach(p => {
                const card = document.createElement('div');
                card.className = 'wl-sub-card';
                const img = document.createElement('img');
                img.className = 'wl-sub-card__img';
                img.src = p.photo ? '../' + p.photo : '../images/salsa_verde_logo_tiny.webp';
                img.alt = '';
                card.appendChild(img);
                const nameEl = document.createElement('span');
                nameEl.className = 'wl-sub-card__name';
                nameEl.textContent = p.player_name;
                card.appendChild(nameEl);
                if (positionsLabel(p)) {
                    const posEl = document.createElement('span');
                    posEl.className = 'wl-positions';
                    posEl.textContent = positionsLabel(p);
                    card.appendChild(posEl);
                }
                subsPreview.appendChild(card);
            });
        }

        function renderInactivePicker() {
            inactiveSelect.innerHTML = '<option value="">— pick a player —</option>';
            (current.inactive_players || []).forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.player_id;
                opt.textContent = p.player_name + (positionsLabel(p) ? ' (' + positionsLabel(p) + ')' : '');
                inactiveSelect.appendChild(opt);
            });
            inactivePosWrap.style.display = 'none';
            inactivePositions = [];
        }

        function renderInactivePosChips() {
            inactivePosChips.innerHTML = '';
            POSITIONS.forEach(pos => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'pos-chip';
                btn.dataset.pos = pos;
                const idx = inactivePositions.indexOf(pos);
                if (idx >= 0) {
                    btn.classList.add('pos-chip--active');
                    btn.textContent = pos + (RANK[idx] || '');
                } else {
                    btn.textContent = pos;
                }
                btn.addEventListener('click', () => {
                    const i = inactivePositions.indexOf(pos);
                    if (i >= 0) inactivePositions.splice(i, 1);
                    else          inactivePositions.push(pos);
                    inactivePosHint.hidden = inactivePositions.length > 0 || inactivePosHint.hidden;
                    renderInactivePosChips();
                });
                inactivePosChips.appendChild(btn);
            });
        }

        inactiveSelect.addEventListener('change', function () {
            const pid = this.value;
            if (!pid) {
                inactivePosWrap.style.display = 'none';
                inactivePositions = [];
                return;
            }
            const player = (current.inactive_players || []).find(p => p.player_id === pid);
            inactivePositions = (player && player.positions) ? player.positions.slice() : [];
            inactivePosWrap.style.display = '';
            renderInactivePosChips();
        });

        function renderAll() {
            renderAvailability();
            renderAssignList();
            renderPitch();
            renderSubsPreview();
            renderInactivePicker();
        }

        function updateViewLink() {
            if (!current) return;
            viewLink.href = '../weekly_lineup.php?week=' + encodeURIComponent(current.week_key);
            viewLink.textContent = 'View shareable link: ' + viewLink.href;
            viewLink.style.display = '';
        }

        weekSelect.addEventListener('change', async function () {
            const weekKey = this.value;
            selectedPlayerId = null;
            if (!weekKey) {
                current = null;
                adminBody.style.display = 'none';
                viewLink.style.display = 'none';
                return;
            }
            const res = await fetch('get_weekly_lineup.php?week=' + encodeURIComponent(weekKey));
            const data = await res.json();
            if (data.error) {
                alert(data.error);
                adminBody.style.display = 'none';
                return;
            }
            current = data;
            formationSelect.value = current.formation;
            adminBody.style.display = '';
            renderRainout();
            forfeitToggle.checked = !!current.forfeit;
            renderAll();
            updateViewLink();
        });

        function renderRainout() {
            rainoutToggle.checked = current.rained_out;
            // ACSA-flagged rainouts come from the schedule sync, so there's nothing here to undo.
            const fromAcsa = current.rained_out && !current.rained_out_manual;
            rainoutToggle.disabled = fromAcsa;
            rainoutHint.textContent = fromAcsa
                ? 'ACSA lists this game as rained out.'
                : 'Hides the lineup on the shareable page and leaves this week out of attendance stats. Saves right away.';
        }

        rainoutToggle.addEventListener('change', async function () {
            if (!current) return;
            const want = this.checked;
            const option = weekSelect.querySelector('option[value="' + CSS.escape(current.week_key) + '"]');
            statusEl.className = 'manage-lineup-status';
            try {
                const res = await fetch('save_weekly_rainout.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ week_key: current.week_key, rained_out: want }),
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.error || 'unknown');
                current.rained_out = want;
                current.rained_out_manual = want;
                if (option) option.textContent = option.textContent.replace(/ \(rained out\)$/, '') + (want ? ' (rained out)' : '');
                statusEl.textContent = want ? 'Marked rained out.' : 'Rainout cleared.';
                statusEl.className   = 'manage-lineup-status manage-lineup-status--ok';
            } catch (e) {
                this.checked = !want;
                statusEl.textContent = 'Error: ' + e.message;
                statusEl.className   = 'manage-lineup-status manage-lineup-status--err';
            }
            renderRainout();
            setTimeout(() => { statusEl.textContent = ''; }, 3500);
        });

        forfeitToggle.addEventListener('change', async function () {
            if (!current) return;
            const want = this.checked;
            const option = weekSelect.querySelector('option[value="' + CSS.escape(current.week_key) + '"]');
            statusEl.className = 'manage-lineup-status';
            try {
                const res = await fetch('save_weekly_forfeit.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ week_key: current.week_key, forfeit: want }),
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.error || 'unknown');
                current.forfeit = want;
                if (option) option.textContent = option.textContent.replace(/ \(forfeit\)$/, '') + (want ? ' (forfeit)' : '');
                statusEl.textContent = want ? 'Marked as a forfeit.' : 'Forfeit cleared.';
                statusEl.className   = 'manage-lineup-status manage-lineup-status--ok';
            } catch (e) {
                this.checked = !want;
                statusEl.textContent = 'Error: ' + e.message;
                statusEl.className   = 'manage-lineup-status manage-lineup-status--err';
            }
            setTimeout(() => { statusEl.textContent = ''; }, 3500);
        });

        formationSelect.addEventListener('change', function () {
            if (!current) return;
            current.formation = this.value;
            current.slots = (WL_FORMATIONS[this.value] || WL_FORMATIONS['4-4-2']).map(s => ({
                pos: s.pos, x: s.x, y: s.y, starter_player_id: '',
            }));
            selectedPlayerId = null;
            renderAll();
        });

        inactiveAddBtn.addEventListener('click', async function () {
            if (!current || !inactiveSelect.value) return;
            const pid = inactiveSelect.value;
            const idx = (current.inactive_players || []).findIndex(p => p.player_id === pid);
            if (idx === -1) return;
            // Positions are required: they're what the pick list and the subs
            // list show next to the name.
            if (!inactivePositions.length) {
                inactivePosWrap.style.display = '';
                inactivePosHint.hidden = false;
                return;
            }
            inactivePosHint.hidden = true;
            const [player] = current.inactive_players.splice(idx, 1);
            player.positions = inactivePositions.slice();
            player.is_former = true;

            try {
                await fetch('save_player_position.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ player_id: pid, position: player.positions.join(',') }),
                });
            } catch (e) {
                // Position tags are a nice-to-have here — still add the player
                // to this game even if saving their tags failed.
            }

            current.players.push(player);
            if (!current.available_player_ids.includes(pid)) current.available_player_ids.push(pid);
            renderAll();
        });

        saveBtn.addEventListener('click', async function () {
            if (!current) return;
            statusEl.textContent = 'Saving…';
            statusEl.className   = 'manage-lineup-status';
            try {
                const res = await fetch('save_weekly_lineup.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        week_key:              current.week_key,
                        formation:             current.formation,
                        available_player_ids:  current.available_player_ids,
                        slots:                 current.slots,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    statusEl.textContent = 'Saved!';
                    statusEl.className   = 'manage-lineup-status manage-lineup-status--ok';
                    updateViewLink();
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
    })();
    </script>
    <script>
    // ---------------- Players tab (see lib/players_lib.php) ----------------
    (function () {
        <?php $playersWithHistory = players_with_history($con); ?>
        // has_history: has stats/assists/attendance — those can't be deleted.
        const PLAYERS = <?php echo json_encode(array_map(static fn($p) => $p + ['has_history' => isset($playersWithHistory[$p['player_id']])],
            array_merge($statPlayerGroups['On the roster'], $statPlayerGroups['Former players']))); ?>;
        const POSITIONS = ['GK', 'RB', 'CB', 'LB', 'CDM', 'CM', 'CAM', 'RM', 'LM', 'RW', 'LW', 'ST', 'CF'];
        const SIZE = 500;
        const DEFAULT_PHOTO = <?php echo json_encode(PLAYER_DEFAULT_PHOTO); ?>;
        const $ = id => document.getElementById(id);

        // Every change reloads the page (the tab is remembered), so the stats
        // dropdowns and lineups pick it up too.
        // Never throws: a server error page (PHP fatal, timeout, etc.) comes back
        // as {success:false, error:<what the server said>} instead of hanging.
        async function post(fields, photoBlob) {
            const fd = new FormData();
            Object.entries(fields).forEach(([k, v]) => fd.append(k, v));
            if (photoBlob) fd.append('photo', photoBlob, 'photo.jpg');
            let res, text;
            try {
                res = await fetch('player_save.php', { method: 'POST', body: fd });
                text = await res.text();
            } catch (e) {
                return { success: false, error: 'Could not reach the server.' };
            }
            try {
                return JSON.parse(text);
            } catch (e) {
                const msg = text.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 500);
                return { success: false, error: 'Server error (' + res.status + '): ' + (msg || 'no details') };
            }
        }

        // ---- lists ----
        function row(p) {
            const el = document.createElement('div');
            el.className = 'players-list__item';
            const img = document.createElement('img');
            img.src = '../' + p.photo;
            img.alt = '';
            img.loading = 'lazy';
            const info = document.createElement('div');
            info.className = 'players-list__info';
            const name = document.createElement('span');
            name.className = 'players-list__name';
            name.textContent = p.player_name;
            const pos = document.createElement('span');
            pos.className = 'players-list__pos';
            pos.textContent = p.positions.length ? p.positions.join(' · ') : 'no positions yet';
            info.append(name, pos);
            const actions = document.createElement('div');
            actions.className = 'players-list__actions';
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.textContent = 'Edit';
            edit.addEventListener('click', () => openModal(p));
            const move = document.createElement('button');
            move.type = 'button';
            const onRoster = p.status === 1;
            move.textContent = onRoster ? 'Move off roster' : 'Bring back';
            move.className = onRoster ? 'players-list__off' : 'players-list__on';
            move.addEventListener('click', async () => {
                move.disabled = true;
                const r = await post({ action: 'set_status', player_id: p.player_id, status: onRoster ? 0 : 1 });
                if (r.success) location.reload(); else { alertInline(el, r.error); move.disabled = false; }
            });
            actions.append(edit, move);
            // Only for former players with no history (typos, duplicates);
            // opens the confirmation window, where the name must be typed.
            if (!onRoster && !p.has_history) {
                const del = document.createElement('button');
                del.type = 'button';
                del.className = 'players-list__delete';
                del.textContent = 'Delete';
                del.title = 'No stats or attendance — can be deleted';
                del.addEventListener('click', () => openDelete(p));
                actions.appendChild(del);
            }
            el.append(img, info, actions);
            el.dataset.name = p.player_name.toLowerCase();
            return el;
        }
        function alertInline(el, msg) {
            let e = el.querySelector('.players-list__error');
            if (!e) { e = document.createElement('div'); e.className = 'players-list__error'; el.appendChild(e); }
            e.textContent = msg || 'Something went wrong.';
        }
        function renderLists() {
            const roster = PLAYERS.filter(p => p.status === 1);
            const former = PLAYERS.filter(p => p.status === 0);
            $('players-roster').replaceChildren(...roster.map(row));
            $('players-former').replaceChildren(...former.map(row));
            $('players-roster-count').textContent = '(' + roster.length + ')';
            $('players-former-count').textContent = '(' + former.length + ')';
        }
        $('players-former-filter').addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            $('players-former').querySelectorAll('.players-list__item').forEach(el => {
                el.hidden = q !== '' && !el.dataset.name.includes(q);
            });
        });

        // ---- add / edit window ----
        const modal = $('player-modal');
        let editing = null;
        let positions = [];
        function renderPositions() {
            const box = $('player-form-positions');
            box.replaceChildren();
            POSITIONS.forEach(pos => {
                const b = document.createElement('button');
                b.type = 'button';
                const i = positions.indexOf(pos);
                b.className = 'pos-chip' + (i >= 0 ? ' pos-chip--active' : '');
                b.textContent = pos + (i >= 0 ? ' ' + (i + 1) : '');
                b.addEventListener('click', () => {
                    const j = positions.indexOf(pos);
                    if (j >= 0) positions.splice(j, 1); else positions.push(pos);
                    renderPositions();
                });
                box.appendChild(b);
            });
        }
        function showError(msg) {
            $('player-form-error').textContent = msg;
            $('player-form-error').hidden = !msg;
        }
        function openModal(p) {
            editing = p || null;
            $('player-modal-title').textContent = p ? 'Edit ' + p.player_name : 'Add player';
            $('player-form-id').value = p ? p.player_id : '';
            $('player-form-name').value = p ? p.player_name : '';
            $('player-form-gender').value = p ? p.gender : '';
            positions = p ? p.positions.slice() : [];
            renderPositions();
            resetCropper();
            // New players start with the grey default picture; a photo is optional
            // and can be added any time later with Edit.
            $('player-photo-current').hidden = false;
            $('player-photo-current').src = '../' + (p ? p.photo : DEFAULT_PHOTO);
            $('player-photo-pick-label').textContent = (p && p.photo !== DEFAULT_PHOTO) ? 'Change photo…' : 'Add photo (optional)…';
            showError('');
            $('player-form-save').disabled = false;
            modal.style.display = 'flex';
            $('player-form-name').focus();
        }
        $('player-add-btn').addEventListener('click', () => openModal(null));
        $('player-modal-close').addEventListener('click', () => { modal.style.display = 'none'; });
        window.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

        // ---- delete confirmation ----
        const delModal = $('player-delete-modal');
        let deleting = null;
        function openDelete(p) {
            deleting = p;
            $('player-delete-photo').src = '../' + p.photo;
            $('player-delete-name').textContent = p.player_name;
            $('player-delete-name-hint').textContent = p.player_name;
            $('player-delete-confirm').value = '';
            $('player-delete-go').disabled = true;
            $('player-delete-error').hidden = true;
            delModal.style.display = 'flex';
            $('player-delete-confirm').focus();
        }
        function closeDelete() { delModal.style.display = 'none'; deleting = null; }
        $('player-delete-confirm').addEventListener('input', function () {
            // Exact name, ignoring case and extra spaces.
            const norm = t => t.trim().replace(/\s+/g, ' ').toLowerCase();
            $('player-delete-go').disabled = !deleting || norm(this.value) !== norm(deleting.player_name);
        });
        $('player-delete-cancel').addEventListener('click', closeDelete);
        $('player-delete-close').addEventListener('click', closeDelete);
        window.addEventListener('click', e => { if (e.target === delModal) closeDelete(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && delModal.style.display === 'flex') closeDelete(); });
        $('player-delete-go').addEventListener('click', async function () {
            if (!deleting || this.disabled) return;
            this.disabled = true;
            this.textContent = 'Deleting…';
            const r = await post({ action: 'delete', player_id: deleting.player_id });
            if (r.success) { location.reload(); return; }
            $('player-delete-error').textContent = r.error;
            $('player-delete-error').hidden = false;
            this.textContent = 'Delete';
        });

        // ---- photo cropper: drag to frame, slider to zoom, saved as 500x500 ----
        const canvas = $('player-photo-canvas');
        const ctx = canvas.getContext('2d');
        let img = null, baseScale = 1, zoom = 1, ox = 0, oy = 0;
        function resetCropper() {
            img = null;
            $('player-photo-input').value = '';
            $('player-photo-cropper').hidden = true;
            $('player-photo-zoom').value = 1;
        }
        function clampAndDraw() {
            const s = baseScale * zoom;
            const w = img.width * s, h = img.height * s;
            ox = Math.min(0, Math.max(SIZE - w, ox));
            oy = Math.min(0, Math.max(SIZE - h, oy));
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, SIZE, SIZE);
            ctx.drawImage(img, ox, oy, w, h);
        }
        $('player-photo-input').addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            const im = new Image();
            im.onload = () => {
                img = im;
                baseScale = Math.max(SIZE / im.width, SIZE / im.height);
                zoom = 1;
                $('player-photo-zoom').value = 1;
                ox = (SIZE - im.width * baseScale) / 2;
                oy = (SIZE - im.height * baseScale) / 2;
                $('player-photo-cropper').hidden = false;
                $('player-photo-current').hidden = true;
                clampAndDraw();
            };
            im.onerror = () => showError("That file couldn't be opened as an image.");
            im.src = url;
        });
        $('player-photo-zoom').addEventListener('input', function () {
            if (!img) return;
            const before = baseScale * zoom;
            zoom = parseFloat(this.value);
            const after = baseScale * zoom;
            // Zoom around the center of the square.
            ox = SIZE / 2 - (SIZE / 2 - ox) * (after / before);
            oy = SIZE / 2 - (SIZE / 2 - oy) * (after / before);
            clampAndDraw();
        });
        let drag = null;
        canvas.addEventListener('pointerdown', e => {
            if (!img) return;
            canvas.setPointerCapture(e.pointerId);
            drag = { x: e.clientX, y: e.clientY };
        });
        canvas.addEventListener('pointermove', e => {
            if (!drag) return;
            const ratio = SIZE / canvas.getBoundingClientRect().width;
            ox += (e.clientX - drag.x) * ratio;
            oy += (e.clientY - drag.y) * ratio;
            drag = { x: e.clientX, y: e.clientY };
            clampAndDraw();
        });
        ['pointerup', 'pointercancel'].forEach(t => canvas.addEventListener(t, () => { drag = null; }));

        // ---- save ----
        $('player-form').addEventListener('submit', async e => {
            e.preventDefault();
            showError('');
            if (!positions.length) return showError('Pick at least one position.');
            $('player-form-save').disabled = true;
            const blob = img ? await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.92)) : null;
            try {
                const r = await post({
                    action: editing ? 'update' : 'add',
                    player_id: editing ? editing.player_id : '',
                    name: $('player-form-name').value,
                    positions: positions.join(','),
                    gender: $('player-form-gender').value,
                }, blob);
                if (r.success) { location.reload(); return; }
                showError(r.error || 'Something went wrong.');
            } catch (err) {
                showError('Could not reach the server.');
            }
            $('player-form-save').disabled = false;
        });

        // ---- one-time setup banner ----
        (async function () {
            try {
                const r = await post({ action: 'setup_preview' });
                if (!r.success) return;
                const plan = r.plan;
                if (!plan.status_changes.length && !plan.new_players.length && !plan.photos) return;
                const parts = [];
                if (plan.status_changes.length) parts.push('<strong>Roster changes:</strong> ' + plan.status_changes.map(escapeHtml).join(', '));
                if (plan.new_players.length) parts.push('<strong>Add from old photos:</strong> ' + plan.new_players.map(escapeHtml).join(', '));
                if (plan.photos) parts.push('<strong>Photos to copy:</strong> ' + plan.photos);
                $('players-setup-details').innerHTML = parts.map(p => '<p>' + p + '</p>').join('');
                $('players-setup').hidden = false;
            } catch (e) {}
        })();
        let setupDone = false;
        $('players-setup-apply').addEventListener('click', async function () {
            if (setupDone) { location.reload(); return; }
            this.disabled = true;
            this.textContent = 'Working…';
            const r = await post({ action: 'setup_apply' });
            const log = $('players-setup-log');
            log.hidden = false;
            if (r.success) {
                const failed = r.log.filter(l => l.includes('FAIL'));
                log.textContent = (failed.length ? failed.length + ' problem(s):\n' + failed.join('\n') + '\n\n' : 'All done.\n\n')
                    + r.log.join('\n') + (failed.length ? '\n\nServer: ' + r.support : '');
                setupDone = true;
                this.textContent = 'Reload the page';
            } else {
                log.textContent = r.error;
                this.textContent = 'Try again';
            }
            this.disabled = false;
        });
        function escapeHtml(t) {
            return String(t).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        }

        renderLists();
    })();
    </script>
    <script>
    // Admin tabs. Remembers the last tab (forms reload the page after saving)
    // and supports links like admin/#lineups.
    (function () {
        const tabs = document.querySelectorAll('.admin-tabs__tab');
        const panels = document.querySelectorAll('.admin-tab-panel');
        const names = Array.from(tabs, t => t.dataset.tab);
        function show(name) {
            if (!names.includes(name)) name = names[0];
            tabs.forEach(t => {
                const on = t.dataset.tab === name;
                t.classList.toggle('admin-tabs__tab--active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach(p => { p.hidden = p.dataset.tab !== name; });
            try { localStorage.setItem('svAdminTab', name); } catch (e) {}
        }
        tabs.forEach(t => t.addEventListener('click', () => {
            show(t.dataset.tab);
            history.replaceState(null, '', '#' + t.dataset.tab);
        }));
        let start = location.hash.slice(1);
        if (!names.includes(start)) {
            try { start = localStorage.getItem('svAdminTab') || ''; } catch (e) { start = ''; }
        }
        // Coming back from the schedule import lands on the Games tab, where its button lives.
        if (new URLSearchParams(location.search).has('schedule_import')) start = 'games';
        show(start);
    })();
    </script>
</body>
</html>