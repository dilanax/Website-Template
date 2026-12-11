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

// Ensure discount_amount column exists in orders table
try {
    $col_disc = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'discount_amount'")->fetch();
    if (!$col_disc) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `subtotal`");
    }
} catch (Throwable $e) {}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id === 0) {
    header("Location: orders.php");
    exit;
}

// SweetAlert Flash
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'] ?? 'info';
    unset($_SESSION['swal_msg'], $_SESSION['swal_type']);
}

// Fetch Order Details with Shipping & Linked Gateway Session Details
$stmt = $pdo->prepare("
    SELECT o.*, z.zone_name, m.method_name,
           ps.id AS session_id, 
           ps.order_reference AS session_ref, 
           ps.payhere_payment_id AS session_payment_id,
           ps.status AS session_status
    FROM orders o 
    LEFT JOIN shipping_zones z ON o.shipping_zone_id = z.id
    LEFT JOIN shipping_methods m ON o.shipping_method_id = m.id
    LEFT JOIN (
        SELECT created_order_id, 
               MAX(id) AS id, 
               MAX(order_reference) AS order_reference, 
               MAX(payhere_payment_id) AS payhere_payment_id, 
               MAX(status) AS status
        FROM payhere_sessions 
        WHERE created_order_id IS NOT NULL 
        GROUP BY created_order_id
    ) ps ON ps.created_order_id = o.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: orders.php");
    exit;
}

// Financial Computations & Discount / Handling Fee Extraction
$subtotal        = (float)($order['subtotal'] ?? 0);
$discount_amount = isset($order['discount_amount']) ? (float)$order['discount_amount'] : 0.00;
$shipping_cost   = (float)($order['shipping_cost'] ?? 0);
$total_amount    = (float)($order['total_amount'] ?? 0);

$discounted_base = max(0, ($subtotal - $discount_amount) + $shipping_cost);
$handling_fee    = isset($order['handling_fee']) ? (float)$order['handling_fee'] : 0.00;
if ($handling_fee <= 0 && $total_amount > ($discounted_base + 0.01)) {
    $handling_fee = round($total_amount - $discounted_base, 2);
}

