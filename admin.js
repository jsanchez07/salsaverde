document.addEventListener('DOMContentLoaded', function() {
    const gamesStats = {};
    const gameIdInput = document.querySelector('#game_id');
    gameIdInput.value = generateID();
    const manageStatsFilterGame = document.getElementById('manage-stats-filter-game');
    const gamesFilter = document.getElementById('games-filter-date-range');
    const manageStatsTable = document.getElementById('manage-stats-table');
    const gamesTable = document.getElementById('games_table');
    const addGameForm = document.getElementById('add-game');
    const errorMessage = document.getElementById('error-message');


     /*************************************** MANAGE STATS DATA  ************************************/
    //populate the filter options for the Manage Stats Table
    // Add options to the games filter
        gamesData.forEach(game => {
            const option = document.createElement('option');
            option.value = game.game_id;
            option.textContent = `Date: ${formatDate(game.date)}`;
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
                row.insertCell(0).textContent = stat.stat_id;
                row.insertCell(1).textContent = stat.player_name;
                row.insertCell(2).textContent = formatDate(stat.date);
                if(stat.type_of_stat === '1') {
                    row.insertCell(3).textContent = 'Goal';
                }
                else if(stat.type_of_stat === '2') {
                    row.insertCell(3).textContent = 'Penalty Kick';
                }
                else if(stat.type_of_stat === '3') {
                    row.insertCell(3).textContent = 'Yellow Card';
                }
                else if(stat.type_of_stat === '4') {
                    row.insertCell(3).textContent = 'Red Card';
                }
                row.insertCell(4).textContent = stat.assist_player_name;
                const actionCell = row.insertCell(5);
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
        statsData.forEach(stat => {
            const gameDate = new Date(stat.date);
            if (!latestDate || gameDate > latestDate) {
                latestDate = gameDate;
                latestGameID = stat.game_id;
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
     //process the gameData object
     gamesData.forEach(game => {
        const gameID = game.game_id;
        const gameDate = game.date;
        const gameField = game.field;
        const gameResult = game.result;
        const gameOurScore = game.our_score;
        const gameTheirScore = game.their_score;

       //populate the gamesStats object
        gamesStats[gameID] = {
            date: gameDate,
            field: gameField,
            result: gameResult,
            our_score: gameOurScore,
            their_score: gameTheirScore,
            season: getSeason(gameDate)
        };
    });
    
   // Optionally, you can display the gamesStats data in the HTML table
   function displayGames(season) {
        // Clear the existing table rows
        gamesTable.innerHTML = `
            <tr>
                <th>Game ID</th>
                <th>Date</th>
                <th>Result</th>
                <th>Our Score</th>
                <th>Their Score</th>
                <th>Field</th>
                <th>Action</th>
            </tr>
        `;

        for (const gameID in gamesStats) {
            if (season === 'all' || gamesStats[gameID].season === season) {
                const row = gamesTable.insertRow();
                row.insertCell(0).textContent = gameID;
                row.insertCell(1).textContent = formatDate(gamesStats[gameID].date);
                row.insertCell(2).textContent = formatResult(gamesStats[gameID].result);
                row.insertCell(3).textContent = gamesStats[gameID].our_score;
                row.insertCell(4).textContent = gamesStats[gameID].their_score;
                row.insertCell(5).textContent = formatField(gamesStats[gameID].field);
                const actionCell = row.insertCell(6);
                const editButton = document.createElement('button');
                editButton.textContent = 'Edit';
                editButton.classList.add('edit-button');
                editButton.setAttribute('data-game-id', gameID);
                editButton.setAttribute('data-date', gamesStats[gameID].date);
                editButton.setAttribute('data-our-score', gamesStats[gameID].our_score);
                editButton.setAttribute('data-their-score', gamesStats[gameID].their_score);
                editButton.setAttribute('data-field', gamesStats[gameID].field);
                actionCell.appendChild(editButton);
            }
        }

        /***************** EDIT GAME MODAL INSIDE DISPLAYGAMES()  *****************/
        const editButtons = document.querySelectorAll('.edit-button');
        const modal = document.getElementById('edit-modal');
        const closeModal = document.querySelector('.modal .close');

        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const gameId = this.getAttribute('data-game-id');
                const gameDateTotal = this.getAttribute('data-date');
                const gameDate = gameDateTotal.split(' ')[0];
                const gameTime = gameDateTotal.split(' ')[1];
                const gameOurScore = this.getAttribute('data-our-score');
                const gameTheirScore = this.getAttribute('data-their-score');
                const gameField = this.getAttribute('data-field');
                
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
                    
                modal.style.display = 'block';
            });
        });
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
        });

        window.addEventListener('click', function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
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
        const dateInput = document.getElementById('date').value;
        console.log('selectedDate: ', dateInput);
        // Print out all the dates in gamesStats
        console.log('All game dates in gamesStats:');
        for (const gameID in gamesStats) {
            console.log(gamesStats[gameID].date);
    }
    const duplicateGame = Object.values(gamesStats).find(game => game.date.split(' ')[0]  === dateInput);
    console.log('Duplicate Game:', duplicateGame);
    });
    // Intercept form submission
    addGameSelect.addEventListener('submit', function(event) {
        const dateInput = document.getElementById('date').value;
        const duplicateGame = Object.values(gamesStats).find(game => game.date.split(' ')[0] === dateInput);
        console.log('Duplicate Game:', duplicateGame);

        if (duplicateGame) {
            event.preventDefault();
            errorMessage.textContent = 'Error: A game with the same date already exists.';
            errorMessage.style.display = 'block';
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

    
    typeOfStatSelect.addEventListener('change', function() {
        if (this.value === '1') { // "goal" is selected
            assistedByContainer.style.display = 'flex';
        } else {
            assistedByContainer.style.display = 'none';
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

    // Set stat_id before adding stats form submission
    const addPlayerForm = document.getElementById('add-player-stats');
    addPlayerForm.addEventListener('submit', function(event) {
        const statIdInput = document.getElementById('stat_id');
        statIdInput.value = generateID();
    });

    // Set player_id before adding playerform submission
    const addPlayerNameForm = document.getElementById('manage-players');
    addPlayerNameForm.addEventListener('submit', function(event) {
        const addPlayerName = document.getElementById('new-player-id');
        addPlayerName.value = generateID();
    });

    /********************************** POPULATE TOTAL STATS AREA  **********************************/
    // Process the statsData object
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

