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
    <title>Admin Login</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f1f3f5;
            font-family: Arial, sans-serif;
        }

        .login-container {
            width: 90%;
            max-width: 380px;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
        }

        h1 {
            margin-top: 0;
            text-align: center;
            font-size: 24px;
        }

        label {
            display: block;
            margin-top: 16px;
            margin-bottom: 6px;
        }

        input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        button {
            width: 100%;
            margin-top: 22px;
            padding: 12px;
            border: none;
            border-radius: 4px;
            background: #222;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #444;
        }

        .error {
            padding: 10px;
            margin-bottom: 15px;
            color: #a00000;
            background: #ffecec;
            border-radius: 4px;
        }
    </style>
</head>

<body>

    <main class="login-container">
        <h1>Admin Login</h1>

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

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                required
                autocomplete="username">

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password">

            <button type="submit">Log In</button>

        </form>
    </main>

</body>

</html>