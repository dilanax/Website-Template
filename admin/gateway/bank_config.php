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

// Ensure Discount Columns Exist in payment_gateways
try {
    $col_check = $pdo->query("SHOW COLUMNS FROM `payment_gateways` LIKE 'enable_discount'")->fetch();
    if (!$col_check) {
        $pdo->exec("ALTER TABLE `payment_gateways` 
            ADD COLUMN `enable_discount` TINYINT(1) DEFAULT 0,
            ADD COLUMN `discount_type` VARCHAR(20) DEFAULT 'percentage',
            ADD COLUMN `discount_value` DECIMAL(10,2) DEFAULT 0.00");
    }
} catch (Throwable $t) {}

// Fetch Bank Transfer Gateway Settings (For Discount & Display Name)
$bank_gw = [];
try {
    $gw_stmt = $pdo->prepare("SELECT * FROM `payment_gateways` WHERE `gateway_id` = 'bank_transfer' LIMIT 1");
    $gw_stmt->execute();
    $bank_gw = $gw_stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    if (empty($bank_gw)) {
        $pdo->exec("INSERT INTO `payment_gateways` (`gateway_id`, `display_name`, `is_active`, `environment`, `enable_discount`, `discount_type`, `discount_value`) VALUES ('bank_transfer', 'Direct Bank Transfer / Deposit', 1, 'live', 0, 'percentage', 0.00)");
        $gw_stmt->execute();
        $bank_gw = $gw_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {}

$enable_discount = (int)($bank_gw['enable_discount'] ?? 0);
$discount_type   = ($bank_gw['discount_type'] ?? 'percentage') === 'fixed' ? 'fixed' : 'percentage';
$discount_value  = (float)($bank_gw['discount_value'] ?? 0.00);
$display_name    = $bank_gw['display_name'] ?? 'Direct Bank Transfer / Deposit';

// Fetch Bank Accounts List
$accounts = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM `bank_accounts` ORDER BY `id` DESC");
    $stmt->execute();
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

// Check Edit Mode
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit_acc = null;
if ($edit_id > 0) {
    try {
        $e_stmt = $pdo->prepare("SELECT * FROM `bank_accounts` WHERE `id` = ?");
        $e_stmt->execute([$edit_id]);
        $edit_acc = $e_stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $edit_acc = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direct Bank Transfer Configuration | 4MEN COLLECTION Admin</title>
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
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Payment Methods &amp; Wire Deposit</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Direct Bank Transfer Setup</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="payment_controller.php" class="text-xs sm:text-sm font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2.5 rounded-2xl transition shadow-2xs">
                    &larr; Back to Gateways
                </a>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            <div class="max-w-6xl mx-auto space-y-6">

                <!-- TOP CARD: BANK TRANSFER CHECKOUT DISCOUNT & DISPLAY SETTINGS -->
                <div class="bg-white rounded-3xl border border-neutral-200/90 p-6 sm:p-8 shadow-xs">
                    <form action="payment_action.php" method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="save_bank_discount">

                        <div class="border-b border-neutral-100 pb-4 flex items-center justify-between flex-wrap gap-3">
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <h2 class="font-black text-base uppercase tracking-wider text-neutral-900">Bank Transfer Checkout Discount</h2>
                                    <span id="discount_status_badge" class="text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full border <?= $enable_discount ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-neutral-100 text-neutral-500 border-neutral-200'; ?>">
                                        <?= $enable_discount ? 'ACTIVE' : 'DISABLED'; ?>
                                    </span>
                                </div>
                                <p class="text-xs text-neutral-400 mt-0.5">Automatically apply a Fixed (LKR) or Percentage (%) discount when customers choose Direct Bank Transfer at checkout.</p>
                            </div>

                            <label class="flex items-center gap-3 cursor-pointer select-none">
                                <span class="text-xs font-black uppercase tracking-wider text-neutral-800">Enable Discount</span>
                                <span class="status-switch">
                                    <input type="checkbox" name="enable_discount" id="enable_discount_toggle" value="1" <?= $enable_discount ? 'checked' : ''; ?> onchange="updateDiscountStatusUI(this)">
                                    <span class="status-slider"></span>
                                </span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <!-- Checkout Display Name -->
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Checkout Display Title *</label>
                                <input type="text" name="display_name" required value="<?= htmlspecialchars($display_name); ?>" placeholder="Direct Bank Transfer / Deposit" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-neutral-900 outline-none focus:bg-white focus:border-black transition">
                                <p class="text-[10px] text-neutral-400 mt-1">Title displayed on the customer checkout screen.</p>
                            </div>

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
                                    <?= $discount_type === 'fixed' ? 'e.g. Enter 500.00 for Rs. 500 off.' : 'e.g. Enter 5.00 for 5% off order subtotal.'; ?>
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-neutral-100 flex justify-end">
                            <button type="submit" class="bg-black hover:bg-neutral-800 text-white font-black px-7 py-3 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                                Save Discount Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- BOTTOM GRID: ADD/EDIT BANK ACCOUNT & ACTIVE BANK ACCOUNTS LIST -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    
                    <!-- Left 5 Columns: Add / Edit Bank Account Form -->
                    <div class="lg:col-span-5 bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs space-y-5">
                        <div class="border-b border-neutral-100 pb-3.5">
                            <h2 class="text-sm sm:text-base font-black text-neutral-900 uppercase tracking-wider">
                                <?= $edit_acc ? 'Edit Bank Account' : '+ Add New Bank Account'; ?>
                            </h2>
                            <p class="text-xs text-neutral-400 mt-0.5">Configure bank details shown when customers select Bank Transfer.</p>
                        </div>

                        <form action="payment_action.php" method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="save_bank_account">
                            <input type="hidden" name="account_id" value="<?= $edit_acc ? (int)$edit_acc['id'] : 0; ?>">

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Bank Name *</label>
                                <input type="text" name="bank_name" required value="<?= htmlspecialchars($edit_acc['bank_name'] ?? ''); ?>" placeholder="e.g. Commercial Bank / Sampath Bank" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black transition">
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Account Holder Name *</label>
                                <input type="text" name="account_name" required value="<?= htmlspecialchars($edit_acc['account_name'] ?? ''); ?>" placeholder="e.g. 4MEN COLLECTION (Pvt) Ltd" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black transition">
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Account Number *</label>
                                <input type="text" name="account_number" required value="<?= htmlspecialchars($edit_acc['account_number'] ?? ''); ?>" placeholder="e.g. 1000XXXXXX" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono font-bold text-neutral-900 outline-none focus:bg-white focus:border-black transition">
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Branch Name *</label>
                                <input type="text" name="branch_name" required value="<?= htmlspecialchars($edit_acc['branch_name'] ?? ''); ?>" placeholder="e.g. Colombo Main Branch" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black transition">
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Deposit Instructions <span class="text-neutral-400 font-normal">(Optional)</span></label>
                                <textarea name="instructions" rows="2" placeholder="e.g. Please WhatsApp your deposit slip with Order ID." class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs text-neutral-900 outline-none focus:bg-white focus:border-black transition"><?= htmlspecialchars($edit_acc['instructions'] ?? ''); ?></textarea>
                            </div>

                            <div class="flex items-center gap-3 pt-2">
                                <button type="submit" class="flex-1 bg-black hover:bg-neutral-800 text-white font-black py-3.5 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                                    <?= $edit_acc ? 'Update Account' : 'Save Bank Account'; ?>
                                </button>
                                <?php if ($edit_acc): ?>
                                    <a href="bank_config.php" class="bg-neutral-100 hover:bg-neutral-200 text-neutral-700 font-bold px-5 py-3.5 rounded-2xl text-xs uppercase tracking-wider transition">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Right 7 Columns: Active Accounts List -->
                    <div class="lg:col-span-7">
                        <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs">
                            <div class="flex justify-between items-center border-b border-neutral-100 pb-3.5 mb-5">
                                <div>
                                    <h2 class="text-sm sm:text-base font-black text-neutral-900 uppercase tracking-wider">Active Bank Accounts</h2>
                                    <p class="text-xs text-neutral-400 mt-0.5">Accounts visible to customers at checkout.</p>
                                </div>
                                <span class="text-xs font-black text-neutral-900 bg-neutral-100 border border-neutral-200 px-3 py-1 rounded-xl">
                                    <?= count($accounts); ?> Account(s)
                                </span>
                            </div>

                            <?php if (empty($accounts)): ?>
                                <div class="text-center py-10 text-neutral-400 text-xs font-medium border-2 border-dashed border-neutral-200 rounded-2xl bg-neutral-50">
                                    No bank accounts configured yet. Add your primary bank account on the left.
                                </div>
                            <?php else: ?>
                                <div class="space-y-3.5">
                                    <?php foreach ($accounts as $acc): ?>
                                        <div class="p-4 sm:p-5 bg-neutral-50 border border-neutral-200/90 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-black transition-colors">
                                            <div class="space-y-1 min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <h3 class="font-black text-neutral-900 text-sm uppercase tracking-tight"><?= htmlspecialchars($acc['bank_name']); ?></h3>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-600 bg-white border border-neutral-200 px-2.5 py-0.5 rounded-md"><?= htmlspecialchars($acc['branch_name']); ?></span>
                                                </div>
                                                <p class="text-xs sm:text-sm font-mono font-black text-black select-all">Acc: <?= htmlspecialchars($acc['account_number']); ?></p>
                                                <p class="text-xs text-neutral-600 font-medium">Holder: <strong class="text-neutral-900"><?= htmlspecialchars($acc['account_name']); ?></strong></p>
                                                <?php if (!empty($acc['instructions'])): ?>
                                                    <p class="text-[11px] text-neutral-400 italic pt-0.5"><?= htmlspecialchars($acc['instructions']); ?></p>
                                                <?php endif; ?>
                                            </div>

                                            <div class="flex items-center gap-2 shrink-0 border-t sm:border-0 border-neutral-200 pt-3 sm:pt-0">
                                                <a href="bank_config.php?edit=<?= (int)$acc['id']; ?>" class="px-3.5 py-2 text-neutral-800 bg-white border border-neutral-200 hover:bg-black hover:text-white hover:border-black rounded-xl text-xs font-bold uppercase tracking-wider transition">
                                                    Edit
                                                </a>
                                                <form action="payment_action.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this bank account?');">
                                                    <input type="hidden" name="action" value="delete_bank_account">
                                                    <input type="hidden" name="id" value="<?= (int)$acc['id']; ?>">
                                                    <button type="submit" class="px-3.5 py-2 text-rose-600 bg-white border border-neutral-200 hover:bg-rose-600 hover:text-white hover:border-rose-600 rounded-xl text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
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
                if (helperText) helperText.textContent = 'e.g. Enter 500.00 for Rs. 500 off.';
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