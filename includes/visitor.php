
<?php

// Generate and store a visitor token.
function createVisitor($conn, $name)
{
    // Generate a cryptographically secure random token.
    $token = bin2hex(random_bytes(32));

    // Store only the SHA-256 hash in MySQL.
    $tokenHash = hash('sha256', $token);

    // Token expires after 365 days.
    $expiryTimestamp = time() + (365 * 24 * 60 * 60);
    $expiryDate = date('Y-m-d H:i:s', $expiryTimestamp);

    // Insert the visitor into the database.
    $sql = "INSERT INTO visitors
            (name, token_hash, token_expires_at)
            VALUES (?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log('Visitor insert preparation failed: ' . $conn->error);
        return false;
    }

    $stmt->bind_param("sss", $name, $tokenHash, $expiryDate);

    if (!$stmt->execute()) {
        error_log('Visitor insert failed: ' . $stmt->error);
        $stmt->close();
        return false;
    }

    $visitorId = $conn->insert_id;
    $stmt->close();

    // Configure the persistent browser cookie.
    $secure = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    $cookieSet = setcookie('visitor_token', $token, [
        'expires' => $expiryTimestamp,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    if (!$cookieSet) {
        // Do not leave an inaccessible visitor registration.
        $delete = $conn->prepare(
            "DELETE FROM visitors WHERE id = ?"
        );

        if ($delete) {
            $delete->bind_param("i", $visitorId);
            $delete->execute();
            $delete->close();
        }

        return false;
    }

    return [
        'id' => $visitorId,
        'name' => $name
    ];
}


// Remove an invalid or expired browser cookie.
function clearVisitorCookie()
{
    $secure = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    setcookie('visitor_token', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Remove it from the current PHP request as well.
    unset($_COOKIE['visitor_token']);
}


// Find an existing visitor using their browser cookie.
function getCurrentVisitor($conn)
{
    // Check whether the visitor cookie exists.
    if (!isset($_COOKIE['visitor_token'])) {
        return null;
    }

    $token = $_COOKIE['visitor_token'];

    // Token must be exactly 64 hexadecimal characters.
    if (
        !is_string($token) ||
        !preg_match('/\A[a-f0-9]{64}\z/i', $token)
    ) {
        clearVisitorCookie();
        return null;
    }

    // Hash the received token.
    $tokenHash = hash('sha256', $token);

    // Search for a matching, non-expired visitor.
    $sql = "SELECT id, name
            FROM visitors
            WHERE token_hash = ?
            AND token_expires_at > NOW()
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log('Visitor lookup preparation failed: ' . $conn->error);
        return null;
    }

    $stmt->bind_param("s", $tokenHash);
    $stmt->execute();

    $result = $stmt->get_result();
    $visitor = $result->fetch_assoc();

    $stmt->close();

    if (!$visitor) {
        // Cookie is invalid, unknown or expired.
        clearVisitorCookie();
        return null;
    }

    return $visitor;
}
