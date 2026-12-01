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

// Generate a CSRF token for the visitor forms.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| Register a new visitor if no valid visitor cookie exists
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$visitor) {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {
        $name = $_POST['name'] ?? '';
        $name = is_string($name) ? trim($name) : '';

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
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Visitor Photo Slideshow</title>

    <!-- Inter font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="page-visitor">

    <main class="page-container">

        <div class="brand">
            <div class="brand-name">Visitor Photo Slideshow</div>
        </div>

        <section class="content-card">

            <?php if ($visitor): ?>

                <div class="welcome-section">

                    <h1>Welcome back, <?= htmlspecialchars(
                                            $visitor['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?></h1>

                    <p class="description">
                        You are recognized as a returning or registered visitor.
                        You can upload additional photos below.
                    </p>

                </div>

                <section>

                    <h2 class="section-heading">Upload your photos</h2>

                    <p class="description">
                        Share your photos with the visitor slideshow.
                        Please select up to 5 images.
                    </p>

                    <form
                        id="uploadForm"
                        action="api/upload.php"
                        method="POST"
                        enctype="multipart/form-data">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                        $_SESSION['csrf_token'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">

                        <div class="field">

                            <label for="photos">Choose your photos</label>

                            <div class="file-area">

                                <input
                                    type="file"
                                    id="photos"
                                    name="photos[]"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    required>

                                <p class="file-help">
                                    Supported formats: JPEG, PNG and WebP.
                                    Maximum 5 photos, 5 MB per photo.
                                </p>

                            </div>

                        </div>

                        <div class="consent-area">

                            <input
                                type="checkbox"
                                id="consent"
                                name="consent"
                                value="1"
                                required>

                            <label for="consent">
                                I give permission for these photos to be
                                displayed publicly in the visitor slideshow.
                            </label>

                        </div>

                        <button
                            type="submit"
                            id="uploadButton"
                            class="primary-button">
                            Upload Photos
                        </button>

                    </form>

                    <p
                        id="uploadMessage"
                        class="upload-message"
                        role="status"
                        aria-live="polite">
                    </p>

                </section>

            <?php else: ?>

                <section>

                    <h1>Welcome</h1>

                    <p class="description">
                        Register as a visitor to share your photos
                        with the visitor slideshow.
                    </p>

                    <form method="POST" action="index.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                        $_SESSION['csrf_token'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">

                        <div class="field">

                            <label for="name">Your name</label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                maxlength="100"
                                placeholder="Enter your name"
                                autocomplete="name"
                                required>

                        </div>

                        <button type="submit" class="primary-button">
                            Register
                        </button>

                    </form>

                </section>

            <?php endif; ?>

            <?php if ($error !== ''): ?>

                <p class="message error" role="alert">
                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

            <?php endif; ?>

        </section>

        <footer class="footer">
            Visitor Photo Slideshow System
        </footer>

    </main>

    <?php if ($visitor): ?>
        <script src="assets/js/upload.js"></script>
    <?php endif; ?>

</body>

</html>