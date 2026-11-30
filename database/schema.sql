CREATE DATABASE IF NOT EXISTS visitor_slideshow
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE visitor_slideshow;

CREATE TABLE IF NOT EXISTS visitors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_id INT UNSIGNED NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(50) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    consent_given_at DATETIME NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_photos_visitor_id (visitor_id),
    INDEX idx_photos_uploaded_at (uploaded_at),

    CONSTRAINT fk_photos_visitor
        FOREIGN KEY (visitor_id)
        REFERENCES visitors(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE visitors
ADD COLUMN token_expires_at DATETIME NULL
AFTER token_hash;

UPDATE visitors
SET token_expires_at = DATE_ADD(created_at, INTERVAL 365 DAY)
WHERE token_expires_at IS NULL;

ALTER TABLE visitors
MODIFY token_expires_at DATETIME NOT NULL;

token_expires_at DATETIME NOT NULL,