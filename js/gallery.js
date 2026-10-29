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

// Puts the carousel back on the current slide without scrolling the page
// (showSlide scrolls the thumbnail strip into view, which can jump the page).
function syncSlide() {
    const slides = document.querySelectorAll('.carousel-item');
    currentSlide = Math.max(0, Math.min(currentSlide, slides.length - 1));
    document.querySelector('.carousel-inner').style.transform = `translateX(${-currentSlide * 100}%)`;
    document.querySelectorAll('#carousel-previews img').forEach((thumbnail, index) => {
        thumbnail.classList.toggle('active', index === currentSlide);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const carouselInner = document.getElementById('carousel-images');
    const previewsContainer = document.getElementById('carousel-previews');
    const imageFolder = 'gallery'; // Folder where images are stored

    // Fetch the list of images from the PHP script
    fetch('api/list_gallery_images.php')
        .then(response => response.json())
        .then(images => {
            if (Array.isArray(images)) {
                images.filter(image => image.match(/\.(jpe?g|png|webp)$/i)).forEach((image, index) => {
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

                    // Position is looked up on click, since photos that fail
                    // to load get removed and shift the ones after them.
                    thumbnail.addEventListener('click', () => {
                        showSlide([...previewsContainer.children].indexOf(thumbnail));
                    });

                    // Photos sometimes fail to load (the host drops a request
                    // now and then). Try once more; if it still fails, take
                    // it out of both the carousel and the thumbnail strip
                    // instead of showing a broken "?" image.
                    const removePhoto = () => {
                        if (!img.isConnected) return;
                        const removedIndex = [...carouselInner.children].indexOf(img);
                        img.remove();
                        thumbnail.remove();
                        if (removedIndex < currentSlide) currentSlide--;
                        syncSlide();
                    };
                    [img, thumbnail].forEach(el => {
                        let retried = false;
                        el.addEventListener('error', () => {
                            if (retried) return removePhoto();
                            retried = true;
                            setTimeout(() => { el.src = `${imageFolder}/${image}?retry=1`; }, 1000);
                        });
                    });
                });
            } else {
                console.error('Error: Expected an array of images');
            }
        })
        .catch(error => console.error('Error fetching images:', error));

    // Initial display of the first slide
    showSlide(currentSlide);
});

// Then/now compare sliders: "then" shows left of the divider, "now" right.
// Drag anywhere on the photo (or the handle), tap/click to jump, or use the
// arrow keys on the handle. Vertical swipes still scroll the page on phones
// (touch-action: pan-y in the CSS).
document.addEventListener('DOMContentLoaded', function() {
    const sliders = document.querySelectorAll('.then-now');

    sliders.forEach(slider => {
        const frame = slider.querySelector('.then-now__frame');
        const handle = slider.querySelector('.then-now__handle');
        let dragging = false;

        function setPos(pct) {
            pct = Math.max(0, Math.min(100, pct));
            slider.style.setProperty('--pos', pct + '%');
            handle.setAttribute('aria-valuenow', Math.round(pct));
            // Fade a label once its side is mostly hidden.
            slider.classList.toggle('then-now--then-hidden', pct < 15);
            slider.classList.toggle('then-now--now-hidden', pct > 85);
        }

        function posFromEvent(e) {
            const r = frame.getBoundingClientRect();
            return ((e.clientX - r.left) / r.width) * 100;
        }

        frame.addEventListener('pointerdown', e => {
            dragging = true;
            slider.classList.add('then-now--used', 'then-now--dragging');
            try { frame.setPointerCapture(e.pointerId); } catch (err) { /* keeps working without capture */ }
            setPos(posFromEvent(e));
        });
        frame.addEventListener('pointermove', e => {
            if (dragging) setPos(posFromEvent(e));
        });
        const stop = () => {
            dragging = false;
            slider.classList.remove('then-now--dragging');
        };
        frame.addEventListener('pointerup', stop);
        frame.addEventListener('pointercancel', stop);

        handle.addEventListener('keydown', e => {
            const now = Number(handle.getAttribute('aria-valuenow'));
            const moves = { ArrowLeft: now - 5, ArrowRight: now + 5, Home: 0, End: 100 };
            if (e.key in moves) {
                e.preventDefault();
                slider.classList.add('then-now--used');
                setPos(moves[e.key]);
            }
        });

        setPos(50);
    });

    // A one-time wiggle on the first slider when it scrolls into view, so
    // it's obvious the photos can be dragged. Skipped for reduced motion,
    // and if someone already touched it.
    const first = sliders[0];
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (first && !reduceMotion && 'IntersectionObserver' in window) {
        const io = new IntersectionObserver(entries => {
            if (!entries[0].isIntersecting) return;
            io.disconnect();
            const steps = [50, 30, 70, 50];
            let i = 0;
            first.classList.add('then-now--nudging');
            const tick = () => {
                if (first.classList.contains('then-now--used')) {
                    first.classList.remove('then-now--nudging');
                    return;
                }
                first.style.setProperty('--pos', steps[i] + '%');
                i++;
                if (i < steps.length) {
                    setTimeout(tick, 650);
                } else {
                    setTimeout(() => first.classList.remove('then-now--nudging'), 650);
                }
            };
            setTimeout(tick, 400);
        }, { threshold: 0.6 });
        io.observe(first);
    }
});
