<?php
require __DIR__ . '/inc/functions.php';
$id = (int) ($_GET['id'] ?? 0);
$ev = $id ? get_event($id) : null;
// Archived events are not public. Past events keep a detail page (reached
// from past.php) but cannot be registered for.
if (!$ev || (int) $ev['is_archived'] === 1) {
    http_response_code(404);
    $pageTitle = 'Event not found';
    require __DIR__ . '/inc/header.php';
    echo '<h1 class="page">Event not found</h1><p>That event is not available. <a href="index.php">See upcoming events</a>.</p>';
    require __DIR__ . '/inc/footer.php';
    exit;
}
$isPast = $ev['event_date'] < date('Y-m-d');
$pageTitle = $ev['title'] . ' — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
?>
<h1 class="page"><?= e($ev['title']) ?></h1>
<?php if ($isPast): ?><div class="notice">This event has already taken place.</div><?php endif; ?>
<div class="order-box">
  <p><strong>When:</strong> <?= e(when_line($ev)) ?></p>
  <p><strong>Where:</strong> <?= e(venue_display($ev)) ?></p>
  <p><strong>Price:</strong> <?= money((int) $ev['price_cents']) ?> per adult · <span class="free-note">under 18 free</span></p>
  <?php if (!empty($ev['description'])): ?><p><?= nl2br(e($ev['description'])) ?></p><?php endif; ?>
</div>
<div class="detail-nav">
  <a href="index.php">&lt;-- All Events</a>
  <?php if (!$isPast): ?><a href="register.php">Registration Page --&gt;</a><?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
