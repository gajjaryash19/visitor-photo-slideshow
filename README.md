# Visitor Photo Slideshow

A web application developed for a college assignment using Core PHP, MySQL, HTML, CSS, and JavaScript. Visitors can register their names, provide consent, and upload photos. Uploaded photos appear automatically in a public slideshow. An administrator can review and delete uploaded photos.

**GitHub repository:** https://github.com/gajjaryash19/visitor-photo-slideshow

## Features

### Visitor registration and recognition

- Visitors register using a name between 1 and 100 characters.
- A randomly generated visitor token identifies returning visitors.
- The browser stores the token in an HttpOnly, SameSite=Lax cookie.
- Only the SHA-256 hash of the token is stored in the database.
- The visitor token expires after 365 days.
- Returning visitors using the same browser can upload additional photos without registering again.

### Photo uploads

- Supports JPEG, PNG, and WebP images.
- Allows 1–5 photos per submission.
- Maximum file size: 5 MB per photo.
- Maximum image dimensions: 20 megapixels.
- Validates uploaded files using PHP Fileinfo and image validation.
- Generates random filenames instead of using uploaded filenames as storage paths.
- Requires explicit consent before photos can be displayed publicly.

### Public slideshow

- Displays consented photos in a full-screen-capable slideshow.
- Changes photos every 8 seconds.
- Checks for newly uploaded photos every 15 seconds.
- Handles missing or inaccessible image files.
- Supports entering and exiting browser fullscreen mode.

### Administrator functionality

- Admin login using credentials configured through environment variables.
- Password hash verification using PHP `password_verify()`.
- Session ID regeneration after successful login.
- 30-minute inactivity timeout.
- Protected administrator pages.
- Photo listing with visitor information and upload dates.
- Photo deletion from both the database and storage.

### Security and usability

- CSRF protection on state-changing visitor and administrator requests.
- Prepared SQL statements.
- Server-side upload validation.
- Protected image storage, with images served through a PHP endpoint.
- Generic database connection error messages.
- Responsive layouts for desktop and mobile screens.

## Technologies

| Technology     | Purpose                                    |
| -------------- | ------------------------------------------ |
| Core PHP       | Server-side application logic              |
| MySQL          | Visitor and photo metadata                 |
| HTML           | Page structure and forms                   |
| CSS            | Styling and responsive layouts             |
| JavaScript     | Upload interactions and slideshow behavior |
| XAMPP          | Local Apache and MySQL environment         |
| phpMyAdmin     | Database management                        |
| Git and GitHub | Version control and source hosting         |

These technologies were selected because they are suitable for a small server-rendered web application and allow the project to demonstrate database operations, file uploads, authentication, sessions, and browser-side interactions without a PHP framework.

## Project structure

```text
visitor-photo-slideshow/
├── admin/
│   ├── dashboard.php
│   ├── delete_photo.php
│   ├── login.php
│   ├── logout.php
│   └── photos.php
├── api/
│   ├── photo.php
│   ├── photos.php
│   └── upload.php
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       ├── script.js
│       ├── slideshow.js
│       └── upload.js
├── config/
│   └── database.php
├── database/
│   └── schema.sql
├── includes/
│   ├── admin_auth.php
│   └── visitor.php
├── storage/
│   └── uploads/
├── tests/
│   └── db_test.php
├── index.php
├── slideshow.php
├── .env.example
├── README.md
└── TEST_PLAN.md
```

Other documentation files include `ASSUMPTIONS.md`, `ARCHITECTURE.md`, and `AI_LOG.md`.

## Installation and setup

### Requirements

- XAMPP with Apache and MySQL.
- PHP with MySQLi, Fileinfo, and session support.
- A modern web browser.
- Git (optional, for cloning the repository).

### 1. Get the project

Clone the repository:

```bash
git clone https://github.com/gajjaryash19/visitor-photo-slideshow.git
```

Alternatively, download the repository and extract it.

Place the project folder inside the XAMPP `htdocs` directory:

```text
C:\xampp\htdocs\visitor-photo-slideshow
```

### 2. Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 3. Create the database

1. Open `http://localhost/phpmyadmin/`.
2. Select the Import tab.
3. Choose `database/schema.sql`.
4. Import the SQL file.

The schema creates the `visitor_slideshow` database and its required tables.

### 4. Configure environment variables

Copy `.env.example` to `.env` in the project root.

Update the values for your local environment.

The application reads these variables:

- `DB_HOST`
- `DB_NAME`
- `DB_USER`
- `DB_PASSWORD`
- `ADMIN_USERNAME`
- `ADMIN_PASSWORD_HASH`

Generate an administrator password hash using PHP:

```bash
php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"
```

Put the generated hash in `ADMIN_PASSWORD_HASH`. Do not put the plain-text password in that variable.

**Security:** Because the project is inside `htdocs`, protect `.env` from direct HTTP access using Apache configuration. Do not commit `.env` to GitHub. For a production deployment, storing secrets outside the web document root is preferable.

### 5. Configure PHP upload limits

The application accepts up to five photos per submission, each no larger than 5 MB.

Check the PHP configuration (`php.ini`) used by Apache. Recommended settings include:

```ini
upload_max_filesize = 5M
post_max_size = 35M
max_file_uploads = 10
```

Restart Apache after changing `php.ini`.

The larger `max_file_uploads` value allows the application to receive and reject submissions that exceed its five-photo limit.

### 6. Verify the database connection

Open:

```text
http://localhost/visitor-photo-slideshow/tests/db_test.php
```

A successful response indicates that the database connection works.

### 7. Run the application

Visitor registration and upload:

```text
http://localhost/visitor-photo-slideshow/index.php
```

Public slideshow:

```text
http://localhost/visitor-photo-slideshow/slideshow.php
```

Administrator login:

```text
http://localhost/visitor-photo-slideshow/admin/login.php
```

## Testing

The project includes a manual test plan containing **38 documented test cases**.

The tests cover:

- Visitor registration and returning visitor recognition.
- Single and multiple photo uploads.
- Invalid file types and oversized images.
- Image dimension validation.
- Consent validation.
- Slideshow rotation and live updates.
- Administrator authentication and logout.
- Photo listing and deletion.
- CSRF protection and unauthenticated access.
- Missing files and database failures.
- Desktop and mobile responsiveness.

See [TEST_PLAN.md](TEST_PLAN.md) for the test procedures and recorded results.

## Privacy and limitations

- Visitors are identified using a browser cookie. Clearing cookies or using another browser/device creates a different visitor identity.
- Photos uploaded with consent are intended for public slideshow display.
- The application is designed as a college assignment and local XAMPP project.
- No production deployment URL is currently documented.

## License

This project was developed for educational purposes. No separate open-source license is specified.
