<?php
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
        <div class="when"><?= e(fmt_date($ev['event_date'])) ?><br>
          <?= e(fmt_time($ev['start_time'])) ?> – <?= e(fmt_time($ev['end_time'])) ?></div>
        <p class="where"><?= e($ev['venue_name']) ?><br><?= e($ev['venue_address']) ?></p>
        <a class="btn btn-small" href="event.php?id=<?= (int) $ev['id'] ?>">Details</a>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
