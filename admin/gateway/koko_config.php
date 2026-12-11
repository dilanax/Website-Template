<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])) {
    header("Location: /login");
    exit;
}

require_once '../../config/db.php';

$message = $_SESSION['swal_msg'] ?? '';
$messageType = $_SESSION['swal_type'] ?? 'info';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

// Handle Save Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_koko'])) {
    $merchant_id = trim($_POST['merchant_id'] ?? '');
    $api_key     = trim($_POST['api_key'] ?? '');
    $environment = in_array($_POST['environment'] ?? '', ['sandbox', 'live']) ? $_POST['environment'] : 'sandbox';
    $private_key = trim($_POST['private_key'] ?? '');
    $public_key  = trim($_POST['public_key'] ?? '');
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    // Handling / Convenience Fee Inputs
    $enable_handling_fee     = isset($_POST['enable_handling_fee']) ? 1 : 0;
    $handling_fee_percentage = !empty($_POST['handling_fee_percentage']) ? (float)$_POST['handling_fee_percentage'] : 0.00;
    $handling_fee_fixed      = !empty($_POST['handling_fee_fixed']) ? (float)$_POST['handling_fee_fixed'] : 0.00;

    $stmt = $pdo->prepare("
        UPDATE payment_gateways 
        SET merchant_id = ?, 
            merchant_secret = ?, 
            environment = ?, 
            private_key = ?, 
            public_key = ?, 
            is_active = ?,
            enable_handling_fee = ?,
            handling_fee_percentage = ?,
            handling_fee_fixed = ?,
            updated_at = NOW()
        WHERE gateway_id = 'koko'
    ");
    $stmt->execute([
        $merchant_id, 
        $api_key, 
        $environment, 
        $private_key, 
        $public_key, 
        $is_active, 
        $enable_handling_fee, 
        $handling_fee_percentage, 
        $handling_fee_fixed
    ]);

    $_SESSION['swal_msg'] = "Koko credentials & fee settings updated successfully!";
    $_SESSION['swal_type'] = "success";
    header("Location: koko_config.php");
    exit;
}

