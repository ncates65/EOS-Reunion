<?php
$pageTitle = 'Register — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';

$events = upcoming_events();
$user = current_user();
$error = '';
$createdOrder = null;
$justCreatedAccount = false;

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
        $justCreatedAccount = (int) ($_SESSION['acct_created_order'] ?? 0) === (int) $o['id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$createdOrder) {
    csrf_check();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($user) { $name = $name ?: $user['name']; $email = $user['email']; }
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $newsOptin = !empty($_POST['news_optin']);

    $lines = [];
    $total = 0;
    $guestError = '';
    foreach ($events as $ev) {
        $adults  = max(0, (int) ($_POST['adults_'  . $ev['id']] ?? 0));
        $under18 = max(0, (int) ($_POST['under18_' . $ev['id']] ?? 0));
        if ($under18 > 0 && $adults === 0) {
            $guestError = 'Under-18 guests need at least one adult with them — please add an adult for "' . $ev['title'] . '".';
        }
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
    } elseif ($guestError !== '') {
        $error = $guestError;
    } elseif (!$lines) {
        $error = 'Please add at least one guest to at least one event.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $accountError = '';
        $newUserId = null;
        if (!$user && $newPassword !== '') {
            [$ok, $res] = create_user_account($name, $email, $newPassword, $newsOptin);
            if ($ok) {
                $newUserId = $res;
            } else {
                $accountError = $res;
            }
        }
        if ($accountError !== '') {
            $pdo->rollBack();
            $error = $accountError;
        } else {
            $stmt = $pdo->prepare('INSERT INTO orders (user_id, name, email, total_cents) VALUES (?, ?, ?, ?)');
            $stmt->execute([$newUserId ?? ($user['id'] ?? null), $name, $email, $total]);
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
            if ($newUserId !== null) {
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['acct_created_order'] = $orderId;
            }
            header('Location: register.php?done=' . $orderId);
            exit;
        }
    }
}
?>

<?php if ($createdOrder): ?>
  <?php
    $savedInfo = isset($_GET['saved']) || !empty($createdOrder['venmo_handle']);
    $vh = trim((string) config()['venmo_handle']);
    $qrFile = __DIR__ . '/assets/ncates360_QR.png';
  ?>
  <h2 class="confirm-head">You <?= $justCreatedAccount ? 'have created an account and ' : '' ?>are registered for:</h2>
  <div class="order-box">
    <?php foreach ($createdOrder['lines'] as $l): ?>
      <p><strong><?= e($l['title']) ?></strong> (<?= e(fmt_date($l['event_date'])) ?>) —
        <?= (int) $l['adults'] ?> adult<?= (int) $l['adults'] === 1 ? '' : 's' ?>,
        <?= (int) $l['under18'] ?> under-18 (free) — <?= money((int) $l['line_total_cents']) ?></p>
    <?php endforeach; ?>
  </div>
  <div class="notice"><strong>Order #<?= (int) $createdOrder['id'] ?></strong> — total due: <strong><?= money((int) $createdOrder['total_cents']) ?></strong></div>

  <h1 class="page">2. Pay with Venmo</h1>
  <p class="muted"><a id="venmo-download" href="https://venmo.com/">Download Venmo</a></p>
  <p>Send <strong><?= money((int) $createdOrder['total_cents']) ?></strong> via Venmo
     <?= $vh !== '' ? 'to <strong>' . e($vh) . '</strong>' : 'to us (ask <a href="mailto:' . e(config()['site_email']) . '">' . e(config()['site_email']) . '</a> for the handle)' ?>,
     and please put '<strong>Order #<?= (int) $createdOrder['id'] ?></strong>' in the payment note.</p>
  <?php if (is_file($qrFile)): ?>
    <img class="venmo-qr" src="assets/ncates360_QR.png" alt="Venmo QR code for <?= e($vh) ?>">
  <?php endif; ?>
  <p>Your registration stays 'Pending' until we confirm your Venmo payment, normally within three days.</p>
  <p>Full refunds are issued via Venmo up to 30 days before an event.</p>

  <?php if ($savedInfo): ?>
    <div class="ok-msg">Payment info saved.</div>
    <form class="stack">
      <label>Your Venmo handle: <input type="text" value="<?= e($createdOrder['venmo_handle'] ?? '') ?>" disabled></label>
      <label>Venmo payment note: <input type="text" value="<?= e($createdOrder['txn_ref'] ?? '') ?>" disabled></label>
      <div><button class="btn" type="button" disabled>Saved ✓ — we're checking Venmo</button></div>
    </form>
    <p class="muted">This tells us which Venmo payment matches your order, so we can confirm it.</p>
    <?php if (current_user()): ?>
      <p><a href="my-orders.php">See this order under My Orders</a></p>
    <?php else: ?>
      <div class="notice">Tip: create an account with this same email (<?= e($createdOrder['email']) ?>) to view your order anytime under “My Orders”. <a href="login.php#create">Create one here</a>.</div>
    <?php endif; ?>
  <?php else: ?>
    <form class="stack" method="post" action="pay-update.php">
      <?= csrf_field() ?>
      <input type="hidden" name="from" value="register">
      <input type="hidden" name="order_id" value="<?= (int) $createdOrder['id'] ?>">
      <label>Your Venmo handle: <input type="text" name="venmo_handle" placeholder="@your-handle" value="<?= e($createdOrder['venmo_handle'] ?? '') ?>"></label>
      <label>Venmo payment note: <input type="text" name="txn_ref" value="<?= e(($createdOrder['txn_ref'] ?? '') !== '' ? $createdOrder['txn_ref'] : 'Order #' . (int) $createdOrder['id']) ?>"></label>
      <div><button class="btn" type="submit">I've just paid — save payment info</button></div>
    </form>
    <p class="muted">This tells us which Venmo payment matches your order, so we can confirm it.</p>
    <?php if (current_user()): ?><p><a href="my-orders.php">See this order under My Orders</a></p><?php endif; ?>
  <?php endif; ?>

