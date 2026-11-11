<?php
$pageTitle = 'Accessibility — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';
?>
<h1 class="page">Accessibility</h1>
<p>We want everyone in the E. O. Smith community to be able to use this site, and we work to keep it accessible.</p>
<h2>What we've done</h2>
<ul>
  <li>Simple, semantic pages that work with screen readers and keyboard navigation.</li>
  <li>A mobile-friendly, responsive layout that adapts to phones, tablets, and computers.</li>
  <li>Color combinations chosen for readable contrast, and text that can be enlarged with standard browser zoom.</li>
  <li>Forms with clear labels, and a menu that can be opened from the keyboard on mobile.</li>
</ul>
<h2>Known limitations</h2>
<p>This is a small volunteer-run site. Some older photos in the galleries may not yet have detailed descriptions, and documents or images we receive from third parties may vary in accessibility. We fix issues as we find them.</p>
<h2>Need help?</h2>
<p>If any part of this site is hard for you to use — or you'd like reunion information in a different format — email us at
<a href="mailto:<?= e(config()['site_email']) ?>"><?= e(config()['site_email']) ?></a> and we'll help, normally within three days.</p>
<?php require __DIR__ . '/inc/footer.php'; ?>
