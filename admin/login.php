<?php
$base = '../';
$pageTitle = 'Admin Log In — E. O. Smith Reunion';
require dirname(__DIR__) . '/inc/header.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $stmt = db()->prepare('SELECT * FROM admins WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $a = $stmt->fetch();
    if ($a && password_verify((string) ($_POST['password'] ?? ''), $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $a['id'];
        $_SESSION['admin_name'] = $a['username'];
        header('Location: index.php');
        exit;
    }
    $error = 'Username or password not recognized.';
}
?>
<h1 class="page">Admin log in</h1>
<p class="muted">Organizer access only. Admin accounts are created with <code>tools/create-admin.php</code> — there is no default password.</p>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post" action="login.php">
  <?= csrf_field() ?>
  <label>Username <input type="text" name="username" required autocomplete="username"></label>
  <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
  <div><button class="btn" type="submit">Log in</button></div>
</form>
<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
