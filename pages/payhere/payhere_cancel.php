<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists(__DIR__ . '/../../config/db.php')) {
    require_once __DIR__ . '/../../config/db.php';
} elseif (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

$order_reference = trim($_GET['order_id'] ?? ($_SESSION['pending_payhere_ref'] ?? ''));

if (!empty($order_reference)) {
    try {
        $pdo->prepare("UPDATE payhere_sessions SET status = 'cancelled' WHERE order_reference = ? AND status = 'pending'")
            ->execute([$order_reference]);
    } catch (Exception $e) {}
}

// Cart is preserved!
if (!empty($_SESSION['cart_backup'])) {
    $_SESSION['cart'] = $_SESSION['cart_backup'];
    unset($_SESSION['cart_backup']);
}
unset($_SESSION['pending_payhere_ref']);

$_SESSION['swal_msg']  = "Payment was cancelled. No order was placed and your card was not charged.";
$_SESSION['swal_type'] = "info";

header("Location: /checkout?cancelled=1");
exit;