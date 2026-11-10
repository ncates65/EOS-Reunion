<?php
$pageTitle = 'Register — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';

$events = upcoming_events();
$user = current_user();
$error = '';
$createdOrder = null;

// A completed order passed back for the confirmation view.
if (isset($_GET['done'])) {
    $stmt = db()->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([(int) $_GET['done']]);
    $o = $stmt->fetch();
    if ($o && (int) ($_SESSION['last_order_id'] ?? 0) === (int) $o['id']) {
        $all = orders_with_payments($o['email']);
        foreach ($all as $cand) {
            if ((int) $cand['id'] === (int) $o['id']) { $createdOrder = $cand; break; }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$createdOrder) {
    csrf_check();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($user) { $name = $name ?: $user['name']; $email = $user['email']; }

    $lines = [];
    $total = 0;
    foreach ($events as $ev) {
        $adults  = max(0, (int) ($_POST['adults_'  . $ev['id']] ?? 0));
        $under18 = max(0, (int) ($_POST['under18_' . $ev['id']] ?? 0));
        if ($adults + $under18 > 0) {
            $lineTotal = $adults * (int) $ev['price_cents']; // under-18 guests are $0
            $lines[] = ['event' => $ev, 'adults' => $adults, 'under18' => $under18, 'total' => $lineTotal];
            $total += $lineTotal;
        }
    }

    if (!honeypot_ok()) {
        $error = 'Registration could not be completed.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter your name and a valid email.';
    } elseif (!$lines) {
        $error = 'Please add at least one guest to at least one event.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO orders (user_id, name, email, total_cents) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'] ?? null, $name, $email, $total]);
        $orderId = (int) $pdo->lastInsertId();
        $ls = $pdo->prepare('INSERT INTO order_lines (order_id, event_id, adults, under18, unit_price_cents, line_total_cents)
                             VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($lines as $l) {
            $ls->execute([$orderId, $l['event']['id'], $l['adults'], $l['under18'],
                          (int) $l['event']['price_cents'], $l['total']]);
        }
        $ps = $pdo->prepare("INSERT INTO payments (order_id, method, status, amount_expected_cents)
                             VALUES (?, 'Venmo', 'Pending', ?)");
        $ps->execute([$orderId, $total]);
        $pdo->commit();
        $_SESSION['last_order_id'] = $orderId;
        header('Location: register.php?done=' . $orderId);
        exit;
    }
}
?>

<?php if ($createdOrder): ?>
  <h1 class="page">You're registered!</h1>
  <div class="ok-msg">Order #<?= (int) $createdOrder['id'] ?> — total due: <strong><?= money((int) $createdOrder['total_cents']) ?></strong></div>
  <div class="order-box">
    <?php foreach ($createdOrder['lines'] as $l): ?>
      <p><strong><?= e($l['title']) ?></strong> (<?= e(fmt_date($l['event_date'])) ?>) —
        <?= (int) $l['adults'] ?> adult<?= (int) $l['adults'] === 1 ? '' : 's' ?>,
        <?= (int) $l['under18'] ?> under-18 (free) — <?= money((int) $l['line_total_cents']) ?></p>
    <?php endforeach; ?>
  </div>
  <h2>Pay with Venmo</h2>
  <?php $vh = trim((string) config()['venmo_handle']); ?>
  <p>Send <strong><?= money((int) $createdOrder['total_cents']) ?></strong> on Venmo
     <?= $vh !== '' ? 'to <strong>' . e($vh) . '</strong>' : 'to the organizer (ask <a href="mailto:' . e(config()['site_email']) . '">' . e(config()['site_email']) . '</a> for the handle)' ?>,
     and put <strong>Order #<?= (int) $createdOrder['id'] ?></strong> in the payment note.
     Your registration stays <span class="badge badge-Pending">Pending</span> until the organizer confirms your Venmo payment.</p>
  <p class="muted">Refunds (30-day policy) are issued directly through Venmo.</p>
  <form class="stack" method="post" action="pay-update.php">
    <?= csrf_field() ?>
    <input type="hidden" name="order_id" value="<?= (int) $createdOrder['id'] ?>">
    <label>Your Venmo handle <input type="text" name="venmo_handle" placeholder="@your-handle" value="<?= e($createdOrder['venmo_handle'] ?? '') ?>"></label>
    <label>Venmo transaction reference / note <input type="text" name="txn_ref" value="<?= e($createdOrder['txn_ref'] ?? '') ?>"></label>
    <div><button class="btn" type="submit">I've paid — save payment info</button></div>
  </form>
  <?php if ($user): ?><p><a href="my-orders.php">See this order under My Orders</a></p>
  <?php else: ?><p class="muted">Tip: <a href="signup.php">create an account</a> with this same email (<?= e($createdOrder['email']) ?>) to view your order anytime under “My Orders”.</p><?php endif; ?>

<?php else: ?>
  <h1 class="page">Register for the reunion</h1>
  <p>Choose guests for each event — you can register for several events in one checkout.
     Adults are charged per event; <strong>guests under 18 are free</strong>.</p>
  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
  <?php if (!$events): ?>
    <div class="notice">No upcoming events are open for registration.</div>
  <?php else: ?>
  <?php $focus = (int) ($_GET['event'] ?? 0); ?>
  <form id="reg-form" method="post" action="register.php">
    <?= csrf_field() ?>
    <?php foreach ($events as $ev): ?>
      <div class="order-box" data-price="<?= (int) $ev['price_cents'] ?>">
        <h3 style="margin-top:0"><?= e($ev['title']) ?></h3>
        <p class="muted"><?= e(fmt_date($ev['event_date'])) ?> · <?= e(fmt_time($ev['start_time'])) ?> – <?= e(fmt_time($ev['end_time'])) ?> ·
           <?= money((int) $ev['price_cents']) ?> per adult · under 18 free</p>
        <div class="guest-row">
          <label>Adults <input class="adults" type="number" name="adults_<?= (int) $ev['id'] ?>" min="0" max="20" value="<?= $focus === (int) $ev['id'] ? 1 : 0 ?>"></label>
          <label>Under 18 (free) <input type="number" name="under18_<?= (int) $ev['id'] ?>" min="0" max="20" value="0"></label>
          <span>Line total: <strong class="line-total">$0.00</strong></span>
        </div>
      </div>
    <?php endforeach; ?>
    <div class="stack">
      <label>Your name <input type="text" name="name" required value="<?= e($user['name'] ?? ($_POST['name'] ?? '')) ?>"></label>
      <label>Your email <input type="email" name="email" required value="<?= e($user['email'] ?? ($_POST['email'] ?? '')) ?>" <?= $user ? 'readonly' : '' ?>></label>
      <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <p class="totals">Total due: <span id="grand-total">$0.00</span> <span class="muted" style="font-weight:400;font-size:.9rem">(pay by Venmo after registering — nothing is charged here)</span></p>
      <div><button class="btn" type="submit">Register</button></div>
    </div>
  </form>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
