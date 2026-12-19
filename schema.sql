CREATE TABLE bookings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    request_key BINARY(32) NOT NULL UNIQUE,
    request_owner BINARY(32) NOT NULL,
    guest_name VARCHAR(100) NOT NULL,
    guest_email VARCHAR(254) NOT NULL,
    room_type VARCHAR(24) CHARACTER SET ascii NOT NULL,
    guest_count TINYINT UNSIGNED NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    nights INT UNSIGNED NOT NULL,
    nightly_rate DECIMAL(10,2) UNSIGNED NOT NULL,
    total DECIMAL(12,2) UNSIGNED NOT NULL,
    status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
    submitted_at DATETIME NOT NULL,
    decided_at DATETIME NULL,
    email_status ENUM('none','queued','sending','submitted','failed','uncertain') NOT NULL DEFAULT 'none',
    email_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    email_attempted_at DATETIME NULL,
    email_message_id VARCHAR(255) NULL,
    INDEX booking_status_date (status, submitted_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
    bucket BINARY(32) NOT NULL PRIMARY KEY,
    hits INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX rate_expiry (expires_at)
) ENGINE=InnoDB;
