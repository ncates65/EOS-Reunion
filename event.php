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
  <p><strong>When:</strong> <?= e(fmt_date($ev['event_date'])) ?>, <?= e(fmt_time($ev['start_time'])) ?> – <?= e(fmt_time($ev['end_time'])) ?></p>
  <p><strong>Where:</strong> <?= e($ev['venue_name']) ?><br><?= e($ev['venue_address']) ?></p>
  <p><strong>Price:</strong> <?= money((int) $ev['price_cents']) ?> per adult · <span class="free-note">under 18 free</span></p>
  <?php if (!empty($ev['description'])): ?><p><?= nl2br(e($ev['description'])) ?></p><?php endif; ?>
</div>
<?php if (!$isPast): ?>
  <p><a class="btn" href="register.php?event=<?= (int) $ev['id'] ?>">Register for this event</a>
     <a class="btn btn-gold" href="register.php">Register for multiple events</a></p>
<?php endif; ?>
<p><a href="index.php">← All events</a></p>
<?php require __DIR__ . '/inc/footer.php'; ?>
