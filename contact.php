<?php
require_once __DIR__ . '/field_status_lib.php';

// Last status line successfully read from the league's fields page (by the
// game-day cron); null if it's never been readable — then it's just the link.
$fieldStatus = field_status_load_cache();
$fieldStatusText = $fieldStatus['text'];
$fieldStatusReadAt = $fieldStatus['read_at'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salsa Verde Contact</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo filemtime(__DIR__ . '/styles.css'); ?>">
    <link rel="stylesheet" href="others.css?v=<?php echo filemtime(__DIR__ . '/others.css'); ?>">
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
            <a href="contact.php">Resources</a>
    </nav>
    <main>      
        <section id="contact">
            <div class="section-header">
            <h1>RESOURCES</h1>
            </div>
            <h2>Resources</h2>
                <h3>Field Status</h3>
                    <?php if ($fieldStatusText !== null) { ?>
                    <div class="field-status-box">
                        <div class="field-status-box__venue">Onion Creek Soccer Complex</div>
                        <div class="field-status-box__text"><?php echo htmlspecialchars($fieldStatusText); ?></div>
                        <div class="field-status-box__meta">
                            Checked <?php echo htmlspecialchars((new DateTimeImmutable('@' . $fieldStatusReadAt))->setTimezone(new DateTimeZone('America/Chicago'))->format('D n/j, g:i A')); ?>
                            &middot; <a href="<?php echo htmlspecialchars(FIELD_STATUS_PAGE_URL); ?>" target="_blank" rel="noopener">See the league's page &rarr;</a>
                        </div>
                    </div>
                    <?php } else { ?>
                    <p><a href="<?php echo htmlspecialchars(FIELD_STATUS_PAGE_URL); ?>" target="_blank" rel="noopener">Check Onion Creek field status &rarr;</a></p>
                    <?php } ?>
                <h3>Field Map</h3>
                    <div class="field-map-images">
                        <div class="field-map-item">
                            <h4>Onion Creek</h4>
                                <img src="images/onion_creek_map.webp" alt="Field Image 1">
                        </div>
                        <div class="field-map-item">
                            <h4>NEMP</h4>
                                <img src="images/nemp_map.webp" alt="Field Image 2">
                        </div>
                    </div>
                <h3>League Website: </h3>
                    <p><a href="https://www.acsasoccer.org/">ACSASoccer.org</a></p>
                <h3>Rules: </h3>
                    <p><a href="ACSA SPRING 2026 Referee Field Guide.pdf">League Rules</a></p>
                    <p><a href="ACSA SPRING 2026 Referee Field Guide_Spanish.pdf">League Rules in Spanish</a></p>
                <h3>General Information and more rules: </h3>
                    <p><a href="https://www.acsasoccer.org/playing-rules/">General Info</a></p>
            <h2>Contact</h2>
                <h3>Team Captain Jesse: </h3> 
                    <p>(956) 551-0746</p>
                    <p><a href="mailto:hj_sd2000@yahoo.com">hj_sd2000@yahoo.com</a></p>
                <h3>League Contacts: </h3>
                    <p>Alyssa (President of the League) <a href="mailto:president@acsasoccer.org">Email</a></p>
                    <p>Christen Kettler (Division 4 Commissioner) <a href="mailto:div4@acsasoccer.org">Email</a></p>
                    <p>Dustin Tolbert (Referee Coordinator) <a href="mailto:devildogpfc03@gmail.com">Email</a></p>
        </section>
    </main>
</body>
</html>