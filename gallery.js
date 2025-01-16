let currentSlide = 0;
//let slideInterval;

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
    updateActiveThumbnail();
}

function nextSlide() {
    showSlide(currentSlide + 1);
    //resetSlideInterval();
}

function prevSlide() {
    showSlide(currentSlide - 1);
   // resetSlideInterval();
}

function resetSlideInterval() {
    //clearInterval(slideInterval);
    //slideInterval = setInterval(nextSlide, 6000); // Change slide every 6 seconds
}

function updateActiveThumbnail() {
    const thumbnails = document.querySelectorAll('#carousel-previews img');
    thumbnails.forEach((thumbnail, index) => {
        if (index === currentSlide) {
            thumbnail.classList.add('active');
            thumbnail.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' }); // Scroll into view
        } else {
            thumbnail.classList.remove('active');
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    showSlide(currentSlide);
    //slideInterval = setInterval(nextSlide, 6000); // Change slide every 6 seconds

    // Generate thumbnails
    const slides = document.querySelectorAll('.carousel-item');
    const previewsContainer = document.getElementById('carousel-previews');
    slides.forEach((slide, index) => {
        const thumbnail = document.createElement('img');
        thumbnail.src = slide.src;
        thumbnail.alt = slide.alt;
        thumbnail.addEventListener('click', () => {
            showSlide(index);
           // resetSlideInterval();
            updateActiveThumbnail(); // Ensure the active thumbnail scrolls into view
        });
        previewsContainer.appendChild(thumbnail);
    });

    updateActiveThumbnail();
});

document.addEventListener('DOMContentLoaded', function() {
    const switchingImagesContainers = document.querySelectorAll('.switching-images');

    switchingImagesContainers.forEach(container => {
        const images = container.querySelectorAll('img');
        let currentIndex = 0;

        // Function to switch images
        function switchImages() {
            // Hide the current image
            images[currentIndex].classList.remove('active');

            // Calculate the next index
            currentIndex = (currentIndex + 1) % images.length;

            // Show the next image
            images[currentIndex].classList.add('active');
        }

        // Set the first image as active initially
        images[currentIndex].classList.add('active');

        // Switch images every 3 seconds (3000 milliseconds)
        setInterval(switchImages, 3000);
    });
});