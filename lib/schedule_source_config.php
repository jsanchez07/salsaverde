<?php

/**
 * ACSA schedule source for the current season. Update these three values
 * each time the league starts a new season — find them in the schedule
 * page URL, e.g. https://www.acsasoccer.org/schedule/?season_id=385&division_ids=363&group_ids=9638
 */

$acsaSeasonId = '385';
$acsaGroupIds = '9638';
$acsaOurTeam = 'Salsa Verde';

/**
 * Standings source. The standings widget has no way to deep-link to a
 * division by URL (its dropdown ignores every query-string variant we
 * tried), so this hits the same AJAX action directly with the right ID.
 *
 * $acsaStandingsDivisionId: open the standings page, view source on the
 * division <select id="ateamo-division">, and match "Salsa Verde"'s
 * division name (e.g. "Division 4") to its <option value="...">.
 *
 * $acsaStandingsRoundId: the site returns an empty table for roundId=0: it
 * needs a specific round id. The one in the standings page's own URL
 * (round_id=...) has worked for the full season's cumulative standings —
 * if this ever starts returning an empty table, open the standings page
 * fresh and grab whatever round_id is in its URL then.
 */
$acsaStandingsDivisionId = '363';
$acsaStandingsRoundId = '706';
