<?php
// Koko Server-to-Server IPN Webhook Listener
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/koko_helper.php';

$sessionId = $_POST['orderId'] ?? '';
$trnId     = $_POST['trnId'] ?? '';
$status    = strtoupper($_POST['status'] ?? '');
$signature = $_POST['signature'] ?? '';

file_put_contents(__DIR__ . '/koko_ipn_log.txt', date('[Y-m-d H:i:s] ') . json_encode($_POST) . PHP_EOL, FILE_APPEND);

if (empty($sessionId) || empty($status)) {
    http_response_code(400);
    echo "Bad Request";
    exit;
}

if ($status === 'SUCCESS') {
    // Auto-create order from session if not already completed by return.php
    finalizeKokoPaidOrder($pdo, (int)$sessionId, $trnId);
} elseif ($status === 'FAILED' || $status === 'CANCELED') {
    $pdo->prepare("UPDATE payhere_sessions SET status = 'cancelled' WHERE id = ?")->execute([(int)$sessionId]);
}

http_response_code(200);
echo "OK";
exit;