<?php
// Load environment configuration before admin authentication.
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

// No database query is needed on the login page.
$conn->close();

// Start the session before accessing session-based functions.
startAdminSession();

// If the admin is already logged in, go to the dashboard.
if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// Generate or retrieve the login form's CSRF token.
$csrfToken = getAdminCsrfToken();

// Process login submissions using POST only.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !verifyAdminCsrfToken($submittedToken)
    ) {
        $error = 'Your session expired or the request was invalid. Refresh and try again.';
    } else {

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!is_string($username) || !is_string($password)) {
            $error = 'Invalid username or password.';
        } else {

            $username = trim($username);

            if (adminLogin($username, $password)) {
                header('Location: dashboard.php');
                exit;
            }

            // Do not reveal which credential was incorrect.
            $error = 'Invalid username or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Curator Access | Visitor Photo Slideshow</title>

    <!-- Editorial typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="page-admin-login">

    <div class="grain-overlay" aria-hidden="true"></div>

    <main class="login-container">

        <div class="login-heading">
            <span class="eyebrow">Exhibition Control</span>
            <h1>Curator <em class="serif-italic">Access</em></h1>
            <p>Sign in to curate and moderate visitor photographs.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter curator username"
                    required
                    autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        required
                        autocomplete="current-password">
                    <button type="button" class="toggle-password" id="togglePassword">SHOW</button>
                </div>
            </div>

            <button type="submit">Sign In to Studio</button>

        </form>

        <a class="back-link" href="../index.php">
            &larr; Return to Visitor Gallery
        </a>

    </main>

    <script>
        (function () {
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';
                    toggleBtn.textContent = isPassword ? 'HIDE' : 'SHOW';
                });
            }
        })();
    </script>

</body>

</html>
