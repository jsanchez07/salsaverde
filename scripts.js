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
                alert('Edit button clicked');
                const gameIdFromButton = this.getAttribute('data-game-id');
                console.log('gameIdFromButton', gameIdFromButton);
                //const gameId = document.querySelector('#'`${gameIdFromButton}`).textContent;
                var gameIdXPath = document.evaluate("//td[text()="+gameIdFromButton+"]/following-sibling::td", document, null, XPathResult.ORDERED_NODE_SNAPSHOT_TYPE, null);
                console.log('gameIdXPathsnapshotlength', gameIdXPath.snapshotLength);
                for (var i = 0; i < gameIdXPath.snapshotLength; i++) {
                    console.log(nodesSnapshot.snapshotItem(i));
                  }
                const iterate = gameIdXPath.iterateNext();
                const date = gameIdFromButton.textContent;
                const time = this.getAttribute('#time');
                const ourScore = this.getAttribute('#our-score');
                const theirScore = this.getAttribute('#their-score');
                const field = this.getAttribute('#field');
    
               // document.getElementById('edit_game_id').value = gameId;
                document.getElementById('edit_date').value = date;
                document.getElementById('edit_time').value = time;
                document.getElementById('edit_our_score').value = ourScore;
                document.getElementById('edit_their_score').value = theirScore;
                document.getElementById('edit_field').value = field;
                //document.getElementById('delete_game_id').value = gameId;

                //console.log('gameID', gameId);
                console.log('gameIdXpath', gameIdXPath);
                console.log('iterate', iterate);    
                console.log('date', date);
                console.log('time', time);
                console.log('ourScore', ourScore);
                console.log('theirScore', theirScore);
                console.log('field', field);
    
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
    });