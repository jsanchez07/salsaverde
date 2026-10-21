<?php
require_once __DIR__ . '/lib/field_status_lib.php';
require_once __DIR__ . '/lib/schedule_parse_lib.php';

// Saturday closures or confirmed-open Saturdays (today or later) from the
// league's fields page, as read by the game-day cron. Sundays are a different
// league, so they're ignored — the league's own text ("Fields closed 10/3.
// Pending 10/4.") isn't shown for that reason. A closure wins over open.
// Neither, with a game coming up at Onion Creek → a yellow "not updated for
// this week yet" box (the league usually posts Friday evening). No upcoming
// game → just the link.
$fieldStatus = field_status_load_cache();
$today = (new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->format('Y-m-d');
$upcomingSaturdays = static function (array $dates) use ($today): array {
    $sat = array_values(array_filter($dates, static fn($d) => $d >= $today && date('w', strtotime($d)) === '6'));
    sort($sat);

    return $sat;
};
$closedSaturdays = $upcomingSaturdays($fieldStatus['closed_dates']);
$openSaturdays = $closedSaturdays === [] ? $upcomingSaturdays($fieldStatus['open_dates']) : [];
$fieldStatusChecked = (new DateTimeImmutable('@' . $fieldStatus['read_at']))->setTimezone(new DateTimeZone('America/Chicago'))->format('D n/j, g:i A');
$nextOcscGame = null;
foreach (load_all_from_parsed_schedule() as $g) {
    $d = substr((string) ($g['datetime'] ?? ''), 0, 10);
    if ($d >= $today && stripos((string) ($g['field'] ?? ''), 'OCSC') === 0 && ($g['status'] ?? null) !== 'rained_out') {
        $nextOcscGame = $d;
        break;
    }
}
$saturdayList = static fn(array $dates): string => implode(' & ', array_map(static fn($d) => date('l, M j', strtotime($d)), $dates));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salsa Verde Contact</title>
    <link rel="stylesheet" href="css/styles.css?v=<?php echo filemtime(__DIR__ . '/css/styles.css'); ?>">
    <link rel="stylesheet" href="css/others.css?v=<?php echo filemtime(__DIR__ . '/css/others.css'); ?>">
    <script src="js/scripts.js?v=<?php echo filemtime(__DIR__ . '/js/scripts.js'); ?>"></script>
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
                    <?php if ($closedSaturdays !== [] || $openSaturdays !== []) { ?>
                    <div class="field-status-box <?php echo $closedSaturdays !== [] ? 'field-status-box--closed' : 'field-status-box--open'; ?>">
                        <div class="field-status-box__venue">Onion Creek Soccer Complex</div>
                        <div class="field-status-box__text"><?php echo $closedSaturdays !== []
                            ? 'Fields closed ' . htmlspecialchars($saturdayList($closedSaturdays))
                            : 'Fields open ' . htmlspecialchars($saturdayList($openSaturdays)); ?></div>
                        <div class="field-status-box__meta">
                            Checked <?php echo htmlspecialchars($fieldStatusChecked); ?>
                            &middot; <a href="<?php echo htmlspecialchars(FIELD_STATUS_PAGE_URL); ?>" target="_blank" rel="noopener">See the league's page &rarr;</a>
                        </div>
                    </div>
                    <?php } elseif ($nextOcscGame !== null) { ?>
                    <div class="field-status-box field-status-box--pending">
                        <div class="field-status-box__venue">Onion Creek Soccer Complex</div>
                        <div class="field-status-box__text">Not updated for this week yet</div>
                        <div class="field-status-box__meta">
                            The league hasn't posted the field status for <?php echo htmlspecialchars(date('l, M j', strtotime($nextOcscGame))); ?> yet.
                            We check every 10 minutes on Fridays and Saturdays.
                            <a href="<?php echo htmlspecialchars(FIELD_STATUS_PAGE_URL); ?>" target="_blank" rel="noopener">Check the league's page &rarr;</a>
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
                <h3>New Ateamo Site: </h3>
                    <p><a href="https://acsa.ateamo.app/" target="_blank" rel="noopener">acsa.ateamo.app</a></p>
                <h3>Rules: </h3>
                    <p><a href="docs/ACSA SPRING 2026 Referee Field Guide.pdf">League Rules</a></p>
                    <p><a href="docs/ACSA SPRING 2026 Referee Field Guide_Spanish.pdf">League Rules in Spanish</a></p>
                <h3>General Information and more rules: </h3>
                    <p><a href="https://www.acsasoccer.org/playing-rules/">General Info</a></p>
            <h2>Contact</h2>
                <h3>Team Captain Jesse: </h3> 
                    <p>(956) 551-0746</p>
                    <p><a href="mailto:hj_sd2000@yahoo.com">hj_sd2000@yahoo.com</a></p>
                <h3>League Contacts: </h3>
                    <p>Alyssa (President of the League) <a href="mailto:president@acsasoccer.org">Email</a></p>
                    <p>Dustin Tolbert (Referee Coordinator) <a href="mailto:devildogpfc03@gmail.com">Email</a></p>
        </section>
    </main>
</body>
</html>