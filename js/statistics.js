/**
 * A player's photo, by name. playerPhotos (name → URL) comes from
 * statistics.php, built from the players table (lib/players_lib.php), so
 * photos follow the player's ID rather than a file named after them.
 */
function playerPhotoSrc(playerName) {
    const photos = (typeof playerPhotos === 'object' && playerPhotos) || {};
    return photos[playerName] || 'images/player_default.jpg';
}

/** Chart colors aligned with site greens (nav #228B22, #006400, #004d00) */
const CHART = {
    forest: '#228B22',
    darkGreen: '#006400',
    deep: '#004d00',
    /** Line chart: outcome vs goals (visually distinct) */
    lineResult: '#b45309',
    lineResultFill: 'rgba(180, 83, 9, 0.14)',
    lineGoals: '#0e7490',
    lineGoalsFill: 'rgba(14, 116, 144, 0.14)',
    pieSlices(n) {
        const greens = ['#0d4d0d', '#145214', '#1a6b1a', '#1f7a1f', '#228B22', '#2d962d', '#38a338', '#43a047', '#56b756', '#6ec578', '#8fd49a', '#b2e3b8', '#d4f0d8'];
        return Array.from({ length: n }, (_, i) => greens[i % greens.length]);
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const playerStats = {};
    const gamesStats = {};

    const gamesFilterContainer = document.getElementById('games-filter-container');    
    const gamesFilter = document.getElementById('games-filter');
    const additionalFiltersContainer = document.getElementById('additional-filters');
    const opponentFilter = document.getElementById('opponent-filter');
    const timeSlotFilter = document.getElementById('time-slot-filter');
    const tempMinInput = document.getElementById('temp-min-filter');
    const tempMaxInput = document.getElementById('temp-max-filter');
    const conditionsFilter = document.getElementById('conditions-filter');
    const windyFilter = document.getElementById('windy-filter');
    const clearFiltersBtn = document.getElementById('clear-filters-btn');
    
    const chemistryFilter = document.getElementById('chemistry-filter');
    const chemistryFilterContainer = document.querySelector('#graph-container svg');

    const seasonFilter = document.getElementById('season-filter');
    const statsTableStats = document.getElementById('player-total-stats');
    const playerTotalStatsTbody = statsTableStats.querySelector('tbody');
    const gamesTableId = 'games-data';
    const gamesTable = document.getElementById(gamesTableId);
    const goalsCtx = document.getElementById('player-goals-chart').getContext('2d');
    const assistsCtx = document.getElementById('player-assists-chart').getContext('2d');
    ///const yellowCardsCtx = document.getElementById('player-yellow-cards-chart').getContext('2d');
    const cardsCtx = document.getElementById('player-yellow-cards-chart').getContext('2d');
    const lineChartCtx = document.getElementById('game-stats-line-chart').getContext('2d');
    
    //for totals under the stats table
    const totalGoalsElement = document.getElementById('total-goals');
    const totalAssistsElement = document.getElementById('total-assists');
    const totalYellowCardsElement = document.getElementById('total-yellow-cards');
    const totalRedCardsElement = document.getElementById('total-red-cards');
    const totalGoalContributionsElement = document.getElementById('total-goal-contributions');

    //for season results
    const totalGamesElement = document.getElementById('total-games');
    const totalRecordElement = document.getElementById('total-record');
    const totalGoalDiffElement = document.getElementById('total-goal-diff');

    //initial call to display first page of games
    displayTablePage(gamesTableId, currentPage);

    // Show or hide additional filters based on season filter selection
    gamesFilter.addEventListener('change', function() {
        resetExtraFilters();
        if (gamesFilter.value === 'all') {
            additionalFiltersContainer.style.display = 'flex';
        } else {
            additionalFiltersContainer.style.display = 'none';
        }
        displayGames();
        displaySeasonResults();
        currentPage = 1;
        displayTablePage(gamesTableId, currentPage);
    });


    // Every filter under "All Seasons" stacks with the others (opponent AND
    // time slot AND weather), so changing one never resets another.
    opponentFilter.addEventListener('change', refreshFilteredGames);
    timeSlotFilter.addEventListener('change', refreshFilteredGames);
    [tempMinInput, tempMaxInput].forEach(input => input.addEventListener('input', refreshFilteredGames));
    conditionsFilter.addEventListener('change', refreshFilteredGames);
    windyFilter.addEventListener('change', refreshFilteredGames);

    clearFiltersBtn.addEventListener('click', function() {
        resetExtraFilters();
        refreshFilteredGames();
    });

    function resetExtraFilters() {
        opponentFilter.value = 'all';
        timeSlotFilter.value = 'all';
        tempMinInput.value = '';
        tempMaxInput.value = '';
        conditionsFilter.value = 'all';
        windyFilter.checked = false;
    }

    // "Show games" on a weather pattern: switch to All Seasons (which resets
    // the extra filters and shows them), then apply that pattern's filters.
    document.querySelectorAll('.weather-patterns__show').forEach(btn => btn.addEventListener('click', function() {
        gamesFilter.value = 'all';
        gamesFilter.dispatchEvent(new Event('change'));
        timeSlotFilter.value = this.dataset.slot || 'all';
        conditionsFilter.value = this.dataset.sky || 'all';
        tempMinInput.value = this.dataset.lo || '';
        tempMaxInput.value = this.dataset.hi || '';
        refreshFilteredGames();
        gamesFilterContainer.scrollIntoView({ behavior: 'smooth' });
    }));

    function refreshFilteredGames() {
        displayGames();
        displaySeasonResults();
        currentPage = 1;
        displayTablePage(gamesTableId, currentPage);
    }

    //process the gameData object
    gamesData.forEach(game => {
        const gameID = game.game_id;
        const gameDate = game.date;
        const gameField = game.field;
        const gameResult = game.result;
        const gameOurScore = game.our_score;
        const gameTheirScore = game.their_score;
        const gameOpponent = game.opponent;

       //populate the gamesStats object
        gamesStats[gameID] = {
            id: gameID,
            date: gameDate,
            field: gameField,
            result: gameResult,
            our_score: gameOurScore,
            their_score: gameTheirScore,
            opponent: gameOpponent,
            season: getSeason(gameDate),
            weather: game.weather,
            weather_short: game.weather_short,
            weather_temp_f: game.weather_temp_f,
            weather_code: game.weather_code,
            weather_label: game.weather_label,
            weather_wind_mph: game.weather_wind_mph
        };
    });

     // Conditions dropdown: only ones we've actually played in, clearest to
     // stormiest (by weather code). No counts — they'd be wrong as soon as
     // another filter narrows things down.
     const conditionCounts = new Map();
     gamesData
         .filter(game => game.weather_label)
         .sort((a, b) => a.weather_code - b.weather_code)
         .forEach(game => {
             if (!conditionCounts.has(game.weather_label)) {
                 conditionCounts.set(game.weather_label, { emoji: game.weather_emoji });
             }
         });
     conditionCounts.forEach((entry, label) => {
         const option = document.createElement('option');
         option.value = label;
         option.textContent = `${entry.emoji} ${label}`;
         conditionsFilter.appendChild(option);
     });

     // Populate opponent filter options dynamically
     const opponents = [...new Set(gamesData.map(game => game.opponent))].sort();
     opponents.forEach(opponent => {
         const option = document.createElement('option');
         option.value = opponent;
         option.textContent = opponent;
         opponentFilter.appendChild(option);
     });
    
    function filterGames() {
        const selectedSeason = gamesFilter.value;
        const selectedOpponent = opponentFilter.value;
        const selectedTimeSlot = timeSlotFilter.value;
        // gamesData is already newest-first, which the table and line chart expect.
        let filteredGames = selectedSeason === 'all'
            ? gamesData
            : gamesData.filter(game => getSeason(game.date) === selectedSeason);

        if (selectedOpponent !== 'all') {
            filteredGames = filteredGames.filter(game => game.opponent === selectedOpponent);
        }

        // Rounded to the nearest hour, so the fall's DST-shifted kickoffs
        // (11:50, 1:45, ...) still land in their usual slot.
        const slotHours = { '8am': 8, '10am': 10, '12pm': 12, '2pm': 14, '4pm': 16 };
        if (selectedTimeSlot !== 'all') {
            filteredGames = filteredGames.filter(game => {
                const d = new Date(game.date);
                return Math.round(d.getHours() + d.getMinutes() / 60) === slotHours[selectedTimeSlot];
            });
        }

        // Filter by kickoff temperature (either end can be left blank). Compares the
        // rounded value so it matches the degrees shown in the table.
        const minTemp = parseFloat(tempMinInput.value);
        const maxTemp = parseFloat(tempMaxInput.value);
        if (!isNaN(minTemp) || !isNaN(maxTemp)) {
            filteredGames = filteredGames.filter(game => {
                if (game.weather_temp_f === null || game.weather_temp_f === undefined) return false;
                const temp = Math.round(game.weather_temp_f);
                return (isNaN(minTemp) || temp >= minTemp) && (isNaN(maxTemp) || temp <= maxTemp);
            });
        }

        if (conditionsFilter.value !== 'all') {
            filteredGames = filteredGames.filter(game => game.weather_label === conditionsFilter.value);
        }

        // Same 15 mph cutoff the weather line uses before it mentions wind at all.
        if (windyFilter.checked) {
            filteredGames = filteredGames.filter(game => game.weather_wind_mph !== null && game.weather_wind_mph >= 15);
        }

        // Display filtered games (implement your display logic here)
        return filteredGames;
    }


   function displayGames() {
        const filteredGames = filterGames();

        // Clear the existing table rows
        gamesTable.innerHTML = `
            <tr>
                <th>Date</th>
                <th>Result</th>
                <th>Score</th>
                <th>Opponent</th>
                <th>Weather</th>
            </tr>
        `;
    console.log('filteredGames: ', filteredGames);
        //for (const gameID in gamesStats) {
        filteredGames.forEach(game => {
                const row = gamesTable.insertRow();
                row.id =  `game-${game.id || game.game_id}`;
                // Two-digit year ("9/26/26") so the table fits on a phone.
                row.insertCell(0).textContent = new Date(game.date).toLocaleDateString(undefined, { year: '2-digit', month: 'numeric', day: 'numeric' });
                row.insertCell(1).textContent = formatResult(game.result) + (String(game.forfeit) === '1' ? ' (forfeit)' : '');
                // One "3–4" column instead of separate our/their columns keeps the table phone-width.
                const scoreCell = row.insertCell(2);
                scoreCell.textContent = `${game.our_score}–${game.their_score}`;
                scoreCell.className = 'games-data__nowrap';
                row.insertCell(3).textContent = game.opponent;
                const weatherCell = row.insertCell(4);
                weatherCell.className = 'games-data__nowrap';
                weatherCell.textContent = game.weather_short || '';
                if (game.weather) weatherCell.title = game.weather;

                

                row.addEventListener('click', () => {
                    const gameID = row.id.replace('game-', ''); // Extract the gameID
                    //console.log(`Game ID: ${gameID}`);
                    const gameDataArray = statsData.filter(stat => stat.game_id === gameID || stat.id === gameID); // Find all matching game data
                    showGameStatsModal(gameID);
                    
                });
            
        });

        updateLineChart(filteredGames);
    }

    // Process the statsData object
    statsData.forEach(stat => {
        const playerName = stat.player_name;
        const assistedByName = stat.assist_player_name;
        const gameSeason = getSeason(gamesStats[stat.game_id].date);

        if (!playerStats[playerName]) {
            playerStats[playerName] = {
                total_goals: 0,
                total_assists: 0,
                total_yellow_cards: 0,
                total_red_cards: 0,
                total_goal_contributions: 0,
                seasons: {}
            };
        }
        if (!playerStats[playerName].seasons[gameSeason]) {
            playerStats[playerName].seasons[gameSeason] = {
                goals: 0,
                assists: 0,
                yellow_cards: 0,
                red_cards: 0,
                goal_contributions: 0
            };
        }
        if (stat.type_of_stat == 1) {
            playerStats[playerName].total_goals += 1;
            playerStats[playerName].seasons[gameSeason].goals += 1;
            //goal contributions
            playerStats[playerName].total_goal_contributions += 1;
            playerStats[playerName].seasons[gameSeason].goal_contributions += 1;
        } else if(stat.type_of_stat == 2) {
            playerStats[playerName].total_goals += 1;
            playerStats[playerName].seasons[gameSeason].goals += 1;
            //goal contributions
            playerStats[playerName].total_goal_contributions += 1;
            playerStats[playerName].seasons[gameSeason].goal_contributions += 1;
        } else if (stat.type_of_stat == 3) {
            playerStats[playerName].total_yellow_cards += 1;
            playerStats[playerName].seasons[gameSeason].yellow_cards += 1;
        } else if (stat.type_of_stat == 4) {
            playerStats[playerName].total_red_cards += 1;
            playerStats[playerName].seasons[gameSeason].red_cards += 1;
        }
        if (assistedByName) {
            if (!playerStats[assistedByName]) {
                playerStats[assistedByName] = {
                    total_goals: 0,
                    total_assists: 0,
                    total_yellow_cards: 0,
                    total_red_cards: 0,
                    total_goal_contributions: 0,
                    seasons: {}
                };
            }
            if (!playerStats[assistedByName].seasons[gameSeason]) {
                playerStats[assistedByName].seasons[gameSeason] = {
                    goals: 0,
                    assists: 0,
                    yellow_cards: 0,
                    red_cards: 0,
                    goal_contributions: 0
                };
            }
            playerStats[assistedByName].total_assists += 1;
            playerStats[assistedByName].seasons[gameSeason].assists += 1;
        }
    });

    console.log('playerStats: ', playerStats);
    console.log('statsData: ', statsData);

    //instantiate the playerNames array
    const playerNames = Object.keys(playerStats);
    

    // Function to display player stats based on the selected season
    function displayPlayerStats(season, sortColumn = 'goal_contributions', sortOrder = 'desc') {
        // Clear the existing table rows
        playerTotalStatsTbody.innerHTML = '';

         // Initialize team totals
         let totalGoals = 0;
         let totalAssists = 0;
         let totalYellowCards = 0;
         let totalRedCards = 0;
         let totalGoalContributions = 0;

        // Get the player stats for the selected season
        const playerStatsArray = playerNames.map(player => {
            let goals, assists, yellowCards, redCards, goalContributions;

            if (season === 'all') {
                goals = playerStats[player].total_goals;
                assists = playerStats[player].total_assists;
                yellowCards = playerStats[player].total_yellow_cards;
                redCards = playerStats[player].total_red_cards;
                goalContributions = playerStats[player].total_goals + playerStats[player].total_assists;
            } else {
                goals = playerStats[player].seasons[season]?.goals || 0;
                assists = playerStats[player].seasons[season]?.assists || 0;
                yellowCards = playerStats[player].seasons[season]?.yellow_cards || 0;
                redCards = playerStats[player].seasons[season]?.red_cards || 0;
                goalContributions = playerStats[player].seasons[season]?.goals + playerStats[player].seasons[season]?.assists || 0;
            }

             // Update team totals
             totalGoals += goals;
             totalAssists += assists;
             totalYellowCards += yellowCards;
             totalRedCards += redCards;
             totalGoalContributions += goalContributions;

            return { player_name: player, goals, assists, yellow_cards: yellowCards, red_cards: redCards, goal_contributions: goalContributions };
        });

        // Sort the player stats array
        playerStatsArray.sort((a, b) => {
            if(sortColumn === 'player_name') {
            // Special case to handle "Own Goal"
            if (a.player_name === "Own Goal") return 1;
            if (b.player_name === "Own Goal") return -1;
            }
            // Primary sorting by the selected column
            if (a[sortColumn] < b[sortColumn]) return sortOrder === 'asc' ? -1 : 1;
            if (a[sortColumn] > b[sortColumn]) return sortOrder === 'asc' ? 1 : -1;
    
            // Secondary sorting criteria
            if (a.goal_contributions < b.goal_contributions) return sortOrder === 'asc' ? -1 : 1;
            if (a.goal_contributions > b.goal_contributions) return sortOrder === 'asc' ? 1 : -1;
    
            if (a.goals < b.goals) return sortOrder === 'asc' ? -1 : 1;
            if (a.goals > b.goals) return sortOrder === 'asc' ? 1 : -1;
    
            if (a.assists < b.assists) return sortOrder === 'asc' ? -1 : 1;
            if (a.assists > b.assists) return sortOrder === 'asc' ? 1 : -1;
    
            if (a.yellow_cards < b.yellow_cards) return sortOrder === 'asc' ? 1 : -1;
            if (a.yellow_cards > b.yellow_cards) return sortOrder === 'asc' ? -1 : 1;
    
            return 0;
            });
        
        // Populate the table with sorted player stats
        playerStatsArray.forEach(player => {
            if (player.goals > 0 || player.assists > 0 || player.yellow_cards > 0 || player.red_cards > 0) {
                const row = playerTotalStatsTbody.insertRow();
                row.addEventListener('click', function() {
                    showIndividualModal(player.player_name);
                });
                const nameCell = row.insertCell(0);
                nameCell.className = 'player-total-stats__name-cell';
                const avatar = document.createElement('img');
                avatar.className = 'player-stats-row__avatar';
                avatar.alt = '';
                avatar.loading = 'lazy';
                avatar.src = playerPhotoSrc(player.player_name);
                avatar.onerror = function() {
                    this.onerror = null;
                    this.src = 'images/player_default.jpg';
                };
                const nameSpan = document.createElement('span');
                nameSpan.className = 'player-stats-row__name';
                nameSpan.textContent = player.player_name;
                nameCell.appendChild(avatar);
                nameCell.appendChild(nameSpan);
                row.insertCell(1).textContent = player.goal_contributions;
                row.insertCell(2).textContent = player.goals;
                row.insertCell(3).textContent = player.assists;
                row.insertCell(4).textContent = player.yellow_cards;
            }
        });

         // Update team totals in the DOM
         totalGoalsElement.textContent = totalGoals;
         totalAssistsElement.textContent = totalAssists;
         totalYellowCardsElement.textContent = totalYellowCards;
         //totalRedCardsElement.textContent = totalRedCards;
         totalGoalContributionsElement.textContent = totalGoalContributions;
    }

    // Function to display season results based on the selected season
    function displaySeasonResults() {
        let totalWins = 0;
        let totalLosses = 0;
        let totalTies = 0;
        let totalGoalDiff = 0;

        filteredGames = filterGames();

        filteredGames.forEach(game => {
            //const gameSeason = getSeason(game.date);
            //if (season === 'all' || gameSeason === season) {
                if (game.result === '3') {
                    totalWins++;
                } else if (game.result === '0') {
                    totalLosses++;
                } else if (game.result === '1') {
                    totalTies++;
                }
           // }
            totalGoalDiff += (game.our_score - game.their_score);
        });

        // Update season results in the DOM
        totalGamesElement.textContent = filteredGames.length;
        totalRecordElement.textContent = `${totalWins}-${totalTies}-${totalLosses}`;
        if (totalGoalDiffElement) {
            totalGoalDiffElement.textContent = (totalGoalDiff > 0 ? '+' : '') + totalGoalDiff;
        }
    }

    let currentSortColumn = null;
    let currentSortOrder = 'asc';

    // Event listener for table headers
    statsTableStats.querySelectorAll('th').forEach(th => {
        th.addEventListener('click', function() {
            const column = this.getAttribute('data-sort');
            if (currentSortColumn === column) {
                currentSortOrder = currentSortOrder === 'desc' ? 'asc' : 'desc';
            } else {
                currentSortColumn = column;
                currentSortOrder = 'desc';
            }
            displayPlayerStats(document.getElementById('season-filter').value, currentSortColumn, currentSortOrder);
        });
    });

    /** All unordered pairs tied for the most goal↔assist links in the season filter. */
    function getBestAssistPairsForSeason(season) {
        const rows = season === 'all'
            ? statsData
            : statsData.filter(stat => getSeason(stat.date) === season);
        const pairCounts = new Map();
        rows.forEach(stat => {
            const assist = stat.assist_player_name;
            if (!assist) return;
            const scorer = stat.player_name;
            const first = scorer < assist ? scorer : assist;
            const second = scorer < assist ? assist : scorer;
            const key = `${first}\0${second}`;
            pairCounts.set(key, (pairCounts.get(key) || 0) + 1);
        });
        let bestCount = 0;
        pairCounts.forEach((count) => {
            if (count > bestCount) {
                bestCount = count;
            }
        });
        if (bestCount === 0) {
            return [];
        }
        const pairs = [];
        pairCounts.forEach((count, key) => {
            if (count === bestCount) {
                const [p1, p2] = key.split('\0');
                pairs.push({ player1: p1, player2: p2, count });
            }
        });
        pairs.sort((a, b) => {
            const ka = `${a.player1}\0${a.player2}`;
            const kb = `${b.player1}\0${b.player2}`;

            return ka.localeCompare(kb);
        });

        return pairs;
    }

    /** All players tied for the highest count of distinct teammates in goal↔assist links. */
    function getMostDiverseConnectorsForSeason(season) {
        const rows = season === 'all'
            ? statsData
            : statsData.filter(stat => getSeason(stat.date) === season);
        const partners = new Map();
        rows.forEach(stat => {
            const assist = stat.assist_player_name;
            if (!assist) return;
            const scorer = stat.player_name;
            if (!partners.has(scorer)) partners.set(scorer, new Set());
            if (!partners.has(assist)) partners.set(assist, new Set());
            partners.get(scorer).add(assist);
            partners.get(assist).add(scorer);
        });
        let bestCount = 0;
        partners.forEach((set) => {
            if (set.size > bestCount) {
                bestCount = set.size;
            }
        });
        if (bestCount === 0) {
            return [];
        }
        const tied = [];
        partners.forEach((set, player) => {
            if (set.size === bestCount) {
                tied.push({ player, uniqueCount: bestCount });
            }
        });
        tied.sort((a, b) => a.player.localeCompare(b.player));

        return tied;
    }

    function insightCardRosterPhotoSrc(playerName) {
        return playerPhotoSrc(playerName);
    }

    function makeInsightCardPlayerChip(playerName) {
        const chip = document.createElement('span');
        chip.className = 'insight-card__player-chip';
        const img = document.createElement('img');
        img.className = 'insight-card__player-chip__img';
        img.alt = '';
        img.loading = 'lazy';
        img.src = insightCardRosterPhotoSrc(playerName);
        img.onerror = function() {
            this.onerror = null;
            this.src = 'images/player_default.jpg';
        };
        const strong = document.createElement('strong');
        strong.textContent = playerName;
        chip.appendChild(img);
        chip.appendChild(strong);
        return chip;
    }

    function updateBestConnectionDisplay(season) {
        const el = document.getElementById('best-connection-summary');
        const busiestSubtitle = document.getElementById('busiest-pair-subtitle');
        if (!el) return;
        const bestPairs = getBestAssistPairsForSeason(season);
        if (bestPairs.length === 0) {
            el.textContent = 'No goal + assist pairs in this season selection.';
            if (busiestSubtitle) {
                busiestSubtitle.textContent = 'Busiest pair';
            }
        } else {
            el.textContent = '';
            if (busiestSubtitle) {
                busiestSubtitle.textContent = bestPairs.length > 1 ? 'Busiest Pairs' : 'Busiest pair';
            }
            bestPairs.forEach((best) => {
                const line = document.createElement('span');
                line.className = 'insight-card__connection-line';
                line.appendChild(makeInsightCardPlayerChip(best.player1));
                line.appendChild(document.createTextNode(' \u2194 '));
                line.appendChild(makeInsightCardPlayerChip(best.player2));
                line.appendChild(document.createTextNode(
                    ` — ${best.count} linked goal${best.count === 1 ? '' : 's'}`
                ));
                el.appendChild(line);
            });
        }

        const diverseEl = document.getElementById('most-unique-connections-summary');
        const mostTeammatesSubtitle = document.getElementById('most-teammates-subtitle');
        if (!diverseEl) return;
        const diverseList = getMostDiverseConnectorsForSeason(season);
        if (diverseList.length === 0) {
            diverseEl.textContent = 'No assist links in this season selection.';
            if (mostTeammatesSubtitle) {
                mostTeammatesSubtitle.textContent = 'Linked with most teammates';
            }
            return;
        }
        if (mostTeammatesSubtitle) {
            mostTeammatesSubtitle.textContent = diverseList.length > 1
                ? 'Players linked with most teammates'
                : 'Linked with most teammates';
        }
        diverseEl.textContent = '';
        diverseList.forEach((d) => {
            const line2 = document.createElement('span');
            line2.className = 'insight-card__connection-line';
            line2.appendChild(makeInsightCardPlayerChip(d.player));
            line2.appendChild(document.createTextNode(
                ` — ${d.uniqueCount} different teammate${d.uniqueCount === 1 ? '' : 's'}`
            ));
            diverseEl.appendChild(line2);
        });
    }

    // Event listener for season filter
    seasonFilter.addEventListener('change', function() {
        displayPlayerStats(this.value);
        updateGoalsPieChart(this.value);
        updateAssistsPieChart(this.value);
        updateCardsBarChart(this.value);
    });

    const modal = document.getElementById('individualModal');
    const closeModal = document.querySelector('.modal .close');

    /***************** GAME STATS MODAL ********************/
    function showGameStatsModal(gameID) {
        const gameModal = document.getElementById('gameStatsModal');
        const modalContent = gameModal.querySelector('.modal-content');
        const game = gamesStats[gameID];
        if (!game) {
            return;
        }

        modalContent.innerHTML = '';

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.classList.add('close');
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function() {
            gameModal.style.display = 'none';
        });
        modalContent.appendChild(closeBtn);

        const card = document.createElement('div');
        card.className = 'sv-modal-card';
        const header = document.createElement('div');
        header.className = 'sv-modal-card__header';
        const titleEl = document.createElement('h2');
        titleEl.textContent = `${formatDate(game.date)} · ${formatTime(game.date)}`;
        header.appendChild(titleEl);
        const subEl = document.createElement('p');
        subEl.className = 'sv-modal-card__subtitle';
        subEl.textContent = `vs ${game.opponent} · ${game.our_score}–${game.their_score} (${formatResult(game.result)}${String(game.forfeit) === '1' ? ' by forfeit' : ''})`;
        header.appendChild(subEl);
        if (game.weather) {
            const weatherEl = document.createElement('p');
            weatherEl.className = 'sv-modal-card__subtitle';
            weatherEl.textContent = game.weather;
            header.appendChild(weatherEl);
        }
        card.appendChild(header);

        const body = document.createElement('div');
        body.className = 'sv-modal-card__body';

        const gameDataArray = statsData.filter(stat => stat.game_id === gameID || stat.id === gameID).slice().sort((a, b) => {
            const ea = a.entered_at || '';
            const eb = b.entered_at || '';
            if (ea !== eb) {
                return ea.localeCompare(eb);
            }
            return String(a.stat_id || '').localeCompare(String(b.stat_id || ''));
        });

        if (gameDataArray.length === 0) {
            const noStatsMessage = document.createElement('p');
            noStatsMessage.className = 'sv-modal-card__empty';
            noStatsMessage.textContent = 'No stats recorded for this match.';
            body.appendChild(noStatsMessage);
        } else {
            const gameStatsTable = document.createElement('table');
            gameStatsTable.className = 'sv-data-table';
            gameStatsTable.id = 'game-stats-table';

            const thead = gameStatsTable.createTHead();
            const headerRow = thead.insertRow();
            ['Stat', 'Player', 'Assisted by'].forEach(text => {
                const th = document.createElement('th');
                th.textContent = text;
                headerRow.appendChild(th);
            });

            const tbody = gameStatsTable.createTBody();
            gameDataArray.forEach(gameData => {
                let statTypeText = '';
                switch (gameData.type_of_stat) {
                    case '1': statTypeText = 'Goal'; break;
                    case '2': statTypeText = 'Penalty'; break;
                    case '3': statTypeText = 'Yellow card'; break;
                    case '4': statTypeText = 'Red card'; break;
                    case '5': statTypeText = 'Save'; break;
                    default: statTypeText = 'Unknown';
                }
                const row = tbody.insertRow();
                row.insertCell(0).textContent = statTypeText;
                row.insertCell(1).textContent = gameData.player_name;
                row.insertCell(2).textContent = gameData.type_of_stat === '5'
                    ? '—'
                    : (gameData.assist_player_name || '—');
            });
            body.appendChild(gameStatsTable);
        }

        card.appendChild(body);
        modalContent.appendChild(card);

        gameModal.onclick = function(e) {
            if (e.target === gameModal) {
                gameModal.style.display = 'none';
            }
        };

        gameModal.style.display = 'flex';
    }
    function formatSeasonModalLabel(season) {
        if (season === 'all') return 'All time';
        const parts = season.split('-');
        if (parts.length < 2) return season;
        const name = parts[0].charAt(0).toUpperCase() + parts[0].slice(1);
        return `${name} ${parts[1]}`;
    }

    /**************** INDIVIDUAL MODAL (Atlas layout only) ********************/
    function showIndividualModal(label) {
        const seasonFilterEl = document.getElementById('season-filter');
        const selectedSeason = seasonFilterEl.value;

        let playerStatsData;
        if (selectedSeason === 'all') {
            playerStatsData = playerStats[label];
        } else {
            playerStatsData = playerStats[label]?.seasons[selectedSeason];
        }

        if (!playerStatsData) {
            console.log('No stats found for player: ', label);
            return;
        }

        let g;
        let a;
        let y;
        let r;
        if (selectedSeason === 'all') {
            g = playerStatsData.total_goals;
            a = playerStatsData.total_assists;
            y = playerStatsData.total_yellow_cards;
            r = playerStatsData.total_red_cards;
        } else {
            g = playerStatsData.goals ?? 0;
            a = playerStatsData.assists ?? 0;
            y = playerStatsData.yellow_cards ?? 0;
            r = playerStatsData.red_cards ?? 0;
        }
        const gc = g + a;

        const modalContent = modal.querySelector('.modal-content');
        modalContent.innerHTML = '';

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.classList.add('close');
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function() {
            modal.classList.remove('individual-modal--atlas');
            modal.style.display = 'none';
        });
        modalContent.appendChild(closeBtn);

        const photoSrc = playerPhotoSrc(label);
        const seasonLabel = formatSeasonModalLabel(selectedSeason);

        const card = document.createElement('div');
        card.className = 'player-modal-card player-modal-card--atlas';
        const hero = document.createElement('div');
        hero.className = 'player-modal-atlas__hero player-modal-atlas__hero--fit';
        const heroImg = document.createElement('img');
        heroImg.className = 'player-modal-atlas__hero-img player-modal-atlas__hero-img--contain';
        heroImg.src = photoSrc;
        heroImg.alt = '';
        heroImg.onerror = function() {
            this.src = 'images/player_default.jpg';
        };
        hero.appendChild(heroImg);
        const overlay = document.createElement('div');
        overlay.className = 'player-modal-atlas__hero-overlay';
        const atlasTitle = document.createElement('h2');
        atlasTitle.textContent = label;
        overlay.appendChild(atlasTitle);
        const atlasSeason = document.createElement('p');
        atlasSeason.className = 'player-modal-atlas__season';
        atlasSeason.textContent = seasonLabel;
        overlay.appendChild(atlasSeason);
        hero.appendChild(overlay);
        card.appendChild(hero);

        const ul = document.createElement('ul');
        ul.className = 'player-modal-atlas__stats';
        [
            [g, 'Goals'],
            [a, 'Assists'],
            [gc, 'Goal contributions'],
            [y, 'Yellow cards'],
            [r, 'Red cards']
        ].forEach(([val, lab]) => {
            const li = document.createElement('li');
            const sp = document.createElement('span');
            sp.textContent = lab;
            const strong = document.createElement('strong');
            strong.textContent = String(val);
            li.appendChild(sp);
            li.appendChild(strong);
            ul.appendChild(li);
        });
        card.appendChild(ul);

        modalContent.appendChild(card);

        modal.classList.add('individual-modal--atlas');

        modal.style.display = 'flex';
    }

