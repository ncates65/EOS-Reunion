<?php
$pageTitle = 'My Orders — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
$user = require_user();
// Privacy: an alumnus sees ONLY orders placed under their own account
// email (covers both logged-in checkouts and earlier guest checkouts
// made with the same email).
$orders = orders_with_payments($user['email']);
?>
<h1 class="page">My Orders</h1>
<p class="muted">Orders for <?= e($user['name']) ?> at <?= e($user['email']) ?></p>
<?php if (isset($_GET['saved'])): ?><div class="ok-msg">Payment info saved — we're checking Venmo.</div><?php endif; ?>
<?php if (!$orders): ?>
  <div class="notice">No orders yet. <a href="register.php">Register for the reunion</a>.</div>
<?php endif; ?>
<?php foreach ($orders as $o): ?>
  <div class="order-box">
    <p><strong>Order #<?= (int) $o['id'] ?></strong> · placed <?= e(date('F j, Y', strtotime($o['created_at']))) ?> ·
       Total: <strong><?= money((int) $o['total_cents']) ?></strong> ·
       Payment: <span class="badge badge-<?= e($o['pay_status'] ?? 'Pending') ?>"><?= e($o['pay_status'] ?? 'Pending') ?></span></p>
    <?php foreach ($o['lines'] as $l): ?>
      <p style="margin:4px 0"><?= e($l['title']) ?> (<?= e(fmt_date($l['event_date'])) ?>) —
        <?= (int) $l['adults'] ?> adult<?= (int) $l['adults'] === 1 ? '' : 's' ?>,
        <?= (int) $l['under18'] ?> under-18 (free) — <?= money((int) $l['line_total_cents']) ?></p>
    <?php endforeach; ?>
    <?php if (($o['pay_status'] ?? 'Pending') === 'Pending'): ?>
      <?php if (!empty($o['venmo_handle'])): ?>
        <div class="ok-msg">Payment info saved — we're checking Venmo.</div>
        <p class="muted">This tells us which Venmo payment matches your order, so we can confirm it.
           Status becomes Confirmed once we verify your Venmo payment.</p>
        <details>
          <summary>Need to fix your payment info?</summary>
          <form class="inline-form" method="post" action="pay-update.php" style="margin-top:8px">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
            <input type="text" name="venmo_handle" placeholder="Your Venmo handle" value="<?= e($o['venmo_handle'] ?? '') ?>">
            <input type="text" name="txn_ref" placeholder="Venmo payment note" value="<?= e($o['txn_ref'] ?? '') ?>">
            <button class="btn btn-small" type="submit">Update payment info</button>
          </form>
        </details>
      <?php else: ?>
        <form class="inline-form" method="post" action="pay-update.php">
          <?= csrf_field() ?>
          <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
          <input type="text" name="venmo_handle" placeholder="Your Venmo handle" value="<?= e($o['venmo_handle'] ?? '') ?>">
          <input type="text" name="txn_ref" placeholder="Venmo payment note" value="<?= e(($o['txn_ref'] ?? '') !== '' ? $o['txn_ref'] : 'Order #' . (int) $o['id']) ?>">
          <button class="btn btn-small" type="submit">I've just paid — save payment info</button>
        </form>
        <p class="muted">This tells us which Venmo payment matches your order, so we can confirm it.
           Status becomes Confirmed once we verify your Venmo payment.</p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
