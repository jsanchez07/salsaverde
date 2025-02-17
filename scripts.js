document.addEventListener('DOMContentLoaded', function() {
    const video = document.getElementById('background-video');
    const delay = 5000; // Delay in milliseconds (e.g., 3000ms = 3 seconds)

    // Remove the loop attribute to control looping manually
    video.removeAttribute('loop');

    video.addEventListener('ended', function() {
        setTimeout(function() {
            video.play();
        }, delay);
    });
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
            return "Draw";
        default:
            return "Unknown";
    }
}

 // Helper function to format the date
 function formatDate(dateString) {
    const options = { year: 'numeric', month: 'numeric', day: '2-digit' };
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



