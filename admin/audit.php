<?php
$base = '../';
$pageTitle = 'Admin: Audit Log — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
require_admin();
require __DIR__ . '/inc/admin-nav.php';
$rows = db()->query('SELECT * FROM audit_log ORDER BY id DESC LIMIT 200')->fetchAll();
?>
<h1 class="page">Audit log</h1>
<p class="muted">Every admin correction: who changed what, from what to what, when, and why.</p>
<div class="table-scroll"><table>
  <tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Field</th><th>From → To</th><th>Reason</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['created_at']) ?></td>
      <td><?= e($r['actor']) ?></td>
      <td><?= e($r['action']) ?></td>
      <td><?= e($r['entity']) ?> #<?= (int) $r['entity_id'] ?></td>
      <td><?= e($r['field_name']) ?></td>
      <td><?= e($r['old_value'] ?? '—') ?> → <?= e($r['new_value'] ?? '—') ?></td>
      <td><?= e($r['reason'] ?? '') ?></td>
    </tr>
  <?php endforeach; ?>
</table></div>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
