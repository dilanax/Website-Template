<?php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

require_once __DIR__ . '/../../config/db.php';

$sessionId = isset($_GET['sessionId']) ? (int)$_GET['sessionId'] : (isset($_GET['orderId']) ? (int)$_GET['orderId'] : 0);

if ($sessionId > 0) {
    // Mark session cancelled in payhere_sessions (No rows in orders table)
    $pdo->prepare("UPDATE payhere_sessions SET status = 'cancelled' WHERE id = ?")->execute([$sessionId]);
}

header("Location: /checkout?cancelled=1");
exit;