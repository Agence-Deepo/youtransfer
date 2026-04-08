CREATE DATABASE IF NOT EXISTS youtransfer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE youtransfer;

CREATE TABLE IF NOT EXISTS files (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    upload_date DATETIME NOT NULL,
    expiration_date DATETIME NOT NULL,
    download_count INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX idx_expiration_date (expiration_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
