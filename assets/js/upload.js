const uploadForm = document.getElementById('uploadForm');
const uploadMessage = document.getElementById('uploadMessage');
const uploadButton = document.getElementById('uploadButton');
const photoInput = document.getElementById('photos');
const fileArea = document.querySelector('.file-area');
const previewStrip = document.getElementById('previewStrip');
const selectionCounter = document.getElementById('selectionCounter');
const clearSelectionBtn = document.getElementById('clearSelectionBtn');

let objectUrls = [];

function clearPreviews() {
    objectUrls.forEach((url) => URL.revokeObjectURL(url));
    objectUrls = [];

    if (previewStrip) {
        previewStrip.innerHTML = '';
        previewStrip.classList.remove('has-files');
    }

    if (selectionCounter) {
        selectionCounter.textContent = '0 / 5 selected';
    }

    if (clearSelectionBtn) {
        clearSelectionBtn.classList.remove('visible');
    }
}

function renderPreviews(files) {
    clearPreviews();

    if (!files || files.length === 0) {
        return;
    }

    if (selectionCounter) {
        selectionCounter.textContent = `${files.length} / 5 selected`;
    }

    if (clearSelectionBtn) {
        clearSelectionBtn.classList.add('visible');
    }

    if (!previewStrip) {
        return;
    }

    previewStrip.classList.add('has-files');

    Array.from(files).slice(0, 5).forEach((file) => {
        const card = document.createElement('div');
        card.className = 'preview-thumb';

        if (file.type.startsWith('image/')) {
            const img = document.createElement('img');
            const url = URL.createObjectURL(file);
            objectUrls.push(url);
            img.src = url;
            img.alt = file.name;
            card.appendChild(img);
        }

        const meta = document.createElement('div');
        meta.className = 'preview-thumb-meta';
        meta.textContent = file.name;
        card.appendChild(meta);

        previewStrip.appendChild(card);
    });
}

if (photoInput && fileArea) {
    photoInput.addEventListener('change', function () {
        renderPreviews(photoInput.files);
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
        fileArea.addEventListener(eventName, function (event) {
            event.preventDefault();
            fileArea.classList.add('dragging');
        });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        fileArea.addEventListener(eventName, function (event) {
            event.preventDefault();
            fileArea.classList.remove('dragging');
        });
    });

    fileArea.addEventListener('drop', function (event) {
        if (!event.dataTransfer || !event.dataTransfer.files.length) {
            return;
        }

        photoInput.files = event.dataTransfer.files;
        renderPreviews(photoInput.files);
    });
}

if (clearSelectionBtn && photoInput) {
    clearSelectionBtn.addEventListener('click', function () {
        photoInput.value = '';
        clearPreviews();
    });
}

if (uploadForm) {
    const defaultButtonHtml = uploadButton.innerHTML;

    uploadForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        const files = photoInput ? photoInput.files : [];
        uploadMessage.className = 'upload-message';
        uploadMessage.innerHTML = '';

        if (files.length === 0 || files.length > 5) {
            uploadMessage.textContent = 'Please select between 1 and 5 photos.';
            uploadMessage.classList.add('error');
            return;
        }

        for (const file of files) {
            if (file.size > 5 * 1024 * 1024) {
                uploadMessage.textContent = 'Each photo must be 5 MB or smaller.';
                uploadMessage.classList.add('error');
                return;
            }
        }

        uploadButton.disabled = true;
        uploadButton.textContent = 'Publishing frames...';
        uploadMessage.textContent = 'Uploading photos to exhibition...';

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

            uploadMessage.className = 'upload-message success';
            uploadMessage.innerHTML = '';

            const textSpan = document.createElement('span');
            textSpan.textContent = result.message;

            const viewLink = document.createElement('a');
            viewLink.href = 'slideshow.php';
            viewLink.className = 'upload-success-link';
            viewLink.textContent = 'View Exhibition →';

            uploadMessage.appendChild(textSpan);
            uploadMessage.appendChild(viewLink);

            uploadForm.reset();
            clearPreviews();

        } catch (error) {
            uploadMessage.textContent = error.message;
            uploadMessage.className = 'upload-message error';
        } finally {
            uploadButton.disabled = false;
            uploadButton.innerHTML = defaultButtonHtml;
        }
    });
}
