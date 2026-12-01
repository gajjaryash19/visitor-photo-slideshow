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

    <title>Admin Login | Visitor Photo Slideshow</title>

    <!-- Inter font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="page-admin-login">

    <main class="login-container">

        <div class="login-heading">
            <h1>Admin Login</h1>
            <p>Sign in to manage visitor photos.</p>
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
                    required
                    autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password">
            </div>

            <button type="submit">Log In</button>

        </form>

        <a class="back-link" href="../index.php">
            Back to Visitor Page
        </a>

    </main>

</body>

</html>