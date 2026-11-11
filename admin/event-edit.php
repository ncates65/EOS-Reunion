<?php
$base = '../';
$pageTitle = 'Admin: Edit Event — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
require_admin();
require __DIR__ . '/inc/admin-nav.php';
$pdo = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$ev = $id ? get_event($id) : null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'title'         => trim($_POST['title'] ?? ''),
        'event_date'    => trim($_POST['event_date'] ?? ''),
        'start_time'    => trim($_POST['start_time'] ?? ''),
        'end_time'      => trim($_POST['end_time'] ?? ''),
        'price_cents'   => (int) round(((float) ($_POST['price'] ?? 0)) * 100),
        'venue_name'    => trim($_POST['venue_name'] ?? ''),
        'venue_address' => trim($_POST['venue_address'] ?? ''),
        'description'   => trim($_POST['description'] ?? ''),
    ];
    if ($data['title'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['event_date'])) {
        $error = 'Title and a valid date are required.';
    } elseif ($ev) {
        // Update, auditing every changed field (old -> new).
        $sets = [];
        $args = [];
        foreach ($data as $field => $value) {
            if ((string) $ev[$field] !== (string) $value) {
                audit(admin_name(), 'event_edit', 'events', $id, $field,
                      (string) $ev[$field], (string) $value);
            }
            $sets[] = "$field = ?";
            $args[] = $value;
        }
        $args[] = date('Y-m-d H:i:s');
        $args[] = $id;
        $pdo->prepare('UPDATE events SET ' . implode(', ', $sets) . ', updated_at = ? WHERE id = ?')
            ->execute($args);
        header('Location: events.php');
        exit;
    } else {
        $pdo->prepare('INSERT INTO events (title, event_date, start_time, end_time, price_cents, venue_name, venue_address, description)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute(array_values($data));
        $newId = (int) $pdo->lastInsertId();
        audit(admin_name(), 'event_create', 'events', $newId, 'title', null, $data['title']);
        header('Location: events.php');
        exit;
    }
    if ($error) { $ev = array_merge($ev ?? [], $data, ['id' => $id]); }
}
?>
<h1 class="page"><?= $ev ? 'Edit event' : 'New event' ?></h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($ev['id'] ?? 0) ?>">
  <label>Title <input type="text" name="title" required value="<?= e($ev['title'] ?? '') ?>"></label>
  <label>Date <input type="date" name="event_date" required value="<?= e($ev['event_date'] ?? '') ?>"></label>
  <label>Start time <input type="time" name="start_time" required value="<?= e(isset($ev['start_time']) ? substr($ev['start_time'], 0, 5) : '') ?>"></label>
  <label>End time <input type="time" name="end_time" required value="<?= e(isset($ev['end_time']) ? substr($ev['end_time'], 0, 5) : '') ?>"></label>
  <label>Adult price (USD; under-18 is always free) <input type="number" name="price" step="0.01" min="0" required value="<?= e(isset($ev['price_cents']) ? number_format($ev['price_cents'] / 100, 2, '.', '') : '') ?>"></label>
  <label>Venue name <input type="text" name="venue_name" value="<?= e($ev['venue_name'] ?? 'TBD') ?>"></label>
  <label>Venue address <input type="text" name="venue_address" value="<?= e($ev['venue_address'] ?? '') ?>"></label>
  <label>Description <textarea name="description" rows="4"><?= e($ev['description'] ?? '') ?></textarea></label>
  <div><button class="btn" type="submit">Save event</button> <a href="events.php">Cancel</a></div>
</form>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
