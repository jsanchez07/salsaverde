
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

/**
 * About section scroll effects (index home): desktop uses CSS scroll-driven
 * animations (animation-timeline: view()). Real iOS Safari often does not run
 * those reliably even when DevTools emulation looks fine. This path uses
 * requestAnimationFrame + scroll to mirror the same motion.
 */
(function setupAboutScrollFallback() {
    function prefersReducedMotion() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function isAppleTouchDevice() {
        return /iPhone|iPad|iPod/i.test(navigator.userAgent) ||
            (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    }

    function supportsViewTimeline() {
        try {
            return CSS.supports('animation-timeline: view()') ||
                CSS.supports('(animation-timeline: view())');
        } catch (e) {
            return false;
        }
    }

    function shouldUseFallback() {
        if (prefersReducedMotion()) {
            return false;
        }
        const about = document.getElementById('about');
        if (!about) {
            return false;
        }
        return isAppleTouchDevice() || !supportsViewTimeline();
    }

    function visibilityProgress(el) {
        const rect = el.getBoundingClientRect();
        const vh = window.innerHeight || 1;
        const start = vh * 0.9;
        const span = vh * 0.55;
        const t = (start - rect.top) / span;

        return Math.min(1, Math.max(0, t));
    }

    function init() {
        if (!shouldUseFallback()) {
            return;
        }

        const about = document.getElementById('about');
        if (!about) {
            return;
        }

        document.documentElement.classList.add('about-scroll-fallback');

        const heroImages = about.querySelectorAll('.about-item > img');
        const smallImgs = about.querySelectorAll('.about-item p .small-img');
        const paragraphs = about.querySelectorAll('.about-item p');

        let scheduled = false;

        function tick() {
            scheduled = false;
            heroImages.forEach((img) => {
                const t = visibilityProgress(img);
                const yPct = -10 + t * 10;
                const op = 0.4 + t * 0.6;
                img.style.opacity = String(op);
                img.style.transform = `translateY(${yPct}%)`;
            });
            smallImgs.forEach((el) => {
                const t = visibilityProgress(el);
                const sc = 0.3 + t * 0.7;
                el.style.transform = `scale(${sc})`;
            });
            paragraphs.forEach((p) => {
                const t = visibilityProgress(p);
                const y = 28 * (1 - t);
                const op = 0.35 + t * 0.65;
                p.style.opacity = String(op);
                p.style.transform = `translateY(${y}px)`;
            });
        }

        function onScrollOrResize() {
            if (scheduled) {
                return;
            }
            scheduled = true;
            requestAnimationFrame(tick);
        }

        tick();
        window.addEventListener('scroll', onScrollOrResize, { passive: true });
        window.addEventListener('resize', onScrollOrResize, { passive: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

