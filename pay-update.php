<?php
// Saves the payer's Venmo handle / transaction reference onto an order's
// payment. Allowed for: the logged-in alumnus whose email matches the
// order, or the guest who just placed it in this session. Status stays
// Pending — only an admin can confirm a payment.
require __DIR__ . '/inc/functions.php';
start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
csrf_check();

$orderId = (int) ($_POST['order_id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

$user = current_user();
$ownsByEmail = $user && $order && strcasecmp($user['email'], $order['email']) === 0;
$ownsBySession = $order && (int) ($_SESSION['last_order_id'] ?? 0) === $orderId;

if (!$order || (!$ownsByEmail && !$ownsBySession)) {
    http_response_code(403);
    exit('You can only update payment info for your own order.');
}

$upd = db()->prepare('UPDATE payments SET venmo_handle = ?, txn_ref = ?, updated_at = ? WHERE order_id = ?');
$upd->execute([
    trim($_POST['venmo_handle'] ?? '') ?: null,
    trim($_POST['txn_ref'] ?? '') ?: null,
    date('Y-m-d H:i:s'),
    $orderId,
]);

// Coming from the post-registration pay step, return there so the
// saved state shows in context; from My Orders, return there.
if (($_POST['from'] ?? '') === 'register') {
    header('Location: register.php?done=' . $orderId . '&saved=1');
} else {
    header('Location: my-orders.php?saved=1');
}
exit;
