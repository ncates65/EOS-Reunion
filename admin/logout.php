<?php
require dirname(__DIR__) . '/inc/functions.php';
start_session();
unset($_SESSION['admin_id'], $_SESSION['admin_name']);
header('Location: login.php');
exit;
