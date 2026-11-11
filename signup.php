<?php
// Sign-up now lives on the Log In page (there is no separate Sign Up
// page). Keep this endpoint for old links/bookmarks: GET goes to the
// create-account section; POST is handled by the same shared routine.
require __DIR__ . '/inc/functions.php';
start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!honeypot_ok()) {
        header('Location: login.php#create');
        exit;
    }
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
    header('Location: login.php#create');
    exit;
}

header('Location: login.php#create');
exit;
