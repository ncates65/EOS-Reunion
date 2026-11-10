-- E. O. Smith Reunion — MySQL / MariaDB schema (Hostinger production)
-- Import this file in phpMyAdmin (or `mysql dbname < schema.sql`).
-- Money is stored as integer cents. Events are seeded at the bottom.

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    verify_token  VARCHAR(64) NULL,          -- for email verification when mail is configured
    is_verified   TINYINT(1) NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS events (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(160) NOT NULL,
    event_date    DATE NOT NULL,
    start_time    TIME NOT NULL,
    end_time      TIME NOT NULL,
    price_cents   INT NOT NULL DEFAULT 0,    -- adult price; under-18 is always free
    venue_name    VARCHAR(160) NOT NULL DEFAULT 'TBD',
    venue_address VARCHAR(255) NOT NULL DEFAULT '',
    description   TEXT NULL,
    is_archived   TINYINT(1) NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,           -- set when placed by a logged-in alumnus
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    total_cents INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_lines (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id         INT UNSIGNED NOT NULL,
    event_id         INT UNSIGNED NOT NULL,
    adults           INT NOT NULL DEFAULT 0,
    under18          INT NOT NULL DEFAULT 0,
    unit_price_cents INT NOT NULL DEFAULT 0,
    line_total_cents INT NOT NULL DEFAULT 0,  -- adults * unit price; under-18 = $0
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One payment per order. Method is Venmo; confirmation is manual (an admin
-- checks Venmo and flips the status). No card/bank data is ever stored.
CREATE TABLE IF NOT EXISTS payments (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id              INT UNSIGNED NOT NULL UNIQUE,
    method                VARCHAR(20) NOT NULL DEFAULT 'Venmo',
    status                ENUM('Pending','Confirmed','Refunded','Duplicate-Voided')
                          NOT NULL DEFAULT 'Pending',
    venmo_handle          VARCHAR(80) NULL,   -- entered by the payer
    txn_ref               VARCHAR(120) NULL,  -- transaction reference entered by the payer
    amount_expected_cents INT NOT NULL DEFAULT 0,
    amount_received_cents INT NULL,
    confirmed_by          VARCHAR(80) NULL,
    confirmed_at          DATETIME NULL,
    correction_reason     VARCHAR(255) NULL,  -- required for Refunded / Duplicate-Voided
    created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    message    TEXT NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Every admin correction lands here: who, what, from -> to, when, and why.
CREATE TABLE IF NOT EXISTS audit_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor      VARCHAR(80) NOT NULL,
    action     VARCHAR(60) NOT NULL,
    entity     VARCHAR(40) NOT NULL,
    entity_id  INT NOT NULL,
    field_name VARCHAR(60) NOT NULL,
    old_value  TEXT NULL,
    new_value  TEXT NULL,
    reason     VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed: the real June 2027 reunion events (venue/organizer TBD, as listed
-- on the current eos-reunion.org). Safe to skip if events already exist.
INSERT INTO events (title, event_date, start_time, end_time, price_cents, venue_name, venue_address, description)
SELECT 'Friday Evening Event', '2027-06-04', '18:00', '23:00', 3500, 'TBD', '1235 Storrs Road, Mansfield, CT 06268', ''
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Friday Evening Event' AND event_date = '2027-06-04');
INSERT INTO events (title, event_date, start_time, end_time, price_cents, venue_name, venue_address, description)
SELECT 'Saturday Event', '2027-06-05', '10:00', '18:00', 4500, 'TBD', '1235 Storrs Road, Mansfield, CT 06268', ''
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Saturday Event' AND event_date = '2027-06-05');
INSERT INTO events (title, event_date, start_time, end_time, price_cents, venue_name, venue_address, description)
SELECT 'Sunday Brunch', '2027-06-06', '10:00', '12:00', 3500, 'TBD', '1235 Storrs Road, Mansfield, CT 06268', ''
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Sunday Brunch' AND event_date = '2027-06-06');
