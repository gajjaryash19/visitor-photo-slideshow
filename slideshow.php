<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Exhibition — Visitor Photo Slideshow</title>

    <!-- Editorial typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="page-slideshow">

    <main class="slideshow" id="slideshow">

        <img
            id="slideshowBackdrop"
            class="slideshow-backdrop"
            alt=""
            aria-hidden="true">

        <div class="slideshow-vignette" aria-hidden="true"></div>

        <header class="slideshow-header">
            <div class="slideshow-brand">
                <span class="live-dot" aria-hidden="true"></span>
                <p class="slideshow-title">Visitor Photo Slideshow</p>
            </div>

            <div class="slideshow-meta">
                <span id="slideCounter" class="slide-counter">00 / 00</span>
            </div>
        </header>

        <div class="slideshow-stage">
            <img
                id="slideshowImage"
                alt="Visitor uploaded photo">
        </div>

        <p id="statusMessage" role="status" aria-live="polite">
            Curating exhibition frames&hellip;
        </p>

        <nav class="slideshow-dock" aria-label="Slideshow controls">
            <button id="prevButton" class="dock-btn dock-btn-icon" type="button" aria-label="Previous photo" title="Previous (Left Arrow)">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="M10 3.5L5.5 8L10 12.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <button id="playPauseButton" class="dock-btn dock-btn-icon" type="button" aria-label="Pause slideshow" title="Pause / Play (Space)">
                <svg id="pauseIcon" width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
                    <rect x="3.5" y="2.5" width="3" height="11" rx="1" />
                    <rect x="9.5" y="2.5" width="3" height="11" rx="1" />
                </svg>
                <svg id="playIcon" width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="display:none;">
                    <path d="M4.5 2.75L13 8L4.5 13.25V2.75Z" />
                </svg>
            </button>

            <button id="nextButton" class="dock-btn dock-btn-icon" type="button" aria-label="Next photo" title="Next (Right Arrow)">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="M6 3.5L10.5 8L6 12.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <span class="dock-divider" aria-hidden="true"></span>

            <a href="index.php" class="dock-link" title="Upload your photos">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="M8 3V13M3 8H13" stroke-linecap="round" />
                </svg>
                <span class="hide-mobile">Add Photo</span>
            </a>

            <button id="fullscreenButton" class="dock-btn" type="button" title="Toggle Full Screen (F)">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path d="M2.5 6V2.5H6M10 2.5H13.5V6M13.5 10V13.5H10M6 13.5H2.5V10" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span id="fullscreenLabel" class="hide-mobile">Full Screen</span>
            </button>
        </nav>

        <div class="slideshow-progress-track" aria-hidden="true">
            <div id="progressFill" class="slideshow-progress-fill"></div>
        </div>

    </main>

    <script src="assets/js/slideshow.js"></script>

</body>

</html>
