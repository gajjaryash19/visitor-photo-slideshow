<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/database.php';

try {
    $sql = "
        SELECT id, uploaded_at
        FROM photos
        WHERE consent_given_at IS NOT NULL
          AND consent_given_at <= uploaded_at
        ORDER BY uploaded_at ASC, id ASC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        throw new RuntimeException('Could not retrieve photos.');
    }

    $photos = [];

    while ($row = $result->fetch_assoc()) {
        $photoId = (int) $row['id'];

        $photos[] = [
            'id' => $photoId,
            'uploaded_at' => $row['uploaded_at'],
            'url' => 'api/photo.php?id=' . $photoId
        ];
    }

    echo json_encode([
        'success' => true,
        'photos' => $photos
    ]);
} catch (Throwable $e) {

    error_log('Slideshow photo list error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to load slideshow photos.'
    ]);
} finally {
    $conn->close();
}
