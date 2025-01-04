document.addEventListener('DOMContentLoaded', function() {
    //process the gameData object
    const gamesStats = {};
    const gamesTable = document.getElementById('games-data');

    // Helper function to format the date
    function formatDate(dateString) {
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return new Date(dateString).toLocaleDateString(undefined, options);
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

    // Helper function to map field number to field name
    function formatField(field) {
        switch (field) {
            case "1":
                return "Onion Creek Soccer Complex";
            case "2":
                return "North East Metropolitan Park";
            case "3":
                return "East Metropolitan Park";
            default:
                return "Unknown Field";
        }
    }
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
            their_score: gameTheirScore
        };
    });
   
    console.log("gamesStats: ", gamesStats);
   // Optionally, you can display the gamesStats data in the HTML table
   for (const gameID in gamesStats) {
    const row = gamesTable.insertRow();
    row.insertCell(0).textContent = formatDate(gamesStats[gameID].date);
    row.insertCell(1).textContent = formatResult(gamesStats[gameID].result);
    row.insertCell(2).textContent = gamesStats[gameID].our_score;
    row.insertCell(3).textContent = gamesStats[gameID].their_score;
    row.insertCell(4).textContent = formatField(gamesStats[gameID].field);
}
   
    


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

    // Insert the sorted data into the HTML table for STATS page
    const statsTableStats = document.getElementById('player-total-stats');
    playerNames.forEach(player => {
        const row = statsTableStats.insertRow();
        row.insertCell(0).textContent = player;
        row.insertCell(1).textContent = playerStats[player].total_goals;
        row.insertCell(2).textContent = playerStats[player].total_assists;
        row.insertCell(3).textContent = playerStats[player].total_yellow_cards;
        row.insertCell(4).textContent = playerStats[player].total_red_cards;
    });

   
});

  