# Manual Test Plan — Visitor Photo Slideshow

**Application:** Visitor Photo Slideshow (Core PHP, MySQL, HTML, CSS, JavaScript)  
**Environment:** Local XAMPP (`http://localhost/visitor-photo-slideshow/`)  
**Tester:** Automated + Browser Verification  
**Date:** 2026-12-01

---

## Prerequisites & Setup

Before running the tests:

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Confirm the database schema from `database/schema.sql` is imported and `.env` is configured with valid database credentials and `ADMIN_USERNAME` / `ADMIN_PASSWORD_HASH`.
3. Prepare sample test files:
   - Valid images: `.jpg`, `.png`, `.webp` (each under 5 MB and under 20 megapixels).
   - At least 6 valid images (to test the 5-photo upload limit).
   - An invalid file type (e.g., `.txt`, `.pdf`, or a `.txt` file renamed to `.jpg`).
   - An oversized image (> 5 MB).
   - An image with excessive dimensions (> 20 megapixels, e.g., 5000 × 5000 px).
4. Open a fresh browser window (or Incognito/Private window) for visitor tests so no old cookies interfere.

---

## 1. Visitor Registration & Returning Visitor Identification

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-1.1** | Open `index.php` in a fresh browser session (no `visitor_token` cookie). Leave the **Your name** field blank (or enter only spaces) and submit. | Browser validation or server validation prevents registration; an error message (`Please enter a name between 1 and 100 characters.`) is shown and no visitor is created. | Server returned HTTP 200 with error `Please enter a name between 1 and 100 characters.` for whitespace-only input. | Pass |
| **TP-1.2** | Enter a name longer than 100 characters (e.g., 101 characters) in the **Your name** field and submit. | Registration is rejected and the error message `Please enter a name between 1 and 100 characters.` is displayed. | Server returned HTTP 200 with error `Please enter a name between 1 and 100 characters.` for 101-character input. | Pass |
| **TP-1.3** | Enter a valid visitor name (e.g., `Alice`) and click **Register**. | Page redirects to `index.php`, displays `Welcome back, Alice`, shows the photo upload form, and sets an `HttpOnly` `visitor_token` cookie. | Redirected to `index.php`, displayed `Welcome back, TestVisitor_Auto`, and set the `visitor_token` cookie. | Pass |
| **TP-1.4** | Refresh `index.php` (or close and reopen the tab and visit `index.php` again). | The visitor is automatically recognized as `Alice` (`Welcome back, Alice`) without needing to register again. | Re-requesting `index.php` with the cookie displayed `Welcome back, TestVisitor_Auto` without re-registering. | Pass |
| **TP-1.5** | Open browser DevTools → Application/Storage → Cookies, delete or tamper with the `visitor_token` cookie value, then refresh `index.php`. | The invalid cookie is cleared and the initial **Welcome** registration form is displayed again. | Sending a tampered `visitor_token` cookie cleared it and displayed the `<h1>Welcome</h1>` registration form. | Pass |

---

## 2. Single & Multiple Photo Uploads

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-2.1** | As a registered visitor on `index.php`, select **1** valid `.jpg` image, check the consent box, and click **Upload Photos**. | Upload succeeds, a success message is displayed in `#uploadMessage`, the form resets, and the photo is saved in `storage/uploads/` and the `photos` table. | `POST api/upload.php` returned HTTP 200: `{"success":true,"message":"1 photo(s) uploaded successfully."}` | Pass |
| **TP-2.2** | Select **3** valid images (e.g., `.jpg`, `.png`, and `.webp`), check the consent box, and click **Upload Photos**. | All 3 photos upload successfully, a success message is shown, and all 3 appear in `storage/uploads/` and the `photos` table. | `POST api/upload.php` returned HTTP 200: `{"success":true,"message":"3 photo(s) uploaded successfully."}` | Pass |
| **TP-2.3** | Select **5** valid images (maximum allowed), check the consent box, and click **Upload Photos**. | All 5 photos upload successfully with a success confirmation message. | `POST api/upload.php` returned HTTP 200: `{"success":true,"message":"5 photo(s) uploaded successfully."}` | Pass |
| **TP-2.4** | Select **6** valid images (above the 5-photo limit), check the consent box, and click **Upload Photos**. | Upload is blocked with the message `Please select between 1 and 5 photos.` (and no files are saved). | Client-side JS displayed `Please select between 1 and 5 photos.` in `#uploadMessage`; server-side `POST api/upload.php` also rejected with HTTP 400 (`You can upload between 1 and 5 photos at a time.`). | Pass |

