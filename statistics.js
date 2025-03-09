document.addEventListener('DOMContentLoaded', function() {
    const playerStats = {};
    const gamesStats = {};

    const gamesFilterContainer = document.getElementById('games-filter-container');    
    const gamesFilter = document.getElementById('games-filter');
    const additionalFiltersContainer = document.getElementById('additional-filters');
    const opponentFilter = document.getElementById('opponent-filter');
    const timeSlotFilter = document.getElementById('time-slot-filter');
    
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
    const totalWinsElement = document.getElementById('total-wins');
    const totalLossesElement = document.getElementById('total-losses');
    const totalTiesElement = document.getElementById('total-ties');

    //initial call to display first page of games
    displayTablePage(gamesTableId, currentPage);

    // Show or hide additional filters based on season filter selection
    gamesFilter.addEventListener('change', function() {
        opponentFilter.value = 'all';
        timeSlotFilter.value = 'all';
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


    opponentFilter.addEventListener('change', function() {
        timeSlotFilter.value = 'all';
        displayGames();
        displaySeasonResults();
        currentPage = 1;
        displayTablePage(gamesTableId, currentPage);
        gamesFilterContainer.scrollIntoView();
    });

    timeSlotFilter.addEventListener('change', function() {
        opponentFilter.value = 'all';
        displayGames();
        displaySeasonResults();
        currentPage = 1;
        displayTablePage(gamesTableId, currentPage);
        gamesFilterContainer.scrollIntoView();
    });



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
            season: getSeason(gameDate)
        };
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
        let filteredGames = [];

        // Filter by season
        if (selectedSeason !== 'all') {
            filteredGames = [];
            for (const gameID in gamesStats) {
                if (gamesStats[gameID].season === selectedSeason) {
                    filteredGames.push(gamesStats[gameID]);
                    }
            }
              } else {
            filteredGames = gamesData;
        }

        // Filter by opponent
        if (selectedOpponent !== 'all') {
            filteredGames = [];
            //timeSlotFilter.value = 'all';
           
            for (const gameID in gamesStats) {
                if (gamesStats[gameID].opponent === selectedOpponent) {
                    filteredGames.push(gamesStats[gameID]);
                     }
            }
            
            }

        // Filter by time slot
        if (selectedTimeSlot !== 'all') {
            //opponentFilter.value = 'all';
            filteredGames = [];
            filteredGames = gamesData.filter(game => {
                const gameTime = new Date(game.date).getHours();
                if (selectedTimeSlot === '8am') return gameTime === 8;
                if (selectedTimeSlot === '10am') return gameTime === 10;
                if (selectedTimeSlot === '12pm') return gameTime === 12;
                if (selectedTimeSlot === '2pm') return gameTime === 14;
                if (selectedTimeSlot === '4pm') return gameTime === 16;
            });
            filteredGames.forEach(game => {
                });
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
                <th>Our Score</th>
                <th>Their Score</th>
                <th>Opponent</th>
            </tr>
        `;
    console.log('filteredGames: ', filteredGames);
        //for (const gameID in gamesStats) {
        filteredGames.forEach(game => {
                const row = gamesTable.insertRow();
                row.id =  `game-${game.id || game.game_id}`;
                row.insertCell(0).textContent = formatDate(game.date);
                row.insertCell(1).textContent = formatResult(game.result);
                row.insertCell(2).textContent = game.our_score;
                row.insertCell(3).textContent = game.their_score;
                //row.insertCell(4).textContent = formatField(game.field);
                row.insertCell(4).textContent = game.opponent;

                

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
                nameCell.textContent = player.player_name;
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
        });

        // Update season results in the DOM
        totalWinsElement.textContent = totalWins;
        totalLossesElement.textContent = totalLosses;
        totalTiesElement.textContent = "-"+totalTies+"-";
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

    //Best connection
    const assistCounts = {};

statsData.forEach(stat => {
    const playerName = stat.player_name;
    const assistPlayerName = stat.assist_player_name;

    if (assistPlayerName) {
        // Create a consistent key for both directions
        const key = [playerName, assistPlayerName].sort().join(' <--> ');
        if (!assistCounts[key]) {
            assistCounts[key] = 0;
        }
        assistCounts[key]++;
    }
});

// Find the best connection
let bestConnection = null;
let maxAssists = 0;

for (const key in assistCounts) {
    if (assistCounts[key] > maxAssists) {
        maxAssists = assistCounts[key];
        bestConnection = key;
    }
}

    console.log("Best Connection: ", bestConnection, " with ", maxAssists, " connections");

    
                        
     // Example of how to display the best connection in the HTML
     const parentForBestConnection = document.getElementById('best-connection-container');
     const bestConnectionElement = document.createElement('div');
     //bestConnectionElement.textContent = `Best Connection: ${bestConnection} with ${maxAssists} assists`;
     //parentForBestConnection.appendChild(bestConnectionElement);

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
        const modal = document.getElementById('gameStatsModal');
        const modalContent = modal.querySelector('.modal-content');

        // Clear previous content
        modalContent.innerHTML = '';

        const closeBtn = document.createElement('span');
        closeBtn.classList.add('close');
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });
        modalContent.appendChild(closeBtn);

        // Add game stats to the modal content
        const game = gamesStats[gameID];
        const gameDataArray = statsData.filter(stat => stat.game_id === gameID || stat.id === gameID); // Find all matching game data

        const isMobile = window.innerWidth <= 1024;
        if (isMobile) {
            const gameTitle = document.createElement('h2');
            gameTitle.textContent = `${formatDate(game.date)} at ${formatTime(game.date)}`;
            const gameOpponent = document.createElement('h2');
            gameOpponent.textContent = `vs ${game.opponent}`;
            modalContent.appendChild(gameTitle);
            modalContent.appendChild(gameOpponent);
        }
        else {
        const gameTitle = document.createElement('h2');
        gameTitle.textContent = `${formatDate(game.date)} at ${formatTime(game.date)} vs ${game.opponent}`;
        modalContent.appendChild(gameTitle);
        }

        if (gameDataArray.length === 0) {
            const noStatsMessage = document.createElement('p');
            noStatsMessage.textContent = 'No stats available';
            modalContent.appendChild(noStatsMessage);
        } 
        else {
            const gameStatsTable = document.createElement('table');
            gameStatsTable.id = 'game-stats-table';
            modalContent.appendChild(gameStatsTable);

            const thead = gameStatsTable.createTHead();
            const headerRow = thead.insertRow();
            headerRow.insertCell(0).outerHTML = '<th>Type of Stat</th>';
            headerRow.insertCell(1).outerHTML = '<th>Player Name</th>';
            headerRow.insertCell(2).outerHTML = '<th>Assisted By</th>';


            const tbody = gameStatsTable.createTBody();
            gameDataArray.forEach(gameData => {
               
                let statTypeText = '';
            switch (gameData.type_of_stat) {
                case "1":
                    statTypeText = 'Goal';
                    break;
                case "2":
                    statTypeText = 'Penalty Kick';
                    break;
                case "3":
                    statTypeText = 'Yellow Card';
                    break;
                case "4":
                    statTypeText = 'Red Card';
                    break;
                case "5":
                    statTypeText = 'Save';
                    break;
                default:
                    statTypeText = 'Unknown';
            }
                if(gameData.type_of_stat != "5") {
                const row = tbody.insertRow();
                row.insertCell(0).textContent = statTypeText;
                row.insertCell(1).textContent = gameData.player_name; 
                row.insertCell(2).textContent = gameData.assist_player_name || 'N/A';
                }
            });

            // Aggregate saves by player
            const savesData = {};
            gameDataArray.forEach(gameData => {
                if (gameData.type_of_stat === "5") {
                    if (!savesData[gameData.player_name]) {
                        savesData[gameData.player_name] = 0;
                    }
                    savesData[gameData.player_name]++;
                }
            });
            // Create a separate table for saves
            const savesDataArray = Object.keys(savesData).map(playerName => ({
                player_name: playerName,
                saves: savesData[playerName]
            }));
    
            if (savesDataArray.length > 0) {
                const savesTable = document.createElement('table');
                savesTable.id = 'saves-table';
                modalContent.appendChild(savesTable);
    
                const savesTbody = savesTable.createTBody();
                savesDataArray.forEach(saveData => {
                    const row = savesTbody.insertRow();
                    row.insertCell(0).textContent = 'Saves: ';
                    row.insertCell(1).textContent = saveData.saves+" - ";
                    row.insertCell(2).textContent = saveData.player_name;
                });
            }
        }

        // Show the modal
        modal.style.display = 'flex';
    }
    /**************** INDIVIDUAL MODAL ********************/
    function showIndividualModal(label){
    
        // Get the selected season from the season-filter
        const seasonFilter = document.getElementById('season-filter');
        const selectedSeason = seasonFilter.value;

        // Get the player's stats from playerStats for the selected season
        let playerStatsData;

        if (selectedSeason === 'all') {
            playerStatsData = playerStats[label];
        } else {
            playerStatsData = playerStats[label].seasons[selectedSeason];
        }

        if (playerStatsData) {
            
            const modalContent = modal.querySelector('.modal-content');
            
            // Clear previous content
            modalContent.innerHTML = '';

            const closeBtn = document.createElement('span');
            closeBtn.classList.add('close');
            closeBtn.innerHTML = '&times;';
            closeBtn.addEventListener('click', function() {
                modal.style.display = 'none';
            }
            );
            modalContent.appendChild(closeBtn);

            // Add player stats to the modal content
            const playerName = document.createElement('h2');
            playerName.textContent = label;
            modalContent.appendChild(playerName);

            const infoContainer = document.createElement('div');
            infoContainer.classList.add('modal-player-info');
            modalContent.appendChild(infoContainer);

            const image = document.createElement('img');
            labelImg = label.replace(' ', '_');
            image.src = `all_time_roster/${labelImg}.webp`;
            image.onerror = function() {
                this.src = 'all_time_roster/Default.jpg';
            };
            infoContainer.appendChild(image);

            const pContainer = document.createElement('div');
            pContainer.classList.add('modal-player-stats');
            infoContainer.appendChild(pContainer);

            const indPContainerGoals = document.createElement('div');
            indPContainerGoals.classList.add('individual-stats');
            pContainer.appendChild(indPContainerGoals);

            const goals = document.createElement('p');
            goals.textContent = `Goals: ${playerStatsData.goals}`;
            indPContainerGoals.appendChild(goals);

            const indPContainerAssists = document.createElement('div');
            indPContainerAssists.classList.add('individual-stats');
            pContainer.appendChild(indPContainerAssists);

            const assists = document.createElement('p');
            assists.textContent = `Assists: ${playerStatsData.assists}`;
            indPContainerAssists.appendChild(assists);

            const indPContainerGoalContributions = document.createElement('div');
            indPContainerGoalContributions.classList.add('individual-stats');
            pContainer.appendChild(indPContainerGoalContributions);

            const goalContributions = document.createElement('p');
            goalContributions.textContent = `Goal Contributions: ${playerStatsData.goals + playerStatsData.assists}`;
            indPContainerGoalContributions.appendChild(goalContributions);

            const indPContainerYellows = document.createElement('div');
            indPContainerYellows.classList.add('individual-stats');
            pContainer.appendChild(indPContainerYellows);

            const yellowCards = document.createElement('p');
            yellowCards.textContent = `Yellow Cards: ${playerStatsData.yellow_cards}`;
            indPContainerYellows.appendChild(yellowCards);

            const indPContainerReds = document.createElement('div');
            indPContainerReds.classList.add('individual-stats');
            pContainer.appendChild(indPContainerReds);

            const redCards = document.createElement('p');
            redCards.textContent = `Red Cards: ${playerStatsData.red_cards}`;
            indPContainerReds.appendChild(redCards);

            
            if(selectedSeason === 'all'){
                goals.textContent = `Total Goals: ${playerStatsData.total_goals}`;
                assists.textContent = `Total Assists: ${playerStatsData.total_assists}`;
                goalContributions.textContent = `Total Goal Contributions: ${playerStatsData.total_goals + playerStatsData.total_assists}`;
                yellowCards.textContent = `Total Yellow Cards: ${playerStatsData.total_yellow_cards}`;
                redCards.textContent = `Total Red Cards: ${playerStatsData.total_red_cards}`;
            }

            // Show the modal
            modal.style.display = 'flex';

        } else {
            console.log("No stats found for player: ", label);
        }
    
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
                backgroundColor: [
                    '#fd7f6f', '#7eb0d5', '#b2e061', '#bd7ebe', '#ffb55a', '#ffee65', '#beb9db', '#fdcce5', '#8bd3c7',
                    '#ea5545', '#f46a9b', '#ef9b20', '#edbf33', '#ede15b', '#bdcf32', '#87bc45', '#27aeef', '#b33dc6',
                    '#b30000', '#7c1158', '#4421af', '#1a53ff', '#0d88e6', '#00b7c7', '#5ad45a', '#8be04e', '#ebdc78'
                ],
                borderColor: 'rgb(255, 255, 255)',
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
                backgroundColor: [
                'RGBA(32, 133, 236, 0.7)', 'RGBA(114, 180, 235, 0.7)', 'RGBA(10, 65, 122, 0.7)', 'RGBA(132, 100, 160, 0.7)',
                'RGBA(206, 169, 188, 0.7)','RGBA(50, 50, 50, 0.7)','RGBA(57, 173, 131, 0.7)', 'RGBA(154, 173, 220, 0.7)',
                'RGBA(68, 36, 124, 0.7)', 'RGBA(96, 160, 80, 0.7)', 'RGBA(164, 214, 187, 0.7)', 'RGBA(76, 68, 68, 0.7)',
                'RGBA(252, 203, 36, 0.7)', 'RGBA(249, 203, 137, 0.7)', 'RGBA(5, 110, 76, 0.7)', 'RGBA(166, 121, 96, 0.7)',	
                'RGBA(210, 159, 200, 0.7)', 'RGBA(44, 87, 75, 0.7)', 'RGBA(228, 18, 19, 0.7)', 'RGBA(244, 220, 140, 0.7)',
                'RGBA(169, 17, 20, 0.7)', 'RGBA(155, 140, 103, 0.7)', 'RGBA(220, 210, 176, 0.7)', 'RGBA(98, 81, 64, 0.7)'
                ],
                borderColor: 'rgb(255, 255, 255)',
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
                aspectRatio: 1,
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

        if(window.matchMedia("(max-width: 1024px)").matches){
            config.options.aspectRatio = 0.7;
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
                backgroundColor: 'RGB(255, 241, 118)',
                borderColor: 'rgb(0, 0, 0)',
                borderWidth: 2
            },
            {
                label: 'Red Cards',
                data: redCardsData,
                backgroundColor: 'RGB(255, 0, 0)',
                borderColor: 'rgb(0, 0, 0)',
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
                                    fillStyle: 'RGB(255, 241, 118)',
                                    strokeStyle: 'rgb(0, 0, 0)',
                                    lineWidth: 2,
                                    hidden: false,
                                    index: 0
                                },
                                {
                                    text: 'Red Cards',
                                    fillStyle: 'RGB(255, 0, 0)',
                                    strokeStyle: 'rgb(0, 0, 0)',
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
    function updateLineChart(filteredGames) {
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
                    label: 'Result',
                    data: resultData,
                    backgroundColor: 'RGBA(32, 133, 236, 0.7)',
                    borderColor: 'RGB(32, 133, 236)',
                    borderWidth: 2,
                    yAxisID: 'y', // Bind this dataset to the primary y-axis
                },
                {
                    label: 'Goals',
                    data: goalsData,
                    backgroundColor: 'RGBA(255, 99, 132, 0.7)',
                    borderColor: 'RGB(255, 99, 132)',
                    borderWidth: 2,
                    yAxisID: 'y1', // Bind this dataset to the secondary y-axis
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
                            color: 'RGB(32, 133, 236)',
                            callback: function(value) {
                                if (value === 2) return 'Win';
                                if (value === 1) return 'Draw';
                                if (value === 0) return 'Loss';
                                return '';
                            }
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
                            color: 'RGB(255, 99, 132)',
                            callback: function(value) {
                                return Number.isInteger(value) ? value : null; // Only show integer values
                            }
                        },
                        grid: {
                            drawOnChartArea: false, // Only want the grid lines for one axis to show up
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
                                size: 18, // Change the size of the labels
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: 'Game Results and Goals',
                        font: {
                            size: 25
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

    //updateLineChart('all');

    // Function to handle screen resize
    function handleResize() {
        if (window.matchMedia("(max-width: 1024px)").matches) {
            //window.lineChart.options.aspectRatio = 1;
            //window.lineChart.update();
            //window.playerStatsChart.options.aspectRatio = 0.5;
            //window.playerStatsChart.update();
            //window.playerAssistsChart.options.aspectRatio = 0.7;
            //window.playerAssistsChart.update();
            // Add your code here to handle the screen resize
        } else {

        }
    }

    // Add event listener for screen resize
    window.addEventListener('resize', handleResize);

    // Initial check
    handleResize();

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

    Object.keys(connections).forEach(player => {
        Object.keys(connections[player]).forEach(connection => {
            links.push({
                source: player,
                target: connection,
                assists: connections[player][connection].assists,
                assistedBy: connections[player][connection].assistedBy,
                count: connections[player][connection].count
            });
        });
    });

    //Create the graph
    //const containerWidth = 100%;
    const containerHeight = 600;

    const svg = d3.select("#graph-container")
        .append("svg")
        .attr("width", "75%")
        .attr("height", containerHeight)
        .call(d3.zoom().on("zoom", function(event) {
            svg.attr("transform", event.transform);
        }))
        .append("g");

    const zoom = d3.zoom()
        .scaleExtent([0.5, 5]) // Set the zoom scale limits
        .on("zoom", function(event) {
            svg.attr("transform", event.transform);
        });
    
    d3.select("svg").call(zoom);

    let shouldCenterAndFit = true;
    const simulation = d3.forceSimulation()
        .force("link", d3.forceLink().id(d => d.id).distance(200))
        .force("charge", d3.forceManyBody().strength(-300))
        .force("center", d3.forceCenter(window.innerWidth / 1.8, window.innerHeight/ 2))
        .force("x", d3.forceX(window.innerWidth / 2).strength(0.1))
        .force("y", d3.forceY(window.innerHeight / 2).strength(0.1))
        .force("collide", d3.forceCollide().radius(90));

    const link = svg.append("g")
        .attr("class", "links")
        .selectAll("line")
        .data(links)
        .enter().append("line")
        .attr("class", "link")
        .attr("stroke-width", d => d.count);

        const node = svg.append("g")
        .attr("class", "nodes")
        .selectAll("g")
        .data(nodes)
        .enter().append("g");
    
    // Append foreignObject with images inside
    node.append("foreignObject")
        .attr("width", 50)
        .attr("height", 50)
        .attr("x", -25)
        .attr("y", -25)
        .append("xhtml:div")
        .style("width", "50px")
        .style("height", "50px")
        .style("border-radius", "50%")
        .style("overflow", "hidden")
        .style("cursor", "pointer")
        .on("click", function(event, d) {
            focusOnNode(d);
            //showConnections(d.id);
        })
        .append("img")
        .attr("src", d => `all_time_roster/${d.id ? d.id.replace(' ', '_') : 'Default'}.webp`)
        .attr("onerror", "this.onerror=null;this.src='all_time_roster/Default.jpg';")
        .style("width", "100%")
        .style("height", "100%");

    // Add a drag behavior.
    node.call(d3.drag()
        .on("start", dragstarted)
        .on("drag", dragged)
        .on("end", dragended));

    const labels = svg.append("g")
        .attr("class", "labels")
        .selectAll("text")
        .data(nodes)
        .enter().append("text")
        .attr("class", "label")
        .attr("dy", 40)
        .text(d => d.id)
        .attr("dx", function(d) {
            const textLength = this.getComputedTextLength();
            return -textLength / 2; // Center the label
        });

    simulation
        .nodes(nodes)
        .on("tick", ticked);

    simulation.force("link")
        .links(links);

    // Reheat the simulation when drag starts, and fix the subject position.
    function dragstarted(event) {
        shouldCenterAndFit = false;
        if (!event.active) simulation.alphaTarget(0.3).restart();
        event.subject.fx = event.subject.x;
        event.subject.fy = event.subject.y;
    }

    // Update the subject (dragged node) position during drag.
    function dragged(event) {
        event.subject.fx = event.x;
        event.subject.fy = event.y;
    }

    // Restore the target alpha so the simulation cools after dragging ends.
    // Unfix the subject position now that it’s no longer being dragged.
    function dragended(event) {
        if (!event.active) simulation.alphaTarget(0);
        event.subject.fx = null;
        event.subject.fy = null;
    }

    function ticked() {
        link
            .attr("x1", d => d.source.x)
            .attr("y1", d => d.source.y)
            .attr("x2", d => d.target.x)
            .attr("y2", d => d.target.y);

        node
            //.attr("x", d => d.x - 25)
            //.attr("y", d => d.y - 25);
            .attr("transform", d => `translate(${d.x},${d.y})`);

        labels
            .attr("x", d => d.x)
            .attr("y", d => d.y);
    }

    let isTransitioning = false;

    function focusOnNode(node) {
        if (isTransitioning) return;

        isTransitioning = true;
        shouldCenterAndFit = false; // Disable centering and fitting

        const scale = 2;
        const x = window.innerWidth / 2.8 - node.x * scale;
        const y = window.innerHeight / 6 - node.y * scale;
        svg.transition()
            .duration(750)
            .call(zoom.transform, d3.zoomIdentity.translate(x, y).scale(scale))
            .on("end", () => {
                isTransitioning = false;
                showConnections(node.id);
            });
            //.attr("transform", `translate(${x}, ${y}) scale(${scale})`);
    }

    // Center the graph on first load and fit nodes within the container
    function centerAndFitGraph() {
        if(!shouldCenterAndFit) return;

        const bounds = svg.node().getBBox();

        const isMobile = window.innerWidth <= 768; // You can adjust the breakpoint as needed

        // Calculate fullWidth based on device type
        const fullWidth = isMobile ? window.innerWidth - 5 : (window.innerWidth - 100 ) * 0.75;
        //console.log("fullWidth: ", fullWidth);
        const fullHeight = (window.innerHeight);
        //console.log("fullHeight: ", fullHeight);
        const width = bounds.width;
        //console.log("width: ", width);
        const height = bounds.height;
        //console.log("height: ", height);
        const midX = bounds.x + (width / 2) + 20;
        const midY = bounds.y + (height / 2) + 200;
        const scale = Math.min(fullWidth / width, fullHeight / height) * 0.9; // Calculate scale to fit all nodes

        const x = fullWidth / 2 - midX * scale;
        //console.log("x: ", x);
        const y = fullHeight / 2 - midY * scale;
        //console.log("y: ", y);

        svg.transition()
            .duration(750)
            .call(zoom.transform, d3.zoomIdentity.translate(x, y).scale(scale));
    }

    // Handle clicks on white space
  /* d3.select("svg").on("click", function(event) {
        if (isTransitioning) return;

        shouldCenterAndFit = true;
        const [x, y] = d3.pointer(event);
        const scale = d3.zoomTransform(svg.node()).k;

        svg.transition()
            .duration(750)
            .call(zoom.transform, d3.zoomIdentity.translate(window.innerWidth / 2 - 800 - x * scale, window.innerHeight / 2 - 300 - y * scale).scale(scale));
    });*/

    // Call centerAndFitGraph after the simulation has stabilized
    simulation.on("end", () => {
        if (shouldCenterAndFit) {
            centerAndFitGraph();
        }
    });

    function showConnections(player) {
        showChemistryModal(player);
    }

    function showChemistryModal(player) {
        const modal = document.getElementById('chemistryModal');
        const modalContent = modal.querySelector('.modal-content');
        modalContent.innerHTML = ''; // Clear previous content
    
        const title = document.createElement('h2');
        title.textContent = `Connections for ${player}`;
        modalContent.appendChild(title);

        const connectionsTable = document.createElement('table');
        connectionsTable.id = ('connections-table');
        const tableHeader = document.createElement('thead');
        const headerRow = document.createElement('tr');
        const headerCell1 = document.createElement('th');
        headerCell1.textContent = 'Player';
        const headerCell2 = document.createElement('th');
        headerCell2.textContent = '# of Connections';
        const headerCell3 = document.createElement('th');
        headerCell3.textContent = 'Assisted By ' + player;
        const headerCell4 = document.createElement('th');
        headerCell4.textContent = 'Assisted ' + player;
        headerRow.appendChild(headerCell1);
        headerRow.appendChild(headerCell2);
        headerRow.appendChild(headerCell3);
        headerRow.appendChild(headerCell4);
        tableHeader.appendChild(headerRow);
        connectionsTable.appendChild(tableHeader);
        const tableBody = document.createElement('tbody');
        Object.keys(connections[player]).forEach(connection => {
            const row = document.createElement('tr');
    
            // Cell for the connected player's name
            const cell1 = document.createElement('td');
            cell1.textContent = connection;
            row.appendChild(cell1);
    
            // Cell for the total number of connections
            const cell2 = document.createElement('td');
            const totalConnections = connections[player][connection].assists + connections[player][connection].assistedBy;
            cell2.textContent = totalConnections;
            row.appendChild(cell2);
    
            // Cell for the number of times the player was assisted by this player
            const cell3 = document.createElement('td');
            cell3.textContent = connections[player][connection].assistedBy;
            row.appendChild(cell3);
    
            // Cell for the number of times the player assisted this player
            const cell4 = document.createElement('td');
            cell4.textContent = connections[player][connection].assists;
            row.appendChild(cell4);
    
            tableBody.appendChild(row);
        });
        connectionsTable.appendChild(tableBody);
        modalContent.appendChild(connectionsTable);

        modal.style.display = 'block';
    
        // Add event listener to hide modal when clicking outside of it
        window.addEventListener('click', function(event) {
            if (event.target !== modalContent && !modalContent.contains(event.target)) {
                modal.style.display = 'none';
            }
        });
    }
}

    // Initial call to populate the chemistryFilter with options
    populateChemistryFilter();

    // Initial call to update the graph based on the default season
    updateGraphForSeason(chemistryFilter.value);

    // Add event listener to update the graph when the season changes
    chemistryFilter.addEventListener('change', function() {
        d3.select("#graph-container").select("svg").remove(); // Remove the existing graph
        updateGraphForSeason(this.value); // Update the graph with the new season
    });
    
});


let currentPage = 1;
const rowsPerPage = 20;
gamesTableId = 'games-data';

function displayTablePage(tableId, page) {
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tr');
    const totalRows = rows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage);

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
    if(page === 1){
        document.getElementById('prevPage').style.display = 'none';
    }
    else if (page === totalPages){
        document.getElementById('nextPage').style.display = 'none';
    }
    else{
        document.getElementById('prevPage').style.display = 'flex';
        document.getElementById('nextPage').style.display = 'flex';
    }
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
    const totalPages = Math.ceil(totalRows / rowsPerPage);
    if (currentPage < totalPages) {
        currentPage++;
        displayTablePage(gamesTableId, currentPage);
    }
}

function scrollToTop() {
    window.scrollTo(0, 0);
}

