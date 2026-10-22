-- Run once on your MySQL database (phpMyAdmin, mysql CLI, etc.).
--
-- Marks games decided by forfeit. The score stays what the league records
-- (e.g. 2-0), so the record, points and goal totals match the standings,
-- but no goals/assists get entered for anyone. Comparisons that ask "how
-- did we play when…" (attendance impact, squad size, weather) leave these
-- games out — nobody played, so there's nothing to compare.

ALTER TABLE games
    ADD COLUMN forfeit TINYINT(1) NOT NULL DEFAULT 0 AFTER their_score;
