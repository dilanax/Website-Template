<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection with Fallback
$db_path = __DIR__ . '/../../config/db.php';
if (!file_exists($db_path)) {
    $db_path = dirname(__DIR__, 2) . '/config/db.php';
}
if (!file_exists($db_path)) {
    $db_path = 'config/db.php';
}
if (file_exists($db_path)) {
    require_once $db_path;
} else {
    die("Database configuration file not found.");
}

// Redirect unauthenticated guests to login
if (!isset($_SESSION['user_id'])) {
    header("Location: /login");
    exit;
}

$user_id      = (int)$_SESSION['user_id'];
$order_id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order_number = isset($_GET['order_number']) ? trim($_GET['order_number']) : '';

// 1. Fetch Order Details (Secure: user owns it or user is admin)
$order = null;
$session_join_sql = "
    LEFT JOIN (
        SELECT created_order_id, 
               MAX(order_reference) AS session_ref, 
               MAX(payhere_payment_id) AS session_payment_id 
        FROM payhere_sessions 
        WHERE created_order_id IS NOT NULL 
        GROUP BY created_order_id
    ) ps ON ps.created_order_id = o.id
";

if ($order_id > 0) {
    $stmt = $pdo->prepare("
        SELECT o.*, ps.session_ref, ps.session_payment_id 
        FROM orders o 
        $session_join_sql 
        WHERE o.id = ? AND (o.user_id = ? OR ? IN (SELECT id FROM users WHERE id = ? AND user_role IN ('admin', 'shop_admin'))) 
        LIMIT 1
    ");
    $stmt->execute([$order_id, $user_id, $user_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif (!empty($order_number)) {
    $stmt = $pdo->prepare("
        SELECT o.*, ps.session_ref, ps.session_payment_id 
        FROM orders o 
        $session_join_sql 
        WHERE o.order_number = ? AND (o.user_id = ? OR ? IN (SELECT id FROM users WHERE id = ? AND user_role IN ('admin', 'shop_admin'))) 
        LIMIT 1
    ");
    $stmt->execute([$order_number, $user_id, $user_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$order) {
    echo "<div class='min-h-[60vh] flex flex-col items-center justify-center p-6 text-center bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-white'>
            <div class='w-14 h-14 bg-[#F2EFE9] dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl flex items-center justify-center mb-4 text-neutral-500'>
                <svg class='w-6 h-6 stroke-[1.8]' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' d='M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'/></svg>
            </div>
            <h2 class='text-xl sm:text-2xl font-black uppercase tracking-tight mb-2'>Invoice Not Found</h2>
            <p class='text-xs text-neutral-500 mb-6 max-w-sm leading-relaxed font-normal'>The requested invoice does not exist or you do not have permission to view this document.</p>
            <a href='/account' class='bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] font-black text-xs uppercase tracking-[0.16em] px-8 py-3.5 rounded-full transition hover:opacity-90 shadow-md'>Back to My Account &rarr;</a>
          </div>";
    return;
}

// Financial Computations, Discount & Handling Fee Extraction
$subtotal        = (float)($order['subtotal'] ?? 0);
$discount_amount = isset($order['discount_amount']) ? (float)$order['discount_amount'] : 0.00;
$shipping_cost   = (float)($order['shipping_cost'] ?? 0);
$total_amount    = (float)($order['total_amount'] ?? 0);

$discounted_base = max(0, ($subtotal - $discount_amount) + $shipping_cost);
$handling_fee    = isset($order['handling_fee']) ? (float)$order['handling_fee'] : 0.00;
if ($handling_fee <= 0 && $total_amount > ($discounted_base + 0.01)) {
    $handling_fee = round($total_amount - $discounted_base, 2);
}

// 2. Fetch Order Items
$item_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
$item_stmt->execute([(int)$order['id']]);
$items = $item_stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Fetch Company / Store Information from email_settings
$settings = [];
try {
    $set_stmt = $pdo->query("SELECT * FROM email_settings WHERE id = 1 LIMIT 1");
    if ($set_stmt) {
        $settings = $set_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {}

$business_name    = !empty($settings['business_name']) ? trim($settings['business_name']) : 'LOOPZ CLOTHING';
$business_phone   = !empty($settings['phone_number'])  ? trim($settings['phone_number'])  : '+94 77 123 4567';
$business_email   = !empty($settings['smtp_email'])    ? trim($settings['smtp_email'])    : 'hello@loopzclothing.lk';
$business_address = !empty($settings['address'])       ? trim($settings['address'])       : 'LOOPZ Studio, Colombo, Sri Lanka';

// Status badge styling helper
function getInvoiceStatusBadge($status) {
    switch (strtolower(trim((string)$status))) {
        case 'completed':
            return 'bg-emerald-100 text-emerald-950 border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-300 dark:border-emerald-700';
        case 'processing':
        case 'packed':
        case 'ready':
            return 'bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] border-[#111111] dark:border-[#FAF8F5]';
        case 'shipped':
            return 'bg-blue-100 text-blue-900 border-blue-300 dark:bg-blue-950/70 dark:text-blue-300 dark:border-blue-700';
        case 'cancelled':
        case 'refunded':
            return 'bg-rose-100 text-rose-950 border-rose-300 dark:bg-rose-950/70 dark:text-rose-300 dark:border-rose-700';
        default:
            return 'bg-[#F2EFE9] text-neutral-800 border-neutral-300 dark:bg-neutral-800 dark:text-neutral-200 dark:border-neutral-700';
    }
}
?>

<script>
    document.title = "Invoice #<?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?> | LOOPZ CLOTHING";
</script>

<!-- Client-side PDF & Image conversion libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #invoice-card, #invoice-card * {
            visibility: visible;
        }
        #invoice-card {
            position: absolute;
            left: 0;
            top: 0;
            width: 100% !important;
            margin: 0 !important;
            padding: 24px !important;
            box-shadow: none !important;
            border: none !important;
            background: #ffffff !important;
            color: #111111 !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 py-8 sm:py-12 min-h-screen transition-colors duration-300 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">

        <!-- Top Action Buttons Bar -->
        <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 bg-white dark:bg-neutral-900/80 p-4 sm:p-5 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 shadow-sm">
            <a href="/account" class="inline-flex items-center gap-2 text-xs font-black uppercase tracking-[0.16em] text-neutral-500 hover:text-[#111111] dark:text-neutral-400 dark:hover:text-white transition-colors">
                <span>&larr; Back to My Account</span>
            </a>

            <div class="flex items-center flex-wrap gap-2.5">
                <!-- Print Button -->
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 bg-[#FAF8F5] hover:bg-[#F2EFE9] dark:bg-neutral-800 dark:hover:bg-neutral-700 text-[#111111] dark:text-white text-xs font-black uppercase tracking-wider px-4 py-2.5 rounded-full border border-neutral-200/90 dark:border-neutral-700 transition shadow-2xs cursor-pointer">
                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Print</span>
                </button>

                <!-- Download as Image (PNG) -->
                <button type="button" id="btn-download-img" onclick="downloadAsImage()" class="inline-flex items-center gap-2 bg-[#FAF8F5] hover:bg-[#F2EFE9] dark:bg-neutral-800 dark:hover:bg-neutral-700 border border-neutral-200/90 dark:border-neutral-700 text-[#111111] dark:text-white text-xs font-black uppercase tracking-wider px-4 py-2.5 rounded-full transition shadow-2xs cursor-pointer">
                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Save Image</span>
                </button>

                <!-- Download as PDF -->
                <button type="button" id="btn-download-pdf" onclick="downloadAsPDF()" class="inline-flex items-center gap-2 bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white text-xs font-black uppercase tracking-[0.16em] px-5 py-2.5 rounded-full transition shadow-md active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Download PDF</span>
                </button>
            </div>
        </div>

        <!-- ==================== THE INVOICE CARD ==================== -->
        <div id="invoice-card" class="bg-white dark:bg-neutral-900/80 rounded-3xl p-6 sm:p-12 border border-neutral-200/80 dark:border-neutral-800 shadow-sm relative overflow-hidden transition-colors">

            <!-- Brand Header & Invoice Metadata -->
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-6 border-b border-neutral-100 dark:border-neutral-800 pb-8">
                <div>
                    <div class="flex items-center gap-3 mb-2.5">
                        <div class="w-10 h-10 flex items-center justify-center shrink-0">
                            <img src="/assets/images/icon-192.png" alt="LOOPZ Clothing Logo" class="w-full h-full object-contain" onerror="this.style.display='none'">
                        </div>
                        <div class="flex flex-col leading-none">
                            <h1 class="text-xl sm:text-2xl font-black uppercase tracking-[0.2em] text-[#111111] dark:text-white">
                                LOOPZ
                            </h1>
                            <span class="text-[9px] font-bold uppercase tracking-[0.34em] text-neutral-500 mt-1">
                                CLOTHING
                            </span>
                        </div>
                    </div>

                    <span class="text-[9px] font-black uppercase tracking-[0.24em] text-neutral-400 dark:text-neutral-500 block mb-3">
                        Contemporary Streetwear &amp; Everyday Essentials &bull; Sri Lanka
                    </span>
                    <p class="text-xs text-neutral-600 dark:text-neutral-300 max-w-sm leading-relaxed font-normal"><?= htmlspecialchars($business_address, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-300 mt-1 font-medium">Tel: <?= htmlspecialchars($business_phone, ENT_QUOTES, 'UTF-8'); ?> &bull; <?= htmlspecialchars($business_email, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="sm:text-right">
                    <span class="text-[9px] font-black uppercase tracking-[0.24em] text-[#111111] dark:text-white bg-[#F2EFE9] dark:bg-neutral-800 border border-neutral-200/90 dark:border-neutral-700 px-3.5 py-1 rounded-full inline-block mb-2">
                        Order Invoice
                    </span>
                    <h3 class="text-xl sm:text-2xl font-mono font-black text-[#111111] dark:text-white tracking-tight">
                        #<?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?>
                    </h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1 font-medium">Issue Date: <strong class="text-[#111111] dark:text-white font-bold"><?= date('F j, Y', strtotime($order['created_at'])); ?></strong></p>
                    <div class="mt-2">
                        <span class="inline-block px-3 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider border <?= getInvoiceStatusBadge($order['order_status']); ?>">
                            <?= htmlspecialchars($order['order_status'] ?? 'Completed', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Client Details & Shipping Breakdown -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 py-8 border-b border-neutral-100 dark:border-neutral-800 text-xs">
                <div>
                    <span class="text-[9px] font-black uppercase tracking-[0.24em] text-neutral-400 dark:text-neutral-500 block mb-2">Billed &amp; Shipped To:</span>
                    <h4 class="text-sm font-black uppercase tracking-wide text-[#111111] dark:text-white">
                        <?= htmlspecialchars(($order['customer_first_name'] ?? '') . ' ' . ($order['customer_last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                    </h4>
                    <?php
                    $town_or_city = !empty($order['billing_town']) ? $order['billing_town'] : ($order['billing_city'] ?? '');
                    ?>
                    <p class="text-neutral-600 dark:text-neutral-300 mt-1.5 leading-relaxed font-normal">
                        <?= htmlspecialchars($order['billing_address'] ?? '', ENT_QUOTES, 'UTF-8'); ?><br>
                        <?= htmlspecialchars($town_or_city . (!empty($order['billing_district']) ? ', ' . $order['billing_district'] : ''), ENT_QUOTES, 'UTF-8'); ?><br>
                        <?= htmlspecialchars(($order['billing_province'] ?? '') . ' ' . ($order['billing_zip_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <p class="text-neutral-600 dark:text-neutral-300 font-medium mt-1.5">Phone: <?= htmlspecialchars($order['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-neutral-600 dark:text-neutral-300 font-medium mt-0.5">Email: <?= htmlspecialchars($order['customer_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="sm:text-right space-y-2">
                    <span class="text-[9px] font-black uppercase tracking-[0.24em] text-neutral-400 dark:text-neutral-500 block mb-1">Payment &amp; Fulfillment:</span>

                    <?php
                    $pm          = strtolower(trim((string)$order['payment_method']));
                    $ps          = strtolower(trim((string)($order['payment_status'] ?? 'pending')));
                    $txn_display = !empty($order['transaction_id']) ? $order['transaction_id'] : (!empty($order['session_payment_id']) ? $order['session_payment_id'] : (!empty($order['session_ref']) ? $order['session_ref'] : ''));
                    ?>

                    <div class="flex items-center sm:justify-end gap-2 flex-wrap">
                        <span class="text-neutral-500 dark:text-neutral-400">Payment Method:</span>
                        <?php if (str_contains($pm, 'koko')): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#111111] text-[#00e5ff] border border-[#00e5ff]/40">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#00e5ff]"></span>
                                Koko BNPL
                            </span>
                        <?php elseif (str_contains($pm, 'payzy')): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Payzy Installments
                            </span>
                        <?php elseif (str_contains($pm, 'payhere')): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-sky-50 text-sky-800 border border-sky-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                PayHere Card
                            </span>
                        <?php elseif (str_contains($pm, 'bank') || str_contains($pm, 'transfer')): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-800 border border-indigo-200">
                                Bank Transfer
                            </span>
                        <?php elseif (str_contains($pm, 'cod') || str_contains($pm, 'cash')): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200">
                                Cash on Delivery
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#F2EFE9] text-[#111111] border border-neutral-300">
                                <?= htmlspecialchars($order['payment_method'] ?? 'Online', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="text-neutral-600 dark:text-neutral-300">
                        Payment Status:
                        <span class="font-black uppercase tracking-wider text-[10px] <?= $ps === 'paid' ? 'text-emerald-600 dark:text-emerald-400' : 'text-neutral-500'; ?>">
                            <?= htmlspecialchars(strtoupper($ps), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <?php if (!empty($txn_display)): ?>
                        <div class="font-mono text-[11px] text-neutral-500 dark:text-neutral-400">
                            Payment Ref: <span class="text-[#111111] dark:text-white font-bold select-all"><?= htmlspecialchars($txn_display, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($order['tracking_number'])): ?>
                        <div class="mt-3 sm:inline-block bg-[#FAF8F5] dark:bg-neutral-950 p-3 rounded-2xl border border-neutral-200/80 dark:border-neutral-800 text-left sm:text-right">
                            <span class="text-[9px] uppercase font-black tracking-widest text-neutral-400 block">Courier Tracking</span>
                            <span class="font-mono text-xs font-bold text-[#111111] dark:text-white mt-0.5 block">
                                <?= htmlspecialchars($order['tracking_provider'] ?? 'Courier', ENT_QUOTES, 'UTF-8'); ?>: <?= htmlspecialchars($order['tracking_number'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <p class="text-neutral-500 dark:text-neutral-400 font-normal text-[11px] pt-1">Dispatched via LOOPZ Islandwide Courier Network</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Items Table -->
            <div class="py-6">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-neutral-200/80 dark:border-neutral-800 text-[9px] font-black uppercase tracking-[0.2em] text-neutral-400">
                            <th class="py-3.5 px-2">Apparel Item &amp; Option</th>
                            <th class="py-3.5 px-2 text-center">Unit Price</th>
                            <th class="py-3.5 px-2 text-center">Qty</th>
                            <th class="py-3.5 px-2 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/80 text-neutral-700 dark:text-neutral-300">
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="py-4 px-2">
                                    <span class="font-bold text-[#111111] dark:text-white uppercase tracking-wide block text-xs sm:text-sm">
                                        <?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <?php if (!empty($item['variation_name'])): ?>
                                        <span class="text-[10px] uppercase tracking-wider text-neutral-500 dark:text-neutral-400 font-medium mt-0.5 block">
                                            Option: <?= htmlspecialchars($item['variation_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-2 text-center text-neutral-600 dark:text-neutral-400 font-medium font-mono">
                                    LKR <?= number_format((float)$item['price'], 2); ?>
                                </td>
                                <td class="py-4 px-2 text-center font-bold text-[#111111] dark:text-white font-mono">
                                    <?= (int)$item['quantity']; ?>
                                </td>
                                <td class="py-4 px-2 text-right font-black text-[#111111] dark:text-white font-mono">
                                    LKR <?= number_format((float)$item['total'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Total Calculations Breakdown -->
            <div class="border-t border-neutral-100 dark:border-neutral-800 pt-5 flex justify-end">
                <div class="w-full sm:w-80 space-y-2.5 text-xs">
                    <div class="flex justify-between text-neutral-600 dark:text-neutral-400 font-medium">
                        <span>Items Subtotal:</span>
                        <span class="font-bold text-[#111111] dark:text-white font-mono">LKR <?= number_format($subtotal, 2); ?></span>
                    </div>

                    <?php if ($discount_amount > 0): ?>
                        <div class="flex justify-between text-emerald-700 dark:text-emerald-400 font-bold">
                            <span>Order Discount:</span>
                            <span class="font-mono">-LKR <?= number_format($discount_amount, 2); ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="flex justify-between text-neutral-600 dark:text-neutral-400 font-medium">
                        <span>Islandwide Delivery:</span>
                        <span class="font-bold text-[#111111] dark:text-white font-mono">
                            <?= $shipping_cost > 0 ? 'LKR ' . number_format($shipping_cost, 2) : 'Free Delivery'; ?>
                        </span>
                    </div>

                    <?php if ($handling_fee > 0): ?>
                        <div class="flex justify-between text-neutral-700 dark:text-neutral-300 font-bold bg-[#FAF8F5] dark:bg-neutral-950/60 border border-neutral-200/80 dark:border-neutral-800 px-3 py-1.5 rounded-xl text-xs">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <span>Gateway Surcharge / Fee:</span>
                            </span>
                            <span class="font-mono text-[#111111] dark:text-white">+LKR <?= number_format($handling_fee, 2); ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="flex justify-between items-baseline pt-3 border-t-2 border-neutral-200 dark:border-neutral-800 text-sm">
                        <span class="font-black uppercase tracking-wider text-[#111111] dark:text-white">Total Amount:</span>
                        <span class="text-lg font-black text-[#111111] dark:text-white font-mono">
                            LKR <?= number_format($total_amount, 2); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Footer Signoff -->
            <div class="mt-12 pt-6 border-t border-neutral-100 dark:border-neutral-800 text-center text-[10px] text-neutral-400 dark:text-neutral-500 space-y-1 font-normal">
                <p>Thank you for shopping with <strong><?= htmlspecialchars($business_name, ENT_QUOTES, 'UTF-8'); ?></strong>. Everyday essentials crafted to endure.</p>
                <p class="font-mono text-[9px] uppercase tracking-wider">This is an official system-generated order invoice issued by LOOPZ CLOTHING.</p>
            </div>

        </div>

    </div>
</div>

<script>
    // Helper to capture invoice cleanly in light mode even if user has dark mode active
    function captureInvoiceCanvas() {
        const invoice   = document.getElementById('invoice-card');
        const htmlEl    = document.documentElement;
        const wasDark   = htmlEl.classList.contains('dark');

        if (wasDark) {
            htmlEl.classList.remove('dark');
        }

        return html2canvas(invoice, {
            scale: 2,
            useCORS: true,
            backgroundColor: '#ffffff'
        }).finally(() => {
            if (wasDark) {
                htmlEl.classList.add('dark');
            }
        });
    }

    // Download as PDF using html2canvas & jsPDF
    function downloadAsPDF() {
        const btn          = document.getElementById('btn-download-pdf');
        const originalHtml = btn.innerHTML;
        btn.innerText      = 'Generating PDF...';
        btn.disabled       = true;

        captureInvoiceCanvas().then(canvas => {
            const { jsPDF } = window.jspdf;
            const pdf       = new jsPDF('p', 'mm', 'a4');
            const imgData   = canvas.toDataURL('image/png');

            const pdfWidth  = pdf.internal.pageSize.getWidth();
            const pdfHeight = (canvas.height * pdfWidth) / canvas.width;

            pdf.addImage(imgData, 'PNG', 0, 5, pdfWidth, pdfHeight);
            pdf.save('LOOPZ-Invoice-<?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?>.pdf');

            btn.innerHTML = originalHtml;
            btn.disabled  = false;
        }).catch(err => {
            console.error('PDF generation error:', err);
            btn.innerHTML = originalHtml;
            btn.disabled  = false;
            alert('Failed to generate PDF. You can also use the Print button to Save as PDF.');
        });
    }

    // Download as Image (PNG) using html2canvas
    function downloadAsImage() {
        const btn          = document.getElementById('btn-download-img');
        const originalHtml = btn.innerHTML;
        btn.innerText      = 'Generating Image...';
        btn.disabled       = true;

        captureInvoiceCanvas().then(canvas => {
            const link    = document.createElement('a');
            link.download = 'LOOPZ-Invoice-<?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?>.png';
            link.href     = canvas.toDataURL('image/png');
            link.click();

            btn.innerHTML = originalHtml;
            btn.disabled  = false;
        }).catch(err => {
            console.error('Image generation error:', err);
            btn.innerHTML = originalHtml;
            btn.disabled  = false;
            alert('Failed to generate image.');
        });
    }
</script>