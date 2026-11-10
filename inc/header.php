<?php
require_once __DIR__ . '/functions.php';
start_session();
$user = current_user();
$base = $base ?? ''; // '' for public pages, '../' for /admin pages
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'E. O. Smith Reunion') ?></title>
<link rel="stylesheet" href="<?= e($base) ?>assets/style.css">
</head>
<body>
<header class="site-header">
  <div class="wrap header-in">
    <a class="brand" href="<?= e($base) ?>index.php">
      <span class="brand-mark">🐾</span>
      <span>E. O. Smith <strong>Reunion</strong></span>
    </a>
    <nav class="site-nav">
      <a href="<?= e($base) ?>index.php">Events</a>
      <a href="<?= e($base) ?>past.php">Past events</a>
      <a href="<?= e($base) ?>contact.php">Contact</a>
      <?php if ($user): ?>
        <a href="<?= e($base) ?>my-orders.php">My Orders</a>
        <a href="<?= e($base) ?>logout.php">Log out</a>
      <?php else: ?>
        <a href="<?= e($base) ?>login.php">Log in</a>
        <a href="<?= e($base) ?>signup.php">Sign up</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap">
