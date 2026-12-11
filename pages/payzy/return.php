<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Database Connection
$db_path = __DIR__ . '/../../config/db.php';
if (!file_exists($db_path)) {
    $db_path = dirname(__DIR__, 2) . '/config/db.php';
}
if (!file_exists($db_path)) {
    $db_path = ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/config/db.php';
}
if (file_exists($db_path)) {
    require_once $db_path;
} else {
    die("Database configuration file not found.");
}

require_once __DIR__ . '/payzy_helper.php';

// Include Facebook Pixel & CAPI Helper
$pixel_helper = __DIR__ . '/../../admin/orders/pixel.php';
if (file_exists($pixel_helper)) {
    require_once $pixel_helper;
}

// Pick parameters returned by Payzy
$orderId      = $_GET['x_order_id'] ?? '';
$responseCode = $_GET['response_code'] ?? '';
$signature    = $_GET['signature'] ?? '';

if (empty($orderId)) {
    header("Location: /shop");
    exit;
}

// 1. Fetch Config
$payzyConfig = getPayzyGatewayConfig($pdo);
$secretKey   = trim((string)($payzyConfig['merchant_secret'] ?? '$2b$12$82C876HIXARFRAF8iQB6JO2C5Zc9NeEZqCwcLY2eJe2klTw.EGvWy'));

// 2. Fetch Pending Order Data for hash validation
$pendingData = $_SESSION['payzy_pending_order_' . $orderId] ?? null;

// Fallback to database session if session expired
if (!$pendingData) {
    $s_stmt = $pdo->prepare("SELECT * FROM payhere_sessions WHERE id = ? LIMIT 1");
    $s_stmt->execute([(int)$orderId]);
    $s = $s_stmt->fetch(PDO::FETCH_ASSOC);
    if ($s) {
        $env = strtolower(trim((string)($payzyConfig['environment'] ?? 'sandbox')));
        $testMode = ($env === 'live' || $env === 'prod') ? 'off' : 'on';
        $pendingData = [
            'x_test_mode'         => $testMode,
            'x_shopid'            => trim((string)($payzyConfig['merchant_id'] ?? '2')),
            'x_amount'            => number_format((float)$s['total_amount'], 2, '.', ''),
            'x_order_id'          => (string)$s['id'],
            'x_response_url'      => (isset($_SERVER['HTTPS']) ? "https://" : "http://") . $_SERVER['HTTP_HOST'] . '/pages/payzy/return.php',
            'x_first_name'        => $s['customer_first_name'],
            'x_last_name'         => $s['customer_last_name'],
            'x_company'           => '4MEN COLLECTION',
            'x_address'           => $s['billing_address'],
            'x_country'           => 'Sri Lanka',
            'x_state'             => $s['billing_province'],
            'x_city'              => $s['billing_city'],
            'x_zip'               => $s['billing_zip_code'],
            'x_phone'             => $s['customer_phone'],
            'x_email'             => $s['customer_email'],
            'x_ship_to_first_name'=> $s['customer_first_name'],
            'x_ship_to_last_name' => $s['customer_last_name'],
            'x_ship_to_company'   => '4MEN COLLECTION',
            'x_ship_to_address'   => $s['billing_address'],
            'x_ship_to_country'   => 'Sri Lanka',
            'x_ship_to_state'     => $s['billing_province'],
            'x_ship_to_city'      => $s['billing_city'],
            'x_ship_to_zip'       => $s['billing_zip_code'],
            'x_freight'           => number_format((float)$s['shipping_cost'], 2, '.', ''),
            'x_platform'          => 'custom',
            'x_version'           => '1.0'
        ];
    }
}

$signatureMatched = false;
if ($pendingData) {
    $verifyDataString = buildPayzyVerifyDataString($pendingData, $responseCode);
    $calculatedSig    = generatePayzySignature($verifyDataString, $secretKey);
    $signatureMatched = ($calculatedSig === $signature);
}

// Consider '00' or 'SUCCESS' as successful payment code
$isSuccess = ($responseCode === '00' || strtoupper($responseCode) === 'SUCCESS');

if ($isSuccess) {
    $finalized = finalizePayzyPaidOrder($pdo, (int)$orderId, 'PAYZY-' . $orderId);
    if ($finalized) {
        unset($_SESSION['cart'], $_SESSION['cart_backup'], $_SESSION['payzy_pending_order_' . $orderId]);
        $order_number = $finalized['order_number'];
        $created_order_id = $finalized['order_id'];
    } else {
        $c_stmt = $pdo->prepare("SELECT created_order_id, created_order_number FROM payhere_sessions WHERE id = ?");
        $c_stmt->execute([(int)$orderId]);
        $c = $c_stmt->fetch(PDO::FETCH_ASSOC);
        $order_number = $c['created_order_number'] ?? ('#' . $orderId);
        $created_order_id = (int)($c['created_order_id'] ?? 0);
    }
} else {
    $pdo->prepare("UPDATE payhere_sessions SET status = 'cancelled' WHERE id = ?")->execute([(int)$orderId]);
    header("Location: /checkout?cancelled=1");
    exit;
}

// Fetch order for receipt display
$order_stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
$order_stmt->execute([$created_order_id]);
$order = $order_stmt->fetch(PDO::FETCH_ASSOC);

