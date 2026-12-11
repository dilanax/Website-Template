<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/koko_helper.php';

// Accept session_id or order_id
$sessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : (isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0);
if ($sessionId <= 0) {
    die("Invalid Checkout Session Reference.");
}

// 1. Fetch from payhere_sessions Table
$stmt = $pdo->prepare("SELECT * FROM payhere_sessions WHERE id = ? LIMIT 1");
$stmt->execute([$sessionId]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    die("Checkout session expired or not found. Please try checking out again.");
}

// 2. Fetch Koko Configuration
$kokoConfig = getKokoGatewayConfig($pdo);
if (!$kokoConfig || empty($kokoConfig['is_active'])) {
    die("Koko Payment Gateway is currently disabled in Admin Panel.");
}

$mId = trim((string)($kokoConfig['merchant_id'] ?? ''));
$apiKey = trim((string)($kokoConfig['merchant_secret'] ?? ''));
$privateKeyPem = trim((string)($kokoConfig['private_key'] ?? ''));

if (empty($mId) || empty($apiKey) || empty($privateKeyPem)) {
    die("Koko Merchant Credentials are incomplete.");
}

// 3. Resolve Environment (QA vs Live)
$environment = strtolower(trim((string)($kokoConfig['environment'] ?? 'sandbox')));
$apiUrl = getKokoApiBaseUrl($environment) . '/api/merchants/orderCreate';

// 4. Resolve Domain & Callback URLs
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$currentHost = $_SERVER['HTTP_HOST'] ?? '4mencollection.loopzglobal.com';
$siteUrl = rtrim($protocol . $currentHost, '/');

$amount    = number_format((float)$session['total_amount'], 2, '.', '');
$currency  = 'LKR';
$reference = (string)$session['order_reference'];
$orderId   = (string)$session['id']; // Pass session ID as orderId to Koko

$pluginName    = 'customapi';
$pluginVersion = '1';

$cleanRef    = preg_replace('/[^a-zA-Z0-9-]/', '', $reference);
$description = 'Order ' . $cleanRef;

$firstName = trim((string)($session['customer_first_name'] ?? 'Client'));
$lastName  = trim((string)($session['customer_last_name'] ?? 'Guest'));
$email     = trim((string)($session['customer_email'] ?? 'orders@4mencollection.com'));

$returnUrl   = $siteUrl . '/pages/koko/return.php';
$cancelUrl   = $siteUrl . '/pages/koko/cancel.php?sessionId=' . urlencode($orderId);
$responseUrl = $siteUrl . '/pages/koko/response.php';

// 5. Construct Payload
$payload = [
    '_mId'           => $mId,
    'api_key'        => $apiKey,
    '_returnUrl'     => $returnUrl,
    '_cancelUrl'     => $cancelUrl,
    '_responseUrl'   => $responseUrl,
    '_amount'        => $amount,
    '_currency'      => $currency,
    '_reference'     => $reference,
    '_orderId'       => $orderId,
    '_pluginName'    => $pluginName,
    '_pluginVersion' => $pluginVersion,
    '_description'   => $description,
    '_firstName'     => $firstName,
    '_lastName'      => $lastName,
    '_email'         => $email
];

// 6. Generate DataString & RSA Signature
$dataString = buildKokoDataString($payload);
$privateKeyPem = str_replace(["\r\n", "\r"], "\n", $privateKeyPem);
$signature = generateKokoSignature($dataString, $privateKeyPem);

if (!$signature) {
    die("Failed to sign Koko payment request.");
}

$payload['dataString'] = $dataString;
$payload['signature']  = $signature;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connecting to Koko Secure Checkout | 4MEN COLLECTION</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;900&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        h1, h2 { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-neutral-950 text-white min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-[#0d0e12] border border-neutral-800 rounded-3xl p-8 text-center space-y-6 shadow-2xl">
        <div class="relative w-16 h-16 mx-auto flex items-center justify-center">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#00e5ff] opacity-20"></span>
            <div class="w-14 h-14 rounded-2xl bg-neutral-900 border border-neutral-800 text-[#00e5ff] flex items-center justify-center">
                <svg class="animate-spin w-7 h-7" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
        </div>
        
        <div>
            <span class="px-3 py-1 bg-black text-[#00e5ff] text-[10px] font-black uppercase tracking-widest rounded-full border border-[#00e5ff]/30 inline-block mb-3">
                Koko 3 &times; Installments
            </span>
            <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-white">Connecting to Koko</h2>
            <p class="text-xs text-neutral-400 mt-1">Order #<?= htmlspecialchars($reference); ?> &bull; LKR <?= number_format((float)$amount, 2); ?></p>
        </div>

        <form id="kokoForm" action="<?= htmlspecialchars($apiUrl); ?>" method="POST" class="hidden">
            <?php foreach ($payload as $key => $val): ?>
                <input type="hidden" name="<?= htmlspecialchars($key); ?>" value="<?= htmlspecialchars((string)$val); ?>">
            <?php endforeach; ?>
        </form>

        <div class="pt-2">
            <button type="button" onclick="document.getElementById('kokoForm').submit()" class="text-xs font-bold text-neutral-500 hover:text-white underline cursor-pointer">
                Click here if you are not automatically redirected
            </button>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setTimeout(function() {
                document.getElementById('kokoForm').submit();
            }, 300);
        });
    </script>
</body>
</html>