// Function to update the pie chart based on the selected season
    function updateGoalsPieChart(season) {
        const labels = [];
        const data = [];

        playerNames.forEach(player => {
            if (season === 'all' && playerStats[player].total_goals > 0) {
                labels.push(player);
                data.push(playerStats[player].total_goals);
            } else if (playerStats[player].seasons[season]?.goals > 0) {
                labels.push(player);
                data.push(playerStats[player].seasons[season].goals);
            }
        });

        const chartData = {
            labels: labels,
            datasets: [{
                label: 'Goals',
                data: data,
                backgroundColor: CHART.pieSlices(labels.length),
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        };

        const config = {
            type: 'pie',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                'onClick' : function (evt, item) {
                        var label = this.data.labels[item[0].index];
                        showIndividualModal(label);
                    },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const dataset = context.dataset;
                                const total = dataset.data.reduce((acc, value) => acc + value, 0);
                                const currentValue = dataset.data[context.dataIndex];
                                const percentage = ((currentValue / total) * 100).toFixed(2);
                                return `${context.label}: ${percentage}%`;
                            }
                        },
                    },
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 17,//change the size of the labels
                            }
                        },
                        onClick: function(evt, legendItem, legend) {
                            const index = legendItem.index;
                            const label = legend.chart.data.labels[index];
                            const value = legend.chart.data.datasets[0].data[index];
        
                            // Call a custom function with the label
                            showIndividualModal(label);
                        }
                    },
                    title: {
                        display: true,
                        text: 'Goals Distribution',
                        font: {
                            size: 25
                        }, 
                    }
                }
            },
        };

        if(window.matchMedia("(max-width: 1024px)").matches){
            config.options.aspectRatio = 0.5;
        }

        // Destroy the previous chart instance if it exists
        if (window.playerStatsChart) {
            window.playerStatsChart.destroy();
        }

        // Create a new chart instance
        window.playerStatsChart = new Chart(goalsCtx, config);    
    }

    // Function to update the assists pie chart based on the selected season
    function updateAssistsPieChart(season) {
        const labels = [];
        const data = [];

        playerNames.forEach(player => {
            if (season === 'all' && playerStats[player].total_assists > 0) {
                labels.push(player);
                data.push(playerStats[player].total_assists);
            } else if (playerStats[player].seasons[season]?.assists > 0) {
                labels.push(player);
                data.push(playerStats[player].seasons[season].assists);
            }
        });

        const chartData = {
            labels: labels,
            datasets: [{
                label: 'Assists',
                data: data,
                backgroundColor: CHART.pieSlices(labels.length),
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        };

        const config = {
            type: 'pie',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                'onClick' : function (evt, item) {
                        var label = this.data.labels[item[0].index];
                        showIndividualModal(label);
                    },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const dataset = context.dataset;
                                const total = dataset.data.reduce((acc, value) => acc + value, 0);
                                const currentValue = dataset.data[context.dataIndex];
                                const percentage = ((currentValue / total) * 100).toFixed(2);
                                return `${context.label}: ${percentage}%`;
                            }
                        }
                    },
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 17,//change the size of the labels
                            }
                        },
                        onClick: function(evt, legendItem, legend) {
                            const index = legendItem.index;
                            const label = legend.chart.data.labels[index];
                            const value = legend.chart.data.datasets[0].data[index];
        
                            // Call a custom function with the label
                            showIndividualModal(label);
                        }
                    },
                    title: {
                        display: true,
                        text: 'Assists Distribution',
                        font: {
                            size: 25
                        }, 
                    }
                }
            },
        };

        // Match goals chart: a fixed aspectRatio (previously 1 / 0.7 on mobile) squeezed the pie
        // when the top legend grew with “All seasons”; goals uses 0.5 on narrow viewports only.
        if (window.matchMedia('(max-width: 1024px)').matches) {
            config.options.aspectRatio = 0.5;
        }

        // Destroy the previous chart instance if it exists
        if (window.playerAssistsChart) {
            window.playerAssistsChart.destroy();
        }

        // Create a new chart instance
        window.playerAssistsChart = new Chart(assistsCtx, config);
    }

    function updateCardsBarChart(season) {
        const labels = [];
    const yellowCardsData = [];
    const redCardsData = [];

    playerNames.forEach(player => {
        let yellowCards = 0;
        let redCards = 0;

        if (season === 'all') {
            yellowCards = playerStats[player].total_yellow_cards || 0;
            redCards = playerStats[player].total_red_cards || 0;
        } else {
            yellowCards = playerStats[player].seasons[season]?.yellow_cards || 0;
            redCards = playerStats[player].seasons[season]?.red_cards || 0;
        }

        if (yellowCards > 0 || redCards > 0) {
            labels.push(player);
            yellowCardsData.push(yellowCards);
            redCardsData.push(redCards);
        }
    });

    const chartData = {
        labels: labels,
        datasets: [
            {
                label: 'Yellow Cards',
                data: yellowCardsData,
                backgroundColor: 'rgb(255, 241, 118)',
                borderColor: CHART.deep,
                borderWidth: 2
            },
            {
                label: 'Red Cards',
                data: redCardsData,
                backgroundColor: 'rgb(198, 40, 40)',
                borderColor: CHART.deep,
                borderWidth: 2
            }
        ]
    };

    const config = {
        type: 'bar',
        data: chartData,
        options: {
            scales: {
                x: {
                    stacked: true,
                    ticks: {
                        font: {
                            size: 18, // Set the font size for x-axis labels
                        },
                    },
                },
                y: {
                    stacked: true,
                    ticks: {
                        stepSize: 1,
                        font: {
                            size: 18, // Set the font size for y-axis labels
                        },
                    },
                },
            },
            responsive: true,
            maintainAspectRatio: false,
            onClick: function (evt, item) {
                if (item.length > 0) {
                    const label = this.data.labels[item[0].index];
                    showIndividualModal(label);
                }
            },
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        generateLabels: function(chart) {
                            return [
                                {
                                    text: 'Yellow Cards',
                                    fillStyle: 'rgb(255, 241, 118)',
                                    strokeStyle: CHART.deep,
                                    lineWidth: 2,
                                    hidden: false,
                                    index: 0
                                },
                                {
                                    text: 'Red Cards',
                                    fillStyle: 'rgb(198, 40, 40)',
                                    strokeStyle: CHART.deep,
                                    lineWidth: 2,
                                    hidden: false,
                                    index: 1
                                }
                            ];
                        }
                    }
                },
                title: {
                    display: true,
                    text: 'Cards Distribution',
                    font: {
                        size: 25
                    },
                }
            }
        },
    };

    // Destroy the previous chart instance if it exists
    if (window.playerCardsChart) {
        window.playerCardsChart.destroy();
    }

    // Create a new chart instance
    window.playerCardsChart = new Chart(cardsCtx, config);
}


    // Function to update the line chart based on the season
    // Past this many games the line chart turns into an unreadable smear, so
    // it's hidden instead. A season (~12 games) always fits; "All Seasons"
    // only shows it once narrowed down by opponent / time / temperature.
    const LINE_CHART_MAX_GAMES_MOBILE = 25;
    const LINE_CHART_MAX_GAMES_DESKTOP = 60;
    const lineChartMobileQuery = window.matchMedia('(max-width: 640px)');
    const lineChartContainer = document.getElementById('line-chart-container');
    let lineChartGames = [];

    // Rotating a phone / resizing across the breakpoint can change whether it fits.
    lineChartMobileQuery.addEventListener('change', () => updateLineChart(lineChartGames));

    function updateLineChart(filteredGames) {
        lineChartGames = filteredGames;
        const maxGames = lineChartMobileQuery.matches ? LINE_CHART_MAX_GAMES_MOBILE : LINE_CHART_MAX_GAMES_DESKTOP;
        if (filteredGames.length > maxGames) {
            if (window.lineChart) {
                window.lineChart.destroy();
                window.lineChart = null;
            }
            lineChartContainer.style.display = 'none';
            return;
        }
        lineChartContainer.style.display = '';

        const labels = [];
        const resultData = [];
        const goalsData = [];
    
        for (let i = filteredGames.length - 1; i >= 0; i--) {
            const game = filteredGames[i];
            labels.push(new Date(game.date).toLocaleDateString(undefined, { month: 'numeric', day: 'numeric', year: '2-digit' }));
            const result = game.result;
            if (result === '3') {
                resultData.push(2);
            } else if (result === '1') {
                resultData.push(1);
            } else if (result === '0') {
                resultData.push(0);
            }
            goalsData.push(game.our_score); // Add our_score to goalsData
        }
    
        const chartData = {
            labels: labels,
            datasets: [
                {
                    label: 'Result (Win / Draw / Loss)',
                    data: resultData,
                    fill: true,
                    backgroundColor: CHART.lineResultFill,
                    borderColor: CHART.lineResult,
                    borderWidth: 3,
                    pointRadius: 3,
                    pointBackgroundColor: CHART.lineResult,
                    tension: 0,
                    yAxisID: 'y',
                },
                {
                    label: 'Our goals (score)',
                    data: goalsData,
                    fill: true,
                    backgroundColor: CHART.lineGoalsFill,
                    borderColor: CHART.lineGoals,
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: CHART.lineGoals,
                    tension: 0.2,
                    yAxisID: 'y1',
                }
            ]
        };
    
        const config = {
            type: 'line',
            data: chartData,
            options: {
                scales: {
                    x: {
                        ticks: {
                            font: {
                                size: 12, // Set the font size for x-axis labels
                            },
                        },
                    },
                    y: {
                        type: 'linear',
                        position: 'left',
                        ticks: {
                            font: {
                                size: 18, // Set the font size for y-axis labels

                            },
                            color: CHART.lineResult,
                            callback: function(value) {
                                if (value === 2) return 'Win';
                                if (value === 1) return 'Draw';
                                if (value === 0) return 'Loss';
                                return '';
                            }
                        },
                        title: {
                            display: true,
                            text: 'Match result',
                            color: CHART.lineResult,
                            font: { size: 13, weight: '600' }
                        },
                        min: 0,
                        max: 2.5,
                        stepSize: 1
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        min: 0,
                        ticks: {
                            font: {
                                size: 18, // Set the font size for y-axis labels
                                weight: 'bold'
                            },
                            color: CHART.lineGoals,
                            callback: function(value) {
                                return Number.isInteger(value) ? value : null; // Only show integer values
                            }
                        },
                        grid: {
                            drawOnChartArea: false, // Only want the grid lines for one axis to show up
                        },
                        title: {
                            display: true,
                            text: 'Goals we scored',
                            color: CHART.lineGoals,
                            font: { size: 13, weight: '600' }
                        },
                    },
                },
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1000, // Set the duration of the animation
                    easing: 'easeInOutQuad', // Set the easing function for the animation
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 16,
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: 'Results (amber, left) vs our goals (teal, right)',
                        font: {
                            size: 22
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.datasetIndex === 0) { // Result dataset
                                    if (context.parsed.y === 2) {
                                        label += 'Win';
                                    } else if (context.parsed.y === 1) {
                                        label += 'Draw';
                                    } else if (context.parsed.y === 0) {
                                        label += 'Loss';
                                    }
                                } else if (context.datasetIndex === 1) { // Goals dataset
                                    label += context.parsed.y;
                                }
                                return label;
                            }
                        }
                    }
                }
            },
        };
    
        // Destroy the previous chart instance if it exists
        if (window.lineChart) {
            window.lineChart.destroy();
        }
    
        // Create a new chart instance
        window.lineChart = new Chart(lineChartCtx, config);
    }

    gamesFilter.addEventListener('change', function() {
       // updateLineChart(this.value);
    });

    // Populate the season filter based on the data in statsData
    const seasonSeasons = new Set();

    statsData.forEach(stat => {
        const date = new Date(stat.date);
        const year = date.getFullYear();
        const month = date.getMonth() + 1; // getMonth() returns 0-11
        let season = '';

        if (month >= 1 && month <= 6) {
            season = `spring-${year}`;
        } else if (month >= 8 && month <= 12) {
            season = `fall-${year}`;
        }

        if (season) {
            seasonSeasons.add(season);
        }
    });

    // Convert seasonSeasons set to an array and sort it to find the latest season
    const sortedSeasonSeasons = Array.from(seasonSeasons).sort((a, b) => {
        const [seasonA, yearA] = a.split('-');
        const [seasonB, yearB] = b.split('-');
        if (yearA === yearB) {
            return seasonA === 'fall' ? -1 : 1;
        }
        return yearB - yearA;
    });

    // Add options to the season filter
    sortedSeasonSeasons.forEach((season, index) => {
        const option = document.createElement('option');
        option.value = season;
        option.textContent = season.charAt(0).toUpperCase() + season.slice(1).replace('-', ' ');
        seasonFilter.appendChild(option);

        //chemistryFilter.appendChild(option);

        // Set the latest season as the selected option
        if (index === 0) {
            seasonFilter.value = season;
            //chemistryFilter.value = season;
        }
    });

    // Populate the games filter based on the data in gamesData
    const gameSeasons = new Set();

    gamesData.forEach(game => {
        const date = new Date(game.date);
        const year = date.getFullYear();
        const month = date.getMonth() + 1; // getMonth() returns 0-11
        let season = '';

        if (month >= 1 && month <= 6) {
            season = `spring-${year}`;
        } else if (month >= 8 && month <= 12) {
            season = `fall-${year}`;
        }

        if (season) {
            gameSeasons.add(season);
        }
    });

    // Convert gameSeasons set to an array and sort it to find the latest season
    const sortedGameSeasons = Array.from(gameSeasons).sort((a, b) => {
        const [seasonA, yearA] = a.split('-');
        const [seasonB, yearB] = b.split('-');
        if (yearA === yearB) {
            return seasonA === 'fall' ? -1 : 1;
        }
        return yearB - yearA;
    });

    // Add options to the games filter
    sortedGameSeasons.forEach((season, index) => {
        const option = document.createElement('option');
        option.value = season;
        option.textContent = season.charAt(0).toUpperCase() + season.slice(1).replace('-', ' ');
        gamesFilter.appendChild(option);

        // Set the latest season as the selected option
        if (index === 0) {
            gamesFilter.value = season;
        }
    });

    // Trigger the filtering logic based on the initially set option
    displayPlayerStats(seasonFilter.value);
    displayGames();
    displaySeasonResults();
    updateGoalsPieChart(seasonFilter.value);
    updateAssistsPieChart(seasonFilter.value);
    updateCardsBarChart(seasonFilter.value);
    //updateLineChart(gamesFilter.value);


