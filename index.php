<?php
$pageTitle = 'E. O. Smith Reunion — Upcoming Events';
require __DIR__ . '/inc/header.php';
$events = upcoming_events();
?>
<section class="hero">
  <h1>Panthers, come home!</h1>
  <p>Explore upcoming reunion events and then:</p>
  <ul class="steps">
    <li><strong>Step 1:</strong> Register (optionally, create an account)</li>
    <li><strong>Step 2:</strong> Pay with Venmo</li>
  </ul>
</section>

<?php if (!$events): ?>
  <div class="notice">No upcoming events are scheduled right now. Please check back, or <a href="contact.php">contact us</a>.</div>
<?php else: ?>
  <div class="cards">
    <?php foreach ($events as $ev): ?>
      <article class="card">
        <h3><?= e($ev['title']) ?></h3>
        <div class="when"><?= e(when_line($ev)) ?></div>
        <p class="where"><?= e(venue_display($ev)) ?></p>
        <?php if (!empty($ev['description'])): ?><p class="desc"><?= e($ev['description']) ?></p><?php endif; ?>
        <div class="price"><?= money((int) $ev['price_cents']) ?> <span class="muted" style="font-size:.85rem">per adult</span></div>
        <a class="btn" href="event.php?id=<?= (int) $ev['id'] ?>">Details</a>
      </article>
    <?php endforeach; ?>
  </div>
  <p><a class="btn btn-gold" href="register.php">Register for events</a></p>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
