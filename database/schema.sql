CREATE TABLE admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_limits (
    bucket CHAR(64) PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL,
    window_start DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE inventory_lock (id TINYINT PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO inventory_lock VALUES (1);

CREATE TABLE rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('female','male','private') NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    nightly_rate DECIMAL(9,2) NULL,
    amenities TEXT NOT NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE room_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    alt VARCHAR(200) NOT NULL,
    is_cover BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('female','male','private') NOT NULL,
    room_id INT UNSIGNED NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests SMALLINT UNSIGNED NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    email VARCHAR(254) NOT NULL DEFAULT '',
    notes TEXT NOT NULL,
    status ENUM('pending','confirmed','rejected','cancelled','checked-in','checked-out') NOT NULL DEFAULT 'pending',
    cash_paid DECIMAL(9,2) NOT NULL DEFAULT 0,
    seen_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    INDEX booking_availability (room_id,status,check_in,check_out),
    INDEX booking_status (status,check_in,check_out),
    CHECK (check_out > check_in AND guests > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE availability_blocks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    units SMALLINT UNSIGNED NULL,
    reason VARCHAR(200) NOT NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    INDEX block_availability (room_id,start_date,end_date),
    CHECK (end_date > start_date AND (units IS NULL OR units > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE seasonal_prices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    nightly_rate DECIMAL(9,2) NOT NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    INDEX price_dates (room_id,start_date,end_date),
    CHECK (end_date > start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE website_settings (
    setting_key VARCHAR(64) PRIMARY KEY,
    setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE amenities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    icon VARCHAR(32) NOT NULL,
    name VARCHAR(100) NOT NULL,
    visible BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
