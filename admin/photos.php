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
    <title>Uploaded Photos</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f1f3f5;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            padding: 25px;
            background: white;
            border-radius: 8px;
        }

        h1 {
            margin-top: 0;
        }

        .navigation {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }

        .navigation a {
            color: #0056b3;
            text-decoration: none;
        }

        .navigation a:hover {
            text-decoration: underline;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            vertical-align: middle;
        }

        th {
            background: #f5f5f5;
        }

        .photo-preview {
            width: 110px;
            height: 80px;
            object-fit: contain;
            background: #eee;
            border-radius: 4px;
        }

        .message {
            padding: 15px;
            margin-bottom: 15px;
            background: #f5f5f5;
            border-radius: 4px;
        }

        .success {
            color: #176b35;
            background: #eaf7ee;
        }

        .error {
            color: #a00000;
            background: #ffecec;
        }

        .delete-button {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            background: #b42318;
            color: white;
            cursor: pointer;
        }

        .delete-button:hover {
            background: #8f1c13;
        }
    </style>
</head>

<body>

    <main class="container">

        <h1>Uploaded Photos</h1>

        <nav class="navigation">
            <a href="dashboard.php">Dashboard</a>
            <a href="../slideshow.php">View Slideshow</a>
        </nav>

        <?php if ($statusMessage !== ''): ?>
            <p class="message <?= $status === 'deleted' ? 'success' : 'error' ?>">
                <?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php if ($loadError): ?>

            <p class="message error">
                Unable to load photos. Please try again later.
            </p>

        <?php elseif (empty($photos)): ?>

            <p class="message">
                No photos have been uploaded yet.
            </p>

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
                                <td>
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

                                <td>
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
                                    <form method="POST" action="delete_photo.php">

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

    </main>

</body>

</html>