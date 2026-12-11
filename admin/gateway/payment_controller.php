<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Security Check
$user_role = $_SESSION['user_role'] ?? '';
if (!isset($_SESSION['user_id']) || !in_array($user_role, ['admin', 'shop_admin'])) { 
    header("Location: /login"); 
    exit; 
}

// Database Connection with Absolute Path fallback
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
    die("Database configuration file not found at: " . htmlspecialchars($db_path));
}

// SweetAlert Messages
$message = $_SESSION['swal_msg'] ?? '';
$messageType = $_SESSION['swal_type'] ?? '';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

// Auto-create bank_accounts table, RSA Key columns, Handling fee columns, Discount columns & seed gateways
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `bank_accounts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `bank_name` VARCHAR(100) NOT NULL,
        `account_name` VARCHAR(150) NOT NULL,
        `account_number` VARCHAR(50) NOT NULL,
        `branch_name` VARCHAR(100) NOT NULL,
        `instructions` TEXT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Auto-add RSA Key columns to payment_gateways if missing
    $col_check = $pdo->query("SHOW COLUMNS FROM payment_gateways LIKE 'private_key'")->fetch();
    if (!$col_check) {
        $pdo->exec("ALTER TABLE payment_gateways 
            ADD COLUMN public_key TEXT NULL AFTER app_secret, 
            ADD COLUMN private_key TEXT NULL AFTER public_key");
    }

    // Auto-add Handling fee columns if missing
    $fee_col_check = $pdo->query("SHOW COLUMNS FROM payment_gateways LIKE 'enable_handling_fee'")->fetch();
    if (!$fee_col_check) {
        $pdo->exec("ALTER TABLE payment_gateways 
            ADD COLUMN enable_handling_fee TINYINT(1) DEFAULT 0 AFTER is_active,
            ADD COLUMN handling_fee_percentage DECIMAL(5,2) DEFAULT 0.00 AFTER enable_handling_fee,
            ADD COLUMN handling_fee_fixed DECIMAL(10,2) DEFAULT 0.00 AFTER handling_fee_percentage");
    }

    // Auto-add Discount columns if missing
    $disc_col_check = $pdo->query("SHOW COLUMNS FROM payment_gateways LIKE 'enable_discount'")->fetch();
    if (!$disc_col_check) {
        $pdo->exec("ALTER TABLE payment_gateways 
            ADD COLUMN enable_discount TINYINT(1) DEFAULT 0,
            ADD COLUMN discount_type VARCHAR(20) DEFAULT 'percentage',
            ADD COLUMN discount_value DECIMAL(10,2) DEFAULT 0.00");
    }

    $existing_gids = $pdo->query("SELECT gateway_id FROM payment_gateways")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    
    if (!in_array('cod', $existing_gids)) {
        $pdo->exec("INSERT INTO payment_gateways (gateway_id, display_name, is_active, environment) VALUES ('cod', 'Cash On Delivery (COD)', 1, 'live')");
    }
    if (!in_array('bank_transfer', $existing_gids)) {
        $pdo->exec("INSERT INTO payment_gateways (gateway_id, display_name, is_active, environment) VALUES ('bank_transfer', 'Direct Bank Transfer / Deposit', 1, 'live')");
    }
    if (!in_array('payhere', $existing_gids)) {
        $pdo->exec("INSERT INTO payment_gateways (gateway_id, display_name, is_active, environment) VALUES ('payhere', 'Pay Online (Card / PayHere)', 0, 'sandbox')");
    }
    if (!in_array('koko', $existing_gids)) {
        $pdo->exec("INSERT INTO payment_gateways (gateway_id, display_name, is_active, environment) VALUES ('koko', 'Koko: Buy Now, Pay in 3 (0% Interest)', 0, 'sandbox')");
    }
    if (!in_array('payzy', $existing_gids)) {
        $pdo->exec("INSERT INTO payment_gateways (gateway_id, display_name, is_active, environment, merchant_id, merchant_secret) VALUES ('payzy', 'Payzy: Pay in Installments / Cards', 0, 'sandbox', '2', '$2b$12$82C876HIXARFRAF8iQB6JO2C5Zc9NeEZqCwcLY2eJe2klTw.EGvWy')");
    }
} catch (Throwable $t) {}

// Fetch All Gateways
try {
    $stmt = $pdo->prepare("SELECT * FROM `payment_gateways` ORDER BY `id` ASC");
    $stmt->execute();
    $gateways = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateways &amp; Checkout Methods | 4MEN COLLECTION Admin</title>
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

        /* Pure CSS Bulletproof Toggle Switch */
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
    } elseif (file_exists(__DIR__ . '/../sidebar.php')) { 
        require_once __DIR__ . '/../sidebar.php'; 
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
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Checkout Architecture</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Payment Gateways &amp; Methods</h1>
                </div>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <a href="../orders/order_sessions.php" class="inline-flex items-center gap-2 bg-white hover:bg-neutral-50 border border-neutral-300 hover:border-black text-neutral-800 px-4 py-2 rounded-2xl text-xs font-bold transition shadow-2xs uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Gateway Sessions</span>
                </a>

                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-2xl border border-neutral-200 text-xs font-bold text-neutral-700 bg-white shadow-2xs">
                    <span>Active: <strong class="text-neutral-900 font-black"><?= count(array_filter($gateways, fn($g) => (int)($g['is_active'] ?? 0) === 1)); ?></strong> / <?= count($gateways); ?></span>
                </span>
            </div>
        </header>

        <!-- Main Full Width Content -->
        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9 space-y-6">
            
            <div class="bg-white rounded-3xl border border-neutral-200/90 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs sm:text-sm text-neutral-500 font-medium leading-relaxed">
                    Toggle and configure checkout options available to clients (PayHere Card Gateway, Koko Buy Now Pay Later, Payzy Installments, Bank Wire Deposit, and Cash on Delivery). Configure gateway convenience handling fees or checkout discounts directly within each gateway setup.
                </p>
                <span class="text-xs font-black uppercase tracking-wider text-neutral-400 shrink-0 bg-neutral-50 border border-neutral-200 px-3 py-1.5 rounded-xl">
                    100% Encrypted Transactions
                </span>
            </div>

            <!-- Gateways Stack -->
            <div class="w-full space-y-4">
                <?php if (empty($gateways)): ?>
                    <div class="bg-white border border-neutral-200 rounded-3xl p-12 text-center shadow-xs text-neutral-400 font-medium text-sm">
                        No payment methods configured in the database.
                    </div>
                <?php else: ?>
                    <?php foreach ($gateways as $g): 
                        $gid = $g['gateway_id'] ?? '';
                        $is_payhere = ($gid === 'payhere');
                        $is_koko = ($gid === 'koko');
                        $is_payzy = ($gid === 'payzy');
                        $is_bank = ($gid === 'bank_transfer');
                        $is_cod = ($gid === 'cod');
                        $is_active = (int)($g['is_active'] ?? 0);

                        $fee_enabled = (int)($g['enable_handling_fee'] ?? 0);
                        $fee_percent = (float)($g['handling_fee_percentage'] ?? 0);
                        $fee_fixed   = (float)($g['handling_fee_fixed'] ?? 0);

                        $disc_enabled = (int)($g['enable_discount'] ?? 0);
                        $disc_type    = $g['discount_type'] ?? 'percentage';
                        $disc_value   = (float)($g['discount_value'] ?? 0);
                    ?>
                        <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 sm:p-7 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-5 transition-all duration-200 hover:border-black <?= $is_active ? 'border-l-4 border-l-black' : 'opacity-70 bg-neutral-50/50'; ?>">
                            
                            <!-- Left: Details, Status Badges & Surcharge/Discount Info -->
                            <div class="space-y-2 min-w-0">
                                <div class="flex items-center gap-3 flex-wrap">
                                    <h3 class="font-black text-neutral-900 text-base sm:text-lg uppercase tracking-tight">
                                        <?= htmlspecialchars($g['display_name'] ?? ''); ?>
                                    </h3>

                                    <!-- Status Checker Badge -->
                                    <?php if ($is_active): ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Active at Checkout
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-neutral-100 text-neutral-500 border border-neutral-200">
                                            <span class="w-2 h-2 rounded-full bg-neutral-400"></span>
                                            Disabled
                                        </span>
                                    <?php endif; ?>

                                    <!-- Environment Badge for PayHere, Koko & Payzy -->
                                    <?php if ($is_payhere || $is_koko || $is_payzy): ?>
                                        <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-md border <?= ($g['environment'] ?? '') === 'live' ? 'bg-black text-white border-black' : 'bg-amber-50 text-amber-800 border-amber-200'; ?>">
                                            <?= ($g['environment'] ?? '') === 'live' ? 'LIVE GATEWAY' : 'SANDBOX / QA'; ?>
                                        </span>
                                    <?php endif; ?>

                                    <!-- Checkout Discount Badge -->
                                    <?php if ($disc_enabled && $disc_value > 0): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-50 border border-emerald-200 text-emerald-800">
                                            <span>Discount:</span>
                                            <strong class="font-black font-mono">
                                                <?= $disc_type === 'fixed' ? '-LKR ' . number_format($disc_value, 0) : '-' . number_format($disc_value, 1) . '%'; ?>
                                            </strong>
                                        </span>
                                    <?php endif; ?>

                                    <!-- Gateway Convenience Surcharge Badge -->
                                    <?php if ($fee_enabled && ($fee_percent > 0 || $fee_fixed > 0)): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-neutral-100 border border-neutral-300 text-neutral-800">
                                            <span>Surcharge:</span>
                                            <strong class="font-black font-mono">
                                                <?= $fee_percent > 0 ? '+' . number_format($fee_percent, 1) . '%' : ''; ?>
                                                <?= ($fee_percent > 0 && $fee_fixed > 0) ? ' + ' : ''; ?>
                                                <?= $fee_fixed > 0 ? 'LKR ' . number_format($fee_fixed, 0) : ''; ?>
                                            </strong>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <p class="text-xs text-neutral-400 font-medium flex items-center gap-2">
                                    <span>Method ID:</span>
                                    <span class="font-mono bg-neutral-100 border border-neutral-200 px-2 py-0.5 rounded-md text-neutral-800 font-bold text-xs"><?= htmlspecialchars($gid); ?></span>
                                </p>
                            </div>

                            <!-- Right: Config Buttons & Status Switch -->
                            <div class="flex items-center gap-4 shrink-0 border-t border-neutral-100 md:border-0 pt-4 md:pt-0 justify-between md:justify-end flex-wrap">
                                
                                <?php if ($is_bank): ?>
                                    <a href="bank_config.php" class="text-xs sm:text-sm font-bold text-neutral-800 bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-4 py-2.5 rounded-2xl transition shadow-2xs cursor-pointer">
                                        Manage Bank &amp; Discount &rarr;
                                    </a>
                                <?php elseif ($is_payhere): ?>
                                    <a href="payhere_config.php" class="text-xs sm:text-sm font-bold text-neutral-800 bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-4 py-2.5 rounded-2xl transition shadow-2xs cursor-pointer">
                                        Configure PayHere API &rarr;
                                    </a>
                                <?php elseif ($is_koko): ?>
                                    <a href="koko_config.php" class="text-xs sm:text-sm font-bold text-neutral-800 bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-4 py-2.5 rounded-2xl transition shadow-2xs cursor-pointer">
                                        Configure Koko API &rarr;
                                    </a>
                                <?php elseif ($is_payzy): ?>
                                    <a href="payzy_config.php" class="text-xs sm:text-sm font-bold text-neutral-800 bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-4 py-2.5 rounded-2xl transition shadow-2xs cursor-pointer">
                                        Configure Payzy API &rarr;
                                    </a>
                                <?php elseif ($is_cod): ?>
                                    <a href="cod_config.php" class="text-xs sm:text-sm font-bold text-neutral-800 bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-4 py-2.5 rounded-2xl transition shadow-2xs cursor-pointer">
                                        Configure COD &amp; Discount &rarr;
                                    </a>
                                <?php endif; ?>

                                <!-- Status Switch / Toggle Form -->
                                <form action="payment_action.php" method="POST" class="flex items-center gap-2.5">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= (int)($g['id'] ?? 0); ?>">
                                    <input type="hidden" name="current_status" value="<?= $is_active; ?>">
                                    
                                    <label class="status-switch" title="Toggle <?= htmlspecialchars($g['display_name'] ?? ''); ?> status">
                                        <input type="checkbox" id="toggle_<?= (int)($g['id'] ?? 0); ?>" <?= $is_active ? 'checked' : ''; ?> onchange="this.form.submit()">
                                        <span class="status-slider"></span>
                                    </label>

                                    <span class="text-xs font-black uppercase tracking-wider <?= $is_active ? 'text-black' : 'text-neutral-400'; ?> w-7 text-center">
                                        <?= $is_active ? 'ON' : 'OFF'; ?>
                                    </span>
                                </form>

                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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