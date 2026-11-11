<?php
$pageTitle = 'Log In — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
$errorLogin = '';
$errorCreate = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['form'] ?? '') === 'create') {
        if (!honeypot_ok()) {
            $errorCreate = 'Account could not be created.';
        } else {
            [$ok, $res] = create_user_account(
                trim($_POST['name'] ?? ''),
                trim($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
                !empty($_POST['news_optin'])
            );
            if ($ok) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $res;
                header('Location: my-orders.php');
                exit;
            }
            $errorCreate = $res;
        }
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([trim($_POST['email'] ?? '')]);
        $u = $stmt->fetch();
        if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $u['id'];
            header('Location: my-orders.php');
            exit;
        }
        $errorLogin = 'Email or password not recognized.';
    }
}
?>
<h1 class="page">Log in</h1>
<?php if ($errorLogin): ?><div class="error"><?= e($errorLogin) ?></div><?php endif; ?>
<form class="stack" method="post" action="login.php">
  <?= csrf_field() ?>
  <label>Email <input type="email" name="email" required></label>
  <label>Password <input type="password" name="password" required></label>
  <div><button class="btn" type="submit">Log in</button></div>
</form>

<hr style="margin:32px 0">
<h2 id="create" class="confirm-head">Create an account</h2>
<p>No account? Create one here by adding a password and you'll be able to access your orders,
   see past events, visit the gallery, and (optionally) get news about future events!</p>
<?php if ($errorCreate): ?><div class="error"><?= e($errorCreate) ?></div><?php endif; ?>
<form class="stack" method="post" action="login.php#create">
  <?= csrf_field() ?>
  <input type="hidden" name="form" value="create">
  <label>Full name <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Email <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Password (8+ characters) <input type="password" name="password" required></label>
  <label style="font-weight:400"><span><input type="checkbox" name="news_optin" value="1" style="width:auto"> Email me news about future events</span></label>
  <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <div><button class="btn" type="submit">Create account</button></div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
