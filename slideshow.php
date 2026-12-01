<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Visitor Photo Slideshow</title>

    <!-- Inter font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="page-slideshow">

    <main class="slideshow" id="slideshow">

        <header class="slideshow-header">
            <p class="slideshow-title">
                Visitor Photo Slideshow
            </p>
        </header>

        <img
            id="slideshowImage"
            alt="Visitor uploaded photo">

        <p id="statusMessage" role="status" aria-live="polite">
            Loading photos...
        </p>

        <button id="fullscreenButton" type="button">
            Full Screen
        </button>

    </main>

    <script src="assets/js/slideshow.js"></script>

</body>

</html>