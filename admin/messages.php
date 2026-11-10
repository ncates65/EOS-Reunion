<?php
$base = '../';
$pageTitle = 'Admin: Messages — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
require_admin();
require __DIR__ . '/inc/admin-nav.php';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    csrf_check();
    $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')
        ->execute([(int) $_POST['mark_read']]);
    header('Location: messages.php');
    exit;
}
$msgs = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
?>
<h1 class="page">Contact messages</h1>
<?php if (!$msgs): ?><p class="muted">No messages yet.</p><?php endif; ?>
<?php foreach ($msgs as $m): ?>
  <div class="order-box">
    <p><strong><?= e($m['name']) ?></strong> &lt;<?= e($m['email']) ?>&gt; · <?= e(date('F j, Y g:i A', strtotime($m['created_at']))) ?>
       <?= (int) $m['is_read'] === 0 ? ' · <span class="badge badge-Pending">Unread</span>' : '' ?></p>
    <p><?= nl2br(e($m['message'])) ?></p>
    <?php if ((int) $m['is_read'] === 0): ?>
      <form method="post"><?= csrf_field() ?><button class="btn btn-small" name="mark_read" value="<?= (int) $m['id'] ?>">Mark read</button></form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
