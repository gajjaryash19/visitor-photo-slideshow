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

    <title>Admin Dashboard | Visitor Photo Slideshow</title>

    <!-- Inter font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="page-admin-dashboard">

    <main class="page-container">

        <header class="top-bar">

            <p class="site-title">
                VISITOR PHOTO SLIDESHOW
            </p>

            <p class="admin-label">
                Administrator:
                <?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?>
            </p>

        </header>

        <section class="dashboard-card">

            <div class="dashboard-heading">
                <h1>Admin Dashboard</h1>

                <p class="welcome">
                    Welcome,
                    <?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?>.
                    You are successfully logged in.
                </p>
            </div>

            <h2 class="section-title">
                Manage Your Application
            </h2>

            <div class="action-grid">

                <a href="photos.php" class="action-card">

                    <div>
                        <h3>Manage Visitor Photos</h3>

                        <p>
                            View uploaded photos, check visitor details
                            and remove photos when necessary.
                        </p>
                    </div>

                    <span class="action-link">
                        View Photos &rarr;
                    </span>

                </a>

                <a href="../slideshow.php" class="action-card">

                    <div>
                        <h3>Open Slideshow</h3>

                        <p>
                            Open the public slideshow to see how
                            visitor photos appear on the display.
                        </p>
                    </div>

                    <span class="action-link">
                        View Slideshow &rarr;
                    </span>

                </a>

            </div>

            <footer class="bottom-bar">

                <p class="dashboard-note">
                    Use the management section to review uploaded photos.
                </p>

                <form method="POST" action="logout.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit" class="logout-button">
                        Log Out
                    </button>

                </form>

            </footer>

        </section>

    </main>

</body>

</html>