document.addEventListener('DOMContentLoaded', function() {
    const playerStats = {};
    const gamesStats = {};
    const seasonFilter = document.getElementById('season-filter');
    const gamesFilter = document.getElementById('games-filter');
    const statsTableStats = document.getElementById('player-total-stats');
    const gamesTable = document.getElementById('games-data');
    const chartContainer = document.getElementById('chart-container');
    const ctx = document.getElementById('player-stats-chart').getContext('2d');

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
   
    console.log("gamesStats: ", gamesStats);
   // Optionally, you can display the gamesStats data in the HTML table
   function displayGames(season) {
        // Clear the existing table rows
        gamesTable.innerHTML = `
            <tr>
                <th>Date</th>
                <th>Result</th>
                <th>Our Score</th>
                <th>Their Score</th>
                <th>Field</th>
            </tr>
        `;

        for (const gameID in gamesStats) {
            if (season === 'all' || gamesStats[gameID].season === season) {
                const row = gamesTable.insertRow();
                row.insertCell(0).textContent = formatDate(gamesStats[gameID].date);
                row.insertCell(1).textContent = formatResult(gamesStats[gameID].result);
                row.insertCell(2).textContent = gamesStats[gameID].our_score;
                row.insertCell(3).textContent = gamesStats[gameID].their_score;
                row.insertCell(4).textContent = formatField(gamesStats[gameID].field);
            }
        }
    }

    // Initial display of all games
    displayGames('all');

    // Event listener for games filter
    gamesFilter.addEventListener('change', function() {
        displayGames(this.value);
    });
    
    // Process the statsData object
    statsData.forEach(stat => {
        const playerName = stat.player_name;
        const assistedByName = stat.assist_player_name;
        const gameSeason = getSeason(gamesStats[stat.game_id].date);
        console.log("gameSeason: ", gameSeason);

        if (!playerStats[playerName]) {
            playerStats[playerName] = {
                total_goals: 0,
                total_assists: 0,
                total_yellow_cards: 0,
                total_red_cards: 0,
                seasons: {}
            };
        }

        if (!playerStats[playerName].seasons[gameSeason]) {
            playerStats[playerName].seasons[gameSeason] = {
                goals: 0,
                assists: 0,
                yellow_cards: 0,
                red_cards: 0
            };
        }

        if (stat.type_of_stat == 1) {
            playerStats[playerName].total_goals += 1;
            playerStats[playerName].seasons[gameSeason].goals += 1;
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
                    seasons: {}
                };
            }

            if (!playerStats[assistedByName].seasons[gameSeason]) {
                playerStats[assistedByName].seasons[gameSeason] = {
                    goals: 0,
                    assists: 0,
                    yellow_cards: 0,
                    red_cards: 0
                };
            }

            playerStats[assistedByName].total_assists += 1;
            playerStats[assistedByName].seasons[gameSeason].assists += 1;
        }
    });

    // Sort player names alphabetically, with "Own Goal" at the end
    const playerNames = Object.keys(playerStats).sort((a, b) => {
        if (a === "Own Goal") return 1;
        if (b === "Own Goal") return -1;
        return a.localeCompare(b);
    });

    // Function to display player stats based on the selected season
    function displayPlayerStats(season) {
        // Clear the existing table rows
        statsTableStats.innerHTML = `
            <tr>
                <th>Player Name</th>
                <th>Total Goals</th>
                <th>Total Assists</th>
                <th>Total Yellow Cards</th>
                <th>Total Red Cards</th>
            </tr>
        `;

        playerNames.forEach(player => {
            const row = statsTableStats.insertRow();
            row.insertCell(0).textContent = player;
            if (season === 'all') {
                row.insertCell(1).textContent = playerStats[player].total_goals;
                row.insertCell(2).textContent = playerStats[player].total_assists;
                row.insertCell(3).textContent = playerStats[player].total_yellow_cards;
                row.insertCell(4).textContent = playerStats[player].total_red_cards;
            } else {
                row.insertCell(1).textContent = playerStats[player].seasons[season]?.goals || 0;
                row.insertCell(2).textContent = playerStats[player].seasons[season]?.assists || 0;
                row.insertCell(3).textContent = playerStats[player].seasons[season]?.yellow_cards || 0;
                row.insertCell(4).textContent = playerStats[player].seasons[season]?.red_cards || 0;
            }
        });
    }

    // Initial display of all player stats
    displayPlayerStats('all');

    // Event listener for season filter
    seasonFilter.addEventListener('change', function() {
        displayPlayerStats(this.value);
        updatePieChart(this.value);
    });
    // Function to update the pie chart based on the selected season
function updatePieChart(season) {
    const labels = [];
    const data = [];

    playerNames.forEach(player => {
        labels.push(player);
        if (season === 'all') {
            data.push(playerStats[player].total_goals);
        } else {
            data.push(playerStats[player].seasons[season]?.goals || 0);
        }
    });

    const chartData = {
        labels: labels,
        datasets: [{
            label: 'Goals',
            data: data,
            backgroundColor: [
                'rgba(240 50 50 / 75%)',
                'rgba(255 180 50 / 75%)',
                'rgba(255 220 90 / 75%)',
                'rgba(100 210 80 / 75%)',
                'rgba(90 165 255 / 75%)',
                'rgba(170 90 240 / 75%)',
                'rgba(180 180 180 / 75%)',
                'rgba(110 110 110 / 75%)',
                'rgba(170 150 110 / 75%)',
                'rgba(130 50 20 / 75%)'
            ],
            borderColor: [
                'rgba(255, 99, 132, 1)',
                'rgba(54, 162, 235, 1)',
                'rgba(255, 206, 86, 1)',
                'rgba(75, 192, 192, 1)',
                'rgba(153, 102, 255, 1)',
                'rgba(255, 159, 64, 1)'
            ],
            borderWidth: 1
        }]
    };

    const config = {
        type: 'pie',
        data: chartData,
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: 'Player Goals Distribution'
                }
            }
        },
    };

    // Destroy the previous chart instance if it exists
    if (window.playerStatsChart) {
        window.playerStatsChart.destroy();
    }

    // Create a new chart instance
    window.playerStatsChart = new Chart(ctx, config);
}
    // Initial display of the pie chart
    updatePieChart('all');
});

 // Helper function to determine the season with year
 function getSeason(dateString) {
    const date = new Date(dateString);
    const month = date.getMonth() + 1; // getMonth() returns 0-11
    const year = date.getFullYear();
    if (month >= 1 && month <= 6) {
        return `spring-${year}`;
    } else if (month >= 8 && month <= 12) {
        return `fall-${year}`;
    }
    return `other-${year}`;
}

// Helper function to convert result to "Win", "Loss", or "Tie"
function formatResult(result) {
    switch (result) {
        case "3":
            return "Win";
        case "0":
            return "Loss";
        case "1":
            return "Tie";
        default:
            return "Unknown";
    }
}

 // Helper function to format the date
 function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString(undefined, options);
}


// Helper function to map field number to field name
function formatField(field) {
    switch (field) {
        case "1":
            return "Onion Creek";
        case "2":
            return "NEMP";
        case "3":
            return "EMP";
        default:
            return "Unknown Field";
    }
}



