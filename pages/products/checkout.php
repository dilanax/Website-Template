<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection with Fallback
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
} elseif (file_exists(__DIR__ . '/../../config/db.php')) {
    require_once __DIR__ . '/../../config/db.php';
}

// Restore Cart from Backup if cancelled on PayHere or Koko
if (empty($_SESSION['cart']) && !empty($_SESSION['cart_backup'])) {
    $_SESSION['cart'] = $_SESSION['cart_backup'];
}

// Redirect to shop if cart is empty
if (empty($_SESSION['cart'])) {
    echo "<script>window.location.href = '/shop';</script>";
    exit;
}

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// 1. AJAX Actions (Shipping calculation & Order Placement)
require_once __DIR__ . '/checkout/ajax_handler.php';

// 2. Fetch All Active Payment Gateways
$active_gateways = [];
$active_gateway_ids = [];
$payhere_gateway = null;
$is_payhere_active = false;
$is_koko_active = false;

try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $gw_stmt = $pdo->query("SELECT * FROM payment_gateways WHERE is_active = 1 ORDER BY id ASC");
        if ($gw_stmt) {
            $active_gateways = $gw_stmt->fetchAll(PDO::FETCH_ASSOC);
            $active_gateway_ids = array_column($active_gateways, 'gateway_id');
        }

        foreach ($active_gateways as $gw) {
            if ($gw['gateway_id'] === 'payhere' && !empty($gw['merchant_id'])) {
                $payhere_gateway = $gw;
                $is_payhere_active = true;
            }
            if ($gw['gateway_id'] === 'koko' && !empty($gw['merchant_id'])) {
                $is_koko_active = true;
            }
        }
    }
} catch (Exception $e) {
    $active_gateways = [];
    $active_gateway_ids = [];
    $is_payhere_active = false;
    $is_koko_active = false;
}

// 3. Fetch Active Bank Accounts
$active_bank_accounts = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $b_stmt = $pdo->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY id ASC");
        if ($b_stmt) {
            $active_bank_accounts = $b_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Exception $e) {
    $active_bank_accounts = [];
}

// 4. Fetch Cart Items & Initial Subtotal for UI
$cart_items = [];
$initial_subtotal = 0;

foreach ($_SESSION['cart'] as $key => $item) {
    $pid = (int)$item['product_id'];
    $vid = (int)$item['variation_id'];
    $qty = (int)$item['quantity'];

    $stmt = $pdo->prepare("SELECT name, main_image, regular_price, sale_price FROM products WHERE id = ?");
    $stmt->execute([$pid]);
    $p = $stmt->fetch();

    if ($p) {
        $price = $p['sale_price'] > 0 ? $p['sale_price'] : $p['regular_price'];
        $var_name = '';
        if ($vid > 0) {
            $v_stmt = $pdo->prepare("SELECT variation_name, regular_price, sale_price FROM product_variations WHERE id = ?");
            $v_stmt->execute([$vid]);
            $v = $v_stmt->fetch();
            if ($v) {
                $price = $v['sale_price'] > 0 ? $v['sale_price'] : $v['regular_price'];
                $var_name = $v['variation_name'];
            }
        }
        $item_total = $price * $qty;
        $initial_subtotal += $item_total;
        
        $cart_items[] = [
            'name'           => $p['name'],
            'variation_name' => $var_name,
            'qty'            => $qty,
            'total'          => $item_total
        ];
    }
}

// Flash message from Cancellation / Action (PayHere or Koko Return)
$flash_msg  = $_SESSION['swal_msg'] ?? '';
$flash_type = $_SESSION['swal_type'] ?? '';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

if (isset($_GET['cancelled'])) {
    $flash_msg = "Your payment session was cancelled. You may select another payment method or try again.";
}
?>

<!-- Load SweetAlert2 Library for checkout dialogs -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.title = "Order Checkout | 4MEN COLLECTION";
</script>

<!-- Outer Full-Width Container -->
<div class="w-full bg-white dark:bg-black text-neutral-900 dark:text-neutral-100 py-6 sm:py-10 min-h-screen relative transition-colors selection:bg-black selection:text-white dark:selection:bg-white dark:selection:text-black">
    
    <!-- Success Confirmation Modal -->
    <?php require_once __DIR__ . '/checkout/modal.php'; ?>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-12 2xl:px-16">
        
        <!-- Breadcrumbs & Heading -->
        <div class="w-full mb-8 border-b border-neutral-200 dark:border-neutral-800 pb-6">
            <nav class="flex items-center text-[10px] font-bold tracking-[0.2em] uppercase text-neutral-400 dark:text-neutral-500 mb-2 gap-2">
                <a href="/" class="hover:text-black dark:hover:text-white transition-colors">Home</a>
                <span>/</span>
                <a href="/cart" class="hover:text-black dark:hover:text-white transition-colors">Shopping Bag</a>
                <span>/</span>
                <span class="text-black dark:text-white">Checkout</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold uppercase tracking-tight text-black dark:text-white leading-none">
                Order Checkout
            </h1>
            <p class="text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 mt-2">
                Provide your delivery destination and confirm your bespoke order placement
            </p>
        </div>

        <!-- Cancellation Notice (PayHere or Koko Return) -->
        <?php if (!empty($flash_msg)): ?>
            <div class="w-full mb-6 p-4 rounded-2xl bg-neutral-100 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 text-black dark:text-white text-xs sm:text-sm font-semibold flex items-center gap-3">
                <svg class="w-5 h-5 text-neutral-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span><?= htmlspecialchars($flash_msg); ?></span>
            </div>
        <?php endif; ?>

        <!-- Returning Client Notice Banner -->
        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="w-full mb-8 bg-neutral-50 dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 text-neutral-900 dark:text-neutral-100 p-4 sm:p-5 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between shadow-xs gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-black text-white dark:bg-white dark:text-black flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <div>
                        <p class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black dark:text-white">Already a registered client?</p>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Sign in for faster checkout. New to 4MEN COLLECTION? Proceed below and your order will be confirmed seamlessly.</p>
                    </div>
                </div>
                <a href="/login" class="bg-black text-white dark:bg-white dark:text-black hover:opacity-90 px-6 py-2.5 rounded-xl text-xs font-bold uppercase tracking-widest transition shadow-xs text-center shrink-0 active:scale-95">Sign In</a>
            </div>
        <?php endif; ?>

        <!-- Main Checkout Grid Form -->
        <form id="checkout-form" method="POST" action="" class="w-full grid grid-cols-1 lg:grid-cols-12 gap-8 xl:gap-10 items-start">
            <input type="hidden" name="action" value="place_order">
            <input type="hidden" name="zone_id" id="hidden_zone_id" value="">
            
            <!-- Left 7/8 Cols: Client & Delivery Information -->
            <div class="lg:col-span-7 xl:col-span-8 space-y-6 w-full">
                <?php require_once __DIR__ . '/checkout/billing_form.php'; ?>
            </div>

            <!-- Right 5/4 Cols: Order Summary & Payment Methods -->
            <div class="lg:col-span-5 xl:col-span-4 w-full">
                <?php require_once __DIR__ . '/checkout/order_summary.php'; ?>
            </div>
        </form>

    </div>
</div>

<!-- Scripts & Styles -->
<?php require_once __DIR__ . '/checkout/scripts.php'; ?>