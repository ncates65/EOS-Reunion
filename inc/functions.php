<?php
// Shared helpers: config, database, auth, CSRF, formatting, audit log.
// No framework, no Composer — runs on PHP 8 shared hosting and on the
// PHP built-in server with SQLite for local development.

declare(strict_types=1);

// ---------------------------------------------------------------- config
function config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $file = dirname(__DIR__) . '/config.php';
    $cfg = [
        'db_driver'    => 'sqlite', // 'mysql' on Hostinger, 'sqlite' locally
        'db_path'      => dirname(__DIR__) . '/data/eos.sqlite',
        'mysql_host'   => 'localhost',
        'mysql_name'   => '',
        'mysql_user'   => '',
        'mysql_pass'   => '',
        'venmo_handle' => '', // organizer's Venmo handle, shown at checkout
        'site_email'   => 'info@eos-reunion.org',
    ];
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) {
            $cfg = array_merge($cfg, $loaded);
        }
    }
    return $cfg;
}

// ---------------------------------------------------------------- database
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $cfg = config();
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if ($cfg['db_driver'] === 'mysql') {
        $dsn = "mysql:host={$cfg['mysql_host']};dbname={$cfg['mysql_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $cfg['mysql_user'], $cfg['mysql_pass'], $opts);
    } else {
        $fresh = !is_file($cfg['db_path']);
        if (!is_dir(dirname($cfg['db_path']))) {
            mkdir(dirname($cfg['db_path']), 0775, true);
        }
        $pdo = new PDO('sqlite:' . $cfg['db_path'], null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($fresh) {
            // Local dev convenience: build the SQLite schema + seed events
            // on first run. Production MySQL is set up by importing
            // database/schema.sql (see README).
            $sql = file_get_contents(dirname(__DIR__) . '/database/schema-sqlite.sql');
            $pdo->exec($sql);
        }
    }
    return $pdo;
}

// ---------------------------------------------------------------- output
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function money(int $cents): string
{
    return '$' . number_format($cents / 100, 2);
}

function fmt_date(string $date): string
{
    return date('l, F j, Y', strtotime($date));
}

function fmt_time(string $time): string
{
    return date('g:i A', strtotime($time));
}

// ---------------------------------------------------------------- session / CSRF
function start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    start_session();
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) $sent)) {
        http_response_code(403);
        exit('Invalid or missing CSRF token. Go back and try again.');
    }
}

// Honeypot: real users never fill the hidden "website" field; bots do.
function honeypot_ok(): bool
{
    return empty($_POST['website'] ?? '');
}

// ---------------------------------------------------------------- auth
function current_user(): ?array
{
    start_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function require_user(): array
{
    $u = current_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

function is_admin(): bool
{
    start_session();
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
}

function admin_name(): string
{
    start_session();
    return (string) ($_SESSION['admin_name'] ?? 'admin');
}

// ---------------------------------------------------------------- events / orders
function upcoming_events(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM events WHERE is_archived = 0 AND event_date >= ?
         ORDER BY event_date, start_time'
    );
    $stmt->execute([date('Y-m-d')]);
    return $stmt->fetchAll();
}

function past_events(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM events WHERE is_archived = 0 AND event_date < ?
         ORDER BY event_date DESC'
    );
    $stmt->execute([date('Y-m-d')]);
    return $stmt->fetchAll();
}

function get_event(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// Amount that counts toward collected totals for a payment row:
// only Confirmed payments count, at the received amount (falling back to
// the expected amount). Pending / Refunded / Duplicate-Voided count $0.
function counted_cents(array $payment): int
{
    if ($payment['status'] !== 'Confirmed') {
        return 0;
    }
    return (int) ($payment['amount_received_cents'] ?? $payment['amount_expected_cents']);
}

function orders_with_payments(?string $email = null): array
{
    $sql = 'SELECT o.*, p.id AS payment_id, p.status AS pay_status,
                   p.venmo_handle, p.txn_ref, p.amount_expected_cents,
                   p.amount_received_cents, p.confirmed_by, p.confirmed_at
            FROM orders o
            LEFT JOIN payments p ON p.order_id = o.id';
    $args = [];
    if ($email !== null) {
        $sql .= ' WHERE o.email = ?';
        $args[] = $email;
    }
    $sql .= ' ORDER BY o.created_at DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($args);
    $orders = $stmt->fetchAll();
    $lineStmt = db()->prepare(
        'SELECT ol.*, ev.title, ev.event_date
         FROM order_lines ol JOIN events ev ON ev.id = ol.event_id
         WHERE ol.order_id = ? ORDER BY ev.event_date'
    );
    foreach ($orders as &$o) {
        $lineStmt->execute([$o['id']]);
        $o['lines'] = $lineStmt->fetchAll();
    }
    unset($o);
    return $orders;
}

// ---------------------------------------------------------------- audit
function audit(string $actor, string $action, string $entity, int $entityId,
               string $field, ?string $old, ?string $new, ?string $reason = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO audit_log (actor, action, entity, entity_id, field_name, old_value, new_value, reason)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$actor, $action, $entity, $entityId, $field, $old, $new, $reason]);
}

// Change a payment's status with the spec's correction rules:
// a reason is required for Refunded / Duplicate-Voided (the caller checks),
// every change writes an audit entry, and confirmed_* is stamped here.
function set_payment_status(int $paymentId, string $newStatus, ?int $amountReceivedCents,
                            string $actor, string $reason = ''): void
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = ?');
    $stmt->execute([$paymentId]);
    $pay = $stmt->fetch();
    if (!$pay) {
        return;
    }
    $oldStatus = $pay['status'];
    $oldReceived = $pay['amount_received_cents'];

    $confirmedBy = $pay['confirmed_by'];
    $confirmedAt = $pay['confirmed_at'];
    if ($newStatus === 'Confirmed') {
        $confirmedBy = $actor;
        $confirmedAt = date('Y-m-d H:i:s');
        if ($amountReceivedCents === null) {
            $amountReceivedCents = (int) $pay['amount_expected_cents'];
        }
    } else {
        $amountReceivedCents = $amountReceivedCents ?? $oldReceived;
    }

    $upd = $pdo->prepare(
        'UPDATE payments SET status = ?, amount_received_cents = ?, confirmed_by = ?,
                confirmed_at = ?, correction_reason = ?, updated_at = ?
         WHERE id = ?'
    );
    $upd->execute([$newStatus, $amountReceivedCents, $confirmedBy, $confirmedAt,
                   $reason !== '' ? $reason : $pay['correction_reason'],
                   date('Y-m-d H:i:s'), $paymentId]);

    if ($oldStatus !== $newStatus) {
        audit($actor, 'payment_status', 'payments', $paymentId, 'status',
              (string) $oldStatus, $newStatus, $reason !== '' ? $reason : null);
    }
    if ((string) $oldReceived !== (string) $amountReceivedCents) {
        audit($actor, 'payment_amount', 'payments', $paymentId, 'amount_received_cents',
              $oldReceived === null ? null : (string) $oldReceived,
              $amountReceivedCents === null ? null : (string) $amountReceivedCents,
              $reason !== '' ? $reason : null);
    }
}
