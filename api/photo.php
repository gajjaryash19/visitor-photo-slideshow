    <?php

    require_once __DIR__ . '/../config/database.php';

    /*
|--------------------------------------------------------------------------
| Return a generic not-found response
|--------------------------------------------------------------------------
*/

    function photoNotFound()
    {
        http_response_code(404);
        exit('Photo not found.');
    }

    /*
|--------------------------------------------------------------------------
| Validate the photo ID
|--------------------------------------------------------------------------
*/

    $photoId = $_GET['id'] ?? '';

    if (
        !is_string($photoId) ||
        !preg_match('/\A[1-9][0-9]*\z/', $photoId)
    ) {
        photoNotFound();
    }

    /*
|--------------------------------------------------------------------------
| Retrieve only a photo with valid consent
|--------------------------------------------------------------------------
*/

    $sql = "
    SELECT file_name, mime_type
    FROM photos
    WHERE id = ?
      AND consent_given_at IS NOT NULL
      AND consent_given_at <= uploaded_at
    LIMIT 1
";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log('Could not prepare photo query.');
        http_response_code(500);
        exit('Unable to serve photo.');
    }

    $stmt->bind_param('i', $photoId);

    if (!$stmt->execute()) {
        error_log('Could not execute photo query.');
        $stmt->close();
        $conn->close();

        http_response_code(500);
        exit('Unable to serve photo.');
    }

    $result = $stmt->get_result();
    $photo = $result->fetch_assoc();

    $stmt->close();
    $conn->close();

    if (!$photo) {
        photoNotFound();
    }

    /*
|--------------------------------------------------------------------------
| Verify the stored filename
|--------------------------------------------------------------------------
*/

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $mimeType = $photo['mime_type'];
    $fileName = $photo['file_name'];

    if (
        !isset($allowedTypes[$mimeType]) ||
        !is_string($fileName) ||
        !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $fileName)
    ) {
        photoNotFound();
    }

    /*
|--------------------------------------------------------------------------
| Resolve and verify the storage paths
|--------------------------------------------------------------------------
*/

    $uploadDirectory = realpath(__DIR__ . '/../storage/uploads');

    if ($uploadDirectory === false) {
        photoNotFound();
    }

    $filePath = realpath($uploadDirectory . DIRECTORY_SEPARATOR . $fileName);

    if (
        $filePath === false ||
        dirname($filePath) !== $uploadDirectory ||
        !is_file($filePath) ||
        !is_readable($filePath)
    ) {
        photoNotFound();
    }

    /*
|--------------------------------------------------------------------------
| Serve the image safely
|--------------------------------------------------------------------------
*/

    $extension = $allowedTypes[$mimeType];

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($filePath));
    header('Content-Disposition: inline; filename="photo.' . $extension . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    readfile($filePath);
    exit;
