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

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'] ?? 'info';
    unset($_SESSION['swal_msg'], $_SESSION['swal_type']);
}

// Fetch Customers
$customers = $pdo->query("SELECT id, username, email FROM users WHERE user_role = 'customer' ORDER BY username ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Simple Products + Product Variations
$items_list = [];

// 1. Simple / Affiliate Products
$simple_stmt = $pdo->query("SELECT id, name, sku, type, regular_price, sale_price FROM products WHERE status = 'published' AND type != 'variable' ORDER BY name ASC");
while ($row = $simple_stmt->fetch(PDO::FETCH_ASSOC)) {
    $price = (!empty($row['sale_price']) && (float)$row['sale_price'] > 0) ? (float)$row['sale_price'] : (float)$row['regular_price'];
    $items_list[] = [
        'product_id'   => $row['id'],
        'variation_id' => 0,
        'title'        => $row['name'],
        'sku'          => $row['sku'] ?: '',
        'spec'         => '',
        'price'        => $price
    ];
}

// 2. Variable Products (Fetch by variation)
$var_stmt = $pdo->query("
    SELECT pv.id as variation_id, pv.product_id, pv.variation_name, pv.sku as var_sku, pv.regular_price as var_reg, pv.sale_price as var_sale,
           p.name as parent_name, p.sku as parent_sku
    FROM product_variations pv
    JOIN products p ON pv.product_id = p.id
    WHERE p.status = 'published' AND p.type = 'variable'
    ORDER BY p.name ASC, pv.variation_name ASC
");
while ($vrow = $var_stmt->fetch(PDO::FETCH_ASSOC)) {
    $price = (!empty($vrow['var_sale']) && (float)$vrow['var_sale'] > 0) ? (float)$vrow['var_sale'] : (float)$vrow['var_reg'];
    $items_list[] = [
        'product_id'   => $vrow['product_id'],
        'variation_id' => $vrow['variation_id'],
        'title'        => $vrow['parent_name'],
        'sku'          => $vrow['var_sku'] ?: $vrow['parent_sku'] ?: '',
        'spec'         => $vrow['variation_name'],
        'price'        => $price
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Order | 4MEN COLLECTION Admin</title>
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
            background-color: #fafafa;
            border: 1px solid #e5e5e5;
            border-radius: 1rem;
            height: 48px;
            display: flex;
            align-items: center;
            padding-left: 12px;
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
            background-color: #ffffff;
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
    if(file_exists('../../sidebar.php')){ require_once '../../sidebar.php'; } 
    elseif(file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Sticky Top Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Orders</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Create Manual Order</h1>
                </div>
            </div>
            <a href="orders.php" class="text-xs sm:text-sm font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2 rounded-2xl transition cursor-pointer">
                &larr; Cancel
            </a>
        </header>

        <!-- Main Full Width Content Container -->
        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">

            <form action="create_order_action.php" method="POST" id="createOrderForm" class="w-full flex flex-col lg:flex-row gap-6 lg:gap-8 items-start">
                
                <!-- Left Section: Client Info, Shipping Destination & Order Items -->
                <div class="w-full lg:flex-1 space-y-6">
                    
                    <!-- Client Details Card -->
                    <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden w-full">
                        <div class="bg-neutral-50/70 p-5 sm:p-6 border-b border-neutral-100 flex items-center justify-between">
                            <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900 flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-black"></span>
                                Client Profile &amp; Contact
                            </h3>
                        </div>
                        <div class="p-6 sm:p-7 space-y-5">
                            
                            <!-- Customer Type Selector -->
                            <div class="flex gap-6 border-b border-neutral-100 pb-5">
                                <label class="flex items-center gap-2.5 cursor-pointer font-bold text-neutral-800 text-xs sm:text-sm">
                                    <input type="radio" name="customer_type" value="new" checked class="w-4 h-4 text-black border-neutral-300 focus:ring-black">
                                    New Client (Auto-Create Account)
                                </label>
                                <label class="flex items-center gap-2.5 cursor-pointer font-bold text-neutral-800 text-xs sm:text-sm">
                                    <input type="radio" name="customer_type" value="existing" class="w-4 h-4 text-black border-neutral-300 focus:ring-black">
                                    Existing Client
                                </label>
                            </div>

                            <!-- Existing Customer Dropdown -->
                            <div id="existing_customer_div" class="hidden">
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Select Registered Client *</label>
                                <select name="existing_user_id" class="select2-single w-full">
                                    <option value="">Search by client name or email...</option>
                                    <?php foreach($customers as $c): ?>
                                        <option value="<?= $c['id']; ?>"><?= htmlspecialchars((string)$c['username'] . ' (' . $c['email'] . ')', ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- New Customer Input Fields -->
                            <div id="new_customer_div" class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">First Name <span class="text-rose-500">*</span></label>
                                        <input type="text" name="first_name" id="new_first_name" required placeholder="John" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Last Name</label>
                                        <input type="text" name="last_name" placeholder="Doe" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Email Address <span class="text-rose-500">*</span></label>
                                        <input type="email" name="email" id="new_email" required placeholder="client@example.com" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Contact Phone <span class="text-rose-500">*</span></label>
                                        <input type="text" name="phone" id="new_phone" required placeholder="+94 7X XXX XXXX" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-mono font-medium">
                                    </div>
                                </div>

                                <!-- Auto-Account Creation Notice -->
                                <div class="bg-neutral-50 border border-neutral-200/90 rounded-2xl p-4 flex items-start gap-3">
                                    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    <div class="text-xs text-neutral-800">
                                        <p class="font-bold">Automated Client Account Setup:</p>
                                        <p class="text-neutral-500 mt-0.5 leading-relaxed font-normal">
                                            A bespoke client account will be initialized. The customer will receive their <strong>Order Confirmation</strong> along with automated login credentials via email.
                                        </p>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Shipping Destination Card -->
                    <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden w-full">
                        <div class="bg-neutral-50/70 p-5 sm:p-6 border-b border-neutral-100">
                            <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900 flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-black"></span>
                                Shipping Destination
                            </h3>
                        </div>
                        <div class="p-6 sm:p-7 space-y-4">
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Street Address <span class="text-rose-500">*</span></label>
                                <input type="text" name="address" required placeholder="No. 123, Ward Place" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Town / City <span class="text-rose-500">*</span></label>
                                    <input type="text" name="town" required placeholder="Colombo 07" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">District <span class="text-rose-500">*</span></label>
                                    <input type="text" name="district" required placeholder="Colombo" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Province</label>
                                    <input type="text" name="province" placeholder="Western Province" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Postal Code</label>
                                    <input type="text" name="zip_code" placeholder="00700" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none font-medium">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ordered Items Card -->
                    <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden w-full">
                        <div class="bg-neutral-50/70 p-5 sm:p-6 border-b border-neutral-100 flex justify-between items-center">
                            <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900 flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-black"></span>
                                Garment Pieces
                            </h3>
                            <button type="button" id="add_row_btn" class="bg-neutral-100 hover:bg-neutral-200 text-neutral-800 text-xs font-bold uppercase tracking-wider px-4 py-2 rounded-xl border border-neutral-200 transition cursor-pointer">
                                + Add Garment
                            </button>
                        </div>
                        <div class="p-6 sm:p-7 overflow-x-auto">
                            <table class="w-full text-left border-collapse min-w-[650px]">
                                <thead>
                                    <tr class="text-xs font-black text-neutral-400 uppercase tracking-widest border-b border-neutral-100 pb-3">
                                        <th class="pb-3 w-1/2">Garment Selection</th>
                                        <th class="pb-3 w-36 text-center">Unit Price (LKR)</th>
                                        <th class="pb-3 w-24 text-center">Qty</th>
                                        <th class="pb-3 w-36 text-right">Total</th>
                                        <th class="pb-3 w-12"></th>
                                    </tr>
                                </thead>
                                <tbody id="product_table_body" class="divide-y divide-neutral-100 text-sm">
                                </tbody>
                            </table>
                            <p id="no_items_msg" class="text-xs sm:text-sm text-neutral-400 text-center py-8 font-medium">
                                No garments selected. Click <strong>"+ Add Garment"</strong> above to add pieces to this order.
                            </p>
                        </div>
                    </div>

                </div>

                <!-- Right Sidebar: Setup, Totals & Delivery Notes -->
                <div class="w-full lg:w-[380px] xl:w-[420px] shrink-0 space-y-6">
                    
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs space-y-5">
                        <h3 class="text-xs sm:text-sm font-black text-neutral-900 uppercase tracking-wider border-b border-neutral-100 pb-3">
                            Order Fulfillment Setup
                        </h3>
                        
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Initial Order Status</label>
                            <select name="order_status" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-bold rounded-2xl px-4 py-3 text-sm outline-none focus:border-black cursor-pointer">
                                <option value="pending">Pending</option>
                                <option value="processing" selected>Processing</option>
                                <option value="ready">Ready to Ship</option>
                                <option value="packed">Packed</option>
                                <option value="shipped">Shipped</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Payment Method</label>
                            <select name="payment_method" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm font-semibold outline-none focus:border-black cursor-pointer">
                                <option value="Cash on Delivery">Cash on Delivery (COD)</option>
                                <option value="Bank Transfer">Bank Transfer / Deposit</option>
                                <option value="Card Payment">Credit / Debit Card</option>
                                <option value="PayHere">PayHere Online Gateway</option>
                            </select>
                        </div>

                        <!-- Price Calculation Summary -->
                        <div class="bg-neutral-50 p-5 rounded-2xl border border-neutral-200/80 space-y-3.5">
                            <div class="flex justify-between text-xs sm:text-sm font-medium text-neutral-600">
                                <span>Items Subtotal:</span>
                                <span class="font-bold text-neutral-900">LKR <span id="display_subtotal">0.00</span></span>
                            </div>
                            <div class="flex justify-between items-center text-xs sm:text-sm font-medium text-neutral-600 border-b border-neutral-200 pb-3.5">
                                <span>Courier Delivery Fee:</span>
                                <div class="flex items-center">
                                    <span class="mr-1 text-xs text-neutral-400 font-bold">LKR</span>
                                    <input type="number" step="0.01" name="shipping_cost" id="shipping_input" value="350.00" class="w-24 bg-white border border-neutral-300 rounded-xl px-2.5 py-1.5 text-right text-neutral-900 focus:outline-none focus:border-black font-bold text-xs sm:text-sm">
                                </div>
                            </div>
                            <div class="flex justify-between text-base sm:text-lg font-black text-neutral-900 pt-1">
                                <span>Total Amount:</span>
                                <span class="text-black">LKR <span id="display_total">0.00</span></span>
                            </div>
                        </div>

                        <button type="submit" name="create_order" class="w-full bg-black hover:bg-neutral-800 text-white font-black py-3.5 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                            Confirm &amp; Place Order
                        </button>
                    </div>

                    <!-- Delivery Notes -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs">
                        <h3 class="text-xs font-black text-neutral-900 mb-2 uppercase tracking-wider border-b border-neutral-100 pb-2.5">Client / Delivery Notes</h3>
                        <textarea name="order_notes" rows="3" placeholder="Special tailoring requests, delivery timing, or packaging preferences..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl p-3.5 text-xs sm:text-sm outline-none focus:bg-white focus:border-black resize-none font-medium"></textarea>
                    </div>

                </div>
            </form>
        </div>
    </main>

    <!-- Template for Table Row Addition -->
    <template id="product_row_template">
        <tr class="product-row hover:bg-neutral-50/60 transition border-b border-neutral-100">
            <td class="py-3.5 pr-3">
                <select name="product_item[]" class="product-selector w-full bg-white border border-neutral-300 text-neutral-900 rounded-xl px-3 py-2 text-xs sm:text-sm outline-none font-medium cursor-pointer" required>
                    <option value="">Select Apparel Piece...</option>
                    <?php foreach($items_list as $it): ?>
                        <option value="<?= $it['product_id'] . '_' . $it['variation_id']; ?>" data-price="<?= $it['price']; ?>">
                            <?= htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8'); ?>
                            <?= !empty($it['spec']) ? ' - [' . htmlspecialchars($it['spec'], ENT_QUOTES, 'UTF-8') . ']' : ''; ?>
                            <?= !empty($it['sku']) ? ' (' . htmlspecialchars($it['sku'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?>
                            - LKR <?= number_format($it['price'], 0); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
            <td class="py-3.5 px-2">
                <input type="number" step="0.01" name="price[]" class="row-price w-full bg-neutral-50 border border-neutral-200 text-neutral-900 text-center rounded-xl px-2 py-2 text-xs sm:text-sm focus:outline-none focus:border-black font-bold" value="0">
            </td>
            <td class="py-3.5 px-2">
                <input type="number" name="qty[]" value="1" min="1" class="row-qty w-full bg-neutral-50 border border-neutral-200 text-neutral-900 text-center rounded-xl px-2 py-2 text-xs sm:text-sm focus:outline-none focus:border-black font-bold">
            </td>
            <td class="py-3.5 pl-3 text-right font-black text-neutral-900 text-sm">
                LKR <span class="row-total-display">0.00</span>
            </td>
            <td class="py-3.5 text-right">
                <button type="button" class="remove-row-btn text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 p-2 rounded-xl transition cursor-pointer" title="Remove Piece">
                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </button>
            </td>
        </tr>
    </template>

    <script>
        <?php if($message): ?>
            Swal.fire({ toast: true, position: 'top-end', icon: '<?= $messageType; ?>', title: '<?= addslashes($message); ?>', showConfirmButton: false, timer: 3000, timerProgressBar: true });
        <?php endif; ?>

        $(document).ready(function() {
            $('.select2-single').select2({ width: '100%' });

            $('input[name="customer_type"]').change(function() {
                if ($(this).val() === 'existing') {
                    $('#existing_customer_div').removeClass('hidden');
                    $('#new_customer_div').addClass('hidden');
                    $('#new_first_name, #new_email, #new_phone').prop('required', false);
                    $('select[name="existing_user_id"]').prop('required', true);
                } else {
                    $('#existing_customer_div').addClass('hidden');
                    $('#new_customer_div').removeClass('hidden');
                    $('#new_first_name, #new_email, #new_phone').prop('required', true);
                    $('select[name="existing_user_id"]').prop('required', false);
                }
            });

            const tbody = document.getElementById('product_table_body');
            const template = document.getElementById('product_row_template');
            const noItemsMsg = document.getElementById('no_items_msg');

            $('#add_row_btn').click(function() {
                const clone = template.content.cloneNode(true);
                tbody.appendChild(clone);
                noItemsMsg.style.display = 'none';
            });

            // Automatically add 1 row on load
            $('#add_row_btn').click();

            $(document).on('click', '.remove-row-btn', function() {
                $(this).closest('tr').remove();
                if(tbody.children.length === 0) {
                    noItemsMsg.style.display = 'block';
                }
                calculateGrandTotal();
            });

            $(document).on('change', '.product-selector', function() {
                const selectedOption = $(this).find('option:selected');
                const price = parseFloat(selectedOption.data('price')) || 0;
                const row = $(this).closest('tr');
                row.find('.row-price').val(price.toFixed(2));
                calculateRowTotal(row);
            });

            $(document).on('input', '.row-qty, .row-price', function() {
                calculateRowTotal($(this).closest('tr'));
            });

            $('#shipping_input').on('input', function() {
                calculateGrandTotal();
            });

            $('#createOrderForm').submit(function(e) {
                if(tbody.children.length === 0) {
                    e.preventDefault();
                    Swal.fire({ icon: 'error', title: 'Empty Order', text: 'Please add at least one garment piece to create the order.'});
                }
            });

            function calculateRowTotal(row) {
                const qty = parseFloat(row.find('.row-qty').val()) || 0;
                const price = parseFloat(row.find('.row-price').val()) || 0;
                const total = qty * price;
                row.find('.row-total-display').text(total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                calculateGrandTotal();
            }

            function calculateGrandTotal() {
                let subtotal = 0;
                $('.product-row').each(function() {
                    const qty = parseFloat($(this).find('.row-qty').val()) || 0;
                    const price = parseFloat($(this).find('.row-price').val()) || 0;
                    subtotal += (qty * price);
                });

                const shipping = parseFloat($('#shipping_input').val()) || 0;
                const grandTotal = subtotal + shipping;

                $('#display_subtotal').text(subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                $('#display_total').text(grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            }
        });

        const headerOpenBtn = document.getElementById('mobile-menu-open-header');
        if(headerOpenBtn) {
            headerOpenBtn.addEventListener('click', function() {
                const actualOpenBtn = document.getElementById('mobile-menu-open');
                if(actualOpenBtn) actualOpenBtn.click();
            });
        }
    </script>
</body>
</html>