/** e.g. "10/3/26 · 8 AM · vs The Vicious Turtles" — same as the Add Stats game dropdown. */
function gameLabel(game) {
    const d = new Date(String(game.date).replace(' ', 'T'));
    const day = d.toLocaleDateString('en-US', { month: 'numeric', day: 'numeric', year: '2-digit' });
    const h = d.getHours() % 12 || 12;
    const time = h + (d.getMinutes() ? ':' + String(d.getMinutes()).padStart(2, '0') : '') + (d.getHours() < 12 ? ' AM' : ' PM');
    return `${day} · ${time} · vs ${game.opponent}`;
}

document.addEventListener('DOMContentLoaded', function() {
    const gamesStats = {};
    const gameIdInput = document.querySelector('#game_id');
    gameIdInput.value = generateID();
    const manageStatsFilterGame = document.getElementById('manage-stats-filter-game');
    const gamesFilter = document.getElementById('games-filter-date-range');
    const manageStatsTable = document.getElementById('manage-stats-table');
    const gamesTable = document.getElementById('games_table');
    const addGameForm = document.getElementById('add-game');
    const errorMessage = document.getElementById('add-game-error-message');


     /*************************************** MANAGE STATS DATA  ************************************/
    //populate the filter options for the Manage Stats Table
    // Add options to the games filter
        gamesData.forEach(game => {
            const option = document.createElement('option');
            option.value = game.game_id;
            option.textContent = gameLabel(game);
            manageStatsFilterGame.appendChild(option);
        });


     //Filter by game listener for the Manage Stats Table
    manageStatsFilterGame.addEventListener('change', function() {
        const selectedGame = manageStatsFilterGame.value;
        filterStatsByGame(selectedGame);
    });

    //Filter by game function for the Manage Stats Table
    function filterStatsByGame(gameId) {
        // Clear the existing table rows
        console.log('gameId inside filterStatsByGame: ', gameId);
        const rows = manageStatsTable.getElementsByTagName('tr');
        for (let i = rows.length - 1; i > 0; i--) {
            //if(rows[i].game_id !== gameId) {
            manageStatsTable.deleteRow(i);
            //}
        }
        //Populate the Manage Stats Table
        statsData.forEach(stat => {
            if(gameId === 'all' || stat.game_id === gameId) {
                const row = manageStatsTable.insertRow();
                //row.insertCell(0).textContent = stat.stat_id;
                row.insertCell(0).textContent = stat.player_name;
                row.insertCell(1).textContent = formatDate(stat.date);
                if(stat.type_of_stat === '1') {
                    row.insertCell(2).textContent = 'Goal';
                }
                else if(stat.type_of_stat === '2') {
                    row.insertCell(2).textContent = 'Penalty Kick';
                }
                else if(stat.type_of_stat === '3') {
                    row.insertCell(2).textContent = 'Yellow Card';
                }
                else if(stat.type_of_stat === '4') {
                    row.insertCell(2).textContent = 'Red Card';
                }
                else if(stat.type_of_stat === '5') {
                    row.insertCell(2).textContent = 'Save';
                }
                row.insertCell(3).textContent = stat.assist_player_name;
                const actionCell = row.insertCell(4);
                const deleteForm = document.createElement('form');
                deleteForm.action = 'delete_stat.php';
                deleteForm.method = 'POST';
                deleteForm.style.display = 'inline';
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'stat_id';
                hiddenInput.value = stat.stat_id;
                const deleteButton = document.createElement('input');
                deleteButton.type = 'submit';
                deleteButton.value = 'Delete';
                deleteForm.appendChild(hiddenInput);
                deleteForm.appendChild(deleteButton);
                actionCell.appendChild(deleteForm);

            }
        });
    }

    // Function to get the latest game ID from statsData
    function getLatestGameID() {
        let latestDate = null;
        let latestGameID = null;
        gamesData.forEach(game => {
            const gameDate = new Date(game.date);
            if (!latestDate || gameDate > latestDate) {
                latestDate = gameDate;
                latestGameID = game.game_id;
            }
        });
        return latestGameID;
    }

    // getting latest game id to populate the filter
    const latestGameID = getLatestGameID();


    //Initial display of all stats
    filterStatsByGame(latestGameID);
    manageStatsFilterGame.value = latestGameID;

    /*************************************** GAME DATA  *************************************/
    
    // Opponent suggestions (past games + unique list)
    const opponentDatalist = document.getElementById('opponent-datalist');
    if (opponentDatalist) {
        const opponents = [...new Set(gamesData.map(game => game.opponent).filter(Boolean))].sort();
        opponents.forEach(opponent => {
            const option = document.createElement('option');
            option.value = opponent;
            opponentDatalist.appendChild(option);
        });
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
            date: gameDate,
            field: gameField,
            result: gameResult,
            our_score: gameOurScore,
            their_score: gameTheirScore,
            forfeit: String(game.forfeit) === '1',
            opponent: gameOpponent,
            season: getSeason(gameDate)
        };
    });
    
   // Optionally, you can display the gamesStats data in the HTML table
   function displayGames(season) {
        gamesTable.innerHTML = `
            <thead><tr>
                <th>Date</th>
                <th>Result</th>
                <th>Our Score</th>
                <th>Their Score</th>
                <th>Opponent</th>
                <th>Action</th>
            </tr></thead>
            <tbody></tbody>
        `;
        const gamesTbody = gamesTable.querySelector('tbody');

        const labelFor = ['Date', 'Result', 'Our score', 'Their score', 'Opponent', 'Action'];

        for (const gameID in gamesStats) {
            if (season === 'all' || gamesStats[gameID].season === season) {
                const row = gamesTbody.insertRow();
                const c0 = row.insertCell(0);
                c0.dataset.label = labelFor[0];
                c0.textContent = formatDate(gamesStats[gameID].date);
                const c1 = row.insertCell(1);
                c1.dataset.label = labelFor[1];
                c1.textContent = formatResult(gamesStats[gameID].result) + (gamesStats[gameID].forfeit ? ' (forfeit)' : '');
                const c2 = row.insertCell(2);
                c2.dataset.label = labelFor[2];
                c2.textContent = gamesStats[gameID].our_score;
                const c3 = row.insertCell(3);
                c3.dataset.label = labelFor[3];
                c3.textContent = gamesStats[gameID].their_score;
                const c4 = row.insertCell(4);
                c4.dataset.label = labelFor[4];
                c4.textContent = gamesStats[gameID].opponent;
                const actionCell = row.insertCell(5);
                actionCell.dataset.label = labelFor[5];
                const editButton = document.createElement('button');
                editButton.type = 'button';
                editButton.textContent = 'Edit';
                editButton.classList.add('edit-button');
                editButton.setAttribute('data-game-id', gameID);
                editButton.setAttribute('data-date', gamesStats[gameID].date);
                editButton.setAttribute('data-our-score', gamesStats[gameID].our_score);
                editButton.setAttribute('data-their-score', gamesStats[gameID].their_score);
                editButton.setAttribute('data-field', gamesStats[gameID].field);
                editButton.setAttribute('data-opponent', gamesStats[gameID].opponent);
                editButton.setAttribute('data-forfeit', gamesStats[gameID].forfeit ? '1' : '0');
                actionCell.appendChild(editButton);
            }
        }

        const editButtons = document.querySelectorAll('.edit-button');
        const modal = document.getElementById('edit-modal');

        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const gameId = this.getAttribute('data-game-id');
                const gameDateTotal = this.getAttribute('data-date');
                const gameDate = gameDateTotal.split(' ')[0];
                const gameTime = gameDateTotal.split(' ')[1];
                const gameOurScore = this.getAttribute('data-our-score');
                const gameTheirScore = this.getAttribute('data-their-score');
                const gameField = this.getAttribute('data-field');
                const gameOpponent = this.getAttribute('data-opponent');
                console.log('gameOpponent: ', gameOpponent);
                
                document.getElementById('edit_game_id').value = gameId;
                document.getElementById('edit_date').value = gameDate;
                switch(gameTime)   {
                    case "08:00:00":
                        document.getElementById('edit_time').value = "08:00";
                        break;
                    case "10:00:00":
                        document.getElementById('edit_time').value = "10:00";
                        break;
                    case "12:00:00":
                        document.getElementById('edit_time').value = "12:00";
                        break;
                    case "14:00:00":
                        document.getElementById('edit_time').value = "14:00";
                        break;
                    case "16:00:00":
                        document.getElementById('edit_time').value = "16:00";
                        break;
                    default:
                        document.getElementById('edit_time').value = "08:00";
                        break;
                }

                document.getElementById('edit_our_score').value = gameOurScore;
                document.getElementById('edit_their_score').value = gameTheirScore;
                document.getElementById('edit_field').value = gameField;
                document.getElementById('edit_opponent_input').value = gameOpponent;
                document.getElementById('edit_forfeit').checked = this.getAttribute('data-forfeit') === '1';
                    
                modal.style.display = 'block';
            });
        });

    }

    const editGameModal = document.getElementById('edit-modal');
    const editGameModalClose = editGameModal ? editGameModal.querySelector('.close') : null;
    if (editGameModal && editGameModalClose) {
        editGameModalClose.addEventListener('click', function() {
            editGameModal.style.display = 'none';
        });
        window.addEventListener('click', function(event) {
            if (event.target === editGameModal) {
                editGameModal.style.display = 'none';
            }
        });
    }

    // Function to get the latest date from gamesStats
    function getLatestSeasonForGamesFilter() {
        let latestDate = null;
        for (const gameID in gamesStats) {
            const gameDate = new Date(gamesStats[gameID].date);
            if (!latestDate || gameDate > latestDate) {
                latestDate = gameDate;
            }
        }

        const theSeason = getSeason(latestDate);
        return theSeason;
    }

    const addGameSelect = document.getElementById('date');

    addGameSelect.addEventListener('change', function() {
        errorMessage.style.display = 'none';
    });

    // Intercept form submission
    addGameForm.addEventListener('submit', function(event) {
        const dateInput = document.getElementById('date').value;
        const duplicateGame = Object.values(gamesStats).find(game => game.date.split(' ')[0] === dateInput);

        if (duplicateGame) {
            event.preventDefault();
            errorMessage.textContent = 'Error: A game with the same date already exists.';
            errorMessage.style.display = 'flex';
            //const ms = 5000;
            //const sleep = ms => new Promise(r => setTimeout(r, ms));
        }
    });
    // Example usage of getLatestGameDate
    const latestSeasonGames = getLatestSeasonForGamesFilter();
    //console.log('Latest Season:', latestSeasonGames);

    // Initial display of all games
    displayGames(latestSeasonGames);
    gamesFilter.value = latestSeasonGames;

    // Event listener for games filter
    gamesFilter.addEventListener('change', function() {
        displayGames(this.value);
    });
        

    /************************************ ADD STATS AREA  *************************************/
    // Show and populate player names dropdown when "goal" is selected
    const typeOfStatSelect = document.getElementById('type_of_stat');
    const assistedByContainer = document.getElementById('assisted-by-container');
    const playerNameSelect = document.getElementById('player_stat');
    const assistedBySelect = document.getElementById('assisted_by');
    const goalkeeperSavesContainer = document.getElementById('goalkeeper-saves-container');

    
    typeOfStatSelect.addEventListener('change', function() {
        if (this.value === '1') { // "goal" is selected
            assistedByContainer.style.display = 'flex';
        } else {
            assistedByContainer.style.display = 'none';
        }
    });

    typeOfStatSelect.addEventListener('change', function() {
        if (this.value === '5') { // "save" is selected
            goalkeeperSavesContainer.style.display = 'flex';
        } else {
            goalkeeperSavesContainer.style.display = 'none';
        }
    });

    playerNameSelect.addEventListener('change', function() {
        const selectedPlayerId = this.value;
        const options = assistedBySelect.querySelectorAll('option');
        options.forEach(option => {
            if (option.value === selectedPlayerId || option.value === 'iwecW20gzKLl') {
                option.style.display = 'none';
            } 
            else {
                option.style.display = 'block';
            }
        });
    });

    const playerStatFilter = document.getElementById('player_stat_filter');
    if (playerStatFilter && playerNameSelect) {
        function filterPlayerSelectOptions() {
            const q = playerStatFilter.value.trim().toLowerCase();
            playerNameSelect.querySelectorAll('option').forEach(opt => {
                if (opt.disabled && opt.value === '') {
                    opt.hidden = false;
                    return;
                }
                const text = (opt.textContent || '').toLowerCase();
                opt.hidden = q.length > 0 && !text.includes(q);
            });
        }
        playerStatFilter.addEventListener('input', filterPlayerSelectOptions);
        playerStatFilter.addEventListener('search', function() {
            if (this.value === '') {
                filterPlayerSelectOptions();
            }
        });
    }

    // Set stat_id before adding stats form submission
    const addPlayerForm = document.getElementById('add-player-stats');
    addPlayerForm.addEventListener('submit', function(event) {
        const statIdInput = document.getElementById('stat_id');
        statIdInput.value = generateID();
    });


    /********************************** POPULATE TOTAL STATS AREA  **********************************/
    // Process the statsData object
   /*
    const playerStats = {};

    statsData.forEach(stat => {
        const playerName = stat.player_name;
        const assistedByName = stat.assist_player_name;

        if (!playerStats[playerName]) {
            playerStats[playerName] = {
                total_goals: 0,
                total_assists: 0,
                total_yellow_cards: 0,
                total_red_cards: 0
            };
        }

        if (stat.type_of_stat == 1) {
            playerStats[playerName].total_goals += 1;
        } else if (stat.type_of_stat == 2) {
            playerStats[playerName].total_goals += 1;
        } else if (stat.type_of_stat == 3) {
            playerStats[playerName].total_yellow_cards += 1;
        } else if (stat.type_of_stat == 4) {
            playerStats[playerName].total_red_cards += 1;
        }

        if (assistedByName) {
            if (!playerStats[assistedByName]) {
                playerStats[assistedByName] = {
                    total_goals: 0,
                    total_assists: 0,
                    total_yellow_cards: 0,
                    total_red_cards: 0
                };
            }
            playerStats[assistedByName].total_assists += 1;
        }
    });

    const playerNames = Object.keys(playerStats).sort((a, b) => {
        if (a === "Own Goal") return 1;
        if (b === "Own Goal") return -1;
        return a.localeCompare(b);
    });

    // Print out the player stats
    console.log("playerStats: ", playerStats);

    // Insert the sorted data into the HTML table for ADMIN
    const statsTable = document.getElementById('stats_table');
    playerNames.forEach(player => {
        const row = statsTable.insertRow();
        row.insertCell(0).textContent = player;
        row.insertCell(1).textContent = playerStats[player].total_goals;
        row.insertCell(2).textContent = playerStats[player].total_assists;
        row.insertCell(3).textContent = playerStats[player].total_yellow_cards;
        row.insertCell(4).textContent = playerStats[player].total_red_cards;
    });

    */
});
   

function setFormAction(action) {
    document.getElementById('edit-game').action = action;
}

function generateID(){
    const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let result = '';
    const charactersLength = characters.length;
    for (let i = 0; i < 12; i++) {
        result += characters.charAt(Math.floor(Math.random() * charactersLength));
    }
    return result;
}

