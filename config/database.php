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

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    // Log technical details on the server; show a generic message to visitors.
    error_log('Database connection failed: ' . $conn->connect_error);
    die('Database connection failed. Check the local database configuration.');
}

$conn->query("SET time_zone = '+00:00'");

if (!$conn->set_charset('utf8mb4')) {
    error_log('Could not set database character set: ' . $conn->error);
    die('Could not configure the database connection.');
}
