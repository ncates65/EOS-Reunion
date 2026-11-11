-- E. O. Smith Reunion — SQLite schema (local development only)
-- inc/functions.php runs this automatically the first time a SQLite
-- database file is created. Same tables/columns as database/schema.sql.

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    verify_token  TEXT,
    is_verified   INTEGER NOT NULL DEFAULT 0,
    news_optin    INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS admins (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS events (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    title         TEXT NOT NULL,
    event_date    TEXT NOT NULL,             -- YYYY-MM-DD
    start_time    TEXT,                      -- HH:MM, NULL when no set time
    end_time      TEXT,
    price_cents   INTEGER NOT NULL DEFAULT 0,
    venue_name    TEXT NOT NULL DEFAULT 'TBD',
    venue_address TEXT NOT NULL DEFAULT '',
    description   TEXT,
    is_archived   INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS orders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER REFERENCES users(id) ON DELETE SET NULL,
    name        TEXT NOT NULL,
    email       TEXT NOT NULL,
    total_cents INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS order_lines (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id         INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    event_id         INTEGER NOT NULL REFERENCES events(id),
    adults           INTEGER NOT NULL DEFAULT 0,
    under18          INTEGER NOT NULL DEFAULT 0,
    unit_price_cents INTEGER NOT NULL DEFAULT 0,
    line_total_cents INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS payments (
    id                    INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id              INTEGER NOT NULL UNIQUE REFERENCES orders(id) ON DELETE CASCADE,
    method                TEXT NOT NULL DEFAULT 'Venmo',
    status                TEXT NOT NULL DEFAULT 'Pending'
                          CHECK (status IN ('Pending','Confirmed','Refunded','Duplicate-Voided')),
    venmo_handle          TEXT,
    txn_ref               TEXT,
    amount_expected_cents INTEGER NOT NULL DEFAULT 0,
    amount_received_cents INTEGER,
    confirmed_by          TEXT,
    confirmed_at          TEXT,
    correction_reason     TEXT,
    created_at            TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at            TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS contact_messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    email      TEXT NOT NULL,
    message    TEXT NOT NULL,
    is_read    INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS audit_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    actor      TEXT NOT NULL,
    action     TEXT NOT NULL,
    entity     TEXT NOT NULL,
    entity_id  INTEGER NOT NULL,
    field_name TEXT NOT NULL,
    old_value  TEXT,
    new_value  TEXT,
    reason     TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO events (id, title, event_date, start_time, end_time, price_cents, venue_name, venue_address, description) VALUES
  (1, 'Friday Evening Event', '2027-06-04', '18:00', '23:00', 3500, 'TBD', '1235 Storrs Road, Mansfield, CT 06268', ''),
  (2, 'Saturday Event',       '2027-06-05', '10:00', '18:00', 4500, 'TBD', '1235 Storrs Road, Mansfield, CT 06268', ''),
  (3, 'Sunday Brunch',        '2027-06-06', '10:00', '12:00', 3500, 'TBD', '1235 Storrs Road, Mansfield, CT 06268', ''),
  -- Past events (2023 reunion) — shown on the Past Events page only.
  (4, 'Friday Evening Cocktails',      '2023-07-14', '18:00', '22:00', 2000, 'Hilltop Restaurant', '', '6pm - 10pm. There will be light appetizers and a cash bar.'),
  (5, 'Saturday Reunion at Holiday Hill', '2023-07-15', '14:00', '20:00', 3000, 'Holiday Hill', '', '2pm - 8pm. Includes dinner and desserts, and will also have a cash bar. No charge for children 12 and under.'),
  (6, 'Sunday Mimosa Brunch',          '2023-07-16', NULL, NULL, 2500, 'Hilltop Restaurant', '', 'This happens back at Hilltop. (If you opt for a different eatery, no need to register here!)');
