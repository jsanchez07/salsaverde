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
    document.addEventListener('DOMContentLoaded', function() {
        const gameIdInput = document.getElementById('game_id');
        gameIdInput.value = generateId();
    
        const editButtons = document.querySelectorAll('.edit-button');
        const modal = document.getElementById('edit-modal');
        const closeModal = document.querySelector('.modal .close');
    
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const gameId = this.getAttribute('data-game-id');
                populateModal(gameId);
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
    
        function populateModal(gameId) {
            const row = document.querySelector(`button[data-game-id="${gameId}"]`).closest('tr');
            const date = row.children[1].textContent;
            const result = row.children[2].textContent;
            const ourScore = row.children[3].textContent;
            const theirScore = row.children[4].textContent;
            const field = row.children[5].textContent;
    
            document.getElementById('edit_game_id').value = gameId;
            document.getElementById('edit_date').value = date;
            document.getElementById('edit_time').value = row.children[1].getAttribute('data-time');
            document.getElementById('edit_result').value = result === 'Win' ? 3 : result === 'Draw' ? 1 : 0;
            document.getElementById('edit_our_score').value = ourScore;
            document.getElementById('edit_their_score').value = theirScore;
            document.getElementById('edit_field').value = field;
            document.getElementById('delete_game_id').value = gameId;
        }
    });
});