/**************************** Start of Spidergram **********************************************/    
// Function to populate the chemistryFilter with options
function populateChemistryFilter() {
    const chemistryFilter = document.getElementById('chemistry-filter');
    const seasons = Array.from(new Set(statsData.map(stat => getSeason(stat.date))));

    // Add an option for 'all'
    const allOption = document.createElement('option');
    allOption.value = 'all';
    allOption.textContent = 'All Seasons';
    chemistryFilter.appendChild(allOption);

    // Add options for each unique season
    sortedSeasonSeasons.forEach((season, index) => {
        const option = document.createElement('option');
        option.value = season;
        option.textContent = season.charAt(0).toUpperCase() + season.slice(1).replace('-', ' ');
        chemistryFilter.appendChild(option);

        if (index === 0) {
            chemistryFilter.value = season;
        }   
    });
}
   
// Function to update the graph based on the selected season
function updateGraphForSeason(season) {
    const connections = {};

    // Filter statsData based on the selected season
    const filteredStatsData = season === 'all' ? statsData : statsData.filter(stat => getSeason(stat.date) === season);

     // Process the filteredStatsData object to build connections
    filteredStatsData.forEach(stat => {
        const playerName = stat.player_name;
        const assistPlayerName = stat.assist_player_name;

         // Exclude connections where assistPlayerName is null
         if (!assistPlayerName) return;

        if (!connections[playerName]) {
            connections[playerName] = {};
        }
        if (!connections[assistPlayerName]) {
            connections[assistPlayerName] = {};
        }

        if (!connections[playerName][assistPlayerName]) {
            connections[playerName][assistPlayerName] = { assists: 0, assistedBy: 0, count: 0 };
        }
        if (!connections[assistPlayerName][playerName]) {
            connections[assistPlayerName][playerName] = { assists: 0, assistedBy: 0, count: 0 };
        }

        connections[playerName][assistPlayerName].assists++;
        connections[assistPlayerName][playerName].assistedBy++;
        connections[playerName][assistPlayerName].count++;
        connections[assistPlayerName][playerName].count++;


    });

    // Create nodes and links for the graph
    const nodes = Array.from(new Set(Object.keys(connections).flatMap(player => [player, ...Object.keys(connections[player])])))
        .map(id => ({ id }));
    const links = [];
    const seenPairs = new Set();
    Object.keys(connections).forEach(player => {
        Object.keys(connections[player]).forEach(connection => {
            const lo = player < connection ? player : connection;
            const hi = player < connection ? connection : player;
            const key = `${lo}\0${hi}`;
            if (seenPairs.has(key)) {
                return;
            }
            seenPairs.add(key);
            const edge = connections[player][connection];
            links.push({
                source: player,
                target: connection,
                assists: edge.assists,
                assistedBy: edge.assistedBy,
                count: edge.count
            });
        });
    });

    const graphHost = document.getElementById('graph-container');
    if (!graphHost) {
        return;
    }
    d3.select(graphHost).selectAll('.chem-graph__hint, .chem-graph__empty').remove();

    if (nodes.length === 0 || links.length === 0) {
        d3.select(graphHost).append('p')
            .attr('class', 'chem-graph__empty')
            .text('No assist connections for this season yet.');
        return;
    }

    const W = Math.max(300, graphHost.clientWidth || graphHost.offsetWidth || 640);
    const H = Math.min(560, Math.max(380, Math.round(W * 0.56)));
    const avatar = 56;
    const avatarHalf = avatar / 2;

    const rootSvg = d3.select(graphHost).append('svg')
        .attr('class', 'chem-graph')
        .attr('width', '100%')
        .attr('height', H)
        .attr('viewBox', `0 0 ${W} ${H}`)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('role', 'img')
        .attr('aria-label', 'Team chemistry network: players linked by goals and assists');

    const defs = rootSvg.append('defs');
    const filter = defs.append('filter')
        .attr('id', 'chem-node-shadow')
        .attr('x', '-40%')
        .attr('y', '-40%')
        .attr('width', '180%')
        .attr('height', '180%');
    filter.append('feDropShadow')
        .attr('dx', 0)
        .attr('dy', 3)
        .attr('stdDeviation', 2.5)
        .attr('flood-color', 'rgba(13, 77, 13, 0.35)');

    const viewport = rootSvg.append('g').attr('class', 'chem-graph__viewport');

    const zoom = d3.zoom()
        .scaleExtent([0.28, 4.5])
        .filter(event => {
            if (event.type === 'wheel' || event.type === 'dblclick') {
                return true;
            }
            const t = event.target;
            if (t && typeof t.closest === 'function' && t.closest('.chem-graph__node')) {
                return false;
            }
            return !event.button;
        })
        .on('zoom', event => {
            viewport.attr('transform', event.transform);
        });

    rootSvg.call(zoom);

    let shouldCenterAndFit = true;
    let fitScheduled = false;
    let suppressNodeClickUntil = 0;
    let dragStartXY = null;

    const simulation = d3.forceSimulation(nodes)
        .force('link', d3.forceLink(links).id(d => d.id)
            .distance(d => 88 + Math.min(40, (d.count || 1) * 6))
            .strength(0.9))
        // distanceMax: players only push apart when they're near each other.
        // Without it, a pair linked only to each other (no connection to the
        // main group) gets shoved far off, and fitting both on screen shrinks
        // everyone.
        .force('charge', d3.forceManyBody().strength(-320).distanceMax(260))
        .force('center', d3.forceCenter(W / 2, H / 2))
        // forceCenter only moves the graph as a whole; this gentle pull is what
        // keeps those disconnected pairs/trios parked next to the main group.
        .force('x', d3.forceX(W / 2).strength(0.07))
        .force('y', d3.forceY(H / 2).strength(0.07))
        .force('collide', d3.forceCollide().radius(avatarHalf + 10));

    const linkG = viewport.append('g').attr('class', 'chem-graph__links');

    const linkPath = linkG.selectAll('path')
        .data(links)
        .enter()
        .append('path')
        .attr('class', 'chem-graph__link')
        .attr('stroke-width', d => Math.max(1.15, Math.min(6.2, 0.9 + d.count * 0.95)))
        .attr('stroke-opacity', d => Math.min(0.72, 0.2 + d.count * 0.09));

    const node = viewport.append('g')
        .attr('class', 'chem-graph__nodes')
        .selectAll('g')
        .data(nodes)
        .enter()
        .append('g')
        .attr('class', 'chem-graph__node');

    node.append('circle')
        .attr('class', 'chem-graph__node-ring')
        .attr('r', avatarHalf + 3)
        .attr('fill', '#fff')
        .attr('stroke', '#228B22')
        .attr('stroke-width', 2.25)
        .attr('filter', 'url(#chem-node-shadow)');

    node.append('foreignObject')
        .attr('width', avatar)
        .attr('height', avatar)
        .attr('x', -avatarHalf)
        .attr('y', -avatarHalf)
        .append('xhtml:div')
        .attr('class', 'chem-graph__avatar-wrap')
        .append('img')
        .attr('src', d => playerPhotoSrc(d.id))
        .attr('onerror', "this.onerror=null;this.src='images/player_default.jpg';")
        .attr('alt', d => d.id);

    /* Top transparent circle: clicks on <img> inside foreignObject often don’t bubble to the parent <g> */
    function onNodeActivate(event, d) {
        event.stopPropagation();
        if (Date.now() < suppressNodeClickUntil) {
            return;
        }
        focusOnNode(d);
    }

    node.append('circle')
        .attr('class', 'chem-graph__node-hit')
        .attr('r', avatarHalf + 4)
        .attr('fill', 'transparent')
        .attr('stroke', 'none')
        .style('pointer-events', 'all')
        .on('click', onNodeActivate);

    node.call(d3.drag()
        .clickDistance(6)
        .on('start', dragstarted)
        .on('drag', dragged)
        .on('end', dragended));

    const labels = viewport.append('g')
        .attr('class', 'chem-graph__labels')
        .selectAll('text')
        .data(nodes)
        .enter()
        .append('text')
        .attr('class', 'chem-graph__label')
        .attr('dy', avatarHalf + 18)
        .text(d => d.id);

    function curvedPath(d) {
        const sx = d.source.x;
        const sy = d.source.y;
        const tx = d.target.x;
        const ty = d.target.y;
        const mx = (sx + tx) / 2;
        const my = (sy + ty) / 2;
        const dx = tx - sx;
        const dy = ty - sy;
        const len = Math.hypot(dx, dy) || 1;
        const flip = ((d.source.index || 0) + (d.target.index || 0)) % 2 === 0 ? 1 : -1;
        const curve = Math.min(72, len * 0.42) * flip;
        const ox = (-dy / len) * curve;
        const oy = (dx / len) * curve;
        return `M${sx},${sy} Q${mx + ox},${my + oy} ${tx},${ty}`;
    }

    function ticked() {
        linkPath.attr('d', curvedPath);

        node.attr('transform', d => `translate(${d.x},${d.y})`);

        labels
            .attr('x', d => d.x)
            .attr('y', d => d.y)
            .attr('dx', function() {
                return -this.getComputedTextLength() / 2;
            });
    }

    simulation.on('tick', () => {
        ticked();
        if (shouldCenterAndFit && !fitScheduled && simulation.alpha() < 0.06) {
            fitScheduled = true;
            window.requestAnimationFrame(() => {
                centerAndFitGraph();
            });
        }
    });

    function dragstarted(event) {
        if (event.sourceEvent) {
            event.sourceEvent.stopPropagation();
        }
        dragStartXY = { x: event.x, y: event.y };
        shouldCenterAndFit = false;
        if (!event.active) {
            simulation.alphaTarget(0.35).restart();
        }
        event.subject.fx = event.subject.x;
        event.subject.fy = event.subject.y;
    }

    function dragged(event) {
        event.subject.fx = event.x;
        event.subject.fy = event.y;
    }

    function dragended(event) {
        if (!event.active) {
            simulation.alphaTarget(0);
        }
        event.subject.fx = null;
        event.subject.fy = null;
        if (dragStartXY) {
            const moved = Math.hypot(event.x - dragStartXY.x, event.y - dragStartXY.y) > 6;
            dragStartXY = null;
            if (moved) {
                suppressNodeClickUntil = Date.now() + 280;
            }
        }
    }

    let isTransitioning = false;

    function focusOnNode(node) {
        if (isTransitioning) {
            return;
        }
        isTransitioning = true;
        shouldCenterAndFit = false;
        const scale = 2.15;
        const tx = W / 2 - node.x * scale;
        const ty = H / 2 - node.y * scale;
        rootSvg.transition()
            .duration(650)
            .call(zoom.transform, d3.zoomIdentity.translate(tx, ty).scale(scale))
            .on('end', () => {
                isTransitioning = false;
                showConnections(node.id);
            });
    }

    function centerAndFitGraph() {
        if (!shouldCenterAndFit) {
            return;
        }
        const b = viewport.node().getBBox();
        if (!b.width || !b.height) {
            return;
        }
        const pad = 52;
        const scale = Math.min((W - pad * 2) / b.width, (H - pad * 2) / b.height, 2.4) * 0.9;
        const tx = W / 2 - (b.x + b.width / 2) * scale;
        const ty = H / 2 - (b.y + b.height / 2) * scale;
        rootSvg.transition()
            .duration(700)
            .call(zoom.transform, d3.zoomIdentity.translate(tx, ty).scale(scale));
    }

    d3.select(graphHost).append('p')
        .attr('class', 'chem-graph__hint')
        .text('Drag to arrange · Scroll or pinch to zoom · Click a player for connections');

    function showConnections(player) {
        showChemistryModal(player);
    }

    function rosterPhotoSrc(playerName) {
        return playerPhotoSrc(playerName);
    }

    function setRosterPhoto(img, playerName) {
        img.src = rosterPhotoSrc(playerName);
        img.alt = playerName;
        img.onerror = function() {
            this.onerror = null;
            this.src = 'images/player_default.jpg';
        };
    }

    function showChemistryModal(player) {
        const chemModal = document.getElementById('chemistryModal');
        const modalContent = chemModal.querySelector('.modal-content');
        modalContent.innerHTML = '';

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.classList.add('close');
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function() {
            chemModal.style.display = 'none';
        });
        modalContent.appendChild(closeBtn);

        const card = document.createElement('div');
        card.className = 'sv-modal-card';
        const header = document.createElement('div');
        header.className = 'sv-modal-card__header sv-modal-card__header--chemistry';

        const headerPhoto = document.createElement('img');
        headerPhoto.className = 'sv-modal-card__header-photo';
        setRosterPhoto(headerPhoto, player);

        const headerText = document.createElement('div');
        headerText.className = 'sv-modal-card__header-text';
        const title = document.createElement('h2');
        title.textContent = `Connections · ${player}`;
        headerText.appendChild(title);
        const sub = document.createElement('p');
        sub.className = 'sv-modal-card__subtitle';
        const chemSeason = chemistryFilter.value;
        const seasonTitle = formatSeasonModalLabel(chemSeason);
        sub.textContent = seasonTitle;
        headerText.appendChild(sub);

        header.appendChild(headerPhoto);
        header.appendChild(headerText);
        card.appendChild(header);

        const body = document.createElement('div');
        body.className = 'sv-modal-card__body';

        const connectionsTable = document.createElement('table');
        connectionsTable.className = 'sv-data-table';
        connectionsTable.id = 'connections-table';

        const tableHeader = document.createElement('thead');
        const headerRow = document.createElement('tr');
        [
            'Player',
            'Total',
            `Assisted by ${player}`,
            `Assisted ${player}`
        ].forEach(text => {
            const th = document.createElement('th');
            th.textContent = text;
            headerRow.appendChild(th);
        });
        tableHeader.appendChild(headerRow);
        connectionsTable.appendChild(tableHeader);

        const tableBody = document.createElement('tbody');
        Object.keys(connections[player]).forEach(connection => {
            const row = document.createElement('tr');
            const cell1 = document.createElement('td');
            cell1.className = 'connections-table__player';
            const av = document.createElement('img');
            av.className = 'connections-table__avatar';
            setRosterPhoto(av, connection);
            const nameSpan = document.createElement('span');
            nameSpan.className = 'connections-table__player-name';
            nameSpan.textContent = connection;
            cell1.appendChild(av);
            cell1.appendChild(nameSpan);
            row.appendChild(cell1);
            const cell2 = document.createElement('td');
            const totalConnections = connections[player][connection].assists + connections[player][connection].assistedBy;
            cell2.textContent = totalConnections;
            row.appendChild(cell2);
            const cell3 = document.createElement('td');
            cell3.textContent = connections[player][connection].assistedBy;
            row.appendChild(cell3);
            const cell4 = document.createElement('td');
            cell4.textContent = connections[player][connection].assists;
            row.appendChild(cell4);
            tableBody.appendChild(row);
        });
        connectionsTable.appendChild(tableBody);
        body.appendChild(connectionsTable);
        card.appendChild(body);
        modalContent.appendChild(card);

        chemModal.onclick = function(e) {
            if (e.target === chemModal) {
                chemModal.style.display = 'none';
            }
        };

        chemModal.style.display = 'flex';
    }
}

    // Initial call to populate the chemistryFilter with options
    populateChemistryFilter();

    // Initial call to update the graph based on the default season
    updateGraphForSeason(chemistryFilter.value);
    updateBestConnectionDisplay(chemistryFilter.value);

    // Add event listener to update the graph when the season changes
    chemistryFilter.addEventListener('change', function() {
        const gc = document.getElementById('graph-container');
        if (gc) {
            d3.select(gc).selectAll('svg').remove();
            d3.select(gc).selectAll('.chem-graph__hint, .chem-graph__empty').remove();
        }
        updateGraphForSeason(this.value);
        updateBestConnectionDisplay(this.value);
    });
    
});


