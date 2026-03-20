
function toggleMenu() {
    const sideMenu = document.querySelector('.side-menu');
    if (!sideMenu) {
        return;
    }
    sideMenu.classList.toggle('expanded');
    const btn = document.querySelector('.nav-menu-toggle');
    const open = sideMenu.classList.contains('expanded');
    if (btn) {
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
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

function formatTime(dateTimeString) {
    // Split the date and time components
    const [datePart, timePart] = dateTimeString.split(' ');

    // Split the date components
    const [day, month, year] = datePart.split('/');

    // Split the time components
    const [hours, minutes, seconds] = timePart.split(':');

    // Convert hours to 12-hour format
    const formattedHours = hours % 12 || 12;
    const period = hours < 12 ? 'AM' : 'PM';

    // Format the date and time
    const formattedDate = `${month}/${day}/${year}`;
    const formattedTime = `${formattedHours}:${minutes} ${period}`;

    return `${formattedTime}`;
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



