const slideshowImage = document.getElementById('slideshowImage');
const slideshowBackdrop = document.getElementById('slideshowBackdrop');
const statusMessage = document.getElementById('statusMessage');
const slideCounter = document.getElementById('slideCounter');
const fullscreenButton = document.getElementById('fullscreenButton');
const fullscreenLabel = document.getElementById('fullscreenLabel');
const prevButton = document.getElementById('prevButton');
const nextButton = document.getElementById('nextButton');
const playPauseButton = document.getElementById('playPauseButton');
const pauseIcon = document.getElementById('pauseIcon');
const playIcon = document.getElementById('playIcon');
const progressFill = document.getElementById('progressFill');
const slideshow = document.getElementById('slideshow');

const SLIDE_DURATION_MS = 8000;

let photos = [];
let currentIndex = 0;
let isPaused = false;
let slideTimer = null;
let idleTimer = null;

function formatIndex(num) {
    return String(num).padStart(2, '0');
}

function updateCounter() {
    if (!slideCounter) {
        return;
    }

    if (photos.length === 0) {
        slideCounter.textContent = '00 / 00';
        return;
    }

    slideCounter.textContent = `${formatIndex(currentIndex + 1)} / ${formatIndex(photos.length)}`;
}

function restartProgressAnimation() {
    if (!progressFill) {
        return;
    }

    progressFill.classList.remove('is-animating', 'is-paused');
    void progressFill.offsetWidth;

    if (photos.length > 0) {
        progressFill.classList.add('is-animating');
        if (isPaused) {
            progressFill.classList.add('is-paused');
        }
    }
}

function scheduleNextSlide() {
    clearTimeout(slideTimer);

    if (isPaused || photos.length <= 1) {
        return;
    }

    slideTimer = setTimeout(showNextPhoto, SLIDE_DURATION_MS);
}

/*
|--------------------------------------------------------------------------
| Display a photo
|--------------------------------------------------------------------------
*/

function showPhoto() {
    if (photos.length === 0) {
        slideshowImage.removeAttribute('src');
        slideshowImage.style.display = 'none';

        if (slideshowBackdrop) {
            slideshowBackdrop.removeAttribute('src');
            slideshowBackdrop.classList.remove('is-visible');
        }

        statusMessage.textContent = 'No photos are available yet. Please check back soon.';
        statusMessage.style.display = 'block';

        updateCounter();
        restartProgressAnimation();
        return;
    }

    currentIndex = ((currentIndex % photos.length) + photos.length) % photos.length;

    const photo = photos[currentIndex];

    statusMessage.style.display = 'none';
    slideshowImage.style.display = 'block';

    slideshowImage.classList.remove('is-visible');
    slideshowImage.src = photo.url;

    if (slideshowBackdrop) {
        slideshowBackdrop.classList.remove('is-visible');
        slideshowBackdrop.src = photo.url;
    }

    requestAnimationFrame(function () {
        slideshowImage.classList.add('is-visible');
        if (slideshowBackdrop) {
            slideshowBackdrop.classList.add('is-visible');
        }
    });

    updateCounter();
    restartProgressAnimation();
    scheduleNextSlide();

    slideshowImage.onerror = function () {
        statusMessage.textContent = 'Unable to display this frame. Advancing...';
        statusMessage.style.display = 'block';
        slideshowImage.style.display = 'none';

        setTimeout(showNextPhoto, 1000);
    };
}

function showNextPhoto() {
    if (photos.length === 0) {
        showPhoto();
        return;
    }

    currentIndex = (currentIndex + 1) % photos.length;
    showPhoto();
}

function showPrevPhoto() {
    if (photos.length === 0) {
        showPhoto();
        return;
    }

    currentIndex = (currentIndex - 1 + photos.length) % photos.length;
    showPhoto();
}

function togglePlayPause() {
    isPaused = !isPaused;

    if (pauseIcon && playIcon) {
        pauseIcon.style.display = isPaused ? 'none' : 'block';
        playIcon.style.display = isPaused ? 'block' : 'none';
    }

    if (playPauseButton) {
        playPauseButton.setAttribute(
            'aria-label',
            isPaused ? 'Resume slideshow' : 'Pause slideshow'
        );
    }

    if (progressFill) {
        progressFill.classList.toggle('is-paused', isPaused);
    }

    if (isPaused) {
        clearTimeout(slideTimer);
    } else {
        scheduleNextSlide();
    }
}

/*
|--------------------------------------------------------------------------
| Retrieve the latest photo list
|--------------------------------------------------------------------------
*/

async function loadPhotos() {
    try {
        const response = await fetch('api/photos.php', {
            method: 'GET',
            cache: 'no-store'
        });

        if (!response.ok) {
            throw new Error('Could not retrieve photos.');
        }

        const result = await response.json();

        if (!result.success || !Array.isArray(result.photos)) {
            throw new Error('Invalid photo list.');
        }

        const previousPhotoId =
            photos.length > 0 && photos[currentIndex]
                ? photos[currentIndex].id
                : null;

        photos = result.photos;

        const newIndex = photos.findIndex(
            (photo) => photo.id === previousPhotoId
        );

        currentIndex = newIndex !== -1 ? newIndex : 0;

        if (
            previousPhotoId === null ||
            newIndex === -1 ||
            photos.length === 0
        ) {
            showPhoto();
        } else {
            updateCounter();
        }
    } catch (error) {
        console.error('Slideshow error:', error);

        if (photos.length === 0) {
            statusMessage.textContent = 'Unable to load photos. Retrying shortly...';
            statusMessage.style.display = 'block';
        }
    }
}

loadPhotos();
setInterval(loadPhotos, 15000);

/*
|--------------------------------------------------------------------------
| Dock Controls & Keyboard Shortcuts
|--------------------------------------------------------------------------
*/

if (prevButton) {
    prevButton.addEventListener('click', showPrevPhoto);
}

if (nextButton) {
    nextButton.addEventListener('click', showNextPhoto);
}

if (playPauseButton) {
    playPauseButton.addEventListener('click', togglePlayPause);
}

async function toggleFullscreen() {
    try {
        if (!document.fullscreenElement) {
            await slideshow.requestFullscreen();
        } else {
            await document.exitFullscreen();
        }
    } catch (error) {
        console.error('Full-screen mode is unavailable:', error);
    }
}

if (fullscreenButton) {
    fullscreenButton.addEventListener('click', toggleFullscreen);
}

document.addEventListener('fullscreenchange', function () {
    if (fullscreenLabel) {
        fullscreenLabel.textContent = document.fullscreenElement
            ? 'Exit Full Screen'
            : 'Full Screen';
    }
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'ArrowRight') {
        showNextPhoto();
    } else if (event.key === 'ArrowLeft') {
        showPrevPhoto();
    } else if (event.key === ' ') {
        event.preventDefault();
        togglePlayPause();
    } else if (event.key === 'f' || event.key === 'F') {
        toggleFullscreen();
    }
});

/*
|--------------------------------------------------------------------------
| Auto-hide HUD on mouse inactivity
|--------------------------------------------------------------------------
*/

function resetIdleTimer() {
    slideshow.classList.remove('is-idle');
    clearTimeout(idleTimer);

    idleTimer = setTimeout(function () {
        slideshow.classList.add('is-idle');
    }, 3200);
}

['mousemove', 'mousedown', 'touchstart', 'keydown'].forEach((eventName) => {
    document.addEventListener(eventName, resetIdleTimer, { passive: true });
});

resetIdleTimer();