// Fetch Ordered Items
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Catalog Products & Variations for Search Dropdown
$products = $pdo->query("SELECT id, name, sku, type, regular_price, sale_price FROM products WHERE status = 'published' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$all_variations = $pdo->query("SELECT id, product_id, variation_name, sku, regular_price, sale_price FROM product_variations ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$vars_by_product = [];
foreach ($all_variations as $v) {
    $vars_by_product[(int)$v['product_id']][] = $v;
}

function getStatusStyle($status) {
    switch ($status) {
        case 'pending': return 'bg-amber-50 text-amber-800 border-amber-200';
        case 'processing': return 'bg-sky-50 text-sky-800 border-sky-200';
        case 'ready': 
        case 'packed': return 'bg-indigo-50 text-indigo-800 border-indigo-200';
        case 'shipped': return 'bg-purple-50 text-purple-800 border-purple-200';
        case 'completed': return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        case 'cancelled': 
        case 'refunded': return 'bg-rose-50 text-rose-800 border-rose-200';
        default: return 'bg-neutral-100 text-neutral-800 border-neutral-200';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?= htmlspecialchars((string)$order['order_number'], ENT_QUOTES, 'UTF-8'); ?> | 4MEN COLLECTION Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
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

        .select2-container--default .select2-selection--single {
            height: 48px;
            background-color: #fafafa;
            border: 1px solid #e5e5e5;
            border-radius: 1rem;
            display: flex;
            align-items: center;
            padding-left: 10px;
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default .select2-selection--single:focus {
            border-color: #000000;
            background-color: #ffffff;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #171717;
            font-weight: 600;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 46px;
            right: 12px;
        }
        .select2-dropdown {
            border: 1px solid #e5e5e5;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            font-size: 0.875rem;
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">

        <!-- Top Sticky Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a href="orders.php" class="text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-1.5 cursor-pointer">
                    &larr; Back to Orders
                </a>
                <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">
                    Order <span class="font-mono text-neutral-900">#<?= htmlspecialchars((string)$order['order_number'], ENT_QUOTES, 'UTF-8'); ?></span>
                </h1>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <!-- Resend Order Confirmation Email Button -->
                <form action="view_order_action.php" method="POST" class="inline" onsubmit="return confirm('Resend order confirmation email to <?= htmlspecialchars((string)$order['customer_email'], ENT_QUOTES, 'UTF-8'); ?>?');">
                    <input type="hidden" name="action" value="resend_confirmation_email">
                    <input type="hidden" name="order_id" value="<?= $order_id; ?>">
                    <button type="submit" class="inline-flex items-center gap-2 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition shadow-xs active:scale-98 cursor-pointer" title="Resend customer receipt">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Resend Email</span>
                    </button>
                </form>

                <!-- Single Invoice View & Download Link -->
                <a href="/invoice_single?id=<?= $order_id; ?>" target="_blank" class="inline-flex items-center gap-2 bg-white hover:bg-neutral-50 text-neutral-900 border border-neutral-300 hover:border-black px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>View Invoice</span>
                    <span class="text-xs">&nearr;</span>
                </a>

                <span class="px-4 py-1.5 border rounded-2xl text-xs font-black uppercase tracking-wider <?= getStatusStyle($order['order_status']); ?>">
                    <?= htmlspecialchars((string)$order['order_status'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>
        </header>

        <!-- Full Width Scroll Container -->
        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Left 8 Columns: Items, Search & Financials -->
                <div class="lg:col-span-8 space-y-6 w-full">

                    <!-- Items Card -->
                    <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden w-full">
                        <div class="p-5 sm:p-6 border-b border-neutral-100 flex justify-between items-center bg-neutral-50/70">
                            <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900">Ordered Garments &amp; Items</h2>
                            <span class="text-xs sm:text-sm font-bold text-neutral-500"><?= count($items); ?> <?= count($items) === 1 ? 'Piece' : 'Pieces'; ?></span>
                        </div>

                        <!-- Desktop Table (Editable Unit Price & Quantity) -->
                        <div class="hidden sm:block overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-neutral-50/90 border-b border-neutral-100 text-neutral-500 text-xs uppercase tracking-widest font-black">
                                        <th class="px-6 py-4">Piece Title &amp; Spec</th>
                                        <th class="px-4 py-4 text-center">Unit Price (LKR)</th>
                                        <th class="px-4 py-4 text-center">Qty</th>
                                        <th class="px-4 py-4 text-center">Action</th>
                                        <th class="px-6 py-4 text-right">Total</th>
                                        <th class="px-4 py-4 text-right"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-100 text-sm">
                                    <?php foreach ($items as $item): ?>
                                    <tr class="hover:bg-neutral-50/70 transition">
                                        <td class="px-6 py-4">
                                            <p class="font-bold text-neutral-900 text-sm sm:text-base leading-snug"><?= htmlspecialchars((string)$item['product_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                            <?php if (!empty($item['variation_name'])): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-black uppercase tracking-wider bg-neutral-100 text-neutral-700 mt-1 border border-neutral-200">
                                                    <?= htmlspecialchars((string)$item['variation_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <form id="item-form-<?= (int)$item['id']; ?>" action="view_order_action.php" method="POST" class="inline">
                                                <input type="hidden" name="action" value="update_item">
                                                <input type="hidden" name="order_id" value="<?= $order_id; ?>">
                                                <input type="hidden" name="item_id" value="<?= (int)$item['id']; ?>">
                                            </form>
                                            <input type="number" step="0.01" min="0" name="price" form="item-form-<?= (int)$item['id']; ?>" value="<?= number_format((float)$item['price'], 2, '.', ''); ?>" class="w-28 bg-neutral-50 border border-neutral-200 text-center font-mono font-bold text-neutral-900 rounded-xl py-1.5 px-2 text-xs sm:text-sm outline-none focus:bg-white focus:border-black">
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <input type="number" name="quantity" form="item-form-<?= (int)$item['id']; ?>" value="<?= (int)$item['quantity']; ?>" min="1" class="w-16 bg-neutral-50 border border-neutral-200 text-center font-bold text-neutral-900 rounded-xl py-1.5 px-2 text-xs sm:text-sm outline-none focus:bg-white focus:border-black">
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <button type="submit" form="item-form-<?= (int)$item['id']; ?>" class="text-xs bg-neutral-100 text-neutral-800 hover:bg-black hover:text-white font-bold px-3 py-1.5 rounded-xl transition cursor-pointer">Save</button>
                                        </td>
                                        <td class="px-6 py-4 text-right font-black text-neutral-900 text-sm sm:text-base whitespace-nowrap">
                                            LKR <?= number_format((float)$item['total'], 2); ?>
                                        </td>
                                        <td class="px-4 py-4 text-right">
                                            <form action="view_order_action.php" method="POST" onsubmit="return confirm('Remove this piece from order?');">
                                                <input type="hidden" name="action" value="remove_item">
                                                <input type="hidden" name="order_id" value="<?= $order_id; ?>">
                                                <input type="hidden" name="item_id" value="<?= (int)$item['id']; ?>">
                                                <button type="submit" class="p-2 text-rose-600 hover:text-rose-700 bg-rose-50 rounded-xl hover:bg-rose-100 transition cursor-pointer" title="Delete Piece">
                                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile Items List -->
                        <div class="sm:hidden divide-y divide-neutral-100 p-4 space-y-3.5">
                            <?php foreach ($items as $item): ?>
                                <div class="pt-3.5 first:pt-0 flex flex-col gap-2.5">
                                    <div class="flex justify-between items-start gap-2">
                                        <div>
                                            <p class="font-bold text-neutral-900 text-sm leading-snug"><?= htmlspecialchars((string)$item['product_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                            <?php if (!empty($item['variation_name'])): ?>
                                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-neutral-100 text-neutral-700 mt-1 border border-neutral-200">
                                                    <?= htmlspecialchars((string)$item['variation_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="font-black text-sm text-neutral-900">LKR <?= number_format((float)$item['total'], 2); ?></span>
                                    </div>
                                    <div class="flex items-center justify-between border-t border-neutral-100 pt-2.5 flex-wrap gap-2">
                                        <form action="view_order_action.php" method="POST" class="flex items-center gap-1.5 flex-wrap">
                                            <input type="hidden" name="action" value="update_item">
                                            <input type="hidden" name="order_id" value="<?= $order_id; ?>">
                                            <input type="hidden" name="item_id" value="<?= (int)$item['id']; ?>">
                                            <span class="text-[11px] font-bold text-neutral-400">LKR</span>
                                            <input type="number" step="0.01" min="0" name="price" value="<?= number_format((float)$item['price'], 2, '.', ''); ?>" class="w-20 bg-neutral-50 border border-neutral-200 text-center font-mono font-bold text-neutral-900 rounded-lg py-1 px-1 text-xs">
                                            <span class="text-[11px] font-bold text-neutral-400">&times;</span>
                                            <input type="number" name="quantity" value="<?= (int)$item['quantity']; ?>" min="1" class="w-12 bg-neutral-50 border border-neutral-200 text-center font-bold text-neutral-900 rounded-lg py-1 px-1 text-xs">
                                            <button type="submit" class="text-xs bg-black text-white font-bold px-2.5 py-1 rounded-lg">Save</button>
                                        </form>
                                        <form action="view_order_action.php" method="POST" onsubmit="return confirm('Remove piece?');">
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="order_id" value="<?= $order_id; ?>">
                                            <input type="hidden" name="item_id" value="<?= (int)$item['id']; ?>">
                                            <button type="submit" class="text-rose-600 bg-rose-50 hover:bg-rose-100 px-3 py-1 rounded-lg text-xs font-bold transition">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Add Product Search Box (Supports Simple & Variable Products) -->
                        <div class="p-5 sm:p-6 bg-neutral-50/70 border-t border-neutral-100">
                            <form action="view_order_action.php" method="POST" class="flex flex-col sm:flex-row gap-3.5 items-stretch sm:items-end">
                                <input type="hidden" name="action" value="add_item">
                                <input type="hidden" name="order_id" value="<?= $order_id; ?>">

                                <div class="flex-1 min-w-0">
                                    <label class="block text-xs uppercase tracking-wider font-black text-neutral-600 mb-1.5">Search &amp; Add Garment / Variation to Order</label>
                                    <select name="product_selector" id="product_search_select" required class="w-full">
                                        <option value="">Type piece title, size or SKU...</option>
                                        <?php foreach ($products as $p): 
                                            $pid = (int)$p['id'];
                                            if (($p['type'] ?? 'simple') === 'variable' && !empty($vars_by_product[$pid])):
                                                foreach ($vars_by_product[$pid] as $v):
                                                    $vprice = (!empty($v['sale_price']) && (float)$v['sale_price'] > 0) ? (float)$v['sale_price'] : (float)$v['regular_price'];
                                                    $vsku = !empty($v['sku']) ? $v['sku'] : ($p['sku'] ?? '');
                                        ?>
                                                    <option value="<?= $pid . '_' . (int)$v['id']; ?>">
                                                        <?= htmlspecialchars((string)$p['name'] . ' — [' . $v['variation_name'] . ']', ENT_QUOTES, 'UTF-8'); ?> <?= $vsku ? "({$vsku})" : ''; ?> - LKR <?= number_format($vprice, 0); ?>
                                                    </option>
                                        <?php 
                                                endforeach;
                                            else:
                                                $price = (!empty($p['sale_price']) && (float)$p['sale_price'] > 0) ? (float)$p['sale_price'] : (float)$p['regular_price'];
                                        ?>
                                                <option value="<?= $pid . '_0'; ?>">
                                                    <?= htmlspecialchars((string)$p['name'], ENT_QUOTES, 'UTF-8'); ?> <?= !empty($p['sku']) ? "({$p['sku']})" : ''; ?> - LKR <?= number_format($price, 0); ?>
                                                </option>
                                        <?php 
                                            endif;
                                        endforeach; ?>
                                    </select>
                                </div>

                                <div class="w-full sm:w-28">
                                    <label class="block text-xs uppercase tracking-wider font-black text-neutral-600 mb-1.5">Quantity</label>
                                    <input type="number" name="quantity" value="1" min="1" required class="w-full bg-neutral-50 border border-neutral-200 text-center font-bold text-neutral-900 rounded-2xl h-[48px] px-3 text-sm focus:bg-white focus:border-black outline-none transition">
                                </div>

                                <button type="submit" class="bg-black hover:bg-neutral-800 text-white font-black px-6 h-[48px] rounded-2xl text-xs uppercase tracking-wider transition shrink-0 active:scale-98 shadow-sm cursor-pointer">
                                    + Add Piece
                                </button>
                            </form>
                            <p class="text-xs text-neutral-500 font-medium mt-2.5">Adding or editing an item automatically recalculates total metrics.</p>
                        </div>
                    </div>

                    <!-- Totals & Editable Financials Card -->
                    <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs p-6 sm:p-7 space-y-5 w-full">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <a href="/invoice_single?id=<?= $order_id; ?>" target="_blank" class="inline-flex items-center gap-2 bg-neutral-100 hover:bg-neutral-200 text-neutral-900 border border-neutral-200 px-5 py-3 rounded-2xl font-bold text-xs sm:text-sm transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Download PDF / Print Invoice</span>
                                </a>

                                <button type="button" onclick="toggleSection('financials_edit_box')" class="inline-flex items-center gap-1.5 bg-white hover:bg-black hover:text-white text-neutral-900 border border-neutral-300 hover:border-black px-4 py-3 rounded-2xl font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Edit Shipping / Discount</span>
                                </button>
                            </div>

                            <div class="w-full sm:w-1/2 space-y-2.5 text-sm sm:text-base">
                                <div class="flex justify-between text-neutral-600 font-medium">
                                    <span>Subtotal:</span>
                                    <span class="font-bold text-neutral-900">LKR <?= number_format($subtotal, 2); ?></span>
                                </div>

                                <?php if ($discount_amount > 0): ?>
                                    <div class="flex justify-between text-emerald-700 font-bold">
                                        <span>Order Discount:</span>
                                        <span class="font-mono">-LKR <?= number_format($discount_amount, 2); ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="flex justify-between text-neutral-600 font-medium">
                                    <span>Courier Fee:</span>
                                    <span class="font-bold text-neutral-900">LKR <?= number_format($shipping_cost, 2); ?></span>
                                </div>

                                <?php if ($handling_fee > 0): ?>
                                    <div class="flex justify-between text-neutral-700 font-bold bg-neutral-50 border border-neutral-200/80 px-3 py-1.5 rounded-xl text-xs sm:text-sm">
                                        <span class="flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Gateway Surcharge:</span>
                                        </span>
                                        <span class="font-mono text-black">+LKR <?= number_format($handling_fee, 2); ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="flex justify-between text-base sm:text-xl font-black pt-2 border-t border-neutral-100 text-neutral-900">
                                    <span>Total Due:</span>
                                    <span class="text-black font-mono">LKR <?= number_format($total_amount, 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Collapsible Edit Financials Form -->
                        <div id="financials_edit_box" class="hidden pt-5 border-t border-neutral-100">
                            <form action="view_order_action.php" method="POST" class="bg-neutral-50 p-5 rounded-2xl border border-neutral-200/90 space-y-4">
                                <input type="hidden" name="action" value="update_financials">
                                <input type="hidden" name="order_id" value="<?= $order_id; ?>">

                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-black uppercase tracking-wider text-neutral-900">Adjust Courier Fee &amp; Order Discount</h4>
                                    <button type="button" onclick="toggleSection('financials_edit_box')" class="text-xs font-bold text-neutral-500 hover:text-black cursor-pointer">Close &times;</button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Courier / Shipping Fee (LKR)</label>
                                        <input type="number" step="0.01" min="0" name="shipping_cost" value="<?= number_format($shipping_cost, 2, '.', ''); ?>" required class="w-full bg-white border border-neutral-200 rounded-xl px-4 py-2.5 text-sm font-mono font-bold text-neutral-900 outline-none focus:border-black">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Discount Amount (LKR)</label>
                                        <input type="number" step="0.01" min="0" name="discount_amount" value="<?= number_format($discount_amount, 2, '.', ''); ?>" required class="w-full bg-white border border-neutral-200 rounded-xl px-4 py-2.5 text-sm font-mono font-bold text-neutral-900 outline-none focus:border-black">
                                    </div>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit" class="bg-black hover:bg-neutral-800 text-white font-black px-6 py-2.5 rounded-xl text-xs uppercase tracking-wider transition cursor-pointer">
                                        Save Financial Adjustments
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>

                <!-- Right 4 Columns: Payment Settlement, Status, Courier Tracking, Customer Info -->
                <div class="lg:col-span-4 space-y-6 w-full">

                    <!-- 1. Payment & Settlement Card (With Edit Mode) -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs w-full space-y-4">
                        <div class="flex justify-between items-center border-b border-neutral-100 pb-3.5">
                            <h3 class="font-black text-neutral-900 text-xs uppercase tracking-wider">
                                Payment &amp; Settlement
                            </h3>
                            <div class="flex items-center gap-2">
                                <?php 
                                $pm = strtolower(trim((string)$order['payment_method']));
                                $ps = strtolower(trim((string)($order['payment_status'] ?? 'pending')));
                                ?>
                                <?php if ($ps === 'paid'): ?>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Paid
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        <?= htmlspecialchars(ucfirst($ps)); ?>
                                    </span>
                                <?php endif; ?>

                                <button type="button" onclick="toggleEditPanel('payment_view_panel', 'payment_edit_panel', this)" class="text-[11px] font-black uppercase tracking-wider text-neutral-700 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-2.5 py-1 rounded-lg transition cursor-pointer">
                                    Edit
                                </button>
                            </div>
                        </div>

                        <!-- Payment View Panel -->
                        <div id="payment_view_panel" class="bg-neutral-50 rounded-2xl p-4 border border-neutral-200/80 space-y-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-neutral-400 uppercase tracking-wider text-[10px] font-bold">Selected Gateway</span>
                                <?php if (str_contains($pm, 'koko')): ?>
                                    <span class="px-2.5 py-1 bg-black text-[#00e5ff] border border-[#00e5ff]/40 rounded-lg text-[10px] font-black uppercase tracking-wider shadow-2xs">
                                        Koko BNPL
                                    </span>
                                <?php elseif (str_contains($pm, 'payzy')): ?>
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-lg text-[10px] font-black uppercase tracking-wider">
                                        Payzy Installments
                                    </span>
                                <?php elseif (str_contains($pm, 'payhere')): ?>
                                    <span class="px-2.5 py-1 bg-sky-50 text-sky-800 border border-sky-200 rounded-lg text-[10px] font-black uppercase tracking-wider">
                                        PayHere Online
                                    </span>
                                <?php elseif (str_contains($pm, 'bank') || str_contains($pm, 'transfer')): ?>
                                    <span class="px-2.5 py-1 bg-indigo-50 text-indigo-800 border border-indigo-200 rounded-lg text-[10px] font-bold uppercase tracking-wider">
                                        Bank Transfer
                                    </span>
                                <?php elseif (str_contains($pm, 'cod') || str_contains($pm, 'cash')): ?>
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-800 border border-amber-200 rounded-lg text-[10px] font-bold uppercase tracking-wider">
                                        Cash on Delivery
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-white border border-neutral-200 rounded-lg text-[10px] font-bold uppercase text-neutral-800">
                                        <?= htmlspecialchars($order['payment_method']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php $txn_ref = !empty($order['transaction_id']) ? $order['transaction_id'] : ($order['session_payment_id'] ?? ''); ?>
                            <div class="border-t border-neutral-200/60 pt-2.5 flex flex-col gap-1">
                                <span class="text-neutral-400 uppercase tracking-wider text-[10px] font-bold">Transaction / Payment Ref</span>
                                <?php if (!empty($txn_ref)): ?>
                                    <span class="font-mono font-bold text-neutral-900 bg-white border border-neutral-200 px-2.5 py-1 rounded-lg text-xs select-all truncate block">
                                        <?= htmlspecialchars($txn_ref); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-neutral-400 italic">None logged</span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($order['session_ref'])): ?>
                                <div class="border-t border-neutral-200/60 pt-2.5 space-y-1.5">
                                    <span class="text-neutral-400 uppercase tracking-wider text-[10px] font-bold">Checkout Session Reference</span>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-neutral-700 bg-white border border-neutral-200 px-2 py-0.5 rounded text-[11px] truncate select-all">
                                            <?= htmlspecialchars($order['session_ref']); ?>
                                        </span>
                                        <a href="order_sessions.php?search=<?= urlencode($order['session_ref']); ?>" class="text-[11px] font-bold text-black hover:underline shrink-0" title="Inspect original session payload">
                                            Session &rarr;
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Payment Edit Form -->
                        <form id="payment_edit_panel" action="view_order_action.php" method="POST" class="hidden space-y-3.5">
                            <input type="hidden" name="action" value="update_payment_details">
                            <input type="hidden" name="order_id" value="<?= $order_id; ?>">

                            <div>
                                <label class="block text-[11px] font-black uppercase tracking-wider text-neutral-600 mb-1">Payment Method</label>
                                <select name="payment_method" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-bold rounded-xl px-3.5 py-2.5 text-xs outline-none focus:border-black cursor-pointer">
                                    <option value="COD" <?= strtoupper($order['payment_method']) === 'COD' ? 'selected' : ''; ?>>Cash on Delivery (COD)</option>
                                    <option value="bank_transfer" <?= $pm === 'bank_transfer' ? 'selected' : ''; ?>>Direct Bank Transfer</option>
                                    <option value="payhere" <?= $pm === 'payhere' ? 'selected' : ''; ?>>PayHere Online</option>
                                    <option value="koko" <?= $pm === 'koko' ? 'selected' : ''; ?>>Koko BNPL</option>
                                    <option value="payzy" <?= $pm === 'payzy' ? 'selected' : ''; ?>>Payzy Installments</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[11px] font-black uppercase tracking-wider text-neutral-600 mb-1">Payment Status</label>
                                <select name="payment_status" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-bold rounded-xl px-3.5 py-2.5 text-xs outline-none focus:border-black cursor-pointer">
                                    <option value="pending" <?= $ps === 'pending' ? 'selected' : ''; ?>>Pending / Unpaid</option>
                                    <option value="paid" <?= $ps === 'paid' ? 'selected' : ''; ?>>Paid / Settled</option>
                                    <option value="failed" <?= $ps === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                    <option value="refunded" <?= $ps === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[11px] font-black uppercase tracking-wider text-neutral-600 mb-1">Transaction / Bank Slip Ref</label>
                                <input type="text" name="transaction_id" value="<?= htmlspecialchars((string)($order['transaction_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. SLIP-98234 or Gateway Ref" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-mono font-bold rounded-xl px-3.5 py-2.5 text-xs outline-none focus:bg-white focus:border-black">
                            </div>

                            <button type="submit" class="w-full bg-black hover:bg-neutral-800 text-white font-black py-2.5 rounded-xl text-xs uppercase tracking-wider transition cursor-pointer">
                                Save Payment Info
                            </button>
                        </form>
                    </div>

                    <!-- 2. Status Updater Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs w-full">
                        <h3 class="font-black text-neutral-900 text-xs uppercase tracking-wider border-b border-neutral-100 pb-3.5 mb-4">
                            Update Order Status
                        </h3>
                        <form action="view_order_action.php" method="POST" class="space-y-3.5">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?= $order_id; ?>">

                            <select name="order_status" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-bold rounded-2xl px-4 py-3 text-xs sm:text-sm outline-none focus:border-black cursor-pointer">
                                <option value="pending" <?= $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?= $order['order_status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="ready" <?= $order['order_status'] === 'ready' ? 'selected' : ''; ?>>Ready to Ship</option>
                                <option value="packed" <?= $order['order_status'] === 'packed' ? 'selected' : ''; ?>>Packed</option>
                                <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="completed" <?= $order['order_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="refunded" <?= $order['order_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>

                            <button type="submit" class="w-full bg-black hover:bg-neutral-800 text-white font-black py-3 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                                Update &amp; Notify Email
                            </button>
                        </form>
                    </div>

                    <!-- 3. Courier Tracking & Notes Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs w-full">
                        <div class="flex justify-between items-center border-b border-neutral-100 pb-3.5 mb-4">
                            <h3 class="font-black text-neutral-900 text-xs uppercase tracking-wider">Courier Dispatch</h3>
                            <svg class="w-5 h-5 text-neutral-800 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                        </div>

                        <form action="view_order_action.php" method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="update_tracking_notes">
                            <input type="hidden" name="order_id" value="<?= $order_id; ?>">

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-600 mb-1.5">Courier Partner</label>
                                <input type="text" name="tracking_provider" value="<?= htmlspecialchars((string)($order['tracking_provider'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Koombiyo, Domex, Pronto, Fardar" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-black font-medium">
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-600 mb-1.5">Tracking Number / Waybill</label>
                                <input type="text" name="tracking_number" value="<?= htmlspecialchars((string)($order['tracking_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Tracking code" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-2.5 text-xs sm:text-sm font-mono outline-none focus:border-black font-semibold">
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-600 mb-1.5">Direct Tracking Link</label>
                                <input type="url" name="tracking_link" value="<?= htmlspecialchars((string)($order['tracking_link'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://tracking.provider.com/..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-black font-mono">
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-600 mb-1.5">Admin Notes (Private)</label>
                                <textarea name="admin_notes" rows="3" placeholder="Internal notes visible only to atelier admins..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-black font-medium"><?= htmlspecialchars((string)($order['admin_notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>

                            <button type="submit" class="w-full bg-black hover:bg-neutral-800 text-white font-black py-3 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                                Save Dispatch Info
                            </button>
                        </form>
                    </div>

                    <!-- 4. Client Profile & Shipping Details Card (With Full Edit Mode) -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs space-y-4 w-full">
                        <div class="flex justify-between items-center border-b border-neutral-100 pb-3.5">
                            <h3 class="font-black text-neutral-900 text-xs uppercase tracking-wider">
                                Client &amp; Shipping Details
                            </h3>
                            <div class="flex items-center gap-2.5">
                                <a href="mailto:<?= htmlspecialchars((string)$order['customer_email'], ENT_QUOTES, 'UTF-8'); ?>" class="text-xs font-bold text-neutral-600 hover:text-black hover:underline">
                                    Email
                                </a>
                                <button type="button" onclick="toggleEditPanel('client_view_panel', 'client_edit_panel', this)" class="text-[11px] font-black uppercase tracking-wider text-neutral-700 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-2.5 py-1 rounded-lg transition cursor-pointer">
                                    Edit
                                </button>
                            </div>
                        </div>

                        <!-- Client Read-Only View Panel -->
                        <div id="client_view_panel" class="space-y-3.5 text-xs sm:text-sm">
                            <div class="bg-neutral-50 p-4 rounded-2xl border border-neutral-100">
                                <span class="text-[10px] font-black uppercase tracking-widest text-neutral-400 block mb-1">Full Name</span>
                                <p class="font-black text-neutral-900 text-base leading-snug"><?= htmlspecialchars((string)($order['customer_first_name'] . ' ' . $order['customer_last_name']), ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>

                            <div class="bg-neutral-50 p-4 rounded-2xl border border-neutral-100">
                                <span class="text-[10px] font-black uppercase tracking-widest text-neutral-400 block mb-1">Email Address</span>
                                <a href="mailto:<?= htmlspecialchars((string)$order['customer_email'], ENT_QUOTES, 'UTF-8'); ?>" class="font-bold text-neutral-900 hover:underline"><?= htmlspecialchars((string)$order['customer_email'], ENT_QUOTES, 'UTF-8'); ?></a>
                            </div>

                            <div class="bg-neutral-50 p-4 rounded-2xl border border-neutral-100">
                                <span class="text-[10px] font-black uppercase tracking-widest text-neutral-400 block mb-1">Contact Phone</span>
                                <a href="tel:<?= htmlspecialchars((string)$order['customer_phone'], ENT_QUOTES, 'UTF-8'); ?>" class="font-bold text-neutral-900 hover:underline font-mono"><?= htmlspecialchars((string)$order['customer_phone'], ENT_QUOTES, 'UTF-8'); ?></a>
                            </div>

                            <div class="bg-neutral-50 p-4 rounded-2xl border border-neutral-100">
                                <span class="text-[10px] font-black uppercase tracking-widest text-neutral-400 block mb-1.5">Shipping Destination</span>
                                <p class="text-neutral-700 font-medium leading-relaxed text-xs sm:text-sm">
                                    <?= htmlspecialchars((string)$order['billing_address'], ENT_QUOTES, 'UTF-8'); ?><br>
                                    <?php 
                                    $town_or_city = !empty($order['billing_town']) ? $order['billing_town'] : ($order['billing_city'] ?? '');
                                    if (!empty($town_or_city)) echo htmlspecialchars((string)$town_or_city, ENT_QUOTES, 'UTF-8') . "<br>"; 
                                    ?>
                                    <?php if (!empty($order['billing_district'])) echo htmlspecialchars((string)$order['billing_district'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($order['billing_zip_code'])) echo " - " . htmlspecialchars((string)$order['billing_zip_code'], ENT_QUOTES, 'UTF-8'); ?>
                                    <br>
                                    <?php if (!empty($order['billing_province'])) echo htmlspecialchars((string)$order['billing_province'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            </div>

                            <?php if (!empty($order['order_notes'])): ?>
                                <div class="bg-amber-50 text-amber-950 p-4 rounded-2xl border border-amber-200">
                                    <span class="text-[10px] font-black uppercase tracking-wider block mb-1 text-amber-800">Client Delivery Instructions:</span>
                                    <p class="font-medium text-xs leading-relaxed"><?= nl2br(htmlspecialchars((string)$order['order_notes'], ENT_QUOTES, 'UTF-8')); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Client & Shipping Edit Form -->
                        <form id="client_edit_panel" action="view_order_action.php" method="POST" class="hidden space-y-3.5 text-xs">
                            <input type="hidden" name="action" value="update_customer_details">
                            <input type="hidden" name="order_id" value="<?= $order_id; ?>">

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">First Name *</label>
                                    <input type="text" name="customer_first_name" required value="<?= htmlspecialchars((string)$order['customer_first_name'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-bold text-neutral-900 outline-none focus:bg-white focus:border-black">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Last Name</label>
                                    <input type="text" name="customer_last_name" value="<?= htmlspecialchars((string)($order['customer_last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-bold text-neutral-900 outline-none focus:bg-white focus:border-black">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Email Address *</label>
                                <input type="email" name="customer_email" required value="<?= htmlspecialchars((string)$order['customer_email'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black">
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Contact Phone *</label>
                                <input type="text" name="customer_phone" required value="<?= htmlspecialchars((string)$order['customer_phone'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-mono font-bold text-neutral-900 outline-none focus:bg-white focus:border-black">
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Street Address *</label>
                                <textarea name="billing_address" rows="2" required class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-medium text-neutral-900 outline-none focus:bg-white focus:border-black"><?= htmlspecialchars((string)$order['billing_address'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Town / City *</label>
                                    <input type="text" name="billing_city" required value="<?= htmlspecialchars((string)($order['billing_town'] ?: $order['billing_city'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">District</label>
                                    <input type="text" name="billing_district" value="<?= htmlspecialchars((string)($order['billing_district'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Province</label>
                                    <input type="text" name="billing_province" list="sl_provinces" value="<?= htmlspecialchars((string)($order['billing_province'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black">
                                    <datalist id="sl_provinces">
                                        <option value="Western Province">
                                        <option value="Central Province">
                                        <option value="Southern Province">
                                        <option value="North Western Province">
                                        <option value="Sabaragamuwa Province">
                                        <option value="Uva Province">
                                        <option value="North Central Province">
                                        <option value="Eastern Province">
                                        <option value="Northern Province">
                                    </datalist>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Postal / Zip Code</label>
                                    <input type="text" name="billing_zip_code" value="<?= htmlspecialchars((string)($order['billing_zip_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-mono font-semibold text-neutral-900 outline-none focus:bg-white focus:border-black">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-600 mb-1">Client Delivery Instructions</label>
                                <textarea name="order_notes" rows="2" placeholder="Delivery notes..." class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-medium text-neutral-900 outline-none focus:bg-white focus:border-black"><?= htmlspecialchars((string)($order['order_notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>

                            <button type="submit" class="w-full bg-black hover:bg-neutral-800 text-white font-black py-3 rounded-xl text-xs uppercase tracking-wider transition shadow-sm cursor-pointer">
                                Save Client &amp; Shipping Details
                            </button>
                        </form>
                    </div>

                </div>

            </div>
        </div>
    </main>

    <script>
        // SweetAlert Flash Notifications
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

        // Toggle View / Edit Mode Panels
        function toggleEditPanel(viewId, editId, btn) {
            const viewEl = document.getElementById(viewId);
            const editEl = document.getElementById(editId);
            if (!viewEl || !editEl) return;

            const isEditing = !editEl.classList.contains('hidden');
            if (isEditing) {
                editEl.classList.add('hidden');
                viewEl.classList.remove('hidden');
                if (btn) btn.textContent = 'Edit';
            } else {
                viewEl.classList.add('hidden');
                editEl.classList.remove('hidden');
                if (btn) btn.textContent = 'Cancel';
            }
        }

        // Toggle Collapsible Box
        function toggleSection(id) {
            const el = document.getElementById(id);
            if (el) el.classList.toggle('hidden');
        }

        // Initialize Select2 for Live Search on Products
        $(document).ready(function() {
            $('#product_search_select').select2({
                placeholder: "Type piece title, size or SKU...",
                allowClear: true,
                width: '100%'
            });
        });

        // Mobile Header Menu Toggle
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