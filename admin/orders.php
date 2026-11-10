<?php
$base = '../';
$pageTitle = 'Admin: Orders & Payments — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
require_admin();
require __DIR__ . '/inc/admin-nav.php';
$pdo = db();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'set_status') {
        $paymentId = (int) $_POST['payment_id'];
        $newStatus = (string) $_POST['new_status'];
        $reason = trim($_POST['reason'] ?? '');
        $amt = isset($_POST['amount_received']) && $_POST['amount_received'] !== ''
            ? (int) round(((float) $_POST['amount_received']) * 100) : null;
        $valid = ['Pending', 'Confirmed', 'Refunded', 'Duplicate-Voided'];
        if (!in_array($newStatus, $valid, true)) {
            $_SESSION['flash'] = 'Unknown payment status.';
        } elseif (in_array($newStatus, ['Refunded', 'Duplicate-Voided'], true) && $reason === '') {
            // Spec: corrections require a reason. Refunds are issued in
            // Venmo itself; the site only records status + reason.
            $_SESSION['flash'] = 'A reason is required to mark a payment Refunded or Duplicate-Voided.';
        } else {
            set_payment_status($paymentId, $newStatus, $amt, admin_name(), $reason);
            $_SESSION['flash'] = 'Payment updated.';
        }
    } elseif ($action === 'delete_order') {
        // Hard delete is ONLY for spam/test rows (spec). Everything else
        // is voided, never deleted. The audit entry survives the delete.
        $orderId = (int) $_POST['order_id'];
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            $_SESSION['flash'] = 'Give a reason for deleting (spam/test only).';
        } else {
            audit(admin_name(), 'order_delete', 'orders', $orderId, 'id', (string) $orderId, null, $reason);
            $pdo->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$orderId]);
            $pdo->prepare('DELETE FROM payments WHERE order_id = ?')->execute([$orderId]);
            $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
            $_SESSION['flash'] = 'Order deleted.';
        }
    }
    header('Location: orders.php');
    exit;
}

$orders = orders_with_payments();
?>
<h1 class="page">Orders &amp; payments</h1>
<?php if ($flash): ?><div class="notice"><?= e($flash) ?></div><?php endif; ?>
<?php if (!$orders): ?><p class="muted">No orders yet.</p><?php endif; ?>
<?php foreach ($orders as $o): ?>
  <div class="order-box">
    <p><strong>Order #<?= (int) $o['id'] ?></strong> — <?= e($o['name']) ?> &lt;<?= e($o['email']) ?>&gt; ·
       <?= e(date('F j, Y g:i A', strtotime($o['created_at']))) ?> ·
       Total <?= money((int) $o['total_cents']) ?> ·
       <span class="badge badge-<?= e($o['pay_status'] ?? 'Pending') ?>"><?= e($o['pay_status'] ?? 'Pending') ?></span>
       <?php if (($o['pay_status'] ?? '') === 'Confirmed'): ?>(counts <?= money(counted_cents(['status' => $o['pay_status'], 'amount_received_cents' => $o['amount_received_cents'], 'amount_expected_cents' => $o['amount_expected_cents']])) ?>)<?php endif; ?>
    </p>
    <?php foreach ($o['lines'] as $l): ?>
      <p style="margin:4px 0"><?= e($l['title']) ?> — <?= (int) $l['adults'] ?> adults, <?= (int) $l['under18'] ?> under-18 (free) — <?= money((int) $l['line_total_cents']) ?></p>
    <?php endforeach; ?>
    <p class="muted" style="margin:6px 0">
      Venmo handle: <?= e($o['venmo_handle'] ?? '') ?: '—' ?> · Txn ref: <?= e($o['txn_ref'] ?? '') ?: '—' ?>
      <?php if (!empty($o['confirmed_by'])): ?> · Confirmed by <?= e($o['confirmed_by']) ?> on <?= e($o['confirmed_at']) ?><?php endif; ?>
    </p>
    <form class="inline-form" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="set_status">
      <input type="hidden" name="payment_id" value="<?= (int) ($o['payment_id'] ?? 0) ?>">
      <select name="new_status">
        <?php foreach (['Pending', 'Confirmed', 'Refunded', 'Duplicate-Voided'] as $s): ?>
          <option value="<?= $s ?>" <?= ($o['pay_status'] ?? 'Pending') === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="amount_received" placeholder="Amt received ($)" style="width:130px"
             value="<?= $o['amount_received_cents'] !== null ? e(number_format($o['amount_received_cents'] / 100, 2, '.', '')) : '' ?>">
      <input type="text" name="reason" placeholder="Reason (required for refund/void)">
      <button class="btn btn-small" type="submit">Update payment</button>
    </form>
    <form method="post" style="margin-top:6px" onsubmit="return confirm('Delete this order permanently? Only for spam/test rows.');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete_order">
      <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
      <input type="text" name="reason" placeholder="Reason (spam/test only)" style="width:220px;padding:5px">
      <button class="btn btn-small btn-danger" type="submit">Delete order</button>
    </form>
  </div>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
