<?php
$pageTitle = 'Privacy Policy — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
?>
<h1 class="page">Privacy Policy</h1>
<p class="muted">Last updated: <?= date('F Y') ?></p>
<p>This site is run by the E. O. Smith Reunion Committee to organize reunion events. This page explains, in plain language, what information we collect and why.</p>
<h2>What we collect</h2>
<ul>
  <li><strong>Registration details:</strong> your name, email address, and how many guests (adults and under-18) you register for each event.</li>
  <li><strong>Account details:</strong> if you create an account, your name, email, and a securely hashed password — plus whether you asked to receive news about future events.</li>
  <li><strong>Payment-matching details:</strong> the Venmo handle and payment note you give us after paying. These are used <em>only</em> to match your Venmo payment to your order so we can confirm it.</li>
  <li><strong>Messages:</strong> anything you send us through the contact form.</li>
</ul>
<h2>What we never collect</h2>
<p>We never ask for or store credit card or bank account numbers, and never your Venmo password. Payments happen entirely inside Venmo, under <a href="https://venmo.com/legal/us-privacy-policy/">Venmo's own privacy policy</a>.</p>
<h2>How we use it</h2>
<ul>
  <li>To run the reunion: headcounts, event planning, and confirming payments.</li>
  <li>To reply to messages you send us.</li>
  <li>If you opted in, to email you news about future events. (Email sending is not yet active on this site.)</li>
</ul>
<p>We do not sell your information, and we do not share it with anyone outside the reunion committee. Access to the site's records is limited to committee administrators.</p>
<h2>Cookies</h2>
<p>This site uses a single session cookie so you can stay logged in. We do not use advertising or tracking cookies.</p>
<h2>Keeping and deleting your information</h2>
<p>We keep registration and payment-matching records for reunion planning and basic bookkeeping. If you'd like your information corrected or deleted, email us at
<a href="mailto:<?= e(config()['site_email']) ?>"><?= e(config()['site_email']) ?></a> and we'll take care of it.</p>
<?php require __DIR__ . '/inc/footer.php'; ?>
