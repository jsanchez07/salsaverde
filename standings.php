<?php
require_once __DIR__ . '/schedule_source_config.php';
require_once __DIR__ . '/standings_fetch_acsa.php';

$standingsRows = load_parsed_standings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Salsa Verde Standings for the season">
    <title>Salsa Verde Standings</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="others.css">
    <script src="scripts.js"></script>
</head>
<body>
    <nav class = "side-menu">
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
            <a href="contact.html">Resources</a>
        </div>
    </nav>
    <main>
        <section id="standings">
            <div class="section-header">
                <h1>STANDINGS</h1>
            </div>

            <?php if ($standingsRows === []) { ?>
            <p class="standings-empty">Standings aren't available right now — check back soon.</p>
            <?php } else { ?>
            <div id="standings-table-container">
                <table id="standings-table">
                    <thead>
                        <tr>
                            <th class="standings-table__rank-col">#</th>
                            <th class="standings-table__team-col">Team</th>
                            <th>W</th>
                            <th>D</th>
                            <th>L</th>
                            <th>GP</th>
                            <th>GF</th>
                            <th>GA</th>
                            <th>GD</th>
                            <th>PTS</th>
                            <th>PPG</th>
                            <th>Last 5</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($standingsRows as $row) { ?>
                        <?php $isUs = strcasecmp(trim((string) $row['team']), $acsaOurTeam) === 0; ?>
                        <tr class="<?php echo $isUs ? 'standings-table__row--us' : ''; ?>">
                            <td class="standings-table__rank-col"><?php echo (int) $row['rank']; ?></td>
                            <td class="standings-table__team-col">
                                <?php if (!empty($row['logo'])) { ?>
                                <img class="standings-table__logo" src="<?php echo htmlspecialchars((string) $row['logo']); ?>" alt="">
                                <?php } ?>
                                <span><?php echo htmlspecialchars((string) $row['team']); ?></span>
                            </td>
                            <td><?php echo (int) $row['w']; ?></td>
                            <td><?php echo (int) $row['d']; ?></td>
                            <td><?php echo (int) $row['l']; ?></td>
                            <td><?php echo (int) $row['gp']; ?></td>
                            <td><?php echo (int) $row['gf']; ?></td>
                            <td><?php echo (int) $row['ga']; ?></td>
                            <td><?php echo (int) $row['gd']; ?></td>
                            <td><?php echo (int) $row['pts']; ?></td>
                            <td><?php echo htmlspecialchars((string) $row['ppg']); ?></td>
                            <td class="standings-table__last5">
                                <?php foreach (($row['last5'] ?? []) as $game) { ?>
                                <span class="standings-last5__pill standings-last5__pill--<?php echo htmlspecialchars((string) $game['result']); ?>"><?php echo htmlspecialchars((string) $game['label']); ?></span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php } ?>
        </section>
    </main>
</body>
</html>
