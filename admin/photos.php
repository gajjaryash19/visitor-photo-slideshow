<?php

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

requireAdmin();

$csrfToken = getAdminCsrfToken();

$photos = [];
$loadError = false;

// Display only predefined messages from the deletion handler.
$statusMessages = [
    'deleted' => 'Photo deleted successfully.',
    'invalid_request' => 'Invalid request. Please try again.',
    'not_found' => 'The requested photo was not found.',
    'delete_failed' => 'Photo deletion failed. Please try again or check the server logs.',
    'cleanup_failed' => 'The database record was deleted, but the physical file could not be removed. Contact the administrator.'
];

$status = $_GET['status'] ?? '';
$statusMessage = '';

if (is_string($status) && isset($statusMessages[$status])) {
    $statusMessage = $statusMessages[$status];
}

// Retrieve photos and their visitor names.
$sql = "
    SELECT
        p.id,
        v.name AS visitor_name,
        p.original_name,
        p.uploaded_at
    FROM photos AS p
    INNER JOIN visitors AS v
        ON p.visitor_id = v.id
    ORDER BY p.uploaded_at DESC
";

$stmt = $conn->prepare($sql);

if ($stmt && $stmt->execute()) {

    $stmt->bind_result(
        $photoId,
        $visitorName,
        $originalName,
        $uploadedAt
    );

    while ($stmt->fetch()) {
        $photos[] = [
            'id' => $photoId,
            'visitor_name' => $visitorName,
            'original_name' => $originalName,
            'uploaded_at' => $uploadedAt
        ];
    }

    $stmt->close();
} else {
    error_log('Admin photo listing query failed: ' . $conn->error);
    $loadError = true;

    if ($stmt) {
        $stmt->close();
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Uploaded Photos | Visitor Photo Slideshow</title>

    <!-- Inter font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="page-admin-photos">

    <main class="page-container">

        <section class="page-card">

            <header class="page-header">
                <div>
                    <h1>Uploaded Photos</h1>

                    <p class="page-description">
                        View visitor uploads and manage the photos displayed
                        in the slideshow.
                    </p>
                </div>
            </header>

            <nav class="navigation" aria-label="Admin navigation">
                <a href="dashboard.php">Dashboard</a>
                <a href="../slideshow.php">View Slideshow</a>
            </nav>

            <?php if ($statusMessage !== ''): ?>

                <p class="message <?= $status === 'deleted' ? 'success' : 'error' ?>">
                    <?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?>
                </p>

            <?php endif; ?>

            <?php if ($loadError): ?>

                <p class="message error" role="alert">
                    Unable to load photos. Please try again later.
                </p>

            <?php elseif (empty($photos)): ?>

                <div class="empty-state">
                    No photos have been uploaded yet.
                </div>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Photo ID</th>
                                <th>Visitor Name</th>
                                <th>Original Filename</th>
                                <th>Upload Date</th>
                                <th>Preview</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($photos as $photo): ?>

                                <tr>

                                    <td class="photo-id">
                                        <?= htmlspecialchars(
                                            (string) $photo['id'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            (string) $photo['visitor_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td class="filename">
                                        <?= htmlspecialchars(
                                            (string) $photo['original_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            (string) $photo['uploaded_at'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <img
                                            class="photo-preview"
                                            src="../api/photo.php?id=<?= (int) $photo['id'] ?>"
                                            alt="Photo preview"
                                            loading="lazy">
                                    </td>

                                    <td>

                                        <form
                                            method="POST"
                                            action="delete_photo.php"
                                            onsubmit="return confirm('Are you sure you want to delete this photo? This action cannot be undone.');">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                            $csrfToken,
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>">

                                            <input
                                                type="hidden"
                                                name="photo_id"
                                                value="<?= (int) $photo['id'] ?>">

                                            <button
                                                type="submit"
                                                class="delete-button">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>