---

## 3. Invalid File Types, Oversized Files & Excessive Image Dimensions

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-3.1** | Select a non-image file (e.g., `.txt` or `.pdf`)—bypassing the file picker filter if needed—check consent, and submit. | Server rejects the upload with HTTP 400 and displays `Only JPEG, PNG, and WebP images are allowed.` | `POST api/upload.php` with `sample.txt` returned HTTP 400: `{"success":false,"message":"Only JPEG, PNG, and WebP images are allowed."}` | Pass |
| **TP-3.2** | Rename a `.txt` file to `fake.jpg`, select it, check consent, and submit. | Server detects the true MIME type/image data mismatch and rejects the upload (`Only JPEG, PNG, and WebP images are allowed.` or `One or more files contain invalid image data.`). | `POST api/upload.php` with `fake.jpg` returned HTTP 400: `{"success":false,"message":"Only JPEG, PNG, and WebP images are allowed."}` | Pass |
| **TP-3.3** | Select an image larger than **5 MB**, check consent, and click **Upload Photos**. | Upload is blocked with `Each photo must be 5 MB or smaller.` (and server-side rejects > 5 MB or 0-byte files). | Client-side JS displayed `Each photo must be 5 MB or smaller.` in `#uploadMessage`; server-side `POST api/upload.php` also rejected >5 MB file with HTTP 400. | Pass |
| **TP-3.4** | Select a valid JPEG/PNG/WebP under 5 MB whose dimensions exceed **20 megapixels** (e.g., 5000 × 5000 px), check consent, and submit. | Server rejects the upload with HTTP 400 and displays `Image dimensions are too large. Please choose a smaller image.` | `POST api/upload.php` with 5000×5000 PNG returned HTTP 400: `{"success":false,"message":"Image dimensions are too large. Please choose a smaller image."}` | Pass |

---

## 4. Consent Validation

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-4.1** | Select a valid photo on `index.php`, leave the consent checkbox **unchecked**, and click **Upload Photos**. | Browser HTML5 `required` validation prevents form submission and prompts the user to check the consent box. | Native HTML5 validation blocked submission (`#consent` `validity.valid === false`) and `#uploadMessage` remained empty. | Pass |
| **TP-4.2** | Using DevTools, remove the `required` attribute from `#consent`, leave it unchecked, and submit a valid photo. | `api/upload.php` rejects the request with HTTP 400 and displays `You must give consent before uploading photos.` | `POST api/upload.php` without `consent=1` returned HTTP 400: `{"success":false,"message":"You must give consent before uploading photos."}` | Pass |

---

## 5. Slideshow Display, Rotation & Newly Uploaded Photos

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-5.1** | Ensure no photos exist in the database, then open `slideshow.php`. | Slideshow displays the status message `No photos are available yet. Please check back soon.` and no broken image icon. | `#statusMessage` displayed `No photos are available yet. Please check back soon.` and `#slideshowImage` had `display: none`. | Pass |
| **TP-5.2** | Upload at least 2 consented photos, then open `slideshow.php`. | The first uploaded photo loads and displays in `#slideshowImage`, and the loading/empty status message disappears. | `#slideshowImage` loaded (`complete: true`, `naturalWidth: 3200`) and `#statusMessage` was hidden (`display: none`). | Pass |
| **TP-5.3** | Wait **8 seconds** on `slideshow.php` with multiple photos present. | The slideshow automatically advances to the next photo every 8 seconds and loops back to the first photo after the last one. | After 9 seconds, `#slideshowImage.src` automatically rotated from `api/photo.php?id=24` to `api/photo.php?id=23`. | Pass |
| **TP-5.4** | Keep `slideshow.php` open in one tab. In another tab, upload a new photo on `index.php`, then wait up to **15–25 seconds** on `slideshow.php` without refreshing. | `slideshow.js` polls `api/photos.php` every 15 seconds and includes the newly uploaded photo in the rotation automatically. | Without refreshing `slideshow.php`, after 16 seconds `api/photos.php` returned 3 photos (`id=23,24,25`) and `#slideshowImage.src` rotated to the newly uploaded `id=25`. | Pass |
| **TP-5.5** | Click the **Full Screen** button on `slideshow.php`, then click **Exit Full Screen** (or press `Esc`). | Slideshow enters fullscreen mode (button text changes to `Exit Full Screen`) and exits cleanly back to normal view (button text returns to `Full Screen`). | Clicking `#fullscreenButton` entered fullscreen (`document.fullscreenElement.id === "slideshow"`, text `Exit Full Screen`); clicking again exited fullscreen (text `Full Screen`). | Pass |

