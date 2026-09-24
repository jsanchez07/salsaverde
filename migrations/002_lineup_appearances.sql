-- Run once on your MySQL database (phpMyAdmin, mysql CLI, etc.).
--
-- One row per (week_key, player_id): was this player on the active roster's
-- "showed up this week" list or not, at the time the weekly lineup was last
-- saved. This is attendance, not starter/sub — role in the formation doesn't
-- matter for "who was actually at the game," which is what we want to
-- correlate against results later (late arrivals get added to
-- available_player_ids the same as everyone else, so this stays accurate
-- even when someone shows up after the initial lineup was set).
--
-- Keyed by week_key (not games.game_id) because weekly lineups exist as soon
-- as a game appears in the synced schedule, while a games row is only
-- created after the game is played and a score is entered — so at save time
-- there may not be a games row yet to point at.

CREATE TABLE lineup_appearances (
    week_key VARCHAR(32) NOT NULL,
    player_id VARCHAR(32) NOT NULL,
    status ENUM('present', 'unavailable') NOT NULL,
    recorded_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (week_key, player_id),
    KEY idx_lineup_appearances_player (player_id)
);
