<?php
require_once __DIR__ . '/functions.php';
start_session();
$user = current_user();
$admin = is_admin();
$base = $base ?? ''; // '' for public pages, '../' for /admin pages
$logoFile = dirname(__DIR__) . '/assets/EOS-logo.png';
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
      <?php if (is_file($logoFile)): ?>
        <img class="brand-logo" src="<?= e($base) ?>assets/EOS-logo.png" alt="E. O. Smith Panthers logo">
      <?php else: ?>
        <span class="brand-mark">🐾</span>
      <?php endif; ?>
      <span class="brand-name">E. O. Smith <strong>Reunion</strong></span>
    </a>
    <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="site-nav">☰</button>
    <nav class="site-nav" id="site-nav">
      <a href="<?= e($base) ?>index.php">Events</a>
      <a href="<?= e($base) ?>register.php">Register</a>
      <?php if ($user || $admin): ?>
        <a href="<?= e($base) ?>my-orders.php">My Orders</a>
        <a href="<?= e($base) ?>past.php">Past Events</a>
        <a href="<?= e($base) ?>galleries.php">Galleries</a>
      <?php endif; ?>
      <a href="<?= e($base) ?>contact.php">Contact</a>
      <?php if ($admin): ?>
        <a href="<?= e($base) ?>admin/index.php">Admin</a>
      <?php endif; ?>
      <?php if ($user): ?>
        <a href="<?= e($base) ?>logout.php">Log Out</a>
      <?php elseif ($admin): ?>
        <a href="<?= e($base) ?>admin/logout.php">Log Out</a>
      <?php else: ?>
        <a href="<?= e($base) ?>login.php">Log In</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap">