<?php else: ?>
  <h1 class="page">1. Register for events</h1>
  <p>Choose guests for each event — you can register for several events in one checkout.
     Adults are charged per event; <strong>guests under 18 are free</strong>.</p>
  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
  <div class="error" id="reg-client-error" style="display:none"></div>
  <?php if (!$events): ?>
    <div class="notice">No upcoming events are open for registration.</div>
  <?php else: ?>
  <?php
    $focus = (int) ($_GET['event'] ?? 0);
    $badges = $user ? event_badges_for_email($user['email']) : [];
  ?>
  <form id="reg-form" method="post" action="register.php">
    <?= csrf_field() ?>
    <?php foreach ($events as $ev): ?>
      <div class="order-box" data-price="<?= (int) $ev['price_cents'] ?>">
        <h3 style="margin-top:0"><?= e($ev['title']) ?>
          <?php if (isset($badges[(int) $ev['id']])): ?>
            <span class="badge <?= $badges[(int) $ev['id']] === 'Paid' ? 'badge-Paid' : 'badge-Payment-Pending' ?>"><?= e($badges[(int) $ev['id']]) ?></span>
          <?php endif; ?>
        </h3>
        <p class="muted"><?= e(when_line($ev)) ?> · <?= money((int) $ev['price_cents']) ?> per adult · under 18 free</p>
        <div class="guest-row">
          <label>Adults <input class="adults" type="number" name="adults_<?= (int) $ev['id'] ?>" min="0" max="20" value="<?= $focus === (int) $ev['id'] ? 1 : 0 ?>"></label>
          <label>Under 18 (free) <input class="under18" type="number" name="under18_<?= (int) $ev['id'] ?>" min="0" max="20" value="0"></label>
          <span>Line total: <strong class="line-total">$0.00</strong></span>
        </div>
      </div>
    <?php endforeach; ?>
    <div class="stack">
      <label>Your name <input type="text" name="name" required value="<?= e($user['name'] ?? ($_POST['name'] ?? '')) ?>"></label>
      <label>Your email <input type="email" name="email" required value="<?= e($user['email'] ?? ($_POST['email'] ?? '')) ?>" <?= $user ? 'readonly' : '' ?>></label>
      <?php if (!$user): ?>
        <div class="order-box" style="margin:0">
          <p style="margin-top:0">Optionally, you can create an account here by adding a password. You'll be able to access your orders, see past events, visit the gallery, and (optionally) get news about future events.</p>
          <label>Password (8+ characters) <input type="password" id="new-password" name="new_password" autocomplete="new-password"></label>
          <label style="font-weight:400"><span><input type="checkbox" name="news_optin" value="1" style="width:auto"> Email me news about future events</span></label>
        </div>
      <?php endif; ?>
      <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <p class="totals">Total due: <span id="grand-total">$0.00</span> <span class="muted" style="font-weight:400;font-size:.9rem">(pay by Venmo after registering — nothing is charged here)</span></p>
      <div><button class="btn" type="submit" id="reg-submit">Register</button></div>
    </div>
  </form>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
