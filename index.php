<?php
require_once __DIR__ . '/dbConfig.php';
require_once __DIR__ . '/opponent_h2h.php';
$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
$nextMatchH2h = ($con) ? get_next_match_h2h($con) : null;
if ($con) {
    mysqli_close($con);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Salsa Verde F.C. Soccer Team">
    <title>Salsa Verde F.C.</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo filemtime(__DIR__ . '/styles.css'); ?>">
    <link rel="stylesheet" href="others.css?v=<?php echo filemtime(__DIR__ . '/others.css'); ?>">
    <link rel="stylesheet" href="home.css?v=<?php echo filemtime(__DIR__ . '/home.css'); ?>">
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
        <a href="#" onclick="toggleMenu()">Home</a>
        <a href="index.php#about" onclick="toggleMenu()">About</a>
        <a href="index.php#schedule" onclick="toggleMenu()">Schedule</a>
        <a href="gallery.html">Gallery</a>
        <a href="standings.html">Standings</a>
        <a href="roster.php">Roster</a>
        <a href="statistics.php">Statistics</a>
        <a href="contact.html">Resources</a>
        </div>
    </nav>
    <div class="site-content">
    <main>
        <section id="home" class="home-section home-section--hero">

            <a href="https://www.instagram.com/salsaverde_fc/" target="_blank" class="ig-badge" title="Instagram" aria-label="Salsa Verde on Instagram">
                <img src="images/Instagram_icon.png" alt="">
                <span>salsaverde_fc</span>
            </a>

            <div id="main-logo">
                <img src="images/salsa_verde_logo.png" alt="Salsa Verde Soccer Team Logo">
            </div>
            <div id="main-title">
                <h1>Salsa Verde F.C.</h1>
            </div>

            <?php if ($nextMatchH2h !== null) { ?>
            <div class="home-opponent-overlay" aria-label="Next match preview">
                <div class="match-insights match-insights--home">
                    <?php echo render_next_match_insight_html($nextMatchH2h); ?>
                    <p class="insight-card__footer"><a href="statistics.php">Full statistics &rarr;</a></p>
                </div>
            </div>
            <?php } ?>
        </section>

        <section id="schedule">
            <div class="section-header">
                <h1>SCHEDULE</h1>
            </div>
            <div id="schedule-iframe-container" title="team-schedule">
                <iframe id="schedule-iframe" title="team-schedule" loading="lazy" src="https://www.acsasoccer.org/schedule/?season_id=385&division_ids=363&group_ids=9638"></iframe>
            </div>
        </section>

        <section id="about" class="about--compact">
            <div class="section-header">
                <h1>ABOUT</h1>
            </div>
            <div class="about-container">
                <div class="about-item reverse">
                    <img src="images/team_full.webp" alt="About Image 1">
                    <p><img src="images/salsa_verde_logo_small.webp" alt="Small Image 1" class="small-img">
                        Founded in 1997, our team has always embraced the perfect balance of competition and recreation.
                        Since day one, we've focused on fostering a fun, inclusive environment where players can push
                         their limits while enjoying the game and building lasting friendships. Whether on
                         the field or off, we’re united by a shared love for soccer and the spirit of friendly
                         competition.</p>
                </div>
                <div class="about-item">
                    <p><img src="images/sunflower.webp" alt="Small Image 1" class="small-img">
                        In June 2023, we lost our teammate and friend, Marisol Quiroz. Since then, each season we honor
                        her memory by embracing the joy of the game and wearing a sunflower on our sleeves in remembrance
                        of her. Marisol was a fierce competitor, a loyal friend, and a beloved member of our team.
                    </p>
                    <img src="images/marisol_4-3.webp" alt="About Image 2">

                </div>
            </div>
        </section>

    </main>
    <footer>
        <p>&copy; 2025 Salsa Verde F.C. All rights reserved.</p>
    </footer>
    </div>
    <script src="scripts.js"></script>
</body>
</html>
