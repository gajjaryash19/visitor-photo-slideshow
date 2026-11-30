const uploadForm = document.getElementById('uploadForm');
const uploadMessage = document.getElementById('uploadMessage');
const uploadButton = document.getElementById('uploadButton');

uploadForm.addEventListener('submit', async function (event) {
    event.preventDefault();

    const files = document.getElementById('photos').files;

    // Basic browser-side checks
    if (files.length === 0 || files.length > 5) {
        uploadMessage.textContent =
            'Please select between 1 and 5 photos.';
        return;
    }

    for (const file of files) {
        if (file.size > 5 * 1024 * 1024) {
            uploadMessage.textContent =
                'Each photo must be 5 MB or smaller.';
            return;
        }
    }

    uploadButton.disabled = true;
    uploadMessage.textContent = 'Uploading photos...';

    try {
        const formData = new FormData(uploadForm);

        const response = await fetch(uploadForm.action, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Upload failed.');
        }

        uploadMessage.textContent = result.message;
        uploadForm.reset();

    } catch (error) {
        uploadMessage.textContent = error.message;
    } finally {
        uploadButton.disabled = false;
    }
});