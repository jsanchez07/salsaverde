<?php
require_once __DIR__ . '/dbConfig.php';
require_once __DIR__ . '/lib/opponent_h2h.php';
require_once __DIR__ . '/lib/schedule_source_config.php';
require_once __DIR__ . '/lib/standings_fetch_acsa.php';
require_once __DIR__ . '/lib/weather_lib.php';
require_once __DIR__ . '/lib/field_status_lib.php';
// mysqli throws on connection failure by default (PHP 8.1+) instead of
// returning false — without this try/catch, a momentary DB blip took down
// the entire homepage instead of just skipping the "Up next" banner. The @
// matters too: a bare failed connection also prints a warning, and any
// output before <!DOCTYPE html> forces the browser into quirks mode, which
// silently collapses the whole flex layout (main ends up 0 width) — a much
// worse symptom than the missing banner this is already designed to handle.
try {
    $con = @mysqli_connect($localhost, $DBusername, $DBpassword, $database);
} catch (mysqli_sql_exception $e) {
    $con = false;
}
$nextMatchH2h = ($con) ? get_next_match_h2h($con) : null;
if ($con) {
    mysqli_close($con);
}

$scheduleGames = load_all_from_parsed_schedule();
$nextGameTimestamp = isset($nextMatchH2h['next']['date']) ? strtotime((string) $nextMatchH2h['next']['date']) : null;
$teamLogos = load_team_logo_map();
$weatherCache = weather_load_cache();
$fieldStatus = field_status_load_cache();
$acsaScheduleUrl = 'https://www.acsasoccer.org/schedule/?season_id=' . urlencode($acsaSeasonId)
    . '&division_ids=' . urlencode($acsaStandingsDivisionId)
    . '&group_ids=' . urlencode($acsaGroupIds);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Salsa Verde F.C. Soccer Team">
    <title>Salsa Verde F.C.</title>
    <link rel="stylesheet" href="css/styles.css?v=<?php echo filemtime(__DIR__ . '/css/styles.css'); ?>">
    <link rel="stylesheet" href="css/others.css?v=<?php echo filemtime(__DIR__ . '/css/others.css'); ?>">
    <link rel="stylesheet" href="css/home.css?v=<?php echo filemtime(__DIR__ . '/css/home.css'); ?>">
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
        <a href="standings.php">Standings</a>
        <a href="roster.php">Roster</a>
        <a href="statistics.php">Statistics</a>
        <a href="contact.php">Resources</a>
        </div>
    </nav>
    <div class="site-content">
    <main>
        <section id="home" class="home-section home-section--hero">
            <!-- Background video: the game clips in videos/hero/, shuffled into a
                 different order on every visit. Desktop: fills the hero behind the
                 logo and card. Phones: the band between the logo and the card (the
                 script further down sizes it), edge to edge. Two players take turns
                 so the next clip is already loaded when the current one ends (no
                 black flash between cuts), and only clips that actually play get
                 downloaded. The first clip's still frame shows until it plays, and
                 stays for reduced motion / data saver / iPhone Low Power Mode. -->
            <div class="hero-video" aria-hidden="true" data-clips="18">
                <video muted playsinline preload="none"></video>
                <video muted playsinline preload="none"></video>
            </div>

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
                    <?php echo render_next_match_insight_html($nextMatchH2h, '<p class="insight-card__footer"><a href="statistics.php">Full statistics &rarr;</a></p>', true); ?>
                </div>
            </div>
            <?php } ?>
            <script>
                (function () {
                    var hero = document.currentScript.parentElement;
                    var v = hero.querySelector('.hero-video');
                    var card = hero.querySelector('.home-opponent-overlay');
                    var logo = hero.querySelector('#main-logo img');
                    // Phones: the video fills the band between the logo and the
                    // Up next card, edge to edge (cropped to fit). Wider screens:
                    // full background behind everything, as before.
                    var phone = window.matchMedia('(max-width: 768px)');
                    function layout() {
                        if (phone.matches && card && logo) {
                            var h = hero.getBoundingClientRect();
                            var top = logo.getBoundingClientRect().bottom - h.top + 12;
                            var bottom = card.getBoundingClientRect().top - h.top - 12;
                            v.classList.add('hero-video--strip');
                            v.style.top = top + 'px';
                            v.style.height = Math.max(0, bottom - top) + 'px';
                        } else {
                            v.classList.remove('hero-video--strip');
                            v.style.top = '';
                            v.style.height = '';
                        }
                    }
                    layout();
                    window.addEventListener('resize', layout);
                    window.addEventListener('load', layout);
                    if (logo) logo.addEventListener('load', layout);

                    // Shuffled once per visit, then looped in that same order, so
                    // a clip never comes back until all the others have played.
                    var count = +v.dataset.clips, kind = phone.matches ? 'm' : 'd', order = [], pos = -1;
                    for (var i = 1; i <= count; i++) order.push(i);
                    for (var j = count - 1; j > 0; j--) {
                        var k = Math.floor(Math.random() * (j + 1)), t = order[j];
                        order[j] = order[k]; order[k] = t;
                    }
                    function nextClip() {
                        pos = (pos + 1) % count;
                        return order[pos];
                    }
                    function clipPath(n) { return 'videos/hero/' + kind + (n < 10 ? '0' : '') + n; }
                    function load(player) {
                        player.src = clipPath(nextClip()) + '.mp4';
                        player.preload = 'auto';
                        player.load();
                    }

                    var players = v.querySelectorAll('video'), front = 0, started = false;
                    var first = nextClip();
                    players[0].poster = clipPath(first) + '.jpg';
                    players[0].classList.add('is-front');
                    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches
                        || (navigator.connection && navigator.connection.saveData);
                    if (calm) return;

                    [0, 1].forEach(function (i) {
                        var player = players[i];
                        player.addEventListener('playing', function () {
                            if (i === front) {
                                // First clip is up: start loading the one after it.
                                if (!started) { started = true; load(players[1 - i]); }
                                return;
                            }
                            // The waiting player just started: put it in front and
                            // load the following clip into the one that finished.
                            player.classList.add('is-front');
                            players[front].classList.remove('is-front');
                            front = i;
                            load(players[1 - i]);
                        });
                        player.addEventListener('ended', function () {
                            if (i !== front) return;
                            var p = players[1 - i].play();
                            if (p && p.catch) p.catch(function () {});
                        });
                        // A clip that fails to load is skipped for the next one.
                        player.addEventListener('error', function () {
                            if (started && i !== front) load(player);
                        });
                    });
                    players[0].src = clipPath(first) + '.mp4';
                    players[0].preload = 'auto';
                    var p = players[0].play();
                    if (p && p.catch) p.catch(function () {});
                })();
            </script>
        </section>

        <section id="schedule">
            <div class="section-header">
                <h1>SCHEDULE</h1>
            </div>
            <?php if ($scheduleGames === []) { ?>
            <p class="schedule-empty">The schedule isn't available right now — check back soon, or see it on <a href="<?php echo htmlspecialchars($acsaScheduleUrl); ?>" target="_blank" rel="noopener">ACSA</a>.</p>
            <?php } else { ?>
            <p class="schedule-add-all"><a href="schedule_ics.php" download>&#128197; Add full schedule to calendar</a></p>
            <div class="schedule-list">
                <?php foreach ($scheduleGames as $game) {
                    // Onion Creek posted CLOSED today also shows as rained out here — display
                    // only; the lineup/attendance rainout is still set from the admin page.
                    $isRainedOut = ($game['status'] ?? null) === 'rained_out'
                        || field_status_closes_game($fieldStatus, (string) $game['datetime'], (string) ($game['field'] ?? ''));
                    // Opponent forfeited (admin weekly lineup): no game, so nobody heads out.
                    $isForfeit = !$isRainedOut && !empty($game['forfeit']);
                    $ts = strtotime((string) $game['datetime']);
                    $isNext = !$isRainedOut && !$isForfeit && $nextGameTimestamp !== null && $ts === $nextGameTimestamp;
                    // A forfeit that's already happened is just a past game: same grayed-out look.
                    $isPast = !$isRainedOut && !$isNext && $ts < time();
                    $isFieldsOpen = !$isRainedOut && !$isForfeit && !$isPast
                        && field_status_opens_game($fieldStatus, (string) $game['datetime'], (string) ($game['field'] ?? ''));
                    $logo = $teamLogos[strtolower((string) $game['opponent'])] ?? null;
                    $icsHref = 'schedule_ics.php?dt=' . urlencode((string) $game['datetime']);
                    $weather = weather_for_game($weatherCache, (string) $game['datetime']);
                    $weatherText = weather_summary($weather);
                ?>
                <div class="schedule-game<?php echo $isNext ? ' schedule-game--next' : ''; ?><?php echo $isRainedOut ? ' schedule-game--rained-out' : ''; ?><?php echo $isForfeit && !$isPast ? ' schedule-game--forfeit' : ''; ?><?php echo $isPast ? ' schedule-game--past' : ''; ?>">
                    <div class="schedule-game__date">
                        <span class="schedule-game__weekday"><?php echo htmlspecialchars(date('D', $ts)); ?></span>
                        <span class="schedule-game__day"><?php echo htmlspecialchars(date('j', $ts)); ?></span>
                        <span class="schedule-game__month"><?php echo htmlspecialchars(date('M', $ts)); ?></span>
                    </div>
                    <?php if ($logo !== null) { ?>
                    <img class="schedule-game__logo" src="<?php echo htmlspecialchars($logo); ?>" alt="">
                    <?php } ?>
                    <div class="schedule-game__info">
                        <div class="schedule-game__opponent">vs <?php echo htmlspecialchars((string) $game['opponent']); ?></div>
                        <?php if ($isRainedOut) { ?>
                        <div class="schedule-game__rained-out">Rained out</div>
                        <?php } elseif ($isForfeit) { ?>
                        <div class="schedule-game__forfeit">Forfeit win &mdash; no game</div>
                        <?php } else { ?>
                        <div class="schedule-game__time"><?php echo htmlspecialchars(date('g:i A', $ts)); ?></div>
                        <?php if (!empty($game['field'])) { ?><div class="schedule-game__field"><?php echo htmlspecialchars(schedule_field_label((string) $game['field'])); ?></div><?php } ?>
                        <?php } ?>
                        <?php if ($weatherText !== '' && !$isForfeit) { ?>
                        <div class="schedule-game__weather" title="<?php echo empty($weather['final']) ? 'Forecast for kickoff — updates until game time' : 'Weather at kickoff'; ?>"><?php echo empty($weather['final']) ? 'Forecast: ' : ''; ?><?php echo htmlspecialchars($weatherText); ?></div>
                        <?php } ?>
                        <?php if ($isRainedOut && ($rainBefore = weather_rain_before_summary($weather)) !== '') { ?>
                        <div class="schedule-game__weather"><?php echo htmlspecialchars($rainBefore); ?></div>
                        <?php } ?>
                    </div>
                    <div class="schedule-game__side">
                        <?php if ($isNext) { ?><span class="schedule-game__badge">NEXT</span><?php } ?>
                        <?php if ($isFieldsOpen) { ?><span class="fields-open-pill" title="Onion Creek lists this date as open">Fields open</span><?php } ?>
                        <?php if (!$isRainedOut && !$isForfeit) { ?>
                        <a class="schedule-game__cal" href="<?php echo htmlspecialchars($icsHref); ?>" download title="Add this match to your calendar">&#128197;</a>
                        <?php } ?>
                    </div>
                </div>
                <?php } ?>
            </div>
            <p class="schedule-backup-link"><a href="<?php echo htmlspecialchars($acsaScheduleUrl); ?>" target="_blank" rel="noopener">View on ACSA &rarr;</a></p>
            <?php } ?>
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
    <script src="js/scripts.js?v=<?php echo filemtime(__DIR__ . '/js/scripts.js'); ?>"></script>
</body>
</html>
