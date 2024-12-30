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
                console.log('gameIdFromButton', gameId);

                const gameDateTotal = this.getAttribute('data-date');
                console.log('gameDateTotal', gameDateTotal);
                const gameDate = gameDateTotal.split(' ')[0];
                console.log('gameDate', gameDate);
                const gameTime = gameDateTotal.split(' ')[1];
                console.log('gameTime', gameTime);

                const gameOurScore = this.getAttribute('data-our-score');
                console.log('gameOurScore', gameOurScore);
                const gameTheirScore = this.getAttribute('data-their-score');
                console.log('gameTheirScore', gameTheirScore);
                const gameField = this.getAttribute('data-field');
                
                //var gameIdXPath = document.querySelector("#"+ CSS.escape(gameIdFromButton));
                /*
                const date = gameIdFromButton.textContent;
                const time = this.getAttribute('#time');
                const ourScore = this.getAttribute('#our-score');
                const theirScore = this.getAttribute('#their-score');
                const field = this.getAttribute('#field');
                */
    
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

                //document.getElementById('edit_time').value = gameTime;
                document.getElementById('edit_our_score').value = gameOurScore;
                document.getElementById('edit_their_score').value = gameTheirScore;
                document.getElementById('edit_field').value = gameField;
                //document.getElementById('delete_game_id').value = gameId;

                //console.log('gameID', gameId);
                //console.log('gameIdXpath', gameIdXPath);
                 
            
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

        // Filter games by date
        const filterDateSelect = document.getElementById('filter-date');
        filterDateSelect.addEventListener('change', function() {
            const selectedDate = this.value;
            const rows = document.querySelectorAll('#games_table tr:not(:first-child)');
            rows.forEach(row => {
                const dateCell = row.children[1].textContent.split(' ')[0];
                if (selectedDate === 'all' || dateCell === selectedDate) {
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