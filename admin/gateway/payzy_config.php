<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Security Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])) {
    header("Location: /login");
    exit;
}

require_once '../../config/db.php';

$message = $_SESSION['swal_msg'] ?? '';
$messageType = $_SESSION['swal_type'] ?? 'info';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

// Fetch Payzy Config
$stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payzy' LIMIT 1");
$stmt->execute();
$payzy = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payzy) {
    $pdo->query("INSERT INTO payment_gateways (gateway_id, display_name, is_active, environment) VALUES ('payzy', 'Payzy: Pay in Installments / Cards', 0, 'sandbox')");
    $stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payzy' LIMIT 1");
    $stmt->execute();
    $payzy = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Resolve Site URL dynamically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$siteHost = $_SERVER['HTTP_HOST'] ?? '4mencollection.loopzglobal.com';
$siteUrl = rtrim($protocol . $siteHost, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payzy Gateway Configuration | 4MEN COLLECTION Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body, input, textarea, select, button { font-family: 'Poppins', sans-serif !important; }
        h1, h2, h3, .heading-font { font-family: 'Outfit', sans-serif !important; }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        <!-- Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Payment Architecture</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Payzy Payment Gateway Setup</h1>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="/pages/payzy/test_checkout.php" target="_blank" class="text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-4 py-2.5 rounded-2xl transition shadow-2xs">
                    Test Rs. 10 / 1500 &nearr;
                </a>
                <a href="payment_controller.php" class="text-xs sm:text-sm font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2.5 rounded-2xl transition">
                    &larr; Back to Gateways
                </a>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            <form action="payment_action.php" method="POST" enctype="multipart/form-data" class="max-w-4xl mx-auto space-y-6">
                <input type="hidden" name="action" value="save_payzy">
                <input type="hidden" name="id" value="<?= (int)$payzy['id']; ?>">

                <div class="bg-white rounded-3xl border border-neutral-200/90 p-6 sm:p-8 shadow-xs space-y-6">
                    
                    <!-- Gateway Status Header -->
                    <div class="border-b border-neutral-100 pb-4 flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <h3 class="font-black text-base uppercase tracking-wider text-neutral-900">Payzy Merchant API Credentials</h3>
                            <p class="text-xs text-neutral-400 mt-0.5">Configure your Payzy Shop ID and Secret Key for sandbox and live payment processing.</p>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="is_active" value="1" <?= (!empty($payzy['is_active'])) ? 'checked' : ''; ?> class="w-4 h-4 rounded text-black border-neutral-300 focus:ring-black">
                            <span class="text-xs font-black uppercase tracking-wider text-neutral-800">Enable at Checkout</span>
                        </label>
                    </div>

                    <!-- Display Name -->
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Checkout Display Name *</label>
                        <input type="text" name="display_name" required value="<?= htmlspecialchars($payzy['display_name'] ?? 'Payzy: Pay in Installments / Cards'); ?>" placeholder="e.g. Payzy: Pay in Installments / Cards" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:bg-white focus:border-black">
                    </div>

                    <!-- Logo Upload -->
                    <div class="p-4 bg-neutral-50 rounded-2xl border border-neutral-200/80 space-y-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700">Gateway Brand Logo</label>
                        <div class="flex items-center gap-4 flex-wrap">
                            <div class="w-28 h-12 bg-white border border-neutral-200 rounded-xl flex items-center justify-center p-2 overflow-hidden shadow-2xs">
                                <?php if (!empty($payzy['gateway_logo']) && file_exists(__DIR__ . '/../../' . $payzy['gateway_logo'])): ?>
                                    <img id="logo_preview" src="/<?= htmlspecialchars($payzy['gateway_logo']); ?>" alt="Payzy Logo" class="max-h-full max-w-full object-contain">
                                <?php else: ?>
                                    <span class="font-black text-xs tracking-tight text-neutral-800">Payzy</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-[200px]">
                                <input type="file" name="gateway_logo" id="gateway_logo_input" accept="image/png, image/jpeg, image/webp, image/svg+xml" onchange="previewLogo(this)" class="block w-full text-xs text-neutral-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-neutral-200 file:text-neutral-800 hover:file:bg-neutral-300 cursor-pointer">
                                <p class="text-[10px] text-neutral-400 mt-1">Recommended: Transparent PNG or SVG (Max: 2MB).</p>
                            </div>
                        </div>
                    </div>

                    <!-- Environment Mode & Shop ID -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Environment Mode *</label>
                            <select name="environment" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:border-black cursor-pointer">
                                <option value="sandbox" <?= (($payzy['environment'] ?? '') === 'sandbox') ? 'selected' : ''; ?>>Sandbox Mode (api.payzypay.xyz)</option>
                                <option value="live" <?= (($payzy['environment'] ?? '') === 'live') ? 'selected' : ''; ?>>Live Production (api.payzy.lk)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Shop ID (x_shopid) *</label>
                            <input type="text" name="merchant_id" required value="<?= htmlspecialchars($payzy['merchant_id'] ?? '2'); ?>" placeholder="e.g. 2" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono text-neutral-900 outline-none focus:bg-white focus:border-black">
                        </div>
                    </div>

                    <!-- Secret Key -->
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Secret Key (HMAC-SHA256 Signing Key) *</label>
                        <input type="text" name="merchant_secret" required value="<?= htmlspecialchars($payzy['merchant_secret'] ?? ''); ?>" placeholder="e.g. $2b$12$82C876HIXARFRAF8iQB6JO2C5Zc9NeEZqCwcLY2eJe2klTw.EGvWy" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono text-neutral-900 outline-none focus:bg-white focus:border-black">
                        <p class="text-[10px] text-neutral-400 mt-1">Found in your Payzy merchant dashboard under API credentials.</p>
                    </div>

                    <!-- Handling Fee / Surcharge Section -->
                    <div class="p-5 bg-neutral-50 rounded-2xl border border-neutral-200/90 space-y-4">
                        <div class="flex items-center justify-between border-b border-neutral-200/80 pb-3">
                            <div>
                                <h4 class="text-xs font-black uppercase tracking-wider text-neutral-900">Payzy Surcharge / Handling Fee</h4>
                                <p class="text-[11px] text-neutral-500 mt-0.5">Pass Payzy's gateway convenience commission to the customer at checkout.</p>
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="enable_handling_fee" value="1" <?= (!empty($payzy['enable_handling_fee'])) ? 'checked' : ''; ?> class="w-4 h-4 rounded text-black border-neutral-300 focus:ring-black">
                                <span class="text-xs font-bold text-neutral-800">Enable Fee</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Fee Percentage (%)</label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="100" name="handling_fee_percentage" value="<?= htmlspecialchars((string)($payzy['handling_fee_percentage'] ?? '0.00')); ?>" placeholder="3.50" class="w-full bg-white border border-neutral-300 text-neutral-900 font-mono text-xs font-bold rounded-xl px-4 py-2.5 focus:border-black outline-none transition pr-8">
                                    <span class="absolute right-3 top-2.5 text-xs font-black text-neutral-400">%</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Fixed Additional Fee (LKR)</label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" name="handling_fee_fixed" value="<?= htmlspecialchars((string)($payzy['handling_fee_fixed'] ?? '0.00')); ?>" placeholder="0.00" class="w-full bg-white border border-neutral-300 text-neutral-900 font-mono text-xs font-bold rounded-xl px-4 py-2.5 focus:border-black outline-none transition pr-12">
                                    <span class="absolute right-3 top-2.5 text-xs font-black text-neutral-400">LKR</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-100 flex justify-end">
                        <button type="submit" class="bg-black hover:bg-neutral-800 text-white font-black px-8 py-3.5 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                            Save Payzy Configuration
                        </button>
                    </div>
                </div>

                <!-- Webhook & Integration Information Card -->
                <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs p-6 space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-neutral-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/></svg>
                        <span>Payzy Endpoints &amp; Integration Parameters</span>
                    </h3>
                    <p class="text-[11px] text-neutral-500">Provide these callback URLs in your Payzy merchant dashboard:</p>
                    
                    <div class="bg-neutral-50 rounded-2xl p-4 border border-neutral-200/80 space-y-2 text-xs font-mono">
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-1">
                            <span class="text-neutral-400 font-sans font-bold text-[11px]">Response Callback URL:</span>
                            <span class="text-emerald-700 font-bold select-all"><?= htmlspecialchars($siteUrl); ?>/pages/payzy/return.php</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-t border-neutral-200/60 pt-1.5">
                            <span class="text-neutral-400 font-sans font-bold text-[11px]">Cancel URL:</span>
                            <span class="text-neutral-700 font-bold select-all"><?= htmlspecialchars($siteUrl); ?>/pages/payzy/cancel.php</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-t border-neutral-200/60 pt-1.5">
                            <span class="text-neutral-400 font-sans font-bold text-[11px]">Sandbox Base API:</span>
                            <span class="text-neutral-500 select-all">https://api.payzypay.xyz/checkout/custom-checkout</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-t border-neutral-200/60 pt-1.5">
                            <span class="text-neutral-400 font-sans font-bold text-[11px]">Production Base API:</span>
                            <span class="text-neutral-500 select-all">https://api.payzy.lk/checkout/custom-checkout</span>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </main>

    <script>
        <?php if ($message): ?>
            Swal.fire({ 
                toast: true, 
                position: 'top-end', 
                icon: '<?= $messageType; ?>', 
                title: '<?= addslashes($message); ?>', 
                showConfirmButton: false, 
                timer: 3000, 
                timerProgressBar: true 
            });
        <?php endif; ?>

        function previewLogo(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById('logo_preview');
                    if (img) img.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>