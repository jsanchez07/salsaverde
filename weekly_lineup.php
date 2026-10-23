<?php
require_once __DIR__ . '/lib/weekly_lineup_lib.php';
require __DIR__ . '/dbConfig.php';

$weekKey = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['week'] ?? '');
$week = $weekKey !== '' ? weekly_lineup_find_week($weekKey) : null;
$lineup = $week !== null ? load_weekly_lineup($weekKey) : null;

$playersById = [];
if ($week !== null) {
    $con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
    if ($con) {
        // Merge in former (inactive) players too — a saved lineup can
        // reference someone brought in as a one-off sub who isn't on the
        // current active roster.
        foreach ([...weekly_lineup_active_players($con), ...weekly_lineup_inactive_players($con)] as $p) {
            $playersById[$p['player_id']] = $p;
        }
        mysqli_close($con);
    }
}

$formation = $lineup['formation'] ?? '4-4-2';
if (!isset(WEEKLY_LINEUP_FORMATIONS[$formation])) {
    $formation = '4-4-2';
}
$slots = $lineup['slots'] ?? weekly_lineup_default_slots($formation);

function weekly_lineup_player_html(?array $player, string $altPos): string {
    $photo = $player['photo'] ?? null;
    $src   = $photo ? htmlspecialchars($photo) : 'images/salsa_verde_logo_tiny.webp';
    $alt   = $player ? htmlspecialchars($player['player_name']) : htmlspecialchars($altPos);
    $name  = $player ? htmlspecialchars(explode(' ', $player['player_name'])[0]) : '—';

    return '<img src="' . $src . '" alt="' . $alt . '"><span class="pitch__player-name">' . $name . '</span>';
}

function weekly_lineup_positions_html(array $positions): string {
    if ($positions === []) {
        return '';
    }

    return '<span class="wl-positions">' . htmlspecialchars(implode(' · ', $positions)) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Salsa Verde weekly game lineup">
    <title>Salsa Verde Weekly Lineup</title>
<?php
// Link previews (iMessage, WhatsApp, GroupMe…): the logo plus which game this
// lineup is for. og:image must be a full URL, so it's built from the host.
$shareBase = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'salsaverdefc.com') . '/';
$shareDesc = $week !== null
    ? ($week['forfeit'] ? 'Forfeit win, no game: ' : '') . 'vs ' . $week['opponent'] . ' — ' . date('D M j, g:i A', strtotime($week['datetime'])) . ($week['field'] !== '' ? ', ' . $week['field'] : '')
    : 'Salsa Verde weekly game lineup';
?>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Salsa Verde FC">
    <meta property="og:title" content="Salsa Verde Weekly Lineup">
    <meta property="og:description" content="<?php echo htmlspecialchars($shareDesc); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($shareBase); ?>images/share_card.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="apple-touch-icon" href="images/apple-touch-icon.png">
    <link rel="stylesheet" href="css/styles.css?v=<?php echo filemtime(__DIR__ . '/css/styles.css'); ?>">
    <link rel="stylesheet" href="css/others.css?v=<?php echo filemtime(__DIR__ . '/css/others.css'); ?>">
    <script src="js/scripts.js?v=<?php echo filemtime(__DIR__ . '/js/scripts.js'); ?>"></script>
</head>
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
        <section id="weekly-lineup">
            <div class="section-header">
                <h1>GAME LINEUP</h1>
            </div>

            <?php if ($week === null) { ?>
            <p class="standings-empty">Couldn't find that game — check the link and try again.</p>
            <?php } else { ?>

            <div class="wl-game-header">
                <div class="wl-game-header__opponent">vs <?php echo htmlspecialchars($week['opponent']); ?></div>
                <div class="wl-game-header__meta">
                    <?php echo htmlspecialchars(date('l, F j', strtotime($week['datetime']))); ?>
                    &middot; <?php echo htmlspecialchars(date('g:i A', strtotime($week['datetime']))); ?>
                    <?php if ($week['field'] !== '') { ?>&middot; <?php echo htmlspecialchars($week['field']); ?><?php } ?>
                </div>
            </div>

            <?php if ($week['rained_out']) { ?>
            <p class="standings-empty"><span class="schedule-game__rained-out">Rained out</span><br>This game was called off — no lineup this week.</p>
            <?php } elseif ($week['forfeit']) { ?>
            <p class="standings-empty"><span class="schedule-game__forfeit">Forfeit win</span><br><?php echo htmlspecialchars(trim($week['opponent'])); ?> forfeited &mdash; no game this week, no need to come out.</p>
            <?php } elseif ($lineup === null) { ?>
            <p class="standings-empty">The lineup for this game hasn't been posted yet — check back soon.</p>
            <?php } else { ?>

            <div class="lineup-container">
                <div class="lineup-header">
                    <span class="lineup-formation-badge"><?php echo htmlspecialchars($formation); ?></span>
                </div>
                <div class="pitch" aria-label="Lineup on pitch">
                    <div class="pitch__center-line"></div>
                    <div class="pitch__center-circle"></div>
                    <div class="pitch__center-dot"></div>
                    <div class="pitch__penalty-area pitch__penalty-area--top"></div>
                    <div class="pitch__goal-area pitch__goal-area--top"></div>
                    <div class="pitch__penalty-area pitch__penalty-area--bottom"></div>
                    <div class="pitch__goal-area pitch__goal-area--bottom"></div>

                    <?php foreach ($slots as $slot) {
                        $starter = $playersById[$slot['starter_player_id']] ?? null;
                        $style   = 'left:' . (float) $slot['x'] . '%;top:' . (float) $slot['y'] . '%;';
                    ?>
                    <div class="pitch__player<?php echo $starter === null ? ' pitch__player--empty' : ''; ?>" style="<?php echo $style; ?>">
                        <?php echo weekly_lineup_player_html($starter, $slot['pos']); ?>
                        <span class="pitch__player-pos-badge"><?php echo htmlspecialchars($slot['pos']); ?></span>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <?php
            $subs = weekly_lineup_substitutes($slots, $lineup['available_player_ids'] ?? [], $playersById !== [] ? array_values($playersById) : []);
            if ($subs !== []) {
            ?>
            <div class="wl-subs-section">
                <h2 class="wl-subs-section__title">Substitutes</h2>
                <div class="wl-subs-list">
                    <?php foreach ($subs as $sub) { ?>
                    <div class="wl-sub-card">
                        <img class="wl-sub-card__img" src="<?php echo htmlspecialchars($sub['photo'] ?? 'images/salsa_verde_logo_tiny.webp'); ?>" alt="">
                        <span class="wl-sub-card__name"><?php echo htmlspecialchars($sub['player_name']); ?></span>
                        <?php echo weekly_lineup_positions_html($sub['positions'] ?? []); ?>
                    </div>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>

            <?php } ?>
            <?php } ?>
        </section>
    </main>
</body>
</html>
