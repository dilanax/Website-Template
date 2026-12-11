<?php
// PayHere Server Callback (IPN)
header('Content-Type: text/plain; charset=utf-8');

if (file_exists(__DIR__ . '/../../config/db.php')) {
    require_once __DIR__ . '/../../config/db.php';
} elseif (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

require_once __DIR__ . '/payhere_helper.php';

logPayHereEvent("IPN Webhook Hit from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN'), $_POST);

$merchant_id      = trim($_POST['merchant_id'] ?? '');
$order_id         = trim($_POST['order_id'] ?? ''); // This is the payhere_ref (e.g. PH-172883-9482)
$payhere_amount   = trim($_POST['payhere_amount'] ?? '');
$payhere_currency = trim($_POST['payhere_currency'] ?? '');
$status_code      = trim($_POST['status_code'] ?? '');
$md5sig           = trim($_POST['md5sig'] ?? '');
$payment_id       = trim($_POST['payment_id'] ?? ('PAY-' . time()));
$method           = trim($_POST['method'] ?? 'PayHere');

if (empty($merchant_id) || empty($order_id) || empty($md5sig)) {
    logPayHereEvent("IPN FAILED: Missing required POST parameters");
    http_response_code(400);
    exit("Missing parameters");
}

// 1. Fetch Merchant Secret
$gw_stmt = $pdo->prepare("SELECT merchant_secret FROM payment_gateways WHERE gateway_id = 'payhere' LIMIT 1");
$gw_stmt->execute();
$merchant_secret = trim($gw_stmt->fetchColumn() ?: '');

if (empty($merchant_secret)) {
    logPayHereEvent("IPN FAILED: Merchant secret not configured in DB");
    http_response_code(500);
    exit("Gateway not configured");
}

// 2. Verify Checksum Signature as per PayHere documentation
$local_md5sig = strtoupper(
    md5(
        $merchant_id . 
        $order_id . 
        $payhere_amount . 
        $payhere_currency . 
        $status_code . 
        strtoupper(md5($merchant_secret)) 
    ) 
);

logPayHereEvent("Checksum Comparison", [
    'received_md5sig' => $md5sig,
    'local_md5sig'    => $local_md5sig,
    'status_code'     => $status_code
]);

if ($local_md5sig !== $md5sig) {
    logPayHereEvent("IPN FAILED: Checksum Signature mismatch");
    http_response_code(400);
    exit("Invalid Checksum Signature");
}

// 3. Payment SUCCESS (status_code == 2) -> CREATE ORDER NOW!
if ((int)$status_code === 2) {
    $result = finalizePayHerePaidOrder($pdo, $order_id, $payment_id, $method);
    if ($result) {
        logPayHereEvent("IPN SUCCESS: Order created #" . $result['order_number']);
        http_response_code(200);
        exit("OK");
    } else {
        logPayHereEvent("IPN FAILED: finalizePayHerePaidOrder returned false");
        http_response_code(500);
        exit("Order creation failed");
    }
}

// 4. Payment CANCELED or FAILED
if ((int)$status_code === -1 || (int)$status_code === -2) {
    $pdo->prepare("UPDATE payhere_sessions SET status = 'cancelled' WHERE order_reference = ?")->execute([$order_id]);
    logPayHereEvent("IPN: Marked session as cancelled for ref {$order_id}");
    http_response_code(200);
    exit("OK");
}

http_response_code(200);
exit("OK");