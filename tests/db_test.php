<?php
require_once __DIR__ . '/../config/database.php';

// A successful connection reaches this point.
$result = $conn->query('SELECT DATABASE() AS database_name');
$row = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test</title>
</head>

<body>
    <h1>Database Connection Test</h1>
    <p>Database connection successful.</p>
    <p>Connected database: <?php echo htmlspecialchars($row['database_name'], ENT_QUOTES, 'UTF-8'); ?></p>
</body>

</html>
<?php
$conn->close();
