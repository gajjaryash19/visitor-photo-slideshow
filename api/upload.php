<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/visitor.php';

/*
|--------------------------------------------------------------------------
| Send a JSON response and stop execution
|--------------------------------------------------------------------------
*/

function sendResponse($success, $message, $statusCode = 200)
{
    http_response_code($statusCode);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

/*
|--------------------------------------------------------------------------
| Only accept POST requests
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Invalid request method.', 405);
}

/*
|--------------------------------------------------------------------------
| Confirm that the visitor is recognized
|--------------------------------------------------------------------------
*/

$visitor = getCurrentVisitor($conn);

if (!$visitor) {
    sendResponse(false, 'Please register or identify yourself before uploading.', 401);
}

/*
|--------------------------------------------------------------------------
| Verify CSRF token
|--------------------------------------------------------------------------
*/

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    sendResponse(false, 'Invalid security token. Refresh the page and try again.', 403);
}

/*
|--------------------------------------------------------------------------
| Require explicit public-display consent
|--------------------------------------------------------------------------
*/

if (($_POST['consent'] ?? '') !== '1') {
    sendResponse(false, 'You must give consent before uploading photos.', 400);
}

/*
|--------------------------------------------------------------------------
| Check that photos were submitted
|--------------------------------------------------------------------------
*/

if (
    !isset($_FILES['photos']) ||
    !is_array($_FILES['photos']['name'])
) {
    sendResponse(false, 'Please select at least one photo.', 400);
}

$photos = $_FILES['photos'];
$totalPhotos = count($photos['name']);

if ($totalPhotos < 1 || $totalPhotos > 5) {
    sendResponse(false, 'You can upload between 1 and 5 photos at a time.', 400);
}

/*
|--------------------------------------------------------------------------
| Allowed image types
|--------------------------------------------------------------------------
*/

$allowedTypes = [
    'image/jpeg' => [
        'extension' => 'jpg',
        'image_type' => IMAGETYPE_JPEG
    ],
    'image/png' => [
        'extension' => 'png',
        'image_type' => IMAGETYPE_PNG
    ],
    'image/webp' => [
        'extension' => 'webp',
        'image_type' => IMAGETYPE_WEBP
    ]
];

$maximumSize = 5 * 1024 * 1024; // 5 MB

$uploadDirectory = __DIR__ . '/../storage/uploads/';

if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
    sendResponse(false, 'Photo storage is unavailable. Contact the administrator.', 500);
}

/*
|--------------------------------------------------------------------------
| Validate every uploaded photo before saving anything
|--------------------------------------------------------------------------
*/

$finfo = finfo_open(FILEINFO_MIME_TYPE);

if ($finfo === false) {
    sendResponse(false, 'Unable to validate image files.', 500);
}

$validatedPhotos = [];

