<?php
require __DIR__ . '/inc/functions.php';
start_session();
unset($_SESSION['user_id']);
header('Location: index.php');
exit;
