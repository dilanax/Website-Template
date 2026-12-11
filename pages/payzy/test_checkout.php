<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/payzy_helper.php';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$currentHost = $_SERVER['HTTP_HOST'] ?? '4mencollection.loopzglobal.com';
$siteUrl = rtrim($protocol . $currentHost, '/');

// Credentials
$shopId     = 2; // integer
$secretKey  = '$2b$12$82C876HIXARFRAF8iQB6JO2C5Zc9NeEZqCwcLY2eJe2klTw.EGvWy';
$apiBaseUrl = 'https://api.payzypay.xyz';
$testMode   = 'on';

// Default test amount: 1500 (Payzy BNPL requires at least Rs. 1,000+ for 3 installments)
$testAmount = isset($_GET['amount']) ? (float)$_GET['amount'] : 1500;
$orderId    = 'ORD-' . time() . '-' . rand(100, 999);
$responseUrl = $siteUrl . '/pages/payzy/return.php';

$data = [
    'x_test_mode'         => $testMode,
    'x_shopid'            => $shopId,
    'x_amount'            => $testAmount,
    'x_order_id'          => $orderId,
    'x_response_url'      => $responseUrl,
    'x_first_name'        => 'Test',
    'x_last_name'         => 'Customer',
    'x_company'           => '4MEN COLLECTION',
    'x_address'           => '123 Main St',
    'x_country'           => 'Sri Lanka',
    'x_state'             => 'Western',
    'x_city'              => 'Colombo',
    'x_zip'               => '00300',
    'x_phone'             => '0771234567',
    'x_email'             => 'test@payzy.lk',
    'x_ship_to_first_name'=> 'Test',
    'x_ship_to_last_name' => 'Customer',
    'x_ship_to_company'   => '4MEN COLLECTION',
    'x_ship_to_address'   => '123 Main St',
    'x_ship_to_country'   => 'Sri Lanka',
    'x_ship_to_state'     => 'Western',
    'x_ship_to_city'      => 'Colombo',
    'x_ship_to_zip'       => '00300',
    'x_freight'           => 0,
    'x_platform'          => 'custom',
    'x_version'           => '1.0'
];

// 1. Build string with the x_version quirk
$dataString = buildPayzyInitiateDataString($data);

// 2. Generate HMAC-SHA256 Base64 Signature
$signature = generatePayzySignature($dataString, $secretKey);

// 3. Prepare JSON payload
$payload = $data;
$payload['signed_field_names'] = "x_test_mode,x_shopid,x_amount,x_order_id,x_response_url,x_first_name,x_last_name,x_company,x_address,x_country,x_state,x_city,x_zip,x_phone,x_email,x_ship_to_first_name,x_ship_to_last_name,x_ship_to_company,x_ship_to_address,x_ship_to_country,x_ship_to_state,x_ship_to_city,x_ship_to_zip,x_freight,x_platform,x_version,signed_field_names";
$payload['signature'] = $signature;

$apiResult = null;
if (isset($_POST['launch_test'])) {
    $apiResult = callPayzyCustomCheckout($payload, $apiBaseUrl);

    $checkoutUrl = null;
    if (!empty($apiResult['data']['data']['url'])) {
        $checkoutUrl = $apiResult['data']['data']['url'];
    } elseif (!empty($apiResult['data']['url'])) {
        $checkoutUrl = $apiResult['data']['url'];
    }

    if ($checkoutUrl) {
        header("Location: " . $checkoutUrl);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payzy Sandbox Checkout Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;900&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        h1, h2, h3 { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-neutral-950 text-white min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-[#0d0e12] border border-neutral-800 rounded-3xl p-7 text-center space-y-5 shadow-2xl">
        <span class="px-3 py-1 bg-amber-500/10 text-amber-400 text-[10px] font-black uppercase tracking-widest rounded-full border border-amber-500/30">
            Payzy Gateway Sandbox Test
        </span>
        <h1 class="text-2xl font-black uppercase tracking-tight text-white">Launch Test Checkout</h1>

        <div class="bg-neutral-900 border border-neutral-800 rounded-2xl p-4 text-xs space-y-2 text-left">
            <div class="flex justify-between border-b border-neutral-800 pb-1.5">
                <span class="text-neutral-400">Test Amount:</span>
                <span class="font-bold text-emerald-400 font-mono">LKR <?= number_format($testAmount, 2); ?></span>
            </div>
            <div class="flex justify-between border-b border-neutral-800 pb-1.5">
                <span class="text-neutral-400">Order Ref:</span>
                <span class="font-mono text-neutral-300"><?= $orderId; ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-neutral-400">Test Portal User:</span>
                <span class="font-mono text-neutral-300">test@payzy.lk</span>
            </div>
        </div>

        <?php if ($apiResult && !$apiResult['status']): ?>
            <div class="p-3 bg-rose-950/60 border border-rose-800 text-rose-300 rounded-xl text-xs text-left">
                <strong>Payzy Response:</strong>
                <pre class="text-[10px] font-mono mt-1 whitespace-pre-wrap select-all"><?= htmlspecialchars($apiResult['raw'] ?: $apiResult['message']); ?></pre>
            </div>
        <?php endif; ?>

        <form method="POST">
            <button type="submit" name="launch_test" class="w-full py-4 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 text-black font-black uppercase tracking-wider rounded-2xl text-xs transition active:scale-98 cursor-pointer">
                Launch Payzy Checkout &rarr;
            </button>
        </form>

        <div class="flex items-center justify-center gap-4 text-xs text-neutral-400">
            <a href="?amount=1500" class="<?= $testAmount == 1500 ? 'text-emerald-400 font-bold underline' : 'hover:underline'; ?>">Test Rs. 1,500 (3 Installments)</a>
            <span>&bull;</span>
            <a href="?amount=3000" class="<?= $testAmount == 3000 ? 'text-emerald-400 font-bold underline' : 'hover:underline'; ?>">Test Rs. 3,000 (3 Installments)</a>
        </div>
    </div>
</body>
</html>