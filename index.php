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

    <title>Visitor Photo Slideshow — Live Exhibition</title>

    <!-- Editorial typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="page-visitor">

    <div class="grain-overlay" aria-hidden="true"></div>

    <main class="page-container">

        <header class="masthead">
            <a href="index.php" class="brand-mark">
                <span class="live-dot" aria-hidden="true"></span>
                <span>Visitor Photo Slideshow</span>
            </a>

            <div class="masthead-actions">
                <a href="slideshow.php" class="pill-link">
                    <span>View Exhibition</span>
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            </div>
        </header>

        <section class="content-card">

            <?php if ($visitor): ?>

                <div class="visitor-bento">

                    <aside class="monograph-panel">
                        <div class="monograph-top">
                            <span class="eyebrow">Contributor Pass</span>
                            <span class="monograph-index">02 / UPLOAD</span>
                        </div>

                        <div class="aperture-art" aria-hidden="true">
                            <span class="aperture-node"></span>
                            <span class="aperture-node"></span>
                        </div>

                        <div class="monograph-body">
                            <h1>Welcome back, <em><?= htmlspecialchars(
                                                        $visitor['name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?></em>.</h1>

                            <p class="monograph-copy">
                                Select up to five photographs from your roll to project onto the live exhibition screen.
                            </p>

                            <div class="spec-row">
                                <span class="spec-chip">01—05 FRAMES</span>
                                <span class="spec-chip">MAX 5 MB</span>
                                <span class="spec-chip">JPG · PNG · WEBP</span>
                            </div>
                        </div>
                    </aside>

                    <section class="studio-panel">

                        <span class="eyebrow">Studio Submission</span>
                        <h2>Upload your frames</h2>

                        <p class="description">
                            Drag and drop your photographs below, or browse from your device.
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

                                <div class="field-label-row">
                                    <label for="photos">Select photographs</label>
                                    <span id="selectionCounter" class="selection-counter">0 / 5 selected</span>
                                </div>

                                <div class="file-area" id="fileDropzone">

                                    <div class="file-area-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                            <path d="M12 16V4M12 4L7 9M12 4L17 9" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M4 17V19C4 20.1046 4.89543 21 6 21H18C19.1046 21 20 20.1046 20 19V17" stroke-linecap="round" />
                                        </svg>
                                    </div>

                                    <p class="file-area-title">Drop images here or click to browse</p>

                                    <input
                                        type="file"
                                        id="photos"
                                        name="photos[]"
                                        accept="image/jpeg,image/png,image/webp"
                                        multiple
                                        required>

                                    <p class="file-help">
                                        JPEG, PNG or WebP &bull; Up to 5 MB per frame
                                    </p>

                                </div>

                                <div id="previewStrip" class="preview-strip" aria-live="polite"></div>
                                <button type="button" id="clearSelectionBtn" class="clear-selection-btn">
                                    Clear selection
                                </button>

                            </div>

                            <div class="consent-area">

                                <input
                                    type="checkbox"
                                    id="consent"
                                    name="consent"
                                    value="1"
                                    required>

                                <label for="consent">
                                    I grant permission for these photographs to be displayed publicly in the live exhibition slideshow.
                                </label>

                            </div>

                            <button
                                type="submit"
                                id="uploadButton"
                                class="primary-button">
                                <span>Publish to Slideshow</span>
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 8H13M13 8L8.5 3.5M13 8L8.5 12.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>

                        </form>

                        <div
                            id="uploadMessage"
                            class="upload-message"
                            role="status"
                            aria-live="polite"></div>

                    </section>
                </div>

            <?php else: ?>

                <div class="registration-bento">

                    <aside class="monograph-panel">
                        <div class="monograph-top">
                            <span class="eyebrow">Live Exhibition</span>
                            <span class="monograph-index">01 / PASS</span>
                        </div>

                        <div class="aperture-art" aria-hidden="true">
                            <span class="aperture-node"></span>
                            <span class="aperture-node"></span>
                        </div>

                        <div class="monograph-body">
                            <h1>Share a <em>moment</em>.</h1>
                            <p class="monograph-copy">
                                Contribute your perspective to the shared gallery wall. Register once to begin uploading frames.
                            </p>

                            <div class="spec-row">
                                <span class="spec-chip">INSTANT PROJECTION</span>
                                <span class="spec-chip">CURATED WALL</span>
                            </div>
                        </div>
                    </aside>

                    <section class="studio-panel">
                        <span class="eyebrow">Step 01 — Visitor Pass</span>
                        <h2>Enter the gallery</h2>

                        <p class="description">
                            Sign in with your name to receive a contributor pass for this session.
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
                                    placeholder="e.g. Elena Vance"
                                    autocomplete="name"
                                    required>

                            </div>

                            <button type="submit" class="primary-button">
                                <span>Continue to Studio</span>
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 8H13M13 8L8.5 3.5M13 8L8.5 12.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>

                        </form>
                    </section>
                </div>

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
            <span>VISITOR PHOTO SLIDESHOW &mdash; EXHIBITION SYSTEM</span>
            <a href="admin/login.php">Curator Access</a>
        </footer>

    </main>

    <?php if ($visitor): ?>
        <script src="assets/js/upload.js"></script>
    <?php endif; ?>

</body>

</html>