---

## 6. Admin Login, Invalid Credentials & Logout

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-6.1** | Open `admin/login.php`, enter an invalid username or wrong password, and click **Log In**. | Login fails, user remains on `admin/login.php`, and `Invalid username or password.` is displayed. | `POST admin/login.php` with invalid credentials returned HTTP 200 and displayed `Invalid username or password.` | Pass |
| **TP-6.2** | Enter the valid `ADMIN_USERNAME` and password configured in `.env`, and click **Log In**. | Redirects to `admin/dashboard.php`, displaying `Admin Dashboard` and `Welcome, <username>. You are successfully logged in.` | Redirected to `admin/dashboard.php` (HTTP 200), displayed `Admin Dashboard` and `Welcome, admin. You are successfully logged in.` | Pass |
| **TP-6.3** | While logged in as admin, navigate directly to `admin/login.php`. | Automatically redirects to `admin/dashboard.php`. | Visiting `admin/login.php` while authenticated redirected to `admin/dashboard.php` and displayed `Admin Dashboard`. | Pass |
| **TP-6.4** | On `admin/dashboard.php`, click **Log Out**. | Session is destroyed and user is redirected to `admin/login.php`. Visiting `admin/dashboard.php` afterward redirects back to `admin/login.php`. | `POST admin/logout.php` redirected to `admin/login.php`; subsequent request to `admin/dashboard.php` redirected back to `admin/login.php`. | Pass |

---

## 7. Admin Photo Listing & Deletion

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-7.1** | Log in as admin and open `admin/photos.php` when photos have been uploaded. | Table lists all uploaded photos (newest first) with **Photo ID**, **Visitor Name**, **Original Filename**, **Upload Date**, **Preview** thumbnail, and **Delete** button. | `GET admin/photos.php` returned HTTP 200 with all columns (`Photo ID`, `Visitor Name`, `Original Filename`, `Upload Date`, `Preview`, `Action`) and listed the uploaded test photo. | Pass |
| **TP-7.2** | Click **Delete** on a photo in `admin/photos.php` (and confirm if prompted). | Redirects to `admin/photos.php?status=deleted`, displays `Photo deleted successfully.`, removes the row from the database, deletes the file from `storage/uploads/`, and removes it from `slideshow.php`. | `POST admin/delete_photo.php` redirected to `admin/photos.php?status=deleted`, displayed `Photo deleted successfully.`, removed the row/file, and `api/photos.php` no longer included it. | Pass |
| **TP-7.3** | Delete all remaining photos and view `admin/photos.php`. | Displays the empty state message `No photos have been uploaded yet.` | With 0 photos in the database, `admin/photos.php` displayed `No photos have been uploaded yet.` | Pass |

---

## 8. CSRF Protection & Unauthenticated Access

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-8.1** | While logged out of admin, visit `admin/dashboard.php` and `admin/photos.php` directly. | Both pages redirect immediately to `admin/login.php`. | Both `admin/dashboard.php` and `admin/photos.php` returned HTTP 302 redirecting to `login.php`. | Pass |
| **TP-8.2** | While logged out of admin, send a `POST` request to `admin/delete_photo.php` (e.g., via DevTools/curl/Postman). | Request is rejected and redirected to `admin/login.php`; no photo is deleted. | `POST admin/delete_photo.php` without admin session returned HTTP 302 redirecting to `login.php`. | Pass |
| **TP-8.3** | Without a valid `visitor_token` cookie, send a `POST` request to `api/upload.php`. | Returns HTTP 401 JSON: `Please register or identify yourself before uploading.` | `POST api/upload.php` without cookie returned HTTP 401: `{"success":false,"message":"Please register or identify yourself before uploading."}` | Pass |
| **TP-8.4** | Using DevTools, modify the hidden `csrf_token` input value on `index.php` (registration or upload), `admin/login.php`, `admin/photos.php` (delete), or `admin/dashboard.php` (logout), then submit. | Request is rejected with an invalid token error message (or HTTP 403 `Invalid or expired request.`) and the action is not performed. | Verified on all endpoints: `api/upload.php` (HTTP 403), `index.php` registration (`Invalid request. Please refresh the page and try again.`), `admin/login.php` (`Your session expired or the request was invalid.`), `admin/delete_photo.php` (HTTP 403 `Invalid or expired request.`), and `admin/logout.php` (HTTP 403 `Invalid or expired request.`). | Pass |
| **TP-8.5** | Visit `admin/logout.php` or `admin/delete_photo.php` or `api/upload.php` using a `GET` request directly in the browser address bar. | Rejected with HTTP 405 (`Method not allowed.` or `Invalid request method.`). | `GET admin/logout.php` -> HTTP 405 (`Method not allowed.`); `GET admin/delete_photo.php` -> HTTP 405 (`Method not allowed.`); `GET api/upload.php` -> HTTP 405 (`{"success":false,"message":"Invalid request method."}`). | Pass |

