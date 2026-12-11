<?php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

$db_path = __DIR__ . '/../../config/db.php';
if (file_exists($db_path)) { require_once $db_path; }

$orderId = isset($_GET['orderId']) ? (int)$_GET['orderId'] : (isset($_GET['x_order_id']) ? (int)$_GET['x_order_id'] : 0);

if ($orderId > 0 && isset($pdo)) {
    $pdo->prepare("UPDATE `payhere_sessions` SET `status` = 'cancelled' WHERE `id` = ?")->execute([$orderId]);
}

header("Location: /checkout?cancelled=1");
exit;