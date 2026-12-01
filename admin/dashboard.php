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

    <title>Admin Dashboard</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #f1f3f5;
            font-family: Arial, sans-serif;
            color: #222;
        }

        .dashboard {
            width: 90%;
            max-width: 800px;
            margin: 60px auto;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        h1 {
            margin-top: 0;
        }

        .welcome {
            color: #555;
            margin-bottom: 25px;
        }

        .logout-button {
            padding: 11px 20px;
            border: none;
            border-radius: 4px;
            background: #222;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        .logout-button:hover {
            background: #444;
        }
    </style>
</head>

<body>

    <main class="dashboard">

        <h1>Admin Dashboard</h1>

        <p class="welcome">
            Welcome,
            <?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?>.
        </p>

        <p>You are successfully logged in as an administrator.</p>

        <p>
            Photo management features will be added in the next task.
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

    </main>

</body>

</html>