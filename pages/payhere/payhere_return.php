<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists(__DIR__ . '/../../config/db.php')) {
    require_once __DIR__ . '/../../config/db.php';
} elseif (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

require_once __DIR__ . '/payhere_helper.php';

// Include Facebook Pixel & CAPI Helper
$pixel_helper = __DIR__ . '/../../admin/orders/pixel.php';
if (file_exists($pixel_helper)) {
    require_once $pixel_helper;
}

// Accept order_id from GET, POST or Session fallback
$order_reference = trim($_GET['order_id'] ?? ($_POST['order_id'] ?? ($_SESSION['pending_payhere_ref'] ?? '')));

if (empty($order_reference)) {
    $latest = $pdo->query("SELECT order_reference FROM payhere_sessions WHERE status = 'pending' ORDER BY id DESC LIMIT 1")->fetchColumn();
    $order_reference = $latest ?: '';
}

if (empty($order_reference)) {
    header("Location: /");
    exit;
}

// Fetch session
$stmt = $pdo->prepare("SELECT * FROM payhere_sessions WHERE order_reference = ? LIMIT 1");
$stmt->execute([$order_reference]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    header("Location: /");
    exit;
}

// Finalize order if not finalized yet
if ($session['status'] !== 'completed' || empty($session['created_order_number'])) {
    logPayHereEvent("Return URL: Session not completed yet. Finalizing order now for Ref: {$order_reference}");
    
    $payment_id = 'PH-RET-' . time();
    $finalized = finalizePayHerePaidOrder($pdo, $order_reference, $payment_id, 'PayHere Online');
    
    if ($finalized) {
        $session['created_order_number'] = $finalized['order_number'];
        $session['created_order_id'] = $finalized['order_id'];
    }
}

// Fetch confirmed order details
$order = null;
if (!empty($session['created_order_number'])) {
    $o_stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
    $o_stmt->execute([$session['created_order_number']]);
    $order = $o_stmt->fetch(PDO::FETCH_ASSOC);
}

// Clear customer cart ONLY after order is secured
unset($_SESSION['cart']);
unset($_SESSION['cart_backup']);
unset($_SESSION['pending_payhere_ref']);

$items = json_decode($session['cart_items_json'], true) ?: [];
$display_order_no = $order ? $order['order_number'] : ($session['created_order_number'] ?: $order_reference);

// 🎯 DISPATCH META CONVERSIONS API (CAPI) PURCHASE EVENT
$fb_event_id = 'order_' . $display_order_no;
if (function_exists('sendFacebookCapiEvent')) {
    $product_ids = array_map(function($it) { 
        return (string)($it['pid'] ?? $it['product_id'] ?? ''); 
    }, $items);
    $total_qty = array_sum(array_column($items, 'qty')) ?: 1;

    sendFacebookCapiEvent($pdo, 'Purchase', [
        'value'        => (float)($order['total_amount'] ?? $session['total_amount']),
        'currency'     => 'LKR',
        'order_id'     => (string)$display_order_no,
        'content_type' => 'product',
        'content_ids'  => array_values(array_filter($product_ids)),
        'num_items'    => (int)$total_qty
    ], [
        'email'      => $order['customer_email'] ?? $session['customer_email'] ?? '',
        'phone'      => $order['customer_phone'] ?? $session['customer_phone'] ?? '',
        'first_name' => $order['customer_first_name'] ?? $session['customer_first_name'] ?? '',
        'last_name'  => $order['customer_last_name'] ?? $session['customer_last_name'] ?? ''
    ], $fb_event_id);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful | 4MEN COLLECTION</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>

    <!-- 🎯 Render Meta Pixel Header & Browser Purchase Event -->
    <?php
    if (function_exists('renderFacebookPixelHeader')) {
        renderFacebookPixelHeader($pdo);
    }
    if (function_exists('renderFacebookPixelPurchase')) {
        $product_ids = array_map(function($it) { 
            return (string)($it['pid'] ?? $it['product_id'] ?? ''); 
        }, $items);
        $total_qty = array_sum(array_column($items, 'qty')) ?: 1;
        renderFacebookPixelPurchase($pdo, [
            'total'       => (float)($order['total_amount'] ?? $session['total_amount']),
            'currency'    => 'LKR',
            'content_ids' => array_values(array_filter($product_ids)),
            'num_items'   => (int)$total_qty
        ], $fb_event_id);
    }
    ?>
</head>
<body class="bg-[#f8fafc] text-slate-800 min-h-screen py-10 px-4 sm:px-6 lg:px-8 flex items-center justify-center">

    <div class="max-w-xl w-full bg-white rounded-3xl border border-slate-200/90 shadow-xl overflow-hidden p-6 sm:p-8 space-y-6">
        
        <div class="text-center space-y-2">
            <div class="w-16 h-16 bg-emerald-50 text-emerald-600 border border-emerald-200 rounded-3xl flex items-center justify-center mx-auto shadow-xs">
                <svg class="w-8 h-8 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                </svg>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Payment Successful!</h1>
            <p class="text-xs sm:text-sm text-slate-500">Thank you for your purchase. Your payment was verified and order is confirmed.</p>
            <span class="inline-block mt-2 font-mono font-black text-sky-700 bg-sky-50 border border-sky-200 px-4 py-1.5 rounded-xl text-sm">
                #<?= htmlspecialchars($display_order_no); ?>
            </span>
        </div>

        <div class="bg-slate-50 rounded-2xl p-4 sm:p-5 border border-slate-200/80 space-y-3">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 border-b border-slate-200/60 pb-2">Order Items</h3>
            <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                <?php foreach ($items as $item): ?>
                    <div class="flex justify-between items-center text-xs">
                        <div class="min-w-0 pr-2">
                            <p class="font-extrabold text-slate-900 truncate"><?= htmlspecialchars($item['p_name'] ?? 'Item'); ?></p>
                            <p class="text-[11px] text-slate-400">Qty: <?= (int)($item['qty'] ?? 1); ?></p>
                        </div>
                        <span class="font-bold text-slate-800 whitespace-nowrap">Rs. <?= number_format((float)($item['total'] ?? 0), 2); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="border-t border-slate-200/60 pt-3 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span class="font-bold text-slate-800">Rs. <?= number_format((float)$session['subtotal'], 2); ?></span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Delivery Fee</span>
                    <span class="font-bold text-slate-800"><?= (float)$session['shipping_cost'] == 0 ? 'Free' : 'Rs. ' . number_format((float)$session['shipping_cost'], 2); ?></span>
                </div>
                <div class="flex justify-between text-slate-900 font-black text-sm pt-2 border-t border-slate-200/60">
                    <span>Total Paid</span>
                    <span class="text-emerald-700">Rs. <?= number_format((float)$session['total_amount'], 2); ?></span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 text-xs space-y-1">
            <span class="text-[10px] font-black uppercase text-slate-400 block tracking-wider">Delivery To</span>
            <p class="font-bold text-slate-900"><?= htmlspecialchars($session['customer_first_name'] . ' ' . $session['customer_last_name']); ?> (<?= htmlspecialchars($session['customer_phone']); ?>)</p>
            <p class="text-slate-600"><?= htmlspecialchars($session['billing_address'] . ', ' . $session['billing_city'] . ', ' . ($session['billing_district'] ?? '')); ?></p>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 pt-2">
            <a href="/account" class="flex-1 bg-sky-700 hover:bg-sky-800 text-white font-bold py-3.5 rounded-xl text-xs uppercase tracking-wider text-center transition shadow-md shadow-sky-700/20 active:scale-98">
                View My Account / Orders
            </a>
            <a href="/shop" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3.5 rounded-xl text-xs uppercase tracking-wider text-center transition active:scale-98">
                Continue Shopping
            </a>
        </div>

    </div>

</body>
</html>