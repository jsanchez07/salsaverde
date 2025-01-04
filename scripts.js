let currentSlide = 0;

function showSlide(index) {
    const slides = document.querySelectorAll('.carousel-item');
    if (index >= slides.length) {
        currentSlide = 0;
    } else if (index < 0) {
        currentSlide = slides.length - 1;
    } else {
        currentSlide = index;
    }
    const offset = -currentSlide * 100;
    document.querySelector('.carousel-inner').style.transform = `translateX(${offset}%)`;
}

function nextSlide() {
    showSlide(currentSlide + 1);
}

function prevSlide() {
    showSlide(currentSlide - 1);
}

document.addEventListener('DOMContentLoaded', () => {
    showSlide(currentSlide);
    setInterval(nextSlide, 6000); // Change slide every 6 seconds
});

function toggleMenu() {
    const sideMenu = document.querySelector('.side-menu');
    sideMenu.classList.toggle('expanded');

    if(sideMenu.classList.contains('expanded')) {
        document.querySelector(".hamburger").innerText = "X";
    }
    else {
        document.querySelector(".hamburger").innerText = "☰";
    }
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

document.addEventListener('DOMContentLoaded', function() {
    const gameIdInput = document.querySelector('#game_id');
    gameIdInput.value = generateID();
    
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

    // Insert the sorted data into the HTML table for STATS page
    const statsTableStats = document.getElementById('player-total-stats');
    alert(statsTableStats);
    playerNames.forEach(player => {
        const row = statsTableStats.insertRow();
        row.insertCell(0).textContent = player;
        row.insertCell(1).textContent = playerStats[player].total_goals;
        row.insertCell(2).textContent = playerStats[player].total_assists;
        row.insertCell(3).textContent = playerStats[player].total_yellow_cards;
        row.insertCell(4).textContent = playerStats[player].total_red_cards;
    });

    //Filter games by date range
    const filterDateRangeSelect = document.getElementById('filter-date-range');
    filterDateRangeSelect.addEventListener('change', function() {
       
        const selectedRange = this.value;
        //console.log('selectedRange', selectedRange);
        const yearRange = selectedRange.split('-')[1];
        //console.log('yearRange', yearRange);
        const rows = document.querySelectorAll('#games_table tr:not(:first-child)');
        rows.forEach(row => {
            const dateCell = row.children[1].textContent.split(' ')[0];
            const date = new Date(dateCell);
            const year = date.getFullYear();
            const month = date.getMonth() + 1; // Months are zero-based

            let showRow = false;
            if (selectedRange === 'all') {
                showRow = true;
            } else if (selectedRange.startsWith('spring') && yearRange === year.toString()) {
                const springStart = new Date(year, 0, 1); // January 1
                const springEnd = new Date(year, 5, 30); // June 30
                if (date >= springStart && date <= springEnd) {
                    showRow = true;
                }
            } else if (selectedRange.startsWith('fall') && yearRange === year.toString()) {
                const fallStart = new Date(year, 8, 1); // September 1
                const fallEnd = new Date(year, 11, 30); // December 31
                if (date >= fallStart && date <= fallEnd) {
                    showRow = true;
                }
            }

            if (showRow) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
            });
        });

    });

    function setFormAction(action) {
        document.getElementById('edit-game').action = action;
    }