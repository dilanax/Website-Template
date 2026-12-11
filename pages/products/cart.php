<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection fallback
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/../../config/db.php')) {
        require_once __DIR__ . '/../../config/db.php';
    } elseif (file_exists(__DIR__ . '/../config/db.php')) {
        require_once __DIR__ . '/../config/db.php';
    } elseif (file_exists('config/db.php')) {
        require_once 'config/db.php';
    }
}

// Ensure cart array exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message     = '';
$messageType = '';

// ==========================================
// 1. AJAX & POST REQUESTS HANDLING
// ==========================================
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ADD TO CART
    if ($action === 'add') {
        $product_id   = (int)($_POST['product_id'] ?? 0);
        $variation_id = !empty($_POST['variation_id']) ? (int)$_POST['variation_id'] : 0;
        $quantity     = !empty($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

        if ($quantity < 1) {
            $quantity = 1;
        }

        $cart_key = $product_id . '_' . $variation_id;

        // SERVER-SIDE ANTI-DUPLICATE GUARD (Prevents double submission within 1.2 seconds)
        $now          = microtime(true);
        $debounce_key = 'last_add_' . $cart_key;

        if (isset($_SESSION[$debounce_key]) && ($now - (float)$_SESSION[$debounce_key] < 1.2)) {
            if ($is_ajax) {
                while (ob_get_level()) { ob_end_clean(); }
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'success', 'message' => 'Piece added to your LOOPZ bag!']);
                exit;
            }
            header("Location: /cart");
            exit;
        }

        $_SESSION[$debounce_key] = $now;

        // Add or increment quantity
        if (isset($_SESSION['cart'][$cart_key])) {
            $_SESSION['cart'][$cart_key]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$cart_key] = [
                'product_id'   => $product_id,
                'variation_id' => $variation_id,
                'quantity'     => $quantity
            ];
        }

        if ($is_ajax) {
            while (ob_get_level()) { ob_end_clean(); }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'success', 'message' => 'Piece added to your LOOPZ bag!']);
            exit;
        }

        $message     = "Piece added to your LOOPZ bag!";
        $messageType = "success";
    }

    // UPDATE QUANTITY
    if ($action === 'update') {
        if (isset($_POST['qty']) && is_array($_POST['qty'])) {
            foreach ($_POST['qty'] as $cart_key => $qty) {
                $qty = (int)$qty;
                if ($qty > 0 && isset($_SESSION['cart'][$cart_key])) {
                    $_SESSION['cart'][$cart_key]['quantity'] = $qty;
                } elseif ($qty <= 0) {
                    unset($_SESSION['cart'][$cart_key]);
                }
            }
        }
        $message     = "Shopping bag updated successfully!";
        $messageType = "success";
    }

    // REMOVE ITEM
    if ($action === 'remove') {
        $cart_key = $_POST['cart_key'] ?? '';
        if (isset($_SESSION['cart'][$cart_key])) {
            unset($_SESSION['cart'][$cart_key]);
            $message     = "Item removed from your shopping bag.";
            $messageType = "success";
        }
    }

    // Non-AJAX Form Redirect
    if (!$is_ajax) {
        header("Location: /cart?msg=" . urlencode($message) . "&type=" . $messageType);
        exit;
    }
}

// Flash Message Alerts
if (isset($_GET['msg'])) {
    $message     = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'success';
}

// ==========================================
// 2. FETCH CART DATA FROM DATABASE
// ==========================================
$cart_items  = [];
$subtotal    = 0.00;
$total_units = 0;

