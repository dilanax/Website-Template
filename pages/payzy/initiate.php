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

$sessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
if ($sessionId <= 0) {
    die("Invalid Checkout Session Reference.");
}

// Fetch session from payhere_sessions
$stmt = $pdo->prepare("SELECT * FROM payhere_sessions WHERE id = ? LIMIT 1");
$stmt->execute([$sessionId]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    die("Checkout session expired or not found. Please try again.");
}

// Fetch Payzy Config
$payzyConfig = getPayzyGatewayConfig($pdo);
if (!$payzyConfig || empty($payzyConfig['is_active'])) {
    die("Payzy Payment Gateway is currently disabled in Admin Panel.");
}

$shopId    = trim((string)($payzyConfig['merchant_id'] ?? '2'));
$secretKey = trim((string)($payzyConfig['merchant_secret'] ?? ''));
$env       = strtolower(trim((string)($payzyConfig['environment'] ?? 'sandbox')));

if (empty($secretKey)) {
    die("Payzy Secret Key is not configured in Admin > Payment Gateways.");
}

$apiBaseUrl = getPayzyApiBaseUrl($env);
$testMode   = ($env === 'live' || $env === 'prod') ? 'off' : 'on';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$currentHost = $_SERVER['HTTP_HOST'] ?? '4mencollection.loopzglobal.com';
$siteUrl = rtrim($protocol . $currentHost, '/');

$responseUrl = $siteUrl . '/pages/payzy/return.php';

// Prepare Data
$data = [
    'x_test_mode'         => $testMode,
    'x_shopid'            => $shopId,
    'x_amount'            => number_format((float)$session['total_amount'], 2, '.', ''),
    'x_order_id'          => (string)$session['id'], // using session id for accurate mapping on return
    'x_response_url'      => $responseUrl,
    'x_first_name'        => trim((string)($session['customer_first_name'] ?? 'Client')),
    'x_last_name'         => trim((string)($session['customer_last_name'] ?? 'Guest')),
    'x_company'           => '4MEN COLLECTION',
    'x_address'           => trim((string)($session['billing_address'] ?? 'No Address')),
    'x_country'           => 'Sri Lanka',
    'x_state'             => trim((string)($session['billing_province'] ?? 'Western')),
    'x_city'              => trim((string)($session['billing_city'] ?? 'Colombo')),
    'x_zip'               => trim((string)($session['billing_zip_code'] ?? '00100')),
    'x_phone'             => trim((string)($session['customer_phone'] ?? '0770000000')),
    'x_email'             => trim((string)($session['customer_email'] ?? 'orders@4mencollection.com')),
    'x_ship_to_first_name'=> trim((string)($session['customer_first_name'] ?? 'Client')),
    'x_ship_to_last_name' => trim((string)($session['customer_last_name'] ?? 'Guest')),
    'x_ship_to_company'   => '4MEN COLLECTION',
    'x_ship_to_address'   => trim((string)($session['billing_address'] ?? 'No Address')),
    'x_ship_to_country'   => 'Sri Lanka',
    'x_ship_to_state'     => trim((string)($session['billing_province'] ?? 'Western')),
    'x_ship_to_city'      => trim((string)($session['billing_city'] ?? 'Colombo')),
    'x_ship_to_zip'       => trim((string)($session['billing_zip_code'] ?? '00100')),
    'x_freight'           => number_format((float)($session['shipping_cost'] ?? 0), 2, '.', ''),
    'x_platform'          => 'custom',
    'x_version'           => '1.0'
];

$dataString = buildPayzyInitiateDataString($data);
$signature  = generatePayzySignature($dataString, $secretKey);

$payload = $data;
$payload['signed_field_names'] = "x_test_mode,x_shopid,x_amount,x_order_id,x_response_url,x_first_name,x_last_name,x_company,x_address,x_country,x_state,x_city,x_zip,x_phone,x_email,x_ship_to_first_name,x_ship_to_last_name,x_ship_to_company,x_ship_to_address,x_ship_to_country,x_ship_to_state,x_ship_to_city,x_ship_to_zip,x_freight,x_platform,x_version,signed_field_names";
$payload['signature'] = $signature;

// Store initiate parameters in session for signature validation upon customer return
$_SESSION['payzy_pending_order_' . $session['id']] = $data;

// Call Payzy Custom Checkout API
$result = callPayzyCustomCheckout($payload, $apiBaseUrl);

$redirectUrl = null;
if (!empty($result['data']['data']['url'])) {
    $redirectUrl = $result['data']['data']['url'];
} elseif (!empty($result['data']['url'])) {
    $redirectUrl = $result['data']['url'];
}

if ($redirectUrl) {
    header("Location: " . $redirectUrl);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connecting to Payzy Secure Checkout | 4MEN COLLECTION</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;900&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        h1, h2 { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-neutral-950 text-white min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-[#0d0e12] border border-neutral-800 rounded-3xl p-8 text-center space-y-6 shadow-2xl">
        <div class="w-16 h-16 rounded-full bg-rose-500/10 border border-rose-500/30 text-rose-400 flex items-center justify-center mx-auto">
            <svg class="w-8 h-8 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        
        <div>
            <h2 class="text-xl font-black uppercase tracking-tight text-white">Checkout Connection Failed</h2>
            <p class="text-xs text-neutral-400 mt-2">Could not reach the Payzy payment portal. Please review the response below:</p>
        </div>

        <div class="p-4 bg-neutral-900 border border-neutral-800 rounded-2xl text-[11px] text-left font-mono text-neutral-300 break-all whitespace-pre-wrap">
            <?= htmlspecialchars($result['raw'] ?: $result['message']); ?>
        </div>

        <a href="/checkout" class="inline-block w-full py-3 bg-white text-black font-bold uppercase tracking-wider rounded-xl text-xs">
            Return to Checkout &rarr;
        </a>
    </div>
</body>
</html>