for ($i = 0; $i < $totalPhotos; $i++) {

    $uploadError = $photos['error'][$i] ?? UPLOAD_ERR_NO_FILE;

    if ($uploadError !== UPLOAD_ERR_OK) {
        finfo_close($finfo);
        sendResponse(false, 'One or more photos could not be uploaded.', 400);
    }

    $temporaryPath = $photos['tmp_name'][$i] ?? '';

    if (
        !is_string($temporaryPath) ||
        !is_uploaded_file($temporaryPath)
    ) {
        finfo_close($finfo);
        sendResponse(false, 'Invalid uploaded file.', 400);
    }

    $fileSize = filesize($temporaryPath);

    if (
        $fileSize === false ||
        $fileSize <= 0 ||
        $fileSize > $maximumSize
    ) {
        finfo_close($finfo);
        sendResponse(false, 'Each photo must be greater than 0 bytes and no larger than 5 MB.', 400);
    }

    /*
     * Check MIME type using the actual file content.
     */
    $mimeType = finfo_file($finfo, $temporaryPath);

    if (!isset($allowedTypes[$mimeType])) {
        finfo_close($finfo);
        sendResponse(false, 'Only JPEG, PNG, and WebP images are allowed.', 400);
    }

    /*
     * Check that PHP can recognize the file as an actual image.
     */
    $imageInfo = getimagesize($temporaryPath);

    if (
        $imageInfo === false ||
        $imageInfo['mime'] !== $mimeType ||
        $imageInfo[2] !== $allowedTypes[$mimeType]['image_type']
    ) {
        finfo_close($finfo);
        sendResponse(false, 'One or more files contain invalid image data.', 400);
    }

    /*
 * Limit image dimensions to reduce excessive memory usage
 * when images are decoded by the slideshow browser.
 */
    $maximumPixels = 20000000; // 20 megapixels

    $width = $imageInfo[0];
    $height = $imageInfo[1];

    if (
        $width <= 0 ||
        $height <= 0 ||
        ($width * $height) > $maximumPixels
    ) {
        finfo_close($finfo);
        sendResponse(
            false,
            'Image dimensions are too large. Please choose a smaller image.',
            400
        );
    }

    /*
     * Keep the original name only as metadata.
     * Never use it as the stored filename.
     */
    $originalName = basename(
        str_replace('\\', '/', $photos['name'][$i] ?? 'photo')
    );

    $originalName = preg_replace('/[\x00-\x1F\x7F]/', '', $originalName);
    $originalName = substr($originalName, 0, 255);

    $validatedPhotos[] = [
        'temporary_path' => $temporaryPath,
        'original_name' => $originalName,
        'mime_type' => $mimeType,
        'file_size' => $fileSize,
        'extension' => $allowedTypes[$mimeType]['extension']
    ];
}

finfo_close($finfo);

/*
|--------------------------------------------------------------------------
| Save files and their database records
|--------------------------------------------------------------------------
*/

$savedFiles = [];
$transactionStarted = false;
$stmt = null;

try {

    $conn->begin_transaction();
    $transactionStarted = true;

    $sql = "
        INSERT INTO photos
        (
            visitor_id,
            file_name,
            original_name,
            mime_type,
            file_size,
            consent_given_at
        )
        VALUES (?, ?, ?, ?, ?, NOW())
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException('Could not prepare database statement.');
    }

    foreach ($validatedPhotos as $photo) {

        /*
         * Generate an unpredictable filename.
         */
        $newFileName = bin2hex(random_bytes(16))
            . '.'
            . $photo['extension'];

        $destination = $uploadDirectory . $newFileName;

        /*
         * Move the uploaded file into permanent storage.
         */
        if (!move_uploaded_file($photo['temporary_path'], $destination)) {
            throw new RuntimeException('Could not save an uploaded photo.');
        }

        /*
         * Track the file so it can be removed if the database fails.
         */
        $savedFiles[] = $destination;

        /*
         * Store metadata using a prepared statement.
         */
        $stmt->bind_param(
            'isssi',
            $visitor['id'],
            $newFileName,
            $photo['original_name'],
            $photo['mime_type'],
            $photo['file_size']
        );

        if (!$stmt->execute()) {
            throw new RuntimeException('Could not save photo information.');
        }
    }

    $conn->commit();
    $transactionStarted = false;

    $stmt->close();
    $conn->close();

    sendResponse(
        true,
        count($validatedPhotos) . ' photo(s) uploaded successfully.'
    );
} catch (Throwable $e) {

    /*
     * Undo database changes.
     */
    if ($transactionStarted) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log('Photo upload rollback failed: ' . $rollbackError->getMessage());
        }
    }

    /*
     * Remove files already moved into storage.
     */
    foreach ($savedFiles as $filePath) {
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    if ($stmt) {
        $stmt->close();
    }

    error_log('Photo upload failed: ' . $e->getMessage());

    $conn->close();

    sendResponse(
        false,
        'The upload could not be completed. Please try again.',
        500
    );
}