if (!empty($_SESSION['cart']) && isset($pdo) && $pdo instanceof PDO) {
    foreach ($_SESSION['cart'] as $key => $item) {
        $pid = (int)($item['product_id'] ?? 0);
        $vid = (int)($item['variation_id'] ?? 0);
        $qty = (int)($item['quantity'] ?? 1);

        $stmt = $pdo->prepare("SELECT id, name, slug, main_image, regular_price, sale_price, type FROM products WHERE id = ?");
        $stmt->execute([$pid]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($p) {
            $price    = ($p['sale_price'] > 0) ? (float)$p['sale_price'] : (float)$p['regular_price'];
            $image    = $p['main_image'];
            $var_name = '';

            // Fetch Variation details if variable item
            if ($vid > 0) {
                $v_stmt = $pdo->prepare("SELECT variation_name, image, regular_price, sale_price FROM product_variations WHERE id = ?");
                $v_stmt->execute([$vid]);
                $v = $v_stmt->fetch(PDO::FETCH_ASSOC);
                if ($v) {
                    $price = ($v['sale_price'] > 0) ? (float)$v['sale_price'] : (float)$v['regular_price'];
                    if (!empty($v['image'])) {
                        $image = $v['image'];
                    }
                    $var_name = (string)$v['variation_name'];
                }
            }

            $item_total   = $price * $qty;
            $subtotal    += $item_total;
            $total_units += $qty;

            $cart_items[] = [
                'cart_key'       => $key,
                'product_id'     => $pid,
                'variation_id'   => $vid,
                'name'           => $p['name'],
                'slug'           => $p['slug'],
                'image'          => !empty($image) ? '/' . ltrim(htmlspecialchars((string)$image), '/') : '/assets/images/placeholder-apparel.jpg',
                'variation_name' => $var_name,
                'price'          => $price,
                'quantity'       => $qty,
                'total'          => $item_total
            ];
        }
    }
}

// ==========================================
// 3. DYNAMIC FREE SHIPPING CHECK (FROM DB)
// ==========================================
$active_free_offer = null;
if (isset($pdo) && $pdo instanceof PDO && $subtotal > 0) {
    try {
        $stmt_offer = $pdo->query("
            SELECT r.*, p.name AS province_name 
            FROM geo_delivery_rates r
            LEFT JOIN geo_regions p ON r.province_id = p.id
            WHERE r.is_active = 1 
            AND (r.shipping_type = 'free' OR (r.min_order_free IS NOT NULL AND r.min_order_free > 0))
            ORDER BY r.min_order_free ASC, r.id ASC
            LIMIT 1
        ");
        $active_free_offer = $stmt_offer ? $stmt_offer->fetch(PDO::FETCH_ASSOC) : null;
    } catch (Throwable $e) {
        $active_free_offer = null;
    }
}

$has_free_threshold  = ($active_free_offer && !empty($active_free_offer['min_order_free']) && $active_free_offer['min_order_free'] > 0);
$free_threshold_val  = $has_free_threshold ? (float)$active_free_offer['min_order_free'] : 0.00;
$shipping_difference = $has_free_threshold ? max(0, $free_threshold_val - $subtotal) : 0;
$shipping_progress   = $has_free_threshold ? min(100, round(($subtotal / $free_threshold_val) * 100)) : 0;
$offer_region_label  = !empty($active_free_offer['province_name']) ? htmlspecialchars((string)$active_free_offer['province_name']) : 'Islandwide';
?>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 py-8 sm:py-12 min-h-[78vh] transition-colors duration-300 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black">
    <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14">

        <!-- Breadcrumbs & Header -->
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8 border-b border-neutral-200/80 dark:border-neutral-800 pb-6">
            <div>
                <nav class="flex items-center text-[10px] font-black tracking-[0.24em] uppercase text-neutral-400 dark:text-neutral-500 mb-2.5 gap-2" aria-label="Breadcrumb">
                    <a href="/" class="hover:text-[#111111] dark:hover:text-white transition">Home</a>
                    <span class="opacity-50">/</span>
                    <a href="/shop" class="hover:text-[#111111] dark:hover:text-white transition">Shop</a>
                    <span class="opacity-50">/</span>
                    <span class="text-[#111111] dark:text-white">Shopping Bag</span>
                </nav>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black uppercase tracking-tight text-[#111111] dark:text-white leading-none flex flex-wrap items-center gap-3">
                    <span>Your Bag</span>
                    <span class="text-[11px] font-black uppercase tracking-[0.16em] bg-[#F2EFE9] dark:bg-neutral-900 text-[#111111] dark:text-white border border-neutral-200/90 dark:border-neutral-800 px-3.5 py-1.5 rounded-full">
                        <?= $total_units; ?> <?= $total_units === 1 ? 'Item' : 'Items'; ?>
                    </span>
                </h1>
            </div>

            <a href="/shop" class="inline-flex items-center gap-2 text-xs font-black uppercase tracking-[0.14em] text-neutral-600 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition self-start sm:self-auto">
                <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                <span>Continue Shopping</span>
            </a>
        </div>

        <!-- Alert Notification -->
        <?php if (!empty($message)): ?>
            <div class="mb-7 p-4 rounded-2xl <?= $messageType === 'success' ? 'bg-white dark:bg-neutral-900 text-[#111111] dark:text-white border border-neutral-300/90 dark:border-neutral-700' : 'bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-300'; ?> flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <?php if ($messageType === 'success'): ?>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            <?php else: ?>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            <?php endif; ?>
                        </svg>
                    </div>
                    <span class="text-xs sm:text-sm font-bold"><?= htmlspecialchars((string)$message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($cart_items)): ?>

            <!-- Dynamic Free Delivery Offer Progress Bar -->
            <?php if ($active_free_offer): ?>
                <div class="mb-8 p-4 sm:p-5 bg-white dark:bg-neutral-900/70 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 shadow-xs">
                    <?php if ($has_free_threshold): ?>
                        <div class="flex items-center justify-between gap-3 text-xs sm:text-sm font-semibold text-neutral-700 dark:text-neutral-200 mb-3">
                            <span class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-full bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0C2.678 5.57 2.25 6.05 2.25 6.618v11.007c0 .568.422 1.048.987 1.106a48.54 48.54 0 005.013.297"/></svg>
                                </span>
                                <?php if ($shipping_difference <= 0): ?>
                                    <span class="font-black text-[#111111] dark:text-white uppercase tracking-wider text-xs">
                                        Complimentary <?= $offer_region_label; ?> Delivery Unlocked!
                                    </span>
                                <?php else: ?>
                                    <span>
                                        Add <strong class="text-[#111111] dark:text-white font-black">LKR <?= number_format($shipping_difference, 2); ?></strong> more for <strong class="uppercase text-[#111111] dark:text-white font-black">Free <?= $offer_region_label; ?> Delivery</strong>
                                    </span>
                                <?php endif; ?>
                            </span>
                            <span class="text-xs font-mono font-black text-neutral-400 shrink-0"><?= $shipping_progress; ?>%</span>
                        </div>
                        <div class="w-full bg-[#F2EFE9] dark:bg-neutral-800 rounded-full h-2 overflow-hidden">
                            <div class="bg-[#111111] dark:bg-[#FAF8F5] h-2 rounded-full transition-all duration-500" style="width: <?= $shipping_progress; ?>%;"></div>
                        </div>
                    <?php elseif (($active_free_offer['shipping_type'] ?? '') === 'free'): ?>
                        <div class="flex items-center gap-2.5 text-xs sm:text-sm font-black text-[#111111] dark:text-white uppercase tracking-wider">
                            <svg class="w-4 h-4 stroke-[2.2] text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Complimentary <?= $offer_region_label; ?> Delivery Available On All Orders!</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Cart Form: Items List & Summary -->
            <form action="/cart" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <input type="hidden" name="action" value="update">

                <!-- Left 8 Columns: Bag Items List -->
                <div class="lg:col-span-8 space-y-4">
                    <div class="bg-white dark:bg-neutral-900/70 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 overflow-hidden shadow-xs">

                        <!-- Table Heading (Desktop) -->
                        <div class="hidden md:grid grid-cols-12 gap-4 px-6 py-4 border-b border-neutral-200/80 dark:border-neutral-800 bg-[#F2EFE9]/70 dark:bg-neutral-900 text-[10px] font-black text-neutral-500 uppercase tracking-[0.2em]">
                            <div class="col-span-6">Apparel Piece</div>
                            <div class="col-span-2 text-center">Unit Price</div>
                            <div class="col-span-2 text-center">Quantity</div>
                            <div class="col-span-2 text-right">Subtotal</div>
                        </div>

                        <!-- Table Items List -->
                        <div class="divide-y divide-neutral-100 dark:divide-neutral-800/80">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="p-4 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-4 items-center hover:bg-[#FAF8F5]/60 dark:hover:bg-neutral-900/40 transition">

                                    <!-- Garment Info & 3:4 Portrait Thumbnail -->
                                    <div class="col-span-1 md:col-span-6 flex items-center gap-3.5 sm:gap-4">
                                        <!-- Remove Button -->
                                        <button
                                            type="button"
                                            onclick="removeItem('<?= htmlspecialchars((string)$item['cart_key'], ENT_QUOTES, 'UTF-8'); ?>')"
                                            class="w-8 h-8 rounded-full bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 flex items-center justify-center text-neutral-400 hover:text-rose-600 hover:border-rose-300 dark:hover:border-rose-900 transition shrink-0 cursor-pointer"
                                            title="Remove Item"
                                            aria-label="Remove Item"
                                        >
                                            <svg class="w-3.5 h-3.5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>

                                        <!-- Fashion Thumbnail (3:4 Ratio) -->
                                        <a href="/product/<?= htmlspecialchars((string)$item['slug'], ENT_QUOTES, 'UTF-8'); ?>" class="w-16 h-20 sm:w-20 sm:h-24 bg-[#F2EFE9] dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl overflow-hidden shrink-0 flex items-center justify-center shadow-2xs hover:opacity-90 transition">
                                            <img
                                                src="<?= htmlspecialchars((string)$item['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                                alt="<?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                class="w-full h-full object-cover"
                                                onerror="this.onerror=null; this.src='/assets/images/placeholder-apparel.jpg';"
                                            >
                                        </a>

                                        <!-- Titles & Variations -->
                                        <div class="min-w-0">
                                            <a href="/product/<?= htmlspecialchars((string)$item['slug'], ENT_QUOTES, 'UTF-8'); ?>" class="font-bold text-[#111111] dark:text-neutral-100 hover:underline transition text-xs sm:text-sm leading-snug line-clamp-2 mb-1.5 block">
                                                <?= htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                            <?php if (!empty($item['variation_name'])): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-neutral-200 border border-neutral-200/80 dark:border-neutral-700">
                                                    <?= htmlspecialchars((string)$item['variation_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Standard Fit</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Unit Price -->
                                    <div class="col-span-1 md:col-span-2 flex md:flex-col justify-between md:items-center text-xs sm:text-sm">
                                        <span class="md:hidden text-[10px] text-neutral-400 font-black uppercase tracking-wider">Unit Price:</span>
                                        <span class="font-semibold text-neutral-700 dark:text-neutral-300">LKR <?= number_format((float)$item['price'], 2); ?></span>
                                    </div>

                                    <!-- Quantity Stepper -->
                                    <div class="col-span-1 md:col-span-2 flex md:justify-center justify-between items-center">
                                        <span class="md:hidden text-[10px] text-neutral-400 font-black uppercase tracking-wider">Quantity:</span>
                                        <div class="inline-flex items-center border border-neutral-300/90 dark:border-neutral-700 rounded-full bg-[#FAF8F5] dark:bg-neutral-950 overflow-hidden h-9 sm:h-10 w-28">
                                            <button type="button" onclick="updateQty('qty_<?= htmlspecialchars((string)$item['cart_key'], ENT_QUOTES, 'UTF-8'); ?>', -1)" class="w-8 h-full flex items-center justify-center text-neutral-600 dark:text-neutral-300 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black font-black transition select-none cursor-pointer" aria-label="Decrease quantity">&minus;</button>
                                            <input
                                                type="number"
                                                id="qty_<?= htmlspecialchars((string)$item['cart_key'], ENT_QUOTES, 'UTF-8'); ?>"
                                                name="qty[<?= htmlspecialchars((string)$item['cart_key'], ENT_QUOTES, 'UTF-8'); ?>]"
                                                value="<?= (int)$item['quantity']; ?>"
                                                min="1"
                                                class="w-full text-center font-black text-xs sm:text-sm text-[#111111] dark:text-white bg-transparent border-none p-0 focus:ring-0 select-none"
                                            >
                                            <button type="button" onclick="updateQty('qty_<?= htmlspecialchars((string)$item['cart_key'], ENT_QUOTES, 'UTF-8'); ?>', 1)" class="w-8 h-full flex items-center justify-center text-neutral-600 dark:text-neutral-300 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black font-black transition select-none cursor-pointer" aria-label="Increase quantity">+</button>
                                        </div>
                                    </div>

                                    <!-- Subtotal -->
                                    <div class="col-span-1 md:col-span-2 flex md:justify-end justify-between items-center text-right">
                                        <span class="md:hidden text-[10px] text-neutral-400 font-black uppercase tracking-wider">Subtotal:</span>
                                        <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white">LKR <?= number_format((float)$item['total'], 2); ?></span>
                                    </div>

                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Cart Actions Bar -->
                        <div class="p-4 sm:p-5 bg-[#F2EFE9]/60 dark:bg-neutral-900 border-t border-neutral-200/80 dark:border-neutral-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                            <a href="/shop" class="text-xs font-black uppercase tracking-[0.14em] text-neutral-600 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition flex items-center gap-1.5 order-2 sm:order-1">
                                &larr; Add More Pieces
                            </a>
                            <button type="submit" class="w-full sm:w-auto bg-white hover:bg-[#111111] hover:text-[#FAF8F5] dark:bg-neutral-800 dark:hover:bg-white dark:hover:text-black text-[#111111] dark:text-white border border-neutral-300 dark:border-neutral-700 px-6 py-2.5 rounded-full text-xs font-black uppercase tracking-[0.14em] transition shadow-2xs order-1 sm:order-2 cursor-pointer">
                                Update Bag
                            </button>
                        </div>

                    </div>
                </div>

                <!-- Right 4 Columns: Order Summary Card -->
                <div class="lg:col-span-4 w-full">
                    <div class="bg-white dark:bg-neutral-900/80 p-6 sm:p-7 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 sticky top-24 space-y-5 shadow-lg">
                        <div class="flex items-center justify-between pb-3.5 border-b border-neutral-200/80 dark:border-neutral-800">
                            <h2 class="text-xs font-black uppercase tracking-[0.22em] text-neutral-500">
                                Order Summary
                            </h2>
                            <span class="text-[10px] font-black uppercase tracking-wider text-[#111111] dark:text-white bg-[#F2EFE9] dark:bg-neutral-800 px-2.5 py-0.5 rounded-full">
                                <?= $total_units; ?> <?= $total_units === 1 ? 'Piece' : 'Pieces'; ?>
                            </span>
                        </div>

                        <!-- Calculation Breakdown -->
                        <div class="space-y-3 text-xs sm:text-sm">
                            <div class="flex justify-between text-neutral-600 dark:text-neutral-400">
                                <span>Bag Subtotal</span>
                                <span class="font-bold text-[#111111] dark:text-white">LKR <?= number_format($subtotal, 2); ?></span>
                            </div>
                            <div class="flex justify-between text-neutral-600 dark:text-neutral-400 items-center">
                                <span>Islandwide Delivery</span>
                                <span class="text-[10px] font-black uppercase tracking-wider text-neutral-700 dark:text-neutral-300 bg-[#FAF8F5] dark:bg-neutral-950 px-2.5 py-1 rounded-full border border-neutral-200 dark:border-neutral-800">
                                    Calculated Next
                                </span>
                            </div>
                        </div>

                        <!-- Grand Total -->
                        <div class="border-t border-neutral-200/80 dark:border-neutral-800 pt-4">
                            <div class="flex justify-between items-baseline">
                                <span class="text-xs font-black uppercase tracking-[0.16em] text-neutral-500">Estimated Total</span>
                                <span class="text-2xl font-black text-[#111111] dark:text-white tracking-tight">LKR <?= number_format($subtotal, 2); ?></span>
                            </div>
                            <p class="text-[10px] text-neutral-400 text-right mt-1">
                                Final shipping rate is calculated at checkout by district.
                            </p>
                        </div>

                        <!-- Primary Checkout CTA Button -->
                        <a
                            href="/checkout"
                            class="w-full py-4 px-6 rounded-full bg-[#111111] hover:bg-neutral-800 text-[#FAF8F5] dark:bg-[#FAF8F5] dark:hover:bg-white dark:text-[#111111] text-xs font-black uppercase tracking-[0.18em] flex items-center justify-center gap-2 transition shadow-xl active:scale-95"
                        >
                            <span>Proceed to Checkout</span>
                            <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>

                        <!-- Accepted Payment Methods & Guarantees -->
                        <div class="pt-3 border-t border-neutral-200/80 dark:border-neutral-800 space-y-3">
                            <div class="flex flex-wrap items-center justify-center gap-1.5 text-[10px] font-bold text-neutral-600 dark:text-neutral-300">
                                <span class="px-2.5 py-1 rounded-lg bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">Cash on Delivery</span>
                                <span class="px-2.5 py-1 rounded-lg bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">Visa / Mastercard</span>
                                <span class="px-2.5 py-1 rounded-lg bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">PayHere</span>
                            </div>

                            <div class="flex items-center justify-center gap-2 text-[10px] text-neutral-400 uppercase tracking-[0.16em] font-bold">
                                <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                <span>7-Day Easy Size Exchange &bull; SSL Secure</span>
                            </div>
                        </div>
                    </div>
                </div>

            </form>

            <!-- Hidden Form for Item Removal -->
            <form id="remove-form" action="/cart" method="POST" class="hidden">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="cart_key" id="remove_cart_key" value="">
            </form>

        <?php else: ?>

            <!-- Empty Bag State -->
            <div class="bg-white dark:bg-neutral-900/70 p-10 sm:p-16 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 text-center max-w-xl mx-auto my-6 shadow-xs">
                <div class="w-16 h-16 rounded-2xl bg-[#F2EFE9] dark:bg-neutral-800 border border-neutral-200/80 dark:border-neutral-700 p-3.5 flex items-center justify-center mx-auto mb-5">
                    <img src="/assets/images/icon-192.png" alt="LOOPZ Clothing" class="w-full h-full object-contain opacity-85">
                </div>
                <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-400 block mb-1.5">Bag Empty</span>
                <h3 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-[#111111] dark:text-white mb-2">
                    Your Shopping Bag is Empty
                </h3>
                <p class="text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 mb-8 max-w-sm mx-auto leading-relaxed">
                    You haven't added any LOOPZ pieces yet. Explore our latest heavyweight tees, hoodies, and everyday essentials.
                </p>
                <a
                    href="/shop"
                    class="inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-[#111111] hover:bg-neutral-800 text-[#FAF8F5] dark:bg-[#FAF8F5] dark:hover:bg-white dark:text-[#111111] font-black transition shadow-lg text-xs uppercase tracking-[0.16em] active:scale-95"
                >
                    <span>Explore New Drops</span>
                    <span>&rarr;</span>
                </a>
            </div>

        <?php endif; ?>

    </div>
</div>

<script>
    document.title = "Shopping Bag | LOOPZ CLOTHING";

    function updateQty(inputId, change) {
        const input = document.getElementById(inputId);
        if (!input) return;
        let current = parseInt(input.value) || 1;
        let min = parseInt(input.getAttribute('min')) || 1;
        let newVal = current + change;
        if (newVal >= min) {
            input.value = newVal;
        }
    }

    function removeItem(cartKey) {
        if (confirm('Are you sure you want to remove this piece from your bag?')) {
            document.getElementById('remove_cart_key').value = cartKey;
            document.getElementById('remove-form').submit();
        }
    }
</script>