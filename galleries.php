<?php
require __DIR__ . '/inc/functions.php';
start_session();
// Galleries are an account perk (see the create-account copy).
if (!current_user() && !is_admin()) {
    header('Location: login.php');
    exit;
}
$pageTitle = 'Galleries — E. O. Smith Reunion';
require __DIR__ . '/inc/header.php';

// Albums are subfolders of assets/gallery/ holding image files.
// To add one: create a folder there and drop JPG/PNG photos in it.
$albums = [];
$gdir = __DIR__ . '/assets/gallery';
if (is_dir($gdir)) {
    foreach (scandir($gdir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..' || !is_dir($gdir . '/' . $entry)) {
            continue;
        }
        $imgs = [];
        foreach (scandir($gdir . '/' . $entry) ?: [] as $f) {
            if (preg_match('/\.(jpe?g|png|gif|webp)$/i', $f)) {
                $imgs[] = $f;
            }
        }
        sort($imgs);
        if ($imgs) {
            $albums[] = [
                'name'  => ucwords(str_replace(['-', '_'], ' ', $entry)),
                'dir'   => $entry,
                'files' => $imgs,
            ];
        }
    }
}
?>
<h1 class="page">Galleries</h1>
<?php if (!$albums): ?>
  <div class="notice">Photos from our past reunions will appear here soon.</div>
<?php else: ?>
  <?php foreach ($albums as $al): ?>
    <h2><?= e($al['name']) ?></h2>
    <div class="gallery-grid">
      <?php foreach ($al['files'] as $f): ?>
        <a href="assets/gallery/<?= e(rawurlencode($al['dir'])) ?>/<?= e(rawurlencode($f)) ?>">
          <img src="assets/gallery/<?= e(rawurlencode($al['dir'])) ?>/<?= e(rawurlencode($f)) ?>" alt="<?= e($al['name']) ?> photo" loading="lazy">
        </a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