---

## 9. Missing Files, Invalid Photo IDs & Database Failures

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-9.1** | Request `api/photo.php?id=abc`, `api/photo.php?id=0`, `api/photo.php?id=-5`, and `api/photo.php?id=999999`. | All return HTTP 404 with `Photo not found.` | All four (`abc`, `0`, `-5`, `999999`) returned HTTP 404 with `Photo not found.` | Pass |
| **TP-9.2** | Submit a `POST` to `admin/delete_photo.php` (while logged in with valid CSRF) with `photo_id=abc` and then with `photo_id=999999`. | Redirects to `admin/photos.php?status=invalid_request` (`Invalid request. Please try again.`) for `abc`, and `status=not_found` (`The requested photo was not found.`) for `999999`. | `photo_id=abc` redirected to `admin/photos.php?status=invalid_request` (`Invalid request. Please try again.`); `photo_id=999999` redirected to `admin/photos.php?status=not_found` (`The requested photo was not found.`). | Pass |
| **TP-9.3** | Manually delete one image file from `storage/uploads/` while keeping its record in the `photos` table. Then: (a) open `api/photo.php?id=<id>`, (b) view `slideshow.php`, and (c) click **Delete** for that photo in `admin/photos.php`. | (a) `api/photo.php` returns HTTP 404 `Photo not found.`; (b) `slideshow.php` shows `Unable to display this photo. Loading the next one...` and advances after 1 second; (c) `admin/delete_photo.php` redirects to `status=delete_failed` without crashing. | (a) `api/photo.php?id=<id>` returned HTTP 404 `Photo not found.`; (b) `slideshow.php` showed `Unable to display this photo. Loading the next one...` on 404 and advanced to the next photo after ~1s; (c) `admin/delete_photo.php` redirected to `status=delete_failed` (`Photo deletion failed...`). | Pass |
| **TP-9.4** | Temporarily stop MySQL in XAMPP (or set an invalid `DB_NAME` in `.env`) and visit `index.php`, `api/photos.php`, and `admin/login.php`. *(Restore MySQL / `.env` immediately after testing.)* | Application fails gracefully with `Database connection failed. Check the local database configuration.` (or JSON error on `api/photos.php`) without exposing database credentials or stack traces. | Initially **Failed** (uncaught `mysqli_sql_exception` with stack trace at `config/database.php:36`). Fixed in `config/database.php` with `try/catch (mysqli_sql_exception)` and `handleDatabaseConnectionError()`. Re-tested for both valid DB and invalid `DB_NAME` — returns HTTP 500 generic message / JSON error without stack traces. | Pass |

---

## 10. Responsive Behaviour on Mobile & Desktop

| Test ID | What to do | Expected result | Actual result | Pass/Fail |
| :--- | :--- | :--- | :--- | :--- |
| **TP-10.1** | View `index.php`, `slideshow.php`, `admin/login.php`, `admin/dashboard.php`, and `admin/photos.php` at a **desktop** viewport (e.g., `1280 × 800`). | Layouts are centered and readable; dashboard action cards sit side-by-side; admin photos table displays all columns cleanly; slideshow fits within the screen. | All 5 pages rendered cleanly at `1280 × 800` with no horizontal overflow (`scrollWidth <= innerWidth`), centered cards, full table layout, and visible fullscreen button. | Pass |
| **TP-10.2** | Open DevTools device toolbar and test all 5 pages at a **mobile** viewport (e.g., `375 × 812`, testing breakpoints `<= 600px` and `<= 480px`). | Forms, buttons, and cards stack cleanly with no clipped text or broken layout; `.table-wrapper` on `admin/photos.php` scrolls horizontally if needed without causing full-page horizontal overflow; slideshow image and **Full Screen** button remain visible and usable. | All 5 pages rendered at `375 × 812` with `scrollWidth === 375 === innerWidth` (no page overflow); cards stacked cleanly, `.table-wrapper` (`318px`) contained the `850px` table with horizontal scroll, and slideshow image + button fit cleanly. | Pass |
