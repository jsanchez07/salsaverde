-- Run once on your MySQL database (phpMyAdmin, mysql CLI, etc.).
-- Preserves existing rows; new inserts set entered_at from the app.

ALTER TABLE stats
    ADD COLUMN entered_at DATETIME(6) NULL DEFAULT NULL AFTER assisted_by_player_id;

CREATE INDEX idx_stats_game_entered ON stats (game_id, entered_at, stat_id);
