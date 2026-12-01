
<?php

/*
|--------------------------------------------------------------------------
| Start a secure admin session
|--------------------------------------------------------------------------
*/

function startAdminSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Prevent PHP from accepting session IDs through URLs.
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_trans_sid', '0');

    $isSecure = (
        isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| Authenticate admin credentials
|--------------------------------------------------------------------------
*/

function adminLogin($submittedUsername, $submittedPassword)
{
    startAdminSession();

    $adminUsername = getenv('ADMIN_USERNAME');
    $adminPasswordHash = getenv('ADMIN_PASSWORD_HASH');

    // Check that admin configuration exists.
    if (
        !$adminUsername ||
        !$adminPasswordHash ||
        !is_string($submittedUsername) ||
        !is_string($submittedPassword)
    ) {
        error_log('Admin authentication configuration is missing or invalid.');
        return false;
    }

    // Verify username and password.
    if (
        !hash_equals($adminUsername, $submittedUsername) ||
        !password_verify($submittedPassword, $adminPasswordHash)
    ) {
        return false;
    }

    // Prevent session fixation.
    session_regenerate_id(true);

    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_username'] = $adminUsername;

    // Record the time of the successful login.
    $_SESSION['admin_last_activity'] = time();

    // Create a fresh CSRF token after login.
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));

    return true;
}

/*
|--------------------------------------------------------------------------
| Check whether admin is authenticated
|--------------------------------------------------------------------------
*/
function isAdminLoggedIn()
{
    startAdminSession();

    // Check whether the admin is logged in.
    if (
        !isset($_SESSION['admin_logged_in']) ||
        $_SESSION['admin_logged_in'] !== true
    ) {
        return false;
    }

    // Check whether the activity timestamp exists.
    if (!isset($_SESSION['admin_last_activity'])) {
        adminLogout();
        return false;
    }

    // Maximum inactivity period: 30 minutes.
    $timeout = 30 * 60;

    // Calculate inactivity duration.
    $inactiveTime = time() - $_SESSION['admin_last_activity'];

    // Log out if the session has expired.
    if ($inactiveTime >= $timeout) {
        adminLogout();
        return false;
    }

    // Refresh activity timestamp.
    $_SESSION['admin_last_activity'] = time();

    return true;
}

/*
|--------------------------------------------------------------------------
| Protect admin pages
|--------------------------------------------------------------------------
*/

function requireAdmin()
{
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Generate CSRF token
|--------------------------------------------------------------------------
*/

function getAdminCsrfToken()
{
    startAdminSession();

    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

/*
|--------------------------------------------------------------------------
| Verify CSRF token
|--------------------------------------------------------------------------
*/

function verifyAdminCsrfToken($submittedToken)
{
    startAdminSession();

    $sessionToken = $_SESSION['admin_csrf_token'] ?? '';

    return (
        is_string($submittedToken) &&
        is_string($sessionToken) &&
        $sessionToken !== '' &&
        hash_equals($sessionToken, $submittedToken)
    );
}

/*
|--------------------------------------------------------------------------
| Log out admin
|--------------------------------------------------------------------------
*/

function adminLogout()
{
    startAdminSession();

    // Remove all session variables.
    $_SESSION = [];

    // Remove the session cookie.
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Strict'
            ]
        );
    }

    // Destroy the server-side session.
    session_destroy();
}
