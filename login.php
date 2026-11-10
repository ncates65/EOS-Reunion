<?php
$pageTitle = 'Log In — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $u = $stmt->fetch();
    if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $u['id'];
        header('Location: my-orders.php');
        exit;
    }
    $error = 'Email or password not recognized.';
}
?>
<h1 class="page">Log in</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post" action="login.php">
  <?= csrf_field() ?>
  <label>Email <input type="email" name="email" required></label>
  <label>Password <input type="password" name="password" required></label>
  <div><button class="btn" type="submit">Log in</button></div>
</form>
<p>No account yet? <a href="signup.php">Sign up</a>.</p>
<?php require __DIR__ . '/inc/footer.php'; ?>
