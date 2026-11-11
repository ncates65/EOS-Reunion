<?php
$pageTitle = 'Contact the Organizer — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
$cfg = config();
$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!honeypot_ok()) {
        $error = 'Message could not be sent.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $msg = trim($_POST['message'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $msg === '') {
            $error = 'Please fill in your name, a valid email, and a message.';
        } else {
            $stmt = db()->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $msg]);
            $sent = true;
        }
    }
}
?>
<h1 class="page">Contact the organizer</h1>
<p>Email us at <a href="mailto:<?= e($cfg['site_email']) ?>"><?= e($cfg['site_email']) ?></a>, or send a message here:</p>
<?php if ($sent): ?>
  <div class="ok-msg">Message sent. The organizer will get back to you.</div>
<?php else: ?>
  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
  <form class="stack" method="post" action="contact.php">
    <?= csrf_field() ?>
    <label>Your name <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
    <label>Your email <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Message <textarea name="message" rows="6" required><?= e($_POST['message'] ?? '') ?></textarea></label>
    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <div><button class="btn" type="submit">Send message</button></div>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
