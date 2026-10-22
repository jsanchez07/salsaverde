<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Salsa Verde F.C. Statistics">
    <title>Salsa Verde Statistics</title>
    <link rel="stylesheet" href="css/styles.css?v=<?php echo filemtime(__DIR__ . '/css/styles.css'); ?>">
    <link rel="stylesheet" href="css/others.css?v=<?php echo filemtime(__DIR__ . '/css/others.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/scripts.js?v=<?php echo filemtime(__DIR__ . '/js/scripts.js'); ?>"></script>
    <script src="js/statistics.js?v=<?php echo filemtime(__DIR__ . '/js/statistics.js'); ?>"></script>
</head>
<?php
    error_reporting(E_ALL);
    ini_set('display_errors', 'on');
    //echo "the errors are turned on <br />";
    
    require __DIR__ . '/dbConfig.php';
    require_once __DIR__ . '/lib/opponent_h2h.php';
    require_once __DIR__ . '/lib/lineup_attendance_lib.php';
    require_once __DIR__ . '/lib/lineup_insights_lib.php';
    require_once __DIR__ . '/lib/weather_lib.php';
    require_once __DIR__ . '/lib/players_lib.php';
    require_once __DIR__ . '/lib/weather_insights_lib.php';
    require_once __DIR__ . '/lib/games_lib.php';

    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    $nextMatchH2h = null;
    $attendanceSeasons = [];
    $attendanceDefaultSeason = 'all';
    $attendanceCardsHtml = '';
    if (!$con) {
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
    $gamesQuery = "SELECT game_id, date, result, our_score, their_score, " . games_forfeit_select($con) . ", field, opponent from games ORDER BY date DESC";
    $gamesResult = mysqli_query($con, $gamesQuery);
    $numGames = mysqli_num_rows($gamesResult);

    //players Query
    $playersQuery = "SELECT player_id, player_name from players ORDER BY player_name DESC";
    $playersResult = mysqli_query($con, $playersQuery);
    $numPlayers = mysqli_num_rows($playersResult);

    //ALL stats Query
    $statsAllQuery =    "SELECT g.stat_id, g.player_name, g.game_id, g.date, g.type_of_stat, g.entered_at, t.player_name AS assist_player_name
                                FROM (
                                    SELECT stats.stat_id, players.player_name, games.date, games.game_id, stats.type_of_stat, stats.assisted_by_player_id, stats.entered_at
                                    FROM stats 
                                    LEFT OUTER JOIN players ON (players.player_id = stats.player_id) 
                                    LEFT OUTER JOIN games ON (stats.game_id = games.game_id)
                                    )
                                    AS g
                                LEFT OUTER JOIN players AS t ON g.assisted_by_player_id = t.player_id
                                ORDER BY g.date ASC, g.game_id ASC, g.entered_at IS NULL, g.entered_at ASC, g.stat_id ASC";
    $statsAllResult = mysqli_query($con, $statsAllQuery);

    //Put games data into an array
    $gamesData = array();
    $weatherCache = weather_load_cache();
    while ($row = mysqli_fetch_assoc($gamesResult)) {
        $weather = weather_for_game($weatherCache, (string) $row['date']);
        $row['weather'] = weather_summary($weather);
        $row['weather_short'] = weather_short($weather);
        // Raw values too, for filtering by conditions later (e.g. record under 90°F).
        $row['weather_temp_f'] = $weather['temp_f'] ?? null;
        $row['weather_code'] = $weather['code'] ?? null;
        [$row['weather_emoji'], $row['weather_label']] = weather_code_label($weather['code'] ?? null);
        $row['weather_wind_mph'] = $weather['wind_mph'] ?? null;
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

    if ($con) {
        $nextMatchH2h = get_next_match_h2h($con);
        // Starts on the latest season that has tracked attendance, like the other season filters.
        $attendanceSeasons = lineup_attendance_available_seasons($con);
        $attendanceDefaultSeason = $attendanceSeasons[0]['value'] ?? 'all';
        $attendanceCardsHtml = lineup_attendance_stats_cards_html($con, $attendanceDefaultSeason);
    }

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
        // Player name → photo URL (players table), used by playerPhotoSrc() in statistics.js.
        var playerPhotos = <?php echo json_encode($con ? players_photo_map_by_name($con) : new stdClass()); ?>;
        //console.log(gamesData);
        //console.log(statsData);
    </script>

<body>
    <nav class="side-menu">
        <img src="images/salsa_verde_logo_tiny.webp" alt="Salsa Verde Soccer Team Logo" class="logo">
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
            <a href="standings.php">Standings</a>
            <a href="roster.php">Roster</a>
            <a href="statistics.php">Statistics</a>
            <a href="contact.php">Resources</a>
        </div>
    </nav>
    <main>
        <section id="statistics">
            <div class="section-header">
            <h1>STATS</h1>
            </div>

            <div class="match-insights" id="match-insights">
                <?php echo render_next_match_insight_html($nextMatchH2h); ?>
                <?php if ($nextMatchH2h === null) { ?>
                <p class="match-insights__empty"><strong>Next match</strong> — When your upcoming game is on the schedule, a preview will show here with past results against that opponent.</p>
                <?php } ?>
            </div>

            <!-- Tabs, like the admin page: one section at a time instead of one
                 long scroll. The last-used tab is remembered, and links like
                 statistics.php#attendance open that tab. -->
            <nav class="stats-tabs" role="tablist" aria-label="Statistics sections">
                <button type="button" class="stats-tabs__tab" role="tab" data-tab="games">Games</button>
                <button type="button" class="stats-tabs__tab" role="tab" data-tab="players">Players</button>
                <button type="button" class="stats-tabs__tab" role="tab" data-tab="chemistry">Chemistry</button>
                <button type="button" class="stats-tabs__tab" role="tab" data-tab="attendance">Attendance</button>
            </nav>

            <div class="stats-tab-panel" id="tab-games" role="tabpanel" data-tab="games">
            <div id="games-filter-container"  class="list-filter">
                <label for="games-filter">Game Results by Season:</label>
                <select id="games-filter">
                    <option value="all">All Seasons</option>
                </select>
            </div>
            <div id="additional-filters" style="display: none;">
                <div class="games-filter-field">
                    <label for="opponent-filter">Opponent</label>
                    <select id="opponent-filter">
                        <option value="all">All Opponents</option>
                        <!-- Add options dynamically based on opponents in gamesData -->
                    </select>
                </div>
                <div class="games-filter-field">
                    <label for="time-slot-filter">Time Slot</label>
                    <select id="time-slot-filter">
                        <option value="all">All Times</option>
                        <option value="8am">8 AM</option>
                        <option value="10am">10 AM</option>
                        <option value="12pm">12 PM</option>
                        <option value="2pm">2 PM</option>
                        <option value="4pm">4 PM</option>
                    </select>
                </div>
                <div class="games-filter-field">
                    <label for="conditions-filter">Conditions</label>
                    <select id="conditions-filter">
                        <option value="all">All Conditions</option>
                        <!-- Filled from the games' weather, so only conditions we've actually played in show up -->
                    </select>
                </div>
                <div class="games-filter-field">
                    <label for="temp-min-filter">Temperature (°F)</label>
                    <div class="temp-filter__inputs">
                        <input type="number" id="temp-min-filter" inputmode="numeric" placeholder="min" aria-label="Minimum temperature">
                        <span>to</span>
                        <input type="number" id="temp-max-filter" inputmode="numeric" placeholder="max" aria-label="Maximum temperature">
                    </div>
                </div>
                <label class="games-filter-check" for="windy-filter">
                    <input type="checkbox" id="windy-filter"> Windy (15+ mph)
                </label>
                <button type="button" id="clear-filters-btn" class="games-filter-clear">Clear filters</button>
            </div>
            <div id="games-and-line-graph-container">
                <div id="games-and-totals-container">
                    <div id="games-container">
                        <div id="games-data-table-container">
                            <table id="games-data">
                                <tr>
                                    <th>Date</th>
                                    <th>Result</th>
                                    <th>Score</th>
                                    <th>Opponent</th>
                                    <th>Weather</th>
                                </tr>
                            </table>
                            <div id="pagination-controls">
                                <button id="prevPage" onclick='prevPage()'>Previous</button>
                                <span id="pageInfo"></span>
                                <button id="nextPage" onclick='nextPage()'>Next</button>
                            </div>
                        </div>
                    </div>
                    <div id="wins-losses-container">
                        <!-- Same tile style as the attendance cards' spotlights -->
                        <div id="wins-losses" class="stat-spotlight">
                            <div class="stat-spotlight__item">
                                <div class="stat-spotlight__label">Games</div>
                                <div class="stat-spotlight__name" id="total-games">0</div>
                            </div>
                            <div class="stat-spotlight__item">
                                <div class="stat-spotlight__label">Record</div>
                                <div class="stat-spotlight__name" id="total-record">0-0-0</div>
                                <div class="stat-spotlight__value">W-D-L</div>
                            </div>
                            <div class="stat-spotlight__item">
                                <div class="stat-spotlight__label">Goal Diff</div>
                                <div class="stat-spotlight__name" id="total-goal-diff">0</div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Canvas for Line Chart -->
                <div id="line-chart-container">
                    <canvas id="game-stats-line-chart" style="min-height: 400px; min-width: 300px;"></canvas>
                </div>
            </div>
            <?php echo render_weather_patterns_html(compute_weather_patterns(array_filter($gamesData, static fn($g) => (string) $g['forfeit'] !== '1'))); ?>
            </div><!-- /tab-games -->

            <div class="stats-tab-panel" id="tab-players" role="tabpanel" data-tab="players">
            <div id="season-filter-container"  class="list-filter">
                <label for="season-filter">Player Stats by Season:</label>
                <select id="season-filter">
                    <option value="all">All Seasons</option>
                </select>
            </div>
            <div id="all-stats-filter-container" class="big-container">
                <div id="stats-and-first-chart">
                    <div id="player-total-stats-container">
                        <div id = "just-player-total-stats">
                            <table id="player-total-stats">
                                <thead>
                                    <tr>
                                        <th data-sort="player_name">Player Name <img src='images/sort_filter.png' alt='sort-filter'></img></th>
                                        <th data-sort="goal_contributions" title="Goal contributions (goals + assists)">Goal contrib.<img src='images/sort_filter.png' alt='sort-filter'></img></th>
                                        <th data-sort="goals">Goals<img src='images/sort_filter.png' alt='sort-filter'></img></th>
                                        <th data-sort="assists">Assists<img src='images/sort_filter.png' alt='sort-filter'></img></th>
                                        <th data-sort="yellow_cards">Yellow Cards<img src='images/sort_filter.png' alt='sort-filter'></img></th>
                                    </tr>
                                </thead>
                                <tbody>

                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td id="label">Totals:</td>
                                        <td id="total-goal-contributions">0</td>
                                        <td id="total-goals">0</td>
                                        <td id="total-assists">0</td>
                                        <td id="total-yellow-cards">0</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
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
            </div><!-- /all-stats-filter-container -->
            </div><!-- /tab-players -->

            <div class="stats-tab-panel" id="tab-chemistry" role="tabpanel" data-tab="chemistry">
            <div id="best-connection-card" class="insight-card insight-card--chemistry">
                <h2 class="insight-card__title">Team connections</h2>
                <h3 class="insight-card__subtitle" id="busiest-pair-subtitle">Busiest pair</h3>
                <p id="best-connection-summary" class="insight-card__body" aria-live="polite"></p>
                <h3 class="insight-card__subtitle" id="most-teammates-subtitle">Linked with most teammates</h3>
                <p id="most-unique-connections-summary" class="insight-card__body" aria-live="polite"></p>
            </div>
            <div id="chemistry-filter-container"  class="list-filter">
                <label for="chemistry-filter">Team Chemistry</label>
                <select id="chemistry-filter">
                </select>
            </div>
        <div id="best-connection-container">
        </div>
        <div id="graph-container"></div>
            <script src="https://d3js.org/d3.v6.min.js"></script>
            </div><!-- /tab-chemistry -->

            <div class="stats-tab-panel" id="tab-attendance" role="tabpanel" data-tab="attendance">
        <div id="attendance-filter-container" class="list-filter">
            <label for="attendance-season-filter">Attendance Stats</label>
            <select id="attendance-season-filter">
                <option value="all"<?php echo $attendanceDefaultSeason === 'all' ? ' selected' : ''; ?>>All Seasons</option>
                <?php foreach ($attendanceSeasons as $s) { ?>
                <option value="<?php echo htmlspecialchars($s['value']); ?>"<?php echo $s['value'] === $attendanceDefaultSeason ? ' selected' : ''; ?>><?php echo htmlspecialchars($s['label']); ?></option>
                <?php } ?>
            </select>
        </div>
        <div id="attendance-stats-cards"><?php echo $attendanceCardsHtml; ?></div>
        <script>
        (function () {
            var select = document.getElementById('attendance-season-filter');
            var box = document.getElementById('attendance-stats-cards');
            if (!select || !box) { return; }
            select.addEventListener('change', function () {
                box.setAttribute('aria-busy', 'true');
                fetch('api/attendance_stats_fragment.php?season=' + encodeURIComponent(select.value))
                    .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
                    .then(function (html) {
                        box.querySelectorAll('canvas').forEach(function (c) {
                            var chart = Chart.getChart(c);
                            if (chart) { chart.destroy(); }
                        });
                        box.innerHTML = html;
                        // innerHTML doesn't run scripts, and the chart cards draw themselves from inline ones.
                        box.querySelectorAll('script').forEach(function (old) {
                            var s = document.createElement('script');
                            s.textContent = old.textContent;
                            old.replaceWith(s);
                        });
                    })
                    .catch(function () {
                        box.innerHTML = '<p class="insight-card__body">Couldn\'t load attendance stats — try again.</p>';
                    })
                    .finally(function () { box.removeAttribute('aria-busy'); });
            });
        })();
        </script>
            </div><!-- /tab-attendance -->
        </section>
        <script>
        // Stats tabs. Remembers the last tab and supports links like statistics.php#attendance.
        (function () {
            var tabs = document.querySelectorAll('.stats-tabs__tab');
            var panels = document.querySelectorAll('.stats-tab-panel');
            var names = Array.prototype.map.call(tabs, function (t) { return t.dataset.tab; });
            var chemistryDrawn = false;
            function show(name) {
                if (names.indexOf(name) === -1) { name = names[0]; }
                tabs.forEach(function (t) {
                    var on = t.dataset.tab === name;
                    t.classList.toggle('stats-tabs__tab--active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                panels.forEach(function (p) { p.hidden = p.dataset.tab !== name; });
                try { localStorage.setItem('svStatsTab', name); } catch (e) {}
                // The chemistry graph sizes itself to its box, which has no
                // width while its tab is hidden — redraw it the first time
                // the tab is opened (re-picking the season does exactly that).
                if (name === 'chemistry' && !chemistryDrawn) {
                    chemistryDrawn = true;
                    var f = document.getElementById('chemistry-filter');
                    if (f && f.options.length) { f.dispatchEvent(new Event('change')); }
                }
            }
            tabs.forEach(function (t) {
                t.addEventListener('click', function () {
                    show(t.dataset.tab);
                    history.replaceState(null, '', '#' + t.dataset.tab);
                    // Switching from further down: scroll so the new tab starts right under the tab bar.
                    var bar = document.querySelector('.stats-tabs');
                    var panel = document.getElementById('tab-' + t.dataset.tab);
                    if (bar && panel) {
                        var under = bar.getBoundingClientRect().bottom;
                        var top = panel.getBoundingClientRect().top;
                        if (top < under) { window.scrollBy(0, top - under); }
                    }
                });
            });
            var start = location.hash.slice(1);
            if (names.indexOf(start) === -1) {
                try { start = localStorage.getItem('svStatsTab') || ''; } catch (e) { start = ''; }
            }
            // statistics.js builds the charts on DOMContentLoaded; show the tab after that.
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () { show(start); });
            } else {
                show(start);
            }
        })();
        </script>
        <div id="chemistryModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
            </div>
        </div>
        <div id="individualModal" class="modal">
            <div class="modal-content">
                
            </div>
        </div>
        <div id="gameStatsModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
            </div>
        </div>
        <!--<div id="sticky-button" class="stickyButton">
            <button id="scrollToTop" onclick="scrollToTop()">Top</button>
        </div>
        -->
    </main>
</body>
</html>