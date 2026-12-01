# Project Assumptions & Scope — Visitor Photo Slideshow

## Visitor Identity

- **Assumption:** A visitor is identified by a persistent random browser token rather than their name.
- **Reason:** Names are not unique and cannot reliably distinguish returning visitors.
- The token is generated using cryptographically secure random bytes.
- The browser stores the original token in a cookie; the database stores its SHA-256 hash.
- The token remains valid for 365 days.
- Clearing browser cookies, changing browsers, or using another device results in a new visitor identity.
- This design does not provide account-based identity verification.

---

## Public Photo Display and Consent

- **Assumption:** Uploaded photos may be displayed publicly only when the visitor explicitly agrees.
- **Reason:** Visitors should know that uploaded photos are intended for public display.
- Consent is required in the browser form and checked again by the server.
- Photos without recorded consent must not be returned by the public photo API.

---

## Upload Restrictions

- **Assumption:** A visitor can upload between one and five photos per submission.
- **Assumption:** Each photo must be no larger than 5 MB.
- **Assumption:** Only JPEG, PNG, and WebP images are accepted.
- **Assumption:** Images larger than 20 megapixels are rejected.
- **Reason:** These limits reduce storage requirements, excessive image processing, and browser memory usage.
- File type is checked using server-side content inspection rather than trusting the uploaded filename or browser-provided MIME type.
- Files receive random storage names to avoid filename collisions and unsafe user-controlled paths.

---

## Slideshow Behavior

- **Assumption:** Each photo remains visible for eight seconds.
- **Reason:** Eight seconds provides a reasonable viewing interval without making the slideshow excessively slow.
- **Assumption:** The slideshow checks for newly uploaded photos every 15 seconds.
- **Reason:** Polling allows the public display to update without requiring a page refresh.
- The slideshow displays consented photos and handles missing image files without intentionally stopping the entire presentation.

---

## Returning Visitors

- **Assumption:** A returning visitor is someone using the same browser with a valid visitor token.
- **Reason:** The assignment requires previous photos to be associated with returning visitors, but does not specify an account or login system for visitors.
- A visitor using a different browser or a cleared cookie cannot automatically recover their previous identity.

---

## Administrator Responsibilities

- **Assumption:** One administrator account is sufficient for this assignment.
- **Reason:** The project requires photo management but does not specify multiple administrator roles.
- The administrator can view uploaded photos and delete inappropriate or unwanted photos.
- Administrator credentials are configured through environment variables.
- The administrator session expires after 30 minutes of inactivity.

---

## File Storage and Database

- **Assumption:** Image files are stored on the server's filesystem, while their metadata is stored in MySQL.
- **Reason:** Storing image files directly in database records would unnecessarily increase database size.
- Photo records are associated with visitors through a foreign key.
- Deleting a visitor record cascades to associated photo metadata, as defined by the database relationship. Physical file cleanup for visitor deletion is not established as an application feature.

---

## Concurrent Uploads

- **Assumption:** Multiple visitors may upload photos at approximately the same time.
- **Design approach:** Random filenames reduce filename collisions, auto-increment IDs distinguish database records, prepared statements handle database input safely, and database transactions protect groups of metadata inserts.
- Files moved before a failed database transaction are cleaned up by the upload handler.

---

## Scope Limitations

- Visitor accounts, passwords, email verification, and cross-device identity are outside the project scope.
- No analytics, multiple administrator roles, or advanced photo editing features are specified.
- The documented setup and test results concern the local XAMPP environment, not a verified production deployment.
