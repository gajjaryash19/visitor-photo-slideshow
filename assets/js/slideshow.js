const slideshowImage = document.getElementById('slideshowImage');
const statusMessage = document.getElementById('statusMessage');
const fullscreenButton = document.getElementById('fullscreenButton');
const slideshow = document.getElementById('slideshow');

let photos = [];
let currentIndex = 0;

/*
|--------------------------------------------------------------------------
| Display a photo
|--------------------------------------------------------------------------
*/

function showPhoto() {

    if (photos.length === 0) {
        slideshowImage.removeAttribute('src');
        slideshowImage.style.display = 'none';

        statusMessage.textContent =
            'No photos are available yet. Please check back soon.';

        statusMessage.style.display = 'block';
        return;
    }

    currentIndex = currentIndex % photos.length;

    const photo = photos[currentIndex];

    statusMessage.style.display = 'none';
    slideshowImage.style.display = 'block';

    slideshowImage.src = photo.url;

    slideshowImage.onerror = function () {
        statusMessage.textContent =
            'Unable to display this photo. Loading the next one...';

        statusMessage.style.display = 'block';

        slideshowImage.style.display = 'none';

        setTimeout(showNextPhoto, 1000);
    };
}

/*
|--------------------------------------------------------------------------
| Move to the next photo
|--------------------------------------------------------------------------
*/

function showNextPhoto() {

    if (photos.length === 0) {
        showPhoto();
        return;
    }

    currentIndex = (currentIndex + 1) % photos.length;

    showPhoto();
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

        /*
         * Preserve the currently displayed photo if it still exists.
         */
        const newIndex = photos.findIndex(
            photo => photo.id === previousPhotoId
        );

        if (newIndex !== -1) {
            currentIndex = newIndex;
        } else {
            currentIndex = 0;
        }

        /*
         * Show a photo if this is the first load or the current
         * photo is no longer in the available list.
         */
        if (
            previousPhotoId === null ||
            newIndex === -1 ||
            photos.length === 0
        ) {
            showPhoto();
        }

    } catch (error) {

        console.error('Slideshow error:', error);

        if (photos.length === 0) {
            statusMessage.textContent =
                'Unable to load photos. Retrying shortly...';

            statusMessage.style.display = 'block';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Automatically change photos every 8 seconds
|--------------------------------------------------------------------------
*/

setInterval(showNextPhoto, 8000);

/*
|--------------------------------------------------------------------------
| Check for new photos every 15 seconds
|--------------------------------------------------------------------------
*/

loadPhotos();

setInterval(loadPhotos, 15000);

/*
|--------------------------------------------------------------------------
| Full-screen display
|--------------------------------------------------------------------------
*/

fullscreenButton.addEventListener('click', async function () {

    try {
        if (!document.fullscreenElement) {
            await slideshow.requestFullscreen();
            fullscreenButton.textContent = 'Exit Full Screen';
        } else {
            await document.exitFullscreen();
            fullscreenButton.textContent = 'Full Screen';
        }
    } catch (error) {
        console.error('Full-screen mode is unavailable:', error);
    }
});

document.addEventListener('fullscreenchange', function () {
    fullscreenButton.textContent =
        document.fullscreenElement
            ? 'Exit Full Screen'
            : 'Full Screen';
});