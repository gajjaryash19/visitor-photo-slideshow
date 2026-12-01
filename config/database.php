<?php
// Read simple KEY=VALUE settings from the project's .env file.
$envFile = dirname(__DIR__) . '/.env';

date_default_timezone_set('UTC');

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        // Ignore comments and lines without an equals sign.
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Remove optional surrounding quotes.
        $value = trim($value, "\"'");

        if ($key !== '') {
            putenv($key . '=' . $value);
        }
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$database = getenv('DB_NAME') ?: 'visitor_slideshow';

function handleDatabaseConnectionError($technicalDetails)
{
    error_log('Database connection failed: ' . $technicalDetails);

    if (!headers_sent()) {
        http_response_code(500);
    }

    $isJsonResponse = false;
    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type: application/json') === 0) {
            $isJsonResponse = true;
            break;
        }
    }

    $safeMessage = 'Database connection failed. Check the local database configuration.';

    if ($isJsonResponse) {
        echo json_encode([
            'success' => false,
            'message' => $safeMessage
        ]);
        exit;
    }

    exit($safeMessage);
}

try {
    $conn = new mysqli($host, $username, $password, $database);

    if ($conn->connect_error) {
        handleDatabaseConnectionError($conn->connect_error);
    }

    if (!$conn->query("SET time_zone = '+00:00'")) {
        handleDatabaseConnectionError($conn->error);
    }

    if (!$conn->set_charset('utf8mb4')) {
        handleDatabaseConnectionError($conn->error);
    }
} catch (mysqli_sql_exception $e) {
    handleDatabaseConnectionError($e->getMessage());
}
