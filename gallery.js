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

document.addEventListener('DOMContentLoaded', function() {
    const carouselInner = document.getElementById('carousel-images');
    const previewsContainer = document.getElementById('carousel-previews');
    const imageFolder = 'gallery'; // Folder where images are stored
    let currentSlide = 0;

    // Fetch the list of images from the PHP script
    fetch('list_gallery_images.php')
        .then(response => response.json())
        .then(images => {
            if (Array.isArray(images)) {
                images.forEach((image, index) => {
                    if (image.match(/\.(jpe?g|png|webp)$/i)) {
                        const img = document.createElement('img');
                        img.src = `${imageFolder}/${image}`;
                        img.alt = `Gallery Image ${index + 1}`;
                        img.classList.add('carousel-item');
                        if (index === 0) {
                            img.classList.add('active');
                        }
                        carouselInner.appendChild(img);

                        // Generate thumbnails
                        const thumbnail = document.createElement('img');
                        thumbnail.src = img.src;
                        thumbnail.alt = img.alt;
                        thumbnail.classList.add('thumbnail');
                        if (index === 0) {
                            thumbnail.classList.add('active');
                        }
                        previewsContainer.appendChild(thumbnail);

                        // Add click event listener to the thumbnail
                        thumbnail.addEventListener('click', () => {
                            // Update the current slide index
                            currentSlide = index;
                            console.log('currentSlide:', currentSlide);
                            // Show the selected slide
                            showSlide(currentSlide);
                        });
                    }
                });
            } else {
                console.error('Error: Expected an array of images');
            }
        })
        .catch(error => console.error('Error fetching images:', error));

    // Function to show the current slide
    /*
    function showSlide(index) {
        const slides = document.querySelectorAll('.carousel-item');
        const thumbnails = document.querySelectorAll('.thumbnail');

        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
        });

        thumbnails.forEach((thumbnail, i) => {
            thumbnail.classList.toggle('active', i === index);
        });
    }*/

    // Initial display of the first slide
    showSlide(currentSlide);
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