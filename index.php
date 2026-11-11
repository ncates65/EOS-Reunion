<?php
$pageTitle = 'E. O. Smith Reunion — Upcoming Events';
require __DIR__ . '/inc/header.php';
$events = upcoming_events();
?>
<section class="hero">
  <h1>E. O. Smith Reunion</h1>
  <p>Panthers, come home. Register once for any — or all — of the reunion events below. Guests under 18 are free.</p>
</section>

<?php if (!$events): ?>
  <div class="notice">No upcoming events are scheduled right now. Please check back, or <a href="contact.php">contact the organizer</a>.</div>
<?php else: ?>
  <div class="cards">
    <?php foreach ($events as $ev): ?>
      <article class="card">
        <h3><?= e($ev['title']) ?></h3>
        <div class="when"><?= e(fmt_date($ev['event_date'])) ?><br>
          <?= e(fmt_time($ev['start_time'])) ?> – <?= e(fmt_time($ev['end_time'])) ?></div>
        <p class="where"><?= e($ev['venue_name']) ?><br><?= e($ev['venue_address']) ?></p>
        <?php if (!empty($ev['description'])): ?><p class="desc"><?= e($ev['description']) ?></p><?php endif; ?>
        <div class="price"><?= money((int) $ev['price_cents']) ?> <span class="muted" style="font-size:.85rem">per adult</span></div>
        <div class="free-note">Under 18: free</div>
        <a class="btn" href="event.php?id=<?= (int) $ev['id'] ?>">Details &amp; register</a>
      </article>
    <?php endforeach; ?>
  </div>
  <p><a class="btn btn-gold" href="register.php">Register for events</a></p>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
