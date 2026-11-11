<?php
$base = '../';
$pageTitle = 'Admin: Events — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
require_admin();
require __DIR__ . '/inc/admin-nav.php';
$pdo = db();

// --- archive / unarchive (POST, audited) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_archive'])) {
    csrf_check();
    $ev = get_event((int) $_POST['toggle_archive']);
    if ($ev) {
        $new = (int) $ev['is_archived'] === 1 ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE events SET is_archived = ?, updated_at = ? WHERE id = ?');
        $stmt->execute([$new, date('Y-m-d H:i:s'), $ev['id']]);
        audit(admin_name(), $new ? 'event_archive' : 'event_unarchive', 'events',
              (int) $ev['id'], 'is_archived', (string) $ev['is_archived'], (string) $new);
    }
    header('Location: events.php');
    exit;
}

$events = $pdo->query('SELECT * FROM events ORDER BY event_date')->fetchAll();
$today = date('Y-m-d');
?>
<h1 class="page">Events</h1>
<p><a class="btn" href="event-edit.php">+ New event</a></p>
<div class="table-scroll"><table>
  <tr><th>Event</th><th>Date</th><th>Adult price</th><th>Status</th><th></th></tr>
  <?php foreach ($events as $ev): ?>
    <?php $status = (int) $ev['is_archived'] === 1 ? 'Archived' : ($ev['event_date'] < $today ? 'Past' : 'Upcoming'); ?>
    <tr>
      <td><strong><?= e($ev['title']) ?></strong><br><span class="muted"><?= e($ev['venue_name']) ?> · <?= e($ev['venue_address']) ?></span></td>
      <td><?= e(fmt_date($ev['event_date'])) ?><br><?= e(fmt_time($ev['start_time'])) ?> – <?= e(fmt_time($ev['end_time'])) ?></td>
      <td><?= money((int) $ev['price_cents']) ?></td>
      <td><span class="badge"><?= $status ?></span></td>
      <td>
        <a class="btn btn-small" href="event-edit.php?id=<?= (int) $ev['id'] ?>">Edit</a>
        <a class="btn btn-small" href="../event.php?id=<?= (int) $ev['id'] ?>">View</a>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <button class="btn btn-small <?= (int) $ev['is_archived'] === 1 ? 'btn-gold' : 'btn-danger' ?>" name="toggle_archive" value="<?= (int) $ev['id'] ?>">
            <?= (int) $ev['is_archived'] === 1 ? 'Unarchive' : 'Archive' ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
<p class="muted">Past events leave the upcoming list automatically and appear under Past events. Archiving hides an event from the public site entirely; its orders and payments stay in the <a href="archive.php">Archive</a>.</p>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
