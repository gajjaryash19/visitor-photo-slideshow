<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Visitor Photo Slideshow</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            width: 100%;
            height: 100vh;
            overflow: hidden;
            background: #111;
            color: white;
            font-family: Arial, sans-serif;
        }

        .slideshow {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        #slideshowImage {
            max-width: 100%;
            max-height: 100%;
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: none;
        }

        #statusMessage {
            text-align: center;
            font-size: clamp(20px, 3vw, 32px);
            padding: 20px;
        }

        #fullscreenButton {
            position: absolute;
            bottom: 20px;
            right: 20px;
            padding: 12px 18px;
            border: none;
            border-radius: 5px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        #fullscreenButton:hover {
            background: rgba(255, 255, 255, 0.35);
        }
    </style>
</head>

<body>

    <main class="slideshow" id="slideshow">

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