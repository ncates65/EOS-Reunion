<?php
// Copy this file to config.php and fill in your values.
// config.php is git-ignored — never commit real credentials.
// With NO config.php at all, the site runs in local-dev mode:
// SQLite database at data/eos.sqlite, created automatically.

return [
    // 'mysql' on Hostinger, 'sqlite' for local development
    'db_driver'    => 'sqlite',

    // SQLite file (local dev only)
    'db_path'      => __DIR__ . '/data/eos.sqlite',

    // MySQL / MariaDB (Hostinger hPanel → MySQL Databases)
    'mysql_host'   => 'localhost',
    'mysql_name'   => 'your_database_name',
    'mysql_user'   => 'your_database_user',
    'mysql_pass'   => 'your_database_password',

    // Organizer's Venmo handle (e.g. '@EOS-Reunion'), shown at checkout so
    // alumni know where to send payment. Leave empty to show the contact
    // email instead. This is display text only — no Venmo integration.
    'venmo_handle' => '',

    'site_email'   => 'info@eos-reunion.org',
];