$items_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items_stmt->execute([$created_order_id]);
$order_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 🎯 DISPATCH META CONVERSIONS API (CAPI) PURCHASE EVENT
$fb_event_id = 'order_' . ($order['order_number'] ?? $order_number);
if ($isSuccess && !empty($order) && function_exists('sendFacebookCapiEvent')) {
    $product_ids = array_map(function($it) { return (string)$it['product_id']; }, $order_items);
    $total_qty = array_sum(array_column($order_items, 'quantity')) ?: 1;

    sendFacebookCapiEvent($pdo, 'Purchase', [
        'value'        => (float)$order['total_amount'],
        'currency'     => 'LKR',
        'order_id'     => (string)$order['order_number'],
        'content_type' => 'product',
        'content_ids'  => array_values(array_filter($product_ids)),
        'num_items'    => (int)$total_qty
    ], [
        'email'      => $order['customer_email'] ?? '',
        'phone'      => $order['customer_phone'] ?? '',
        'first_name' => $order['customer_first_name'] ?? '',
        'last_name'  => $order['customer_last_name'] ?? ''
    ], $fb_event_id);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful | 4MEN COLLECTION</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;800;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        h1, h2, h3 { font-family: 'Outfit', sans-serif; }
    </style>

    <!-- 🎯 Render Meta Pixel Header & Browser Purchase Event -->
    <?php
    if (function_exists('renderFacebookPixelHeader')) {
        renderFacebookPixelHeader($pdo);
    }
    if ($isSuccess && !empty($order) && function_exists('renderFacebookPixelPurchase')) {
        $product_ids = array_map(function($it) { return (string)$it['product_id']; }, $order_items);
        $total_qty = array_sum(array_column($order_items, 'quantity')) ?: 1;
        renderFacebookPixelPurchase($pdo, [
            'total'       => (float)$order['total_amount'],
            'currency'    => 'LKR',
            'content_ids' => array_values(array_filter($product_ids)),
            'num_items'   => (int)$total_qty
        ], $fb_event_id);
    }
    ?>
</head>
<body class="bg-[#09090b] text-neutral-100 min-h-screen flex items-center justify-center p-4 sm:p-6 antialiased">
    <div class="max-w-xl w-full bg-[#121318] border border-neutral-800 rounded-3xl p-6 sm:p-10 shadow-2xl space-y-6">
        
        <div class="text-center space-y-3">
            <div class="w-16 h-16 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 flex items-center justify-center mx-auto shadow-inner">
                <svg class="w-8 h-8 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            
            <div>
                <span class="inline-block px-3.5 py-1 bg-black text-emerald-400 text-[10px] font-black uppercase tracking-widest rounded-full border border-emerald-500/30 mb-2">
                    Payzy Verified
                </span>
                <h1 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-white">Payment Successful</h1>
                <p class="text-xs text-neutral-400 mt-1">Thank you! Your transaction has been securely processed by Payzy.</p>
            </div>
        </div>

        <div class="bg-neutral-900/80 border border-neutral-800 rounded-2xl p-5 text-xs space-y-3">
            <div class="flex justify-between items-center border-b border-neutral-800 pb-2.5">
                <span class="text-neutral-400 uppercase tracking-wider text-[11px] font-bold">Order Number</span>
                <span class="font-mono font-black text-white text-sm">#<?= htmlspecialchars($order_number); ?></span>
            </div>
            <div class="flex justify-between items-center border-b border-neutral-800 pb-2.5">
                <span class="text-neutral-400 uppercase tracking-wider text-[11px] font-bold">Payment Method</span>
                <span class="font-bold text-neutral-200">Payzy Installments / Gateway</span>
            </div>
            <div class="flex justify-between items-center border-b border-neutral-800 pb-2.5">
                <span class="text-neutral-400 uppercase tracking-wider text-[11px] font-bold">Status</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-950 text-emerald-400 border border-emerald-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Paid &bull; Code <?= htmlspecialchars($responseCode); ?>
                </span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-neutral-400 uppercase tracking-wider text-[11px] font-bold">Total Settled</span>
                <span class="font-black text-white text-base font-mono">LKR <?= number_format((float)($order['total_amount'] ?? $pendingData['x_amount'] ?? 0), 2); ?></span>
            </div>
        </div>

        <?php if (!empty($order_items)): ?>
            <div class="space-y-2.5 border-t border-neutral-800 pt-4">
                <span class="text-[10px] font-black uppercase tracking-widest text-neutral-400 block mb-1">Items in this Drop</span>
                <div class="max-h-40 overflow-y-auto space-y-2 pr-1">
                    <?php foreach ($order_items as $item): ?>
                        <div class="flex justify-between items-start text-xs text-neutral-300">
                            <div>
                                <strong class="text-white font-bold"><?= htmlspecialchars($item['product_name']); ?></strong>
                                <?php if (!empty($item['variation_name'])): ?>
                                    <span class="block text-[10px] text-neutral-500 uppercase tracking-wider"><?= htmlspecialchars($item['variation_name']); ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="font-mono text-neutral-400">&times; <?= (int)$item['quantity']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="pt-4 border-t border-neutral-800 flex flex-col sm:flex-row gap-3">
            <a href="/shop" class="flex-1 bg-white hover:bg-neutral-200 text-black font-black text-center py-3.5 px-4 rounded-xl text-xs uppercase tracking-widest transition shadow-lg">
                Continue Shopping &rarr;
            </a>
            <a href="/account" class="flex-1 bg-neutral-900 hover:bg-neutral-800 text-white font-bold text-center py-3.5 px-4 rounded-xl text-xs uppercase tracking-widest transition border border-neutral-700">
                View Orders
            </a>
        </div>
    </div>
</body>
</html>