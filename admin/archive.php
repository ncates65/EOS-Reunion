<?php
$base = '../';
$pageTitle = 'Admin: Archive — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
require_admin();
require __DIR__ . '/inc/admin-nav.php';
$pdo = db();

// Archived events (is_archived = 1) + events whose date has passed, each
// with every registration/payment ever made against them. Nothing here is
// ever auto-deleted; voided/refunded payments show at $0 counted.
$events = $pdo->prepare(
    'SELECT * FROM events WHERE is_archived = 1 OR event_date < ? ORDER BY event_date DESC'
);
$events->execute([date('Y-m-d')]);
$events = $events->fetchAll();

$lineStmt = $pdo->prepare(
    'SELECT ol.*, o.name, o.email, o.created_at AS order_created,
            p.status AS pay_status, p.amount_expected_cents, p.amount_received_cents
     FROM order_lines ol
     JOIN orders o ON o.id = ol.order_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE ol.event_id = ? ORDER BY o.created_at'
);
?>
<h1 class="page">Archive — past &amp; archived events</h1>
<?php if (!$events): ?><p class="muted">Nothing archived yet.</p><?php endif; ?>
<?php foreach ($events as $ev): ?>
  <?php $lineStmt->execute([$ev['id']]); $lines = $lineStmt->fetchAll();
        $collected = 0; $guests = 0;
        foreach ($lines as $l) {
            $guests += (int) $l['adults'] + (int) $l['under18'];
            $collected += counted_cents(['status' => $l['pay_status'] ?? 'Pending',
                'amount_received_cents' => $l['amount_received_cents'],
                'amount_expected_cents' => $l['amount_expected_cents']]);
        } ?>
  <div class="order-box">
    <p><strong><?= e($ev['title']) ?></strong> — <?= e(fmt_date($ev['event_date'])) ?> ·
       <?= (int) $ev['is_archived'] === 1 ? 'Archived' : 'Past' ?> ·
       <?= count($lines) ?> registration line(s), <?= $guests ?> guests,
       collected <?= money($collected) ?> (Confirmed only)</p>
    <?php foreach ($lines as $l): ?>
      <p style="margin:4px 0" class="muted">Order #<?= (int) $l['order_id'] ?> — <?= e($l['name']) ?> &lt;<?= e($l['email']) ?>&gt;:
        <?= (int) $l['adults'] ?> adults, <?= (int) $l['under18'] ?> under-18 — <?= money((int) $l['line_total_cents']) ?> ·
        payment <span class="badge badge-<?= e($l['pay_status'] ?? 'Pending') ?>"><?= e($l['pay_status'] ?? 'Pending') ?></span></p>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
