<?php
$base = '../';
$pageTitle = 'Admin Dashboard — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
require_admin();
require __DIR__ . '/inc/admin-nav.php';

$pdo = db();
$payments = $pdo->query('SELECT * FROM payments')->fetchAll();
$confirmed = 0; $pending = 0;
foreach ($payments as $p) {
    $confirmed += counted_cents($p);
    if ($p['status'] === 'Pending') $pending += (int) $p['amount_expected_cents'];
}
$orderCount = (int) $pdo->query('SELECT COUNT(*) c FROM orders')->fetch()['c'];
$guestStmt = $pdo->query('SELECT COALESCE(SUM(adults),0) a, COALESCE(SUM(under18),0) u FROM order_lines');
$g = $guestStmt->fetch();
$unread = (int) $pdo->query('SELECT COUNT(*) c FROM contact_messages WHERE is_read = 0')->fetch()['c'];
?>
<h1 class="page">Admin dashboard</h1>
<p class="muted">Signed in as <?= e(admin_name()) ?>.</p>
<div class="cards">
  <div class="card"><h3>Collected (Confirmed)</h3><div class="price"><?= money($confirmed) ?></div>
    <p class="muted" style="margin:0">Only Confirmed, non-voided Venmo payments count.</p></div>
  <div class="card"><h3>Pending</h3><div class="price"><?= money($pending) ?></div>
    <p class="muted" style="margin:0">Registered, awaiting Venmo confirmation.</p></div>
  <div class="card"><h3>Orders / guests</h3><div class="price"><?= $orderCount ?> orders</div>
    <p class="muted" style="margin:0"><?= (int) $g['a'] ?> adults · <?= (int) $g['u'] ?> under-18 (free)</p></div>
  <div class="card"><h3>Unread messages</h3><div class="price"><?= $unread ?></div>
    <p class="muted" style="margin:0"><a href="messages.php">Open inbox</a></p></div>
</div>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
