<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection with Fallbacks
if (file_exists(__DIR__ . '/../../config/db.php')) {
    require_once __DIR__ . '/../../config/db.php';
} elseif (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

$order_number = trim($_GET['order_id'] ?? ($_SESSION['pending_payhere_order'] ?? ''));

if (empty($order_number)) {
    header("Location: /checkout");
    exit;
}

// 1. Fetch Order Details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$order_number]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: /checkout");
    exit;
}

// 2. Fetch Active PayHere Credentials
$gw_stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payhere' AND is_active = 1 LIMIT 1");
$gw_stmt->execute();
$gw = $gw_stmt->fetch(PDO::FETCH_ASSOC);

if (!$gw || empty($gw['merchant_id']) || empty($gw['merchant_secret'])) {
    die("<h3>Error: PayHere payment gateway is currently unavailable. Please contact support.</h3>");
}

$merchant_id     = trim($gw['merchant_id']);
$merchant_secret = trim($gw['merchant_secret']);
$environment     = trim($gw['environment'] ?? 'sandbox');

$currency         = 'LKR';
$formatted_amount = number_format((float)$order['total_amount'], 2, '.', '');

// PayHere Official Hash Generation
$hash = strtoupper(
    md5(
        $merchant_id . 
        $order_number . 
        $formatted_amount . 
        $currency . 
        strtoupper(md5($merchant_secret))
    )
);

// Fetch Base Website URL
$set_stmt = $pdo->query("SELECT website_url FROM email_settings WHERE id = 1 LIMIT 1");
$siteUrl = $set_stmt ? rtrim($set_stmt->fetchColumn() ?: 'https://readershub.lk', '/') : 'https://readershub.lk';

$return_url = $siteUrl . '/pages/payhere/payhere_return.php?order_id=' . urlencode($order_number);
$cancel_url = $siteUrl . '/pages/payhere/payhere_cancel.php?order_id=' . urlencode($order_number);
$notify_url = $siteUrl . '/pages/payhere/payhere_notify.php';

// Live URL must contain 'www' to avoid PH-0022 error as per PayHere docs
$action_url = ($environment === 'live') 
    ? 'https://www.payhere.lk/pay/checkout' 
    : 'https://sandbox.payhere.lk/pay/checkout';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connecting to PayHere Secure Gateway | ReadersHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-[#f8fafc] min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-3xl p-8 border border-slate-200 shadow-xl text-center space-y-6">
        <div class="w-16 h-16 bg-sky-50 border border-sky-200 text-sky-700 rounded-2xl flex items-center justify-center mx-auto shadow-xs">
            <svg class="animate-spin w-8 h-8 text-sky-700" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>

        <div>
            <h2 class="text-xl font-black text-slate-900 tracking-tight">Connecting to PayHere</h2>
            <p class="text-xs text-slate-500 mt-1.5">Transferring securely to the encrypted payment gateway...</p>
        </div>

        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 text-xs space-y-1.5">
            <div class="flex justify-between text-slate-600">
                <span>Order Reference:</span>
                <span class="font-mono font-bold text-slate-900">#<?= htmlspecialchars($order['order_number']); ?></span>
            </div>
            <div class="flex justify-between text-slate-600 border-t border-slate-200/60 pt-1.5">
                <span>Total Amount:</span>
                <span class="font-black text-sky-700 text-sm">Rs. <?= number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>

        <p class="text-[11px] text-slate-400">Please do not refresh or close this browser window.</p>

        <!-- Hidden Form Automatically Submitted -->
        <form id="payhere_checkout_form" method="POST" action="<?= htmlspecialchars($action_url); ?>">
            <input type="hidden" name="merchant_id" value="<?= htmlspecialchars($merchant_id); ?>">
            <input type="hidden" name="return_url" value="<?= htmlspecialchars($return_url); ?>">
            <input type="hidden" name="cancel_url" value="<?= htmlspecialchars($cancel_url); ?>">
            <input type="hidden" name="notify_url" value="<?= htmlspecialchars($notify_url); ?>">
            
            <input type="hidden" name="order_id" value="<?= htmlspecialchars($order_number); ?>">
            <input type="hidden" name="items" value="ReadersHub Order #<?= htmlspecialchars($order_number); ?>">
            <input type="hidden" name="currency" value="<?= htmlspecialchars($currency); ?>">
            <input type="hidden" name="amount" value="<?= htmlspecialchars($formatted_amount); ?>">
            
            <input type="hidden" name="first_name" value="<?= htmlspecialchars($order['customer_first_name']); ?>">
            <input type="hidden" name="last_name" value="<?= htmlspecialchars($order['customer_last_name']); ?>">
            <input type="hidden" name="email" value="<?= htmlspecialchars($order['customer_email']); ?>">
            <input type="hidden" name="phone" value="<?= htmlspecialchars($order['customer_phone']); ?>">
            <input type="hidden" name="address" value="<?= htmlspecialchars($order['billing_address']); ?>">
            <input type="hidden" name="city" value="<?= htmlspecialchars($order['billing_city']); ?>">
            <input type="hidden" name="country" value="Sri Lanka">
            
            <input type="hidden" name="hash" value="<?= htmlspecialchars($hash); ?>">
            
            <noscript>
                <button type="submit" class="w-full bg-sky-700 text-white font-bold py-3 rounded-xl text-xs uppercase tracking-wider">Click here to continue to PayHere &rarr;</button>
            </noscript>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('payhere_checkout_form').submit();
        });
    </script>
</body>
</html>