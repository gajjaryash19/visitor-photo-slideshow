
<?php

// Load environment configuration before the authentication helper.
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

// No database query is required for logout.
$conn->close();

// Allow POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

// Start the existing admin session.
startAdminSession();

// Verify the submitted CSRF token.
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !verifyAdminCsrfToken($submittedToken)
) {
    http_response_code(403);
    exit('Invalid or expired request.');
}

// Destroy the session and its cookie.
adminLogout();

// Redirect to the login page.
header('Location: login.php');
exit;
