-- Run once on the existing V1 database. No changes to existing monetary values.
ALTER TABLE bookings
    MODIFY status ENUM('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
    ADD private_room TINYINT UNSIGNED NULL,
    ADD arrived_at DATETIME NULL,
    ADD departed_at DATETIME NULL,
    ADD cancelled_at DATETIME NULL,
    ADD revision INT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX stay_dates (room_type,status,check_out,check_in);

-- Positive cents. A NULL booking denotes an expense. UTC instant and Tirana business date.
CREATE TABLE cash_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NULL,
    cents BIGINT UNSIGNED NOT NULL,
    description VARCHAR(160) NULL,
    recorded_at DATETIME NOT NULL,
    business_day DATE NOT NULL,
    entry_key BINARY(32) NOT NULL UNIQUE,
    INDEX register_day (business_day,id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
