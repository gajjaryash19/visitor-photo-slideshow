<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/visitor.php';

// Check whether this visitor already exists.
$visitor = getCurrentVisitor($conn);

$error = '';

// Process registration only for new visitors.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$visitor) {

    $name = trim($_POST['name'] ?? '');

    // Validate the visitor name.
    if ($name === '') {

        $error = 'Please enter your name.';
    } elseif (mb_strlen($name, 'UTF-8') > 100) {

        $error = 'Name cannot exceed 100 characters.';
    } else {

        // Register the new visitor.
        $newVisitor = createVisitor($conn, $name);

        if ($newVisitor) {

            // Redirect to prevent duplicate form submission.
            header('Location: index.php');
            exit;
        } else {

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

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Visitor Registration</title>
</head>

<body>

    <h1>Visitor Photo Slideshow System</h1>

    <?php if ($visitor): ?>

        <h2>Welcome back,
            <?php echo htmlspecialchars(
                $visitor['name'],
                ENT_QUOTES,
                'UTF-8'
            ); ?>!
        </h2>

        <p>
            You have been identified as a returning visitor.
        </p>

        <p>
            Your visitor ID is:
            <?php echo (int) $visitor['id']; ?>
        </p>

    <?php else: ?>

        <h2>Welcome! Please register.</h2>

        <p>Enter your name to continue.</p>

        <?php if ($error !== ''): ?>

            <p style="color: red;">
                <?php echo htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="">

            <label for="name">Your Name:</label>

            <input
                type="text"
                id="name"
                name="name"
                maxlength="100"
                required>

            <button type="submit">
                Register
            </button>

        </form>

    <?php endif; ?>

</body>

</html>