# Architecture — Visitor Photo Slideshow

## 1. Overview

Visitor Photo Slideshow is a server-rendered PHP application that allows visitors to register, upload photos, and display consented photos in a public slideshow.

The application uses:
- Core PHP for server-side logic.
- MySQL for visitor and photo metadata.
- HTML and CSS for the user interface.
- JavaScript for asynchronous uploads and slideshow updates.
- The local filesystem for image storage.

## 2. Architecture diagram

```mermaid
flowchart TD
    Visitor[Visitor Browser]
    Admin[Administrator Browser]
    Slideshow[Public Slideshow Browser]

    PHP[Core PHP Application]
    VisitorLogic[Visitor Identification]
    Upload[Upload Handler]
    AdminAuth[Admin Authentication]
    PhotoAPI[Photo API]
    DB[(MySQL Database)]
    Files[(Image Filesystem)]

    Visitor --> PHP
    Admin --> PHP
    Slideshow --> PhotoAPI

    PHP --> VisitorLogic
    PHP --> Upload
    PHP --> AdminAuth

    VisitorLogic --> DB
    Upload --> DB
    Upload --> Files

    AdminAuth --> DB
    PHP --> DB

    PhotoAPI --> DB
    PhotoAPI --> Files
    PhotoAPI --> Slideshow
```

## 3. Main application components

### Visitor interface

**File:** `index.php`

Responsibilities:
- Displays the visitor registration form.
- Identifies returning visitors using the visitor cookie.
- Displays the photo upload form for recognized visitors.
- Provides CSRF protection for registration and upload-related requests.
- Requires explicit public-display consent.

### Visitor identification

**File:** `includes/visitor.php`

Responsibilities:
- Generates cryptographically secure visitor tokens.
- Hashes tokens using SHA-256 before database storage.
- Creates and validates the visitor cookie.
- Retrieves visitor information using prepared statements.
- Rejects missing, invalid, or expired tokens.

### Database configuration

**File:** `config/database.php`

Responsibilities:
- Reads database settings from the project-root `.env` file.
- Creates the MySQLi connection.
- Configures UTC timezone and `utf8mb4` character encoding.
- Handles database connection failures without exposing credentials or stack traces.

### Upload endpoint

**File:** `api/upload.php`

Responsibilities:
- Accepts photo uploads through POST requests.
- Checks visitor identification.
- Validates CSRF tokens and consent.
- Enforces upload count, file size, file type, and image dimension limits.
- Generates random filenames.
- Saves image files in `storage/uploads/`.
- Inserts photo metadata into MySQL using prepared statements and a transaction.
- Cleans up moved files if database insertion fails.

### Public slideshow

**Files:**
- `slideshow.php`
- `api/photos.php`
- `api/photo.php`
- `assets/js/slideshow.js`

Responsibilities:
- Displays the slideshow interface.
- Retrieves the list of consented photos.
- Serves individual images through a PHP endpoint.
- Rotates photos every eight seconds.
- Polls for new photos every 15 seconds.
- Supports fullscreen mode.
- Handles image-loading failures.

### Administrator authentication

**File:** `includes/admin_auth.php`

Responsibilities:
- Configures administrator sessions.
- Verifies administrator credentials.
- Uses password hash verification.
- Regenerates the session ID after login.
- Enforces a 30-minute inactivity timeout.
- Provides administrator CSRF helpers.
- Handles logout and session destruction.

### Administrator pages

| File | Responsibility |
|---|---|
| `admin/login.php` | Administrator login |
| `admin/dashboard.php` | Administrator dashboard |
| `admin/photos.php` | Lists uploaded photos |
| `admin/delete_photo.php` | Deletes a photo |
| `admin/logout.php` | Logs out the administrator |

### Frontend assets

| File | Responsibility |
|---|---|
| `assets/css/style.css` | Responsive application styling |
| `assets/js/upload.js` | Client-side upload checks and asynchronous submission |
| `assets/js/slideshow.js` | Slideshow rotation, polling, and fullscreen |
| `assets/js/script.js` | Additional frontend behavior, where used |

## 4. Request and data flow

### Visitor registration

1. The browser requests `index.php`.
2. PHP checks for a valid `visitor_token` cookie.
3. If the visitor is new, the registration form is displayed.
4. The visitor submits a name and valid CSRF token.
5. PHP generates a random token.
6. PHP stores the token's SHA-256 hash and expiry in MySQL.
7. PHP sends the original token to the browser as an HttpOnly cookie.
8. The visitor is redirected to the upload page.

### Photo upload

1. The visitor selects photos and provides consent.
2. JavaScript performs preliminary client-side checks.
3. The browser sends a POST request to `api/upload.php`.
4. PHP checks the visitor cookie, CSRF token, consent, and uploaded files.
5. PHP validates image content, size, and dimensions.
6. PHP generates random filenames and moves the files into storage.
7. PHP inserts photo metadata into MySQL inside a transaction.
8. The endpoint returns a JSON response.

### Slideshow display

1. The browser opens `slideshow.php`.
2. JavaScript requests `api/photos.php`.
3. PHP retrieves photos with recorded consent.
4. JavaScript loads individual images through `api/photo.php`.
5. The slideshow changes images every eight seconds.
6. It checks for newly uploaded photos every 15 seconds.

### Administrator photo deletion

1. The administrator logs in.
2. PHP verifies the credentials and creates an authenticated session.
3. The administrator opens the photo management page.
4. A deletion request is sent using POST with a CSRF token.
5. PHP verifies authentication, request method, token, and photo ID.
6. The corresponding database record and physical image file are deleted using the deletion handler's safeguards.

## 5. Database design

The database is named:

```text
visitor_slideshow
```

### Table: `visitors`

Stores visitor identity information.

| Column | Purpose |
|---|---|
| `id` | Auto-increment primary key |
| `name` | Visitor name |
| `token_hash` | SHA-256 hash of visitor token; unique |
| `token_expires_at` | Visitor token expiry |
| `created_at` | Visitor creation timestamp |
| `updated_at` | Visitor update timestamp |

### Table: `photos`

Stores uploaded photo metadata.

| Column | Purpose |
|---|---|
| `id` | Auto-increment primary key |
| `visitor_id` | Foreign key referencing `visitors.id` |
| `file_name` | Randomized stored filename |
| `original_name` | Original uploaded filename |
| `mime_type` | Validated image MIME type |
| `file_size` | File size in bytes |
| `consent_given_at` | Timestamp recording consent |
| `uploaded_at` | Upload timestamp |

### Entity relationship diagram

```mermaid
erDiagram
    VISITORS ||--o{ PHOTOS : uploads

    VISITORS {
        int id PK
        varchar name
        char token_hash UK
        datetime token_expires_at
        timestamp created_at
        timestamp updated_at
    }

    PHOTOS {
        int id PK
        int visitor_id FK
        varchar file_name
        varchar original_name
        varchar mime_type
        int file_size
        datetime consent_given_at
        timestamp uploaded_at
    }
```

### Relationships and constraints

- `visitors.id` is the primary key of the visitor table.
- `visitors.token_hash` is unique.
- `photos.id` is the primary key of the photo table.
- `photos.visitor_id` references `visitors.id`.
- The visitor-to-photo relationship is one-to-many.
- The foreign key uses `ON DELETE CASCADE` for associated photo records.
- The database uses indexes to support relevant lookups.

## 6. Storage design

Uploaded image files are stored in:

```text
storage/uploads/
```

The database stores file metadata and the randomized filename, not the image contents.

The upload directory is protected against direct HTTP access. The application serves images through `api/photo.php`, which checks the corresponding database record and consent before returning the image.

## 7. Technology choices

| Technology | Reason |
|---|---|
| Core PHP | Implements request handling, sessions, validation, and database operations |
| MySQL | Stores structured visitor and photo information |
| MySQLi | Provides prepared statements and transactions |
| HTML | Defines registration, upload, slideshow, and admin interfaces |
| CSS | Provides responsive styling |
| Vanilla JavaScript | Handles uploads, polling, and slideshow rotation without a frontend framework |
| XAMPP | Provides a convenient local Apache/PHP/MySQL environment |

## 8. Security design

- Random visitor tokens are generated using `random_bytes()`.
- Only token hashes are stored in the database.
- Visitor cookies use HttpOnly and SameSite attributes.
- SQL statements use prepared statements.
- Uploaded files are validated on the server.
- Randomized filenames prevent user-controlled storage paths.
- Uploads require visitor identification, CSRF validation, and consent.
- Public photo retrieval checks the consent record.
- Administrator pages require authentication.
- Administrator state-changing requests use POST and CSRF validation.
- Passwords are verified using `password_verify()`.
- Database errors are logged internally and presented using generic messages.

## 9. Known architectural limitations

- Visitor identity depends on a browser cookie and is not linked across devices.
- The application does not implement visitor accounts or email verification.
- The slideshow uses periodic HTTP polling rather than WebSockets.
- The local XAMPP environment is the documented execution environment.
- Production deployment, HTTPS configuration, backup strategy, and production-scale concurrency have not been established by the documented tests.