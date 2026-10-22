<?php

/**
 * games.forfeit (migrations/003_games_forfeit.sql). Until that migration has
 * been run, reads treat every game as played and saving a forfeit explains
 * what to run, so deploying the code first doesn't break the site.
 */
function games_has_forfeit_column(mysqli $con): bool {
    static $has = null;
    if ($has === null) {
        $result = mysqli_query($con, "SHOW COLUMNS FROM games LIKE 'forfeit'");
        $has = $result !== false && mysqli_num_rows($result) > 0;
    }

    return $has;
}

/** For a SELECT list: the forfeit column, or 0 before the migration. */
function games_forfeit_select(mysqli $con, string $table = ''): string {
    return games_has_forfeit_column($con) ? ($table !== '' ? $table . '.' : '') . 'forfeit' : '0 AS forfeit';
}