// Fetch Koko Config
$stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'koko' LIMIT 1");
$stmt->execute();
$koko = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koko Payment Gateway Setup | 4MEN COLLECTION Admin</title>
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
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Koko Buy-Now-Pay-Later API Setup</h1>
                </div>
            </div>
            <a href="payment_controller.php" class="text-xs sm:text-sm font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2.5 rounded-2xl transition">
                &larr; Back to Gateways
            </a>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            <form action="koko_config.php" method="POST" class="max-w-4xl mx-auto space-y-6">
                <input type="hidden" name="save_koko" value="1">

                <div class="bg-white rounded-3xl border border-neutral-200/90 p-6 sm:p-8 shadow-xs space-y-6">
                    <div class="border-b border-neutral-100 pb-4 flex items-center justify-between">
                        <div>
                            <h3 class="font-black text-base uppercase tracking-wider text-neutral-900">Koko Merchant Credentials</h3>
                            <p class="text-xs text-neutral-400 mt-0.5">Acquire Merchant ID, API Key, and RSA keys from the Koko Merchant Success Team.</p>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" <?= (!empty($koko['is_active'])) ? 'checked' : ''; ?> class="w-4 h-4 rounded text-black border-neutral-300 focus:ring-black">
                            <span class="text-xs font-black uppercase tracking-wider text-neutral-800">Enable at Checkout</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Environment Mode *</label>
                            <select name="environment" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:border-black cursor-pointer">
                                <option value="sandbox" <?= (($koko['environment'] ?? '') === 'sandbox') ? 'selected' : ''; ?>>Sandbox / QA Mode (qaapi.paykoko.com)</option>
                                <option value="live" <?= (($koko['environment'] ?? '') === 'live') ? 'selected' : ''; ?>>Live Production (prodapi.paykoko.com)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Merchant ID (_mId) *</label>
                            <input type="text" name="merchant_id" required value="<?= htmlspecialchars($koko['merchant_id'] ?? ''); ?>" placeholder="e.g. c8cca514bdfa0582cdc40c9703c71e9d" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono text-neutral-900 outline-none focus:bg-white focus:border-black">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">API Key (api_key) *</label>
                        <input type="text" name="api_key" required value="<?= htmlspecialchars($koko['merchant_secret'] ?? ''); ?>" placeholder="e.g. 83fA5n1xUaj8OKnX23YY5vlni5q39gBi" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono text-neutral-900 outline-none focus:bg-white focus:border-black">
                    </div>

                    <!-- HANDLING / TRANSACTION FEE CAP SECTION -->
                    <div class="p-5 bg-neutral-50 rounded-2xl border border-neutral-200/90 space-y-4">
                        <div class="flex items-center justify-between border-b border-neutral-200/80 pb-3">
                            <div>
                                <h4 class="text-xs font-black uppercase tracking-wider text-neutral-900">Koko Transaction / Handling Fee (Surcharge)</h4>
                                <p class="text-[11px] text-neutral-500 mt-0.5">Automatically calculate and add Koko's commission percentage (e.g. 12%) to the customer's checkout total.</p>
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="enable_handling_fee" value="1" <?= (!empty($koko['enable_handling_fee'])) ? 'checked' : ''; ?> class="w-4 h-4 rounded text-black border-neutral-300 focus:ring-black">
                                <span class="text-xs font-bold text-neutral-800">Enable Fee</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Fee Percentage (%)</label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="100" name="handling_fee_percentage" value="<?= htmlspecialchars((string)($koko['handling_fee_percentage'] ?? '0.00')); ?>" placeholder="12.00" class="w-full bg-white border border-neutral-300 text-neutral-900 font-mono text-xs font-bold rounded-xl px-4 py-2.5 focus:border-black outline-none transition pr-8">
                                    <span class="absolute right-3 top-2.5 text-xs font-black text-neutral-400">%</span>
                                </div>
                                <p class="text-[10px] text-neutral-400 mt-1">e.g. Enter <code class="font-bold text-neutral-700">12.00</code> for 12% surcharge.</p>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1">Fixed Additional Fee (LKR)</label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" name="handling_fee_fixed" value="<?= htmlspecialchars((string)($koko['handling_fee_fixed'] ?? '0.00')); ?>" placeholder="0.00" class="w-full bg-white border border-neutral-300 text-neutral-900 font-mono text-xs font-bold rounded-xl px-4 py-2.5 focus:border-black outline-none transition pr-12">
                                    <span class="absolute right-3 top-2.5 text-xs font-black text-neutral-400">LKR</span>
                                </div>
                                <p class="text-[10px] text-neutral-400 mt-1">Optional fixed amount (leave 0.00 if only percentage).</p>
                            </div>
                        </div>
                    </div>

                    <!-- RSA Keys Section -->
                    <div class="space-y-4 pt-2">
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                                Merchant RSA Private Key (Used to sign request parameters) *
                            </label>
                            <p class="text-[11px] text-neutral-400 mb-2">Paste the entire private key including <code>-----BEGIN RSA PRIVATE KEY-----</code> and <code>-----END RSA PRIVATE KEY-----</code>.</p>
                            <textarea name="private_key" rows="5" placeholder="-----BEGIN RSA PRIVATE KEY-----&#10;...&#10;-----END RSA PRIVATE KEY-----" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl p-4 text-xs font-mono text-neutral-900 outline-none focus:bg-white focus:border-black resize-none"><?= htmlspecialchars($koko['private_key'] ?? ''); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                                Koko RSA Public Key (Used to verify incoming response webhooks) *
                            </label>
                            <p class="text-[11px] text-neutral-400 mb-2">Paste Koko's public key provided for the selected environment (QA / Prod).</p>
                            <textarea name="public_key" rows="5" placeholder="-----BEGIN PUBLIC KEY-----&#10;...&#10;-----END PUBLIC KEY-----" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl p-4 text-xs font-mono text-neutral-900 outline-none focus:bg-white focus:border-black resize-none"><?= htmlspecialchars($koko['public_key'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-100 flex justify-end">
                        <button type="submit" class="bg-black hover:bg-neutral-800 text-white font-black px-8 py-3.5 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                            Save Koko Credentials &amp; Fee
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
        <?php if ($message): ?>
            Swal.fire({ toast: true, position: 'top-end', icon: '<?= $messageType; ?>', title: '<?= addslashes($message); ?>', showConfirmButton: false, timer: 3000, timerProgressBar: true });
        <?php endif; ?>
    </script>
</body>
</html>