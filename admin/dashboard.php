<?php

// Load environment configuration and authentication functions.
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

// No database query is needed on the dashboard yet.
$conn->close();

// Prevent access without admin authentication.
requireAdmin();

// Get the logged-in admin's username.
$adminUsername = $_SESSION['admin_username'] ?? 'Admin';

// Generate the CSRF token for the logout form.
$csrfToken = getAdminCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Curator Dashboard | Visitor Photo Slideshow</title>

    <!-- Editorial typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="page-admin-dashboard">

    <div class="grain-overlay" aria-hidden="true"></div>

    <main class="page-container">

        <header class="top-bar">

            <p class="site-title">
                <span class="live-dot" aria-hidden="true"></span>
                <span>Visitor Photo Slideshow</span>
            </p>

            <span class="admin-badge">
                Curator: <?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?>
            </span>

        </header>

        <section class="dashboard-card">

            <div class="dashboard-heading">
                <span class="eyebrow">Curator Studio</span>
                <h1>Exhibition <em class="serif-italic">Overview</em></h1>

                <p class="welcome">
                    Welcome back,
                    <?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?>.
                    Manage incoming visitor frames or launch the live exhibition wall.
                </p>
            </div>

            <h2 class="section-title">
                Workspaces
            </h2>

            <div class="action-grid">

                <a href="photos.php" class="action-card">

                    <div>
                        <div class="action-card-top">
                            <span class="action-index">01</span>
                            <span class="action-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                    <rect x="3" y="4" width="18" height="16" rx="2" />
                                    <circle cx="8.5" cy="9.5" r="1.5" />
                                    <path d="M21 16L16 11L5 20" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </div>

                        <h3>Curate Visitor Photos</h3>

                        <p>
                            Inspect submitted frames, review contributor details, and remove photos from the exhibition.
                        </p>
                    </div>

                    <span class="action-link">
                        Open Archive &rarr;
                    </span>

                </a>

                <a href="../slideshow.php" class="action-card">

                    <div>
                        <div class="action-card-top">
                            <span class="action-index">02</span>
                            <span class="action-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                    <polygon points="6 4 20 12 6 20 6 4" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </div>

                        <h3>Live Exhibition</h3>

                        <p>
                            Launch the full-bleed cinema slideshow to preview how visitor photographs appear on display.
                        </p>
                    </div>

                    <span class="action-link">
                        Launch Slideshow &rarr;
                    </span>

                </a>

            </div>

            <footer class="bottom-bar">

                <p class="dashboard-note">
                    All exhibition changes reflect on the live wall automatically.
                </p>

                <form method="POST" action="logout.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit" class="logout-button">
                        Sign Out
                    </button>

                </form>

            </footer>

        </section>

    </main>

</body>

</html>
