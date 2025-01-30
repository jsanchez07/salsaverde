document.addEventListener('DOMContentLoaded', function() {
    const playerStats = {};
    const gamesStats = {};

    const gamesFilterContainer = document.getElementById('games-filter-container');    
    const gamesFilter = document.getElementById('games-filter');
    const additionalFiltersContainer = document.getElementById('additional-filters');
    const opponentFilter = document.getElementById('opponent-filter');
    const timeSlotFilter = document.getElementById('time-slot-filter');
    
    const seasonFilter = document.getElementById('season-filter');
    const statsTableStats = document.getElementById('player-total-stats');
    const playerTotalStatsTbody = statsTableStats.querySelector('tbody');
    const gamesTable = document.getElementById('games-data');
    const goalsCtx = document.getElementById('player-goals-chart').getContext('2d');
    const assistsCtx = document.getElementById('player-assists-chart').getContext('2d');
    const yellowCardsCtx = document.getElementById('player-yellow-cards-chart').getContext('2d');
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
    });


    opponentFilter.addEventListener('change', function() {
        timeSlotFilter.value = 'all';
        displayGames();
        displaySeasonResults();
        //gamesFilter.focus();
        gamesFilterContainer.scrollIntoView();
    });

    timeSlotFilter.addEventListener('change', function() {
        opponentFilter.value = 'all';
        displayGames();
        displaySeasonResults();
        //gamesFilter.focus();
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
 
   
    console.log("gamesStats: ", gamesStats);

    function filterGames() {
        const selectedSeason = gamesFilter.value;
        const selectedOpponent = opponentFilter.value;
        const selectedTimeSlot = timeSlotFilter.value;
       //let filteredGames = gamesData;

       console.log('gamesData: ', gamesData);
       console.log('gamesStats: ', gamesStats);
        let filteredGames = [];

        console.log('filteredgames before filter', filteredGames);

        // Filter by season
        if (selectedSeason !== 'all') {
            filteredGames = [];
            //timeSlotFilter.value = 'all';
            //opponentFilter.value = 'all';
            console.log('selectedSeason: ', selectedSeason);
            for (const gameID in gamesStats) {
                if (gamesStats[gameID].season === selectedSeason) {
                    filteredGames.push(gamesStats[gameID]);
                    console.log('gamesStats[gameID].season inside selectedSeason', gamesStats[gameID].season);
                }
            }
            console.log('filteredgames inside selectedSeason', filteredGames);
        } else {
            filteredGames = gamesData;
        }

        // Filter by opponent
        if (selectedOpponent !== 'all') {
            filteredGames = [];
            //timeSlotFilter.value = 'all';
            console.log('selectedOpponent: ', selectedOpponent);

            for (const gameID in gamesStats) {
                if (gamesStats[gameID].opponent === selectedOpponent) {
                    filteredGames.push(gamesStats[gameID]);
                    console.log('gamesStats[gameID].opponent inside selectedOpponent', gamesStats[gameID].opponent);
                }
            }
            
            console.log('filteredgames inside selectedOpponent', filteredGames);
        }

        // Filter by time slot
        if (selectedTimeSlot !== 'all') {
            //opponentFilter.value = 'all';
            filteredGames = [];
            console.log('selectedTimeSlot: ', selectedTimeSlot);
            filteredGames = gamesData.filter(game => {
                const gameTime = new Date(game.date).getHours();
                console.log('gameTime: ', gameTime);
                if (selectedTimeSlot === '8am') return gameTime === 8;
                if (selectedTimeSlot === '10am') return gameTime === 10;
                if (selectedTimeSlot === '12pm') return gameTime === 12;
                if (selectedTimeSlot === '2pm') return gameTime === 14;
                if (selectedTimeSlot === '4pm') return gameTime === 16;
            });
            filteredGames.forEach(game => {
                console.log('game.date inside selectedTimeSlot', game.date);
            });
            console.log('filteredgames inside selectedTimeSlot', filteredGames);
        }
        // Display filtered games (implement your display logic here)
        console.log('filteredgames inside filterGames', filteredGames);
        return filteredGames;
    }


   function displayGames() {
        const filteredGames = filterGames();
        console.log('filteredgames inside displayGames: ', filteredGames);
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

        //for (const gameID in gamesStats) {
        filteredGames.forEach(game => {
                const row = gamesTable.insertRow();
                row.insertCell(0).textContent = formatDate(game.date);
                row.insertCell(1).textContent = formatResult(game.result);
                row.insertCell(2).textContent = game.our_score;
                row.insertCell(3).textContent = game.their_score;
                //row.insertCell(4).textContent = formatField(game.field);
                row.insertCell(4).textContent = game.opponent;
            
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

    //instantiate the playerNames array
    const playerNames = Object.keys(playerStats);
    

    // Function to display player stats based on the selected season
    function displayPlayerStats(season, sortColumn = 'goals', sortOrder = 'desc') {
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
        if (sortColumn === 'player_name') {
            playerStatsArray.sort((a, b) => {
                // Special case to handle "Own Goal"
                if (a.player_name === "Own Goal") return 1;
                if (b.player_name === "Own Goal") return -1;

                if (a.player_name < b.player_name) return sortOrder === 'desc' ? -1 : 1;
                if (a.player_name > b.player_name) return sortOrder === 'desc' ? 1 : -1;
                return 0;
            });
        }
        else {
            playerStatsArray.sort((a, b) => {
                if (a[sortColumn] < b[sortColumn]) return sortOrder === 'asc' ? -1 : 1;
                if (a[sortColumn] > b[sortColumn]) return sortOrder === 'asc' ? 1 : -1;
                return 0;
            });
        }
        // Populate the table with sorted player stats
        playerStatsArray.forEach(player => {
            if (player.goals > 0 || player.assists > 0 || player.yellow_cards > 0 || player.red_cards > 0) {
                const row = playerTotalStatsTbody.insertRow();
                row.insertCell(0).textContent = player.player_name;
                row.insertCell(1).textContent = player.goals;
                row.insertCell(2).textContent = player.assists;
                row.insertCell(3).textContent = player.goal_contributions;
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
            const key = `${assistPlayerName} -> ${playerName}`;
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
        updateYellowCardsPieChart(this.value);
    });

    const modal = document.getElementById('individualModal');
    const closeModal = document.querySelector('.modal .close');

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
                'onClick' : function (evt, item) {
                        var label = this.data.labels[item[0].index];
                        showIndividualModal(label);
                    },
                plugins: {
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
                'onClick' : function (evt, item) {
                        var label = this.data.labels[item[0].index];
                        showIndividualModal(label);
                    },
                aspectRatio: 1,
                plugins: {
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

    function updateYellowCardsPieChart(season) {
        const labels = [];
        const data = [];

        playerNames.forEach(player => {
            if (season === 'all' && playerStats[player].total_yellow_cards > 0) {
                labels.push(player);
                data.push(playerStats[player].total_yellow_cards);
            } else if (playerStats[player].seasons[season]?.yellow_cards > 0) {
                labels.push(player);
                data.push(playerStats[player].seasons[season].yellow_cards);
            }
        });

        const chartData = {
            labels: labels,
            datasets: [{
                label: 'Yellow Cards',
                data: data,
                backgroundColor: [
                    'RGB(255, 241, 118)','RGB(255, 245, 157)', 'RGB(255, 255, 0)', 'RGB(255, 255, 141)', 'RGB(255, 235, 59)',
                    'RGB(251, 192, 45)', 'RGB(249, 168, 37)', 'RGB(245, 127, 23)', 'RGB(253, 216, 53)'
                ],
                borderColor: 'rgb(0, 0, 0)',
                borderWidth: 2
            }]
        };

        const config = {
            type: 'bar',
            data: chartData,
            options: {
                scales: {
                    x: {
                        ticks: {
                          font: {
                            size: 18, // Set the font size for x-axis labels
                          },
                        },
                      },
                      y: {
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 18, // Set the font size for y-axis labels
                            },
                        },
                    },
                },
                responsive: true,
                'onClick' : function (evt, item) {
                        var label = this.data.labels[item[0].index];
                        showIndividualModal(label);
                    },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Yellow Cards Distribution',
                        font: {
                            size: 25
                        },
                    }
                }
            },
        };

        // Destroy the previous chart instance if it exists
        if (window.playerYellowCardsChart) {
            window.playerYellowCardsChart.destroy();
        }

        // Create a new chart instance
        window.playerYellowCardsChart = new Chart(yellowCardsCtx, config);
    }


    // Function to update the line chart based on the season
    function updateLineChart(filteredGames) {
        const labels = [];
        const data = [];

        console.log('filteredGames inside updateLineChart', filteredGames);

        filteredGames.forEach(game => {
            labels.push(new Date(game.date).toLocaleDateString(undefined, { month: 'numeric', day: 'numeric', year: '2-digit' }));
            const result = game.result;
                if (result === '3') {
                    data.push(2);
                } else if (result === '1') {
                    data.push(1);
                } else if (result === '0') {
                    data.push(0);
                }
        });
            /*
            row.insertCell(0).textContent = formatDate(game.date);
            row.insertCell(1).textContent = formatResult(game.result);
        foreach (const gameID in gamesStats) {
            if (season === 'all' || gamesStats[gameID].season === season) {
                labels.push(new Date(gamesStats[gameID].date).toLocaleDateString(undefined, { month: 'numeric', day: 'numeric', year: '2-digit' }));
                const result = gamesStats[gameID].result;
                if (result === '3') {
                    data.push(2);
                } else if (result === '1') {
                    data.push(1);
                } else if (result === '0') {
                    data.push(0);
                }
            }
        } */

        const chartData = {
            labels: labels,
            datasets: [{
                label: 'Result',
                data: data,
                backgroundColor: 'RGBA(32, 133, 236, 0.7)',
                borderColor: 'RGB(32, 133, 236)',
                borderWidth: 2
            }]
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
                        ticks: {
                            font: {
                                size: 18, // Set the font size for y-axis labels
                            },
                            callback: function(value) {
                                if (value === 2) return 'Win';
                                if (value === 1) return 'Tie';
                                if (value === 0) return 'Loss';
                                return '';
                            }
                        },
                        min: 0,
                        max: 2.5,
                        stepSize: 1
                    },
                },
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 18,//change the size of the labels
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: 'Game Results',
                        font: {
                            size: 25
                        }, 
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

        // Set the latest season as the selected option
        if (index === 0) {
            seasonFilter.value = season;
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
    updateYellowCardsPieChart(seasonFilter.value);
    //updateLineChart(gamesFilter.value);
    
});

 


