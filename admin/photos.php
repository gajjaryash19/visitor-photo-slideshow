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

    <title>Photo Archive | Visitor Photo Slideshow</title>

    <!-- Editorial typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="page-admin-photos">

    <div class="grain-overlay" aria-hidden="true"></div>

    <main class="page-container">

        <header class="top-bar">
            <p class="site-title">
                <span class="live-dot" aria-hidden="true"></span>
                <span>Visitor Photo Slideshow</span>
            </p>
            <span class="count-pill"><?= count($photos) ?> <?= count($photos) === 1 ? 'FRAME' : 'FRAMES' ?></span>
        </header>

        <section class="page-card">

            <header class="page-header">
                <div>
                    <span class="eyebrow">Exhibition Archive</span>
                    <h1>Uploaded <em class="serif-italic">Frames</em></h1>

                    <p class="page-description">
                        Inspect visitor submissions and manage the photographs displayed in the live slideshow.
                    </p>
                </div>
            </header>

            <nav class="navigation" aria-label="Admin navigation">
                <div class="nav-links">
                    <a href="dashboard.php">&larr; Dashboard</a>
                    <a href="../slideshow.php">View Slideshow &rarr;</a>
                </div>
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
                    No photographs have been submitted to the exhibition yet.
                </div>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Preview</th>
                                <th>Visitor</th>
                                <th>Original Filename</th>
                                <th>Uploaded</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($photos as $photo): ?>

                                <tr>

                                    <td class="photo-id">
                                        #<?= htmlspecialchars(
                                            (string) $photo['id'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="photo-preview-btn"
                                            data-src="../api/photo.php?id=<?= (int) $photo['id'] ?>"
                                            aria-label="Inspect photo <?= (int) $photo['id'] ?>">
                                            <img
                                                class="photo-preview"
                                                src="../api/photo.php?id=<?= (int) $photo['id'] ?>"
                                                alt="Photo preview"
                                                loading="lazy">
                                        </button>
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

                                    <td class="photo-id">
                                        <?= htmlspecialchars(
                                            (string) $photo['uploaded_at'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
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
                                                Remove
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

    <div id="lightboxModal" class="lightbox-modal" role="dialog" aria-modal="true" aria-label="Photo preview">
        <button type="button" id="lightboxClose" class="lightbox-close" aria-label="Close preview">&times;</button>
        <img id="lightboxImage" src="" alt="Full size visitor photo">
    </div>

    <script>
        (function () {
            const modal = document.getElementById('lightboxModal');
            const modalImg = document.getElementById('lightboxImage');
            const closeBtn = document.getElementById('lightboxClose');

            document.querySelectorAll('.photo-preview-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const src = btn.getAttribute('data-src');
                    if (src && modal && modalImg) {
                        modalImg.src = src;
                        modal.classList.add('is-open');
                    }
                });
            });

            function closeModal() {
                if (modal) {
                    modal.classList.remove('is-open');
                    if (modalImg) {
                        modalImg.src = '';
                    }
                }
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', closeModal);
            }

            if (modal) {
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) {
                        closeModal();
                    }
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeModal();
                }
            });
        })();
    </script>

</body>

</html>
