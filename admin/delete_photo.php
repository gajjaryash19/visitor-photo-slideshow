
<?php

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

// Reject every request method except POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

// Only authenticated administrators can delete photos.
requireAdmin();

// Verify the CSRF token.
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !verifyAdminCsrfToken($submittedToken)
) {
    http_response_code(403);
    exit('Invalid or expired request.');
}

// Validate the submitted photo ID.
$submittedId = $_POST['photo_id'] ?? '';

if (
    !is_string($submittedId) ||
    !ctype_digit($submittedId) ||
    (int) $submittedId <= 0
) {
    header('Location: photos.php?status=invalid_request');
    exit;
}

$photoId = (int) $submittedId;

// Retrieve the stored filename using the photo ID.
$selectStmt = $conn->prepare(
    "SELECT file_name FROM photos WHERE id = ?"
);

if (!$selectStmt) {
    error_log('Photo lookup preparation failed: ' . $conn->error);
    header('Location: photos.php?status=delete_failed');
    exit;
}

$selectStmt->bind_param('i', $photoId);

if (!$selectStmt->execute()) {
    error_log('Photo lookup failed: ' . $selectStmt->error);
    $selectStmt->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

$selectStmt->bind_result($storedFileName);

if (!$selectStmt->fetch()) {
    $selectStmt->close();
    $conn->close();

    header('Location: photos.php?status=not_found');
    exit;
}

$selectStmt->close();

// Validate the filename stored in the database.
// Expected format: 32 hexadecimal characters + allowed extension.
if (
    !is_string($storedFileName) ||
    !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $storedFileName)
) {
    error_log('Invalid stored filename for photo ID: ' . $photoId);
    $conn->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

// Resolve the uploads directory.
$storageDirectory = realpath(
    dirname(__DIR__) . '/storage/uploads'
);

if ($storageDirectory === false || !is_dir($storageDirectory)) {
    error_log('Photo storage directory is unavailable.');
    $conn->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

// Resolve the actual image path.
$imagePath = realpath(
    $storageDirectory . DIRECTORY_SEPARATOR . $storedFileName
);

// Confirm the image exists and is directly inside storage/uploads.
if (
    $imagePath === false ||
    !is_file($imagePath) ||
    dirname($imagePath) !== $storageDirectory
) {
    error_log('Photo file missing or outside storage directory. Photo ID: ' . $photoId);
    $conn->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

// Generate a temporary quarantine filename inside the same directory.
$temporaryFileName = '.delete-' . bin2hex(random_bytes(16));

$temporaryPath = $storageDirectory
    . DIRECTORY_SEPARATOR
    . $temporaryFileName;

// Move the image temporarily before deleting its database record.
if (!rename($imagePath, $temporaryPath)) {
    error_log('Could not move photo to temporary deletion path. Photo ID: ' . $photoId);
    $conn->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

// Start a database transaction.
if (!$conn->begin_transaction()) {

    // Attempt to restore the original image.
    if (!rename($temporaryPath, $imagePath)) {
        error_log('Could not restore photo after transaction start failure. Photo ID: ' . $photoId);
    }

    error_log('Could not start photo deletion transaction.');
    $conn->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

// Delete the photo database record.
$deleteStmt = $conn->prepare(
    "DELETE FROM photos WHERE id = ?"
);

$deleteSucceeded = false;

if ($deleteStmt) {

    $deleteStmt->bind_param('i', $photoId);

    if (
        $deleteStmt->execute() &&
        $deleteStmt->affected_rows === 1
    ) {
        $deleteSucceeded = true;
    } else {
        error_log('Photo database deletion failed: ' . $deleteStmt->error);
    }

    $deleteStmt->close();
} else {
    error_log('Photo deletion statement preparation failed: ' . $conn->error);
}

// If database deletion failed, roll back and restore the image.
if (!$deleteSucceeded) {

    $conn->rollback();

    if (!rename($temporaryPath, $imagePath)) {
        error_log('Could not restore photo after database deletion failure. Photo ID: ' . $photoId);
    }

    $conn->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

// Commit the database transaction.
if (!$conn->commit()) {

    error_log('Photo deletion transaction commit failed.');

    $conn->rollback();

    // Attempt to restore the original image.
    if (!rename($temporaryPath, $imagePath)) {
        error_log('Could not restore photo after commit failure. Photo ID: ' . $photoId);
    }

    $conn->close();

    header('Location: photos.php?status=delete_failed');
    exit;
}

// The database record is deleted. Now remove the temporary image.
$conn->close();

if (!unlink($temporaryPath)) {

    error_log('Database record deleted, but temporary photo file cleanup failed. Photo ID: ' . $photoId);

    header('Location: photos.php?status=cleanup_failed');
    exit;
}

// Both the database record and physical image have been removed.
header('Location: photos.php?status=deleted');
exit;
