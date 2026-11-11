<?php
$pageTitle = 'Create an Account — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = (string) ($_POST['password'] ?? '');
    if (!honeypot_ok()) {
        $error = 'Account could not be created.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter your name and a valid email.';
    } elseif (strlen($pass) < 8) {
        $error = 'Please choose a password of at least 8 characters.';
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with that email already exists — try logging in.';
        } else {
            // Email verification: a token is generated and stored, but mail
            // is NOT configured on this site yet (see README "what's not
            // live"), so accounts are activated immediately.
            // TODO: when SMTP is configured, email the verification link
            // and set is_verified only after the link is clicked.
            $token = bin2hex(random_bytes(16));
            $ins = db()->prepare(
                'INSERT INTO users (name, email, password_hash, verify_token, is_verified)
                 VALUES (?, ?, ?, ?, 1)'
            );
            $ins->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $token]);
            $_SESSION['user_id'] = (int) db()->lastInsertId();
            header('Location: my-orders.php');
            exit;
        }
    }
}
?>
<h1 class="page">Create an alumni account</h1>
<p class="muted">An account lets you view your reunion orders. Use the same email you registered for events with.</p>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post" action="signup.php">
  <?= csrf_field() ?>
  <label>Full name <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Email <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Password (8+ characters) <input type="password" name="password" required></label>
  <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <div><button class="btn" type="submit">Create account</button></div>
</form>
<p>Already have an account? <a href="login.php">Log in</a>.</p>
<?php require __DIR__ . '/inc/footer.php'; ?>
