<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/visitor.php';

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| Identify the current visitor
|--------------------------------------------------------------------------
*/

$visitor = getCurrentVisitor($conn);

/*
|--------------------------------------------------------------------------
| Register a new visitor if no valid visitor cookie exists
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$visitor) {
    $name = trim($_POST['name'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Please enter a name between 1 and 100 characters.';
    } else {
        $visitor = createVisitor($conn, $name);

        if ($visitor) {
            header('Location: index.php');
            exit;
        }

        $error = 'Registration failed. Please try again.';
    }
}

/*
|--------------------------------------------------------------------------
| Generate a CSRF token for the upload form
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Photo Upload</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <main class="container">

        <h1>Visitor Photo Slideshow</h1>

        <?php if ($visitor): ?>

            <h2>Welcome, <?= htmlspecialchars($visitor['name']) ?></h2>

            <p>You are recognized as a returning visitor or registered visitor.</p>

            <section>
                <h2>Upload Your Photos</h2>

                <p>
                    Select up to 5 JPEG, PNG, or WebP images.
                    Each image must be 5 MB or smaller.
                </p>

                <form id="uploadForm"
                    action="api/upload.php"
                    method="POST"
                    enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <label for="photos">Choose photos:</label>

                    <input
                        type="file"
                        id="photos"
                        name="photos[]"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        required>

                    <br><br>

                    <label>
                        <input
                            type="checkbox"
                            name="consent"
                            value="1"
                            required>
                        I give permission for these photos to be displayed
                        publicly in the visitor slideshow.
                    </label>

                    <br><br>

                    <button type="submit" id="uploadButton">
                        Upload Photos
                    </button>

                </form>

                <p id="uploadMessage" role="status" aria-live="polite"></p>

            </section>

        <?php else: ?>

            <h2>Visitor Registration</h2>

            <p>Enter your name to register and upload photos.</p>

            <form method="POST" action="index.php">

                <label for="name">Your name:</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="100"
                    required>

                <button type="submit">Register</button>

            </form>

        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

    </main>

    <?php if ($visitor): ?>
        <script src="assets/js/upload.js"></script>
    <?php endif; ?>

</body>

</html>