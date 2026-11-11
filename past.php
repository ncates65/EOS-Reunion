<?php
require __DIR__ . '/inc/functions.php';
start_session();
// Past events are an account perk (see the create-account copy).
if (!current_user() && !is_admin()) {
    header('Location: login.php');
    exit;
}
$pageTitle = 'Past Events — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
$events = past_events();
?>
<h1 class="page">Past events</h1>
<?php if (!$events): ?>
  <p class="muted">No past events to show yet.</p>
<?php else: ?>
  <div class="cards">
    <?php foreach ($events as $ev): ?>
      <article class="card">
        <h3><?= e($ev['title']) ?></h3>
        <div class="when"><?= e(when_line($ev)) ?></div>
        <p class="where"><?= e(venue_display($ev)) ?></p>
        <?php if (!empty($ev['description'])): ?><p class="desc"><?= e($ev['description']) ?></p><?php endif; ?>
        <div class="price"><?= money((int) $ev['price_cents']) ?> <span class="muted" style="font-size:.85rem">per adult</span></div>
        <a class="btn btn-small" href="event.php?id=<?= (int) $ev['id'] ?>">Details</a>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
