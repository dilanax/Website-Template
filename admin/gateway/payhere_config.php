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

// Fetch PayHere Config
$stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payhere' LIMIT 1");
$stmt->execute();
$payhere = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payhere) {
    $pdo->query("INSERT INTO payment_gateways (gateway_id, display_name, is_active, environment) VALUES ('payhere', 'Pay Online (Card / PayHere)', 0, 'sandbox')");
    $stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payhere' LIMIT 1");
    $stmt->execute();
    $payhere = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Resolve Site URL dynamically from Database / Request Host
$set_stmt = $pdo->query("SELECT website_url FROM email_settings WHERE id = 1 LIMIT 1");
$siteUrl = $set_stmt ? rtrim((string)$set_stmt->fetchColumn() ?: '', '/') : '';
if (empty($siteUrl)) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $siteHost = $_SERVER['HTTP_HOST'] ?? '4menscollection.com';
    $siteUrl = rtrim($protocol . $siteHost, '/');
}
$siteHost = parse_url($siteUrl, PHP_URL_HOST) ?: ($_SERVER['HTTP_HOST'] ?? '4menscollection.com');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PayHere Gateway Configuration | 4MEN COLLECTION Admin</title>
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
    if (file_exists('../../sidebar.php')) { 
        require_once '../../sidebar.php'; 
    } elseif (file_exists('../includes/sidebar.php')) { 
        require_once '../includes/sidebar.php'; 
    } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        <!-- Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Payment Architecture</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">PayHere Payment Gateway Setup</h1>
                </div>
            </div>
            <a href="payment_controller.php" class="text-xs sm:text-sm font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2.5 rounded-2xl transition">
                &larr; Back to Gateways
            </a>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            <form action="payment_action.php" method="POST" enctype="multipart/form-data" class="max-w-4xl mx-auto space-y-6">
                <input type="hidden" name="action" value="save_payhere">
                <input type="hidden" name="id" value="<?= (int)$payhere['id']; ?>">

                <div class="bg-white rounded-3xl border border-neutral-200/90 p-6 sm:p-8 shadow-xs space-y-6">
                    
                    <!-- Gateway Status Header -->
                    <div class="border-b border-neutral-100 pb-4 flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <h3 class="font-black text-base uppercase tracking-wider text-neutral-900">PayHere Merchant Credentials</h3>
                            <p class="text-xs text-neutral-400 mt-0.5">Configure Merchant ID and Merchant Secret from your official PayHere account dashboard.</p>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="is_active" value="1" <?= (!empty($payhere['is_active'])) ? 'checked' : ''; ?> class="w-4 h-4 rounded text-black border-neutral-300 focus:ring-black">
                            <span class="text-xs font-black uppercase tracking-wider text-neutral-800">Enable at Checkout</span>
                        </label>
                    </div>

                    <!-- Checkout Display Name -->
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Checkout Display Name *</label>
                        <input type="text" name="display_name" required value="<?= htmlspecialchars($payhere['display_name'] ?? 'Pay Online (Card / PayHere)'); ?>" placeholder="e.g. Credit / Debit Card (PayHere)" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:bg-white focus:border-black">
                    </div>

                    <!-- Gateway Brand Logo Upload & Preview -->
                    <div class="p-4 bg-neutral-50 rounded-2xl border border-neutral-200/80 space-y-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700">Gateway Brand Logo / Badge</label>
                        <div class="flex items-center gap-4 flex-wrap">
                            <div class="w-32 h-14 bg-white border border-neutral-200 rounded-xl flex items-center justify-center p-2 overflow-hidden shadow-2xs">
                                <?php if (!empty($payhere['gateway_logo']) && file_exists(__DIR__ . '/../../' . $payhere['gateway_logo'])): ?>
                                    <img id="logo_preview" src="/<?= htmlspecialchars($payhere['gateway_logo']); ?>" alt="PayHere Logo" class="max-h-full max-w-full object-contain">
                                <?php else: ?>
                                    <img id="logo_preview" src="https://www.payhere.lk/downloads/images/payhere_long_banner.png" alt="PayHere Logo" class="max-h-full max-w-full object-contain">
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-[200px]">
                                <input type="file" name="gateway_logo" id="gateway_logo_input" accept="image/png, image/jpeg, image/webp, image/svg+xml" onchange="previewLogo(this)" class="block w-full text-xs text-neutral-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-neutral-200 file:text-neutral-800 hover:file:bg-neutral-300 cursor-pointer">
                                <p class="text-[10px] text-neutral-400 mt-1">Recommended: Transparent PNG, SVG, or WEBP (Max: 2MB).</p>
                            </div>
                        </div>
                    </div>

                    <!-- Environment Mode & Merchant ID -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Environment Mode *</label>
                            <select name="environment" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:border-black cursor-pointer">
                                <option value="sandbox" <?= (($payhere['environment'] ?? 'sandbox') === 'sandbox') ? 'selected' : ''; ?>>Sandbox / Dev Test Mode (sandbox.payhere.lk)</option>
                                <option value="live" <?= (($payhere['environment'] ?? '') === 'live') ? 'selected' : ''; ?>>Live Production (www.payhere.lk)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Merchant ID *</label>
                            <input type="text" name="merchant_id" required value="<?= htmlspecialchars($payhere['merchant_id'] ?? ''); ?>" placeholder="e.g. 121XXXX" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono text-neutral-900 outline-none focus:bg-white focus:border-black">
                            <p class="text-[10px] text-neutral-400 mt-1">Available under PayHere Dashboard &gt; Integrations.</p>
                        </div>
                    </div>

                    <!-- Merchant Secret -->
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Merchant Secret *</label>
                        <input type="text" name="merchant_secret" required value="<?= htmlspecialchars($payhere['merchant_secret'] ?? ''); ?>" placeholder="Enter domain merchant secret" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono text-neutral-900 outline-none focus:bg-white focus:border-black">
                        <p class="text-[10px] text-neutral-400 mt-1">Generated for your registered domain (<code class="bg-neutral-100 border border-neutral-200 px-1.5 py-0.5 rounded text-neutral-900 font-bold"><?= htmlspecialchars($siteHost); ?></code>).</p>
                    </div>

                    <!-- Handling Fee / Surcharge Section -->
                    <div class="p-5 bg-neutral-50 rounded-2xl border border-neutral-200/90 space-y-4">
                        <div class="flex items-center justify-between border-b border-neutral-200/80 pb-3">
                            <div>
                                <h4 class="text-xs font-black uppercase tracking-wider text-neutral-900">PayHere Surcharge / Handling Fee</h4>
                                <p class="text-[11px] text-neutral-500 mt-0.5">Automatically calculate and charge card gateway fee (e.g. 3.50%) on checkout total.</p>
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="enable_handling_fee" value="1" <?= (!empty($payhere['enable_handling_fee'])) ? 'checked' : ''; ?> class="w-4 h-4 rounded text-black border-neutral-300 focus:ring-black">
                                <span class="text-xs font-bold text-neutral-800">Enable Fee</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Fee Percentage (%)</label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="100" name="handling_fee_percentage" value="<?= htmlspecialchars((string)($payhere['handling_fee_percentage'] ?? '0.00')); ?>" placeholder="3.50" class="w-full bg-white border border-neutral-300 text-neutral-900 font-mono text-xs font-bold rounded-xl px-4 py-2.5 focus:border-black outline-none transition pr-8">
                                    <span class="absolute right-3 top-2.5 text-xs font-black text-neutral-400">%</span>
                                </div>
                                <p class="text-[10px] text-neutral-400 mt-1">e.g. Enter <code class="font-bold text-neutral-700">3.50</code> for 3.5% charge.</p>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Fixed Additional Fee (LKR)</label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" name="handling_fee_fixed" value="<?= htmlspecialchars((string)($payhere['handling_fee_fixed'] ?? '0.00')); ?>" placeholder="0.00" class="w-full bg-white border border-neutral-300 text-neutral-900 font-mono text-xs font-bold rounded-xl px-4 py-2.5 focus:border-black outline-none transition pr-12">
                                    <span class="absolute right-3 top-2.5 text-xs font-black text-neutral-400">LKR</span>
                                </div>
                                <p class="text-[10px] text-neutral-400 mt-1">Optional fixed amount (leave 0.00 if only percentage).</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-100 flex justify-end">
                        <button type="submit" class="bg-black hover:bg-neutral-800 text-white font-black px-8 py-3.5 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                            Save PayHere Configuration
                        </button>
                    </div>
                </div>

                <!-- Webhook & Callback Reference URLs Card -->
                <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs p-6 space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-neutral-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-neutral-800 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/></svg>
                        <span>PayHere Webhook &amp; Callback Reference URLs</span>
                    </h3>
                    <p class="text-[11px] text-neutral-500">These URLs are automatically submitted with each checkout request:</p>
                    
                    <div class="bg-neutral-50 rounded-2xl p-4 border border-neutral-200/80 space-y-2 text-xs font-mono">
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-1">
                            <span class="text-neutral-400 font-sans font-bold text-[11px]">Notify URL (IPN):</span>
                            <span class="text-neutral-900 font-bold select-all"><?= htmlspecialchars($siteUrl); ?>/pages/payhere/payhere_notify.php</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-t border-neutral-200/60 pt-1.5">
                            <span class="text-neutral-400 font-sans font-bold text-[11px]">Return URL:</span>
                            <span class="text-neutral-900 font-bold select-all"><?= htmlspecialchars($siteUrl); ?>/pages/payhere/payhere_return.php</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-t border-neutral-200/60 pt-1.5">
                            <span class="text-neutral-400 font-sans font-bold text-[11px]">Cancel URL:</span>
                            <span class="text-neutral-900 font-bold select-all"><?= htmlspecialchars($siteUrl); ?>/pages/payhere/payhere_cancel.php</span>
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