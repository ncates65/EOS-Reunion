<?php
// Create (or reset) an admin account. CLI ONLY — never web-accessible.
//
// Usage:
//   php tools/create-admin.php <username> <password>
// or set ADMIN_USER / ADMIN_PASS in the environment instead.
// The password is stored only as a password_hash() digest. There is no
// default or hard-coded admin password anywhere in this project.

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require dirname(__DIR__) . '/inc/functions.php';

$user = $argv[1] ?? getenv('ADMIN_USER') ?: '';
$pass = $argv[2] ?? getenv('ADMIN_PASS') ?: '';

if ($user === '' || strlen((string) $pass) < 10) {
    fwrite(STDERR, "Usage: php tools/create-admin.php <username> <password (10+ chars)>\n");
    exit(1);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
$stmt->execute([$user]);
$hash = password_hash((string) $pass, PASSWORD_DEFAULT);

if ($stmt->fetch()) {
    $pdo->prepare('UPDATE admins SET password_hash = ? WHERE username = ?')->execute([$hash, $user]);
    echo "Admin '$user' password updated.\n";
} else {
    $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$user, $hash]);
    echo "Admin '$user' created.\n";
}