let currentPage = 1;
const rowsPerPage = 20;
gamesTableId = 'games-data';

function displayTablePage(tableId, page) {
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tr');
    const totalRows = rows.length;
    // rows[0] is the header, so it doesn't count toward pages.
    const totalPages = Math.max(1, Math.ceil((totalRows - 1) / rowsPerPage));

    // Hide all rows
    for (let i = 1; i < totalRows; i++) {
        rows[i].style.display = 'none';
    }

    // Show rows for the current page
    const start = (page - 1) * rowsPerPage + 1;
    const end = page * rowsPerPage + 1;
    for (let i = start; i < end && i < totalRows; i++) {
        rows[i].style.display = '';
    }

    // Update pagination controls
    if(totalPages <= 1){
        document.getElementById('pagination-controls').style.display = 'none';
    }
    else {
        document.getElementById('pagination-controls').style.display = 'flex';
    }
    document.getElementById('pageInfo').textContent = `Page ${page} of ${totalPages}`;
    // Set both every time — a button hidden on an earlier page (or before a
    // filter changed the page count) has to come back when it applies again.
    document.getElementById('prevPage').style.display = page > 1 ? 'flex' : 'none';
    document.getElementById('nextPage').style.display = page < totalPages ? 'flex' : 'none';
    //document.getElementById('prevPage').disabled = page === 1;
    //document.getElementById('nextPage').disabled = page === totalPages;
}

function prevPage() {
    if (currentPage > 1) {
        currentPage--;
        displayTablePage(gamesTableId, currentPage);
    }
}

function nextPage() {
    const table = document.getElementById('games-data');
    const totalRows = table.getElementsByTagName('tr').length;
    const totalPages = Math.ceil((totalRows - 1) / rowsPerPage);
    if (currentPage < totalPages) {
        currentPage++;
        displayTablePage(gamesTableId, currentPage);
    }
}

function scrollToTop() {
    window.scrollTo(0, 0);
}

