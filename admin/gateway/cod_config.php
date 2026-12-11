<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Security Check
if (empty($_SESSION['user_id'])) {
    header("Location: /login");
    exit;
}

$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['admin', 'shop_admin'];
if (!in_array($user_role, $allowed_roles)) {
    header("Location: /login");
    exit;
}

// Database Connection
$db_path = __DIR__ . '/../../config/db.php';
if (!file_exists($db_path)) {
    $db_path = dirname(__DIR__, 2) . '/config/db.php';
}
require_once $db_path;

// SweetAlert Messages
$message = $_SESSION['swal_msg'] ?? '';
$messageType = $_SESSION['swal_type'] ?? '';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

// Ensure Discount & Handling Fee Columns Exist in payment_gateways
try {
    $col_check = $pdo->query("SHOW COLUMNS FROM `payment_gateways` LIKE 'enable_discount'")->fetch();
    if (!$col_check) {
        $pdo->exec("ALTER TABLE `payment_gateways` 
            ADD COLUMN `enable_discount` TINYINT(1) DEFAULT 0,
            ADD COLUMN `discount_type` VARCHAR(20) DEFAULT 'percentage',
            ADD COLUMN `discount_value` DECIMAL(10,2) DEFAULT 0.00");
    }

    $fee_col_check = $pdo->query("SHOW COLUMNS FROM `payment_gateways` LIKE 'enable_handling_fee'")->fetch();
    if (!$fee_col_check) {
        $pdo->exec("ALTER TABLE `payment_gateways` 
            ADD COLUMN `enable_handling_fee` TINYINT(1) DEFAULT 0 AFTER `is_active`,
            ADD COLUMN `handling_fee_percentage` DECIMAL(5,2) DEFAULT 0.00 AFTER `enable_handling_fee`,
            ADD COLUMN `handling_fee_fixed` DECIMAL(10,2) DEFAULT 0.00 AFTER `handling_fee_percentage`");
    }
} catch (Throwable $t) {}

// Fetch COD Gateway Settings
$cod_gw = [];
try {
    $gw_stmt = $pdo->prepare("SELECT * FROM `payment_gateways` WHERE `gateway_id` = 'cod' LIMIT 1");
    $gw_stmt->execute();
    $cod_gw = $gw_stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    if (empty($cod_gw)) {
        $pdo->exec("INSERT INTO `payment_gateways` (`gateway_id`, `display_name`, `is_active`, `environment`, `enable_discount`, `discount_type`, `discount_value`) VALUES ('cod', 'Cash On Delivery (COD)', 1, 'live', 0, 'percentage', 0.00)");
        $gw_stmt->execute();
        $cod_gw = $gw_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {}

$is_active               = (int)($cod_gw['is_active'] ?? 1);
$display_name            = $cod_gw['display_name'] ?? 'Cash On Delivery (COD)';
$enable_discount         = (int)($cod_gw['enable_discount'] ?? 0);
$discount_type           = ($cod_gw['discount_type'] ?? 'percentage') === 'fixed' ? 'fixed' : 'percentage';
$discount_value          = (float)($cod_gw['discount_value'] ?? 0.00);
$enable_handling_fee     = (int)($cod_gw['enable_handling_fee'] ?? 0);
$handling_fee_percentage = (float)($cod_gw['handling_fee_percentage'] ?? 0.00);
$handling_fee_fixed      = (float)($cod_gw['handling_fee_fixed'] ?? 0.00);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash On Delivery (COD) Configuration | 4MEN COLLECTION Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body, input, textarea, select, button { font-family: 'Poppins', sans-serif !important; }
        h1, h2, h3, .heading-font { font-family: 'Outfit', sans-serif !important; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f5f5f5; }
        ::-webkit-scrollbar-thumb { background: #d4d4d4; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #737373; }

        /* Pure CSS Toggle Switch */
        .status-switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 26px;
        }
        .status-switch input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }
        .status-slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #e5e5e5;
            transition: all 0.25s ease-in-out;
            border-radius: 9999px;
            border: 1px solid #d4d4d4;
        }
        .status-slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 2px;
            bottom: 2px;
            background-color: #ffffff;
            transition: all 0.25s ease-in-out;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }
        .status-switch input:checked + .status-slider {
            background-color: #000000;
            border-color: #000000;
        }
        .status-switch input:checked + .status-slider:before {
            transform: translateX(22px);
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists(__DIR__ . '/../includes/sidebar.php')) { 
        require_once __DIR__ . '/../includes/sidebar.php'; 
    } elseif (file_exists(__DIR__ . '/../../sidebar.php')) { 
        require_once __DIR__ . '/../../sidebar.php'; 
    } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Top Sticky Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Payment Methods &amp; Cash Collection</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Cash On Delivery (COD) Setup</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="payment_controller.php" class="text-xs sm:text-sm font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2.5 rounded-2xl transition shadow-2xs">
                    &larr; Back to Gateways
                </a>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            <form action="payment_action.php" method="POST" class="max-w-4xl mx-auto space-y-6">
                <input type="hidden" name="action" value="save_cod">

                <!-- 1. General Status & Display Name Card -->
                <div class="bg-white rounded-3xl border border-neutral-200/90 p-6 sm:p-8 shadow-xs space-y-6">
                    <div class="border-b border-neutral-100 pb-4 flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <h2 class="font-black text-base uppercase tracking-wider text-neutral-900">COD Gateway Availability</h2>
                            <p class="text-xs text-neutral-400 mt-0.5">Enable or disable Cash On Delivery at checkout and customize its display label.</p>
                        </div>

                        <label class="flex items-center gap-3 cursor-pointer select-none">
                            <span class="text-xs font-black uppercase tracking-wider text-neutral-800">Enable at Checkout</span>
                            <span class="status-switch">
                                <input type="checkbox" name="is_active" value="1" <?= $is_active ? 'checked' : ''; ?>>
                                <span class="status-slider"></span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Checkout Display Title *</label>
                        <input type="text" name="display_name" required value="<?= htmlspecialchars($display_name); ?>" placeholder="Cash On Delivery (COD)" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:bg-white focus:border-black transition">
                        <p class="text-[10px] text-neutral-400 mt-1">Title displayed on the customer checkout screen.</p>
                    </div>
                </div>

                <!-- 2. COD Checkout Discount Card -->
                <div class="bg-white rounded-3xl border border-neutral-200/90 p-6 sm:p-8 shadow-xs space-y-6">
                    <div class="border-b border-neutral-100 pb-4 flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h2 class="font-black text-base uppercase tracking-wider text-neutral-900">COD Checkout Discount</h2>
                                <span id="discount_status_badge" class="text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full border <?= $enable_discount ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-neutral-100 text-neutral-500 border-neutral-200'; ?>">
                                    <?= $enable_discount ? 'ACTIVE' : 'DISABLED'; ?>
                                </span>
                            </div>
                            <p class="text-xs text-neutral-400 mt-0.5">Automatically apply a Percentage (%) or Fixed (LKR) discount when customers choose Cash On Delivery.</p>
                        </div>

                        <label class="flex items-center gap-3 cursor-pointer select-none">
                            <span class="text-xs font-black uppercase tracking-wider text-neutral-800">Enable Discount</span>
                            <span class="status-switch">
                                <input type="checkbox" name="enable_discount" id="enable_discount_toggle" value="1" <?= $enable_discount ? 'checked' : ''; ?> onchange="updateDiscountStatusUI(this)">
                                <span class="status-slider"></span>
                            </span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Discount Type (Percentage vs Fixed) -->
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Discount Type *</label>
                            <select name="discount_type" id="discount_type_select" onchange="updateDiscountUnitLabel(this.value)" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:bg-white focus:border-black transition cursor-pointer">
                                <option value="percentage" <?= $discount_type === 'percentage' ? 'selected' : ''; ?>>Percentage Discount (%)</option>
                                <option value="fixed" <?= $discount_type === 'fixed' ? 'selected' : ''; ?>>Fixed Amount Discount (LKR)</option>
                            </select>
                            <p class="text-[10px] text-neutral-400 mt-1">Choose whether to deduct a % or fixed LKR amount.</p>
                        </div>

                        <!-- Discount Value -->
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Discount Amount *</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0" name="discount_value" id="discount_value_input" value="<?= htmlspecialchars(number_format($discount_value, 2, '.', '')); ?>" placeholder="0.00" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 pr-14 text-xs sm:text-sm font-mono font-black text-neutral-900 outline-none focus:bg-white focus:border-black transition">
                                <span id="discount_unit_badge" class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-black text-neutral-500">
                                    <?= $discount_type === 'fixed' ? 'LKR' : '%'; ?>
                                </span>
                            </div>
                            <p class="text-[10px] text-neutral-400 mt-1" id="discount_helper_text">
                                <?= $discount_type === 'fixed' ? 'e.g. Enter 300.00 for Rs. 300 off.' : 'e.g. Enter 5.00 for 5% off order subtotal.'; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 3. Optional COD Handling / Surcharge Fee Card -->
                <div class="bg-white rounded-3xl border border-neutral-200/90 p-6 sm:p-8 shadow-xs space-y-5">
                    <div class="border-b border-neutral-100 pb-4 flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900">COD Handling / Service Fee <span class="text-neutral-400 font-normal">(Optional)</span></h3>
                            <p class="text-xs text-neutral-400 mt-0.5">Optionally add a courier COD handling surcharge if you do not offer a discount.</p>
                        </div>
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="enable_handling_fee" value="1" <?= $enable_handling_fee ? 'checked' : ''; ?> class="w-4 h-4 rounded border-neutral-300 text-black focus:ring-0 cursor-pointer">
                            <span class="text-xs font-bold text-neutral-800">Enable Fee</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Fee Percentage (%)</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0" max="100" name="handling_fee_percentage" value="<?= htmlspecialchars(number_format($handling_fee_percentage, 2, '.', '')); ?>" placeholder="0.00" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-mono text-xs font-bold rounded-2xl px-4 py-3 pr-10 focus:bg-white focus:border-black outline-none transition">
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-black text-neutral-400">%</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Fixed Additional Fee (LKR)</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0" name="handling_fee_fixed" value="<?= htmlspecialchars(number_format($handling_fee_fixed, 2, '.', '')); ?>" placeholder="0.00" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-mono text-xs font-bold rounded-2xl px-4 py-3 pr-14 focus:bg-white focus:border-black outline-none transition">
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-black text-neutral-400">LKR</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-neutral-100 flex justify-end">
                        <button type="submit" class="bg-black hover:bg-neutral-800 text-white font-black px-8 py-3.5 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                            Save COD Configuration
                        </button>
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

        function updateDiscountStatusUI(chk) {
            const badge = document.getElementById('discount_status_badge');
            if (!badge) return;
            if (chk.checked) {
                badge.textContent = 'ACTIVE';
                badge.className = 'text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full border bg-emerald-50 text-emerald-800 border-emerald-200';
            } else {
                badge.textContent = 'DISABLED';
                badge.className = 'text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full border bg-neutral-100 text-neutral-500 border-neutral-200';
            }
        }

        function updateDiscountUnitLabel(type) {
            const unitBadge  = document.getElementById('discount_unit_badge');
            const helperText = document.getElementById('discount_helper_text');
            if (type === 'fixed') {
                if (unitBadge) unitBadge.textContent = 'LKR';
                if (helperText) helperText.textContent = 'e.g. Enter 300.00 for Rs. 300 off.';
            } else {
                if (unitBadge) unitBadge.textContent = '%';
                if (helperText) helperText.textContent = 'e.g. Enter 5.00 for 5% off order subtotal.';
            }
        }

        const headerOpenBtn = document.getElementById('mobile-menu-open-header');
        if (headerOpenBtn) {
            headerOpenBtn.addEventListener('click', function() {
                const actualOpenBtn = document.getElementById('mobile-menu-open');
                if (actualOpenBtn) actualOpenBtn.click();
            });
        }
    </script>
</body>
</html>