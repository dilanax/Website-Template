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

// ==========================================
// FILTERING & REPORTING LOGIC
// ==========================================
$where_clauses = ["1=1"];
$params = [];

// 1. Search Filter (Now includes Transaction ID & Gateway Session Ref)
$search = trim(htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'));
if (!empty($search)) {
    $where_clauses[] = "(
        o.order_number LIKE ? OR 
        o.customer_first_name LIKE ? OR 
        o.customer_last_name LIKE ? OR 
        o.customer_email LIKE ? OR 
        o.customer_phone LIKE ? OR 
        o.transaction_id LIKE ? OR 
        ps.order_reference LIKE ? OR 
        ps.payhere_payment_id LIKE ?
    )";
    $searchTerm = "%$search%";
    array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}

// 2. Status Filter
$filter_status = htmlspecialchars($_GET['status'] ?? '', ENT_QUOTES, 'UTF-8');
if (!empty($filter_status)) {
    $where_clauses[] = "o.order_status = ?";
    $params[] = $filter_status;
}

// 3. Date Filter
$date_preset = htmlspecialchars($_GET['date_preset'] ?? 'all', ENT_QUOTES, 'UTF-8');
$date_from = htmlspecialchars($_GET['date_from'] ?? '', ENT_QUOTES, 'UTF-8');
$date_to = htmlspecialchars($_GET['date_to'] ?? '', ENT_QUOTES, 'UTF-8');

if ($date_preset === 'today') {
    $where_clauses[] = "DATE(o.created_at) = CURDATE()";
} elseif ($date_preset === 'this_month') {
    $where_clauses[] = "YEAR(o.created_at) = YEAR(CURDATE()) AND MONTH(o.created_at) = MONTH(CURDATE())";
} elseif ($date_preset === 'last_month') {
    $where_clauses[] = "YEAR(o.created_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(o.created_at) = MONTH(CURRENT_DATE - INTERVAL 1 MONTH)";
} elseif ($date_preset === 'this_year') {
    $where_clauses[] = "YEAR(o.created_at) = YEAR(CURDATE())";
} elseif ($date_preset === 'custom' && !empty($date_from) && !empty($date_to)) {
    $where_clauses[] = "DATE(o.created_at) BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
}

$where_sql = implode(' AND ', $where_clauses);

// Subquery Join for Session References without duplicate order rows
$session_join_sql = "
    LEFT JOIN (
        SELECT created_order_id, MAX(order_reference) AS order_reference, MAX(payhere_payment_id) AS payhere_payment_id 
        FROM payhere_sessions 
        WHERE created_order_id IS NOT NULL 
        GROUP BY created_order_id
    ) ps ON ps.created_order_id = o.id
";

// ==========================================
// FULL CSV / EXCEL EXPORT LOGIC
// ==========================================
if (isset($_GET['export_excel'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=4mencollection_orders_' . date('Y-m-d_His') . '.csv');
    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'Order Number',
        'Date & Time',
        'Status',
        'Customer Name',
        'Email',
        'Phone',
        'Delivery Address',
        'Town / City',
        'District',
        'Province',
        'Postal Code',
        'Items (Piece x Qty @ Price)',
        'Items Subtotal (LKR)',
        'Shipping Fee (LKR)',
        'Total Due (LKR)',
        'Payment Method',
        'Payment Status',
        'Transaction / Ref ID',
        'Courier Service',
        'Tracking Number',
        'Customer Notes'
    ]);

    $exp_sql = "
        SELECT o.*, ps.order_reference AS session_ref,
               (SELECT GROUP_CONCAT(CONCAT(oi.product_name, ' (x', oi.quantity, ' @ ', oi.price, ')') SEPARATOR ' | ') 
                FROM order_items oi WHERE oi.order_id = o.id) as item_details
        FROM orders o 
        $session_join_sql
        WHERE $where_sql 
        ORDER BY o.created_at DESC
    ";
    $exp_stmt = $pdo->prepare($exp_sql);
    $exp_stmt->execute($params);

    while ($row = $exp_stmt->fetch(PDO::FETCH_ASSOC)) {
        $fullName = trim($row['customer_first_name'] . ' ' . $row['customer_last_name']);
        $refDisplay = !empty($row['transaction_id']) ? $row['transaction_id'] : (!empty($row['session_ref']) ? $row['session_ref'] : '');
        fputcsv($output, [
            $row['order_number'],
            date('Y-m-d H:i', strtotime($row['created_at'])),
            strtoupper($row['order_status']),
            $fullName,
            $row['customer_email'],
            $row['customer_phone'],
            $row['billing_address'],
            $row['billing_town'] ?? '',
            $row['billing_district'] ?? '',
            $row['billing_province'] ?? '',
            $row['billing_zip_code'] ?? '',
            $row['item_details'] ?? 'No items recorded',
            number_format((float)$row['subtotal'], 2, '.', ''),
            number_format((float)$row['shipping_cost'], 2, '.', ''),
            number_format((float)$row['total_amount'], 2, '.', ''),
            $row['payment_method'],
            strtoupper($row['payment_status'] ?? 'pending'),
            $refDisplay,
            $row['tracking_provider'] ?? '',
            $row['tracking_number'] ?? '',
            $row['order_notes'] ?? ''
        ]);
    }
    fclose($output);
    exit;
}

// --- FETCH REPORTING METRICS ---
$rev_sql = "SELECT SUM(o.total_amount) FROM orders o $session_join_sql WHERE o.order_status = 'completed' AND $where_sql";
$stmt_rev = $pdo->prepare($rev_sql);
$stmt_rev->execute($params);
$report_revenue = (float)$stmt_rev->fetchColumn();

$count_sql = "SELECT COUNT(*) FROM orders o $session_join_sql WHERE $where_sql";
$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($params);
$report_total_orders = (int)$stmt_count->fetchColumn();

$comp_sql = "SELECT COUNT(*) FROM orders o $session_join_sql WHERE o.order_status = 'completed' AND $where_sql";
$stmt_comp = $pdo->prepare($comp_sql);
$stmt_comp->execute($params);
$report_completed = (int)$stmt_comp->fetchColumn();

$pend_sql = "SELECT COUNT(*) FROM orders o $session_join_sql WHERE o.order_status IN ('pending', 'processing') AND $where_sql";
$stmt_pend = $pdo->prepare($pend_sql);
$stmt_pend->execute($params);
$report_pending = (int)$stmt_pend->fetchColumn();

// ==========================================
// PAGINATION LOGIC (20 ORDERS PER PAGE)
// ==========================================
$per_page = 20;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total_pages = ceil($report_total_orders / $per_page);
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

// --- FETCH ORDERS LIST WITH PAGINATION ---
$sql = "SELECT o.*, ps.order_reference as session_ref, ps.payhere_payment_id 
        FROM orders o 
        $session_join_sql
        WHERE $where_sql 
        ORDER BY o.created_at DESC 
        LIMIT $per_page OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

// Payment Method Badge & Reference Formatter
function renderPaymentDisplay($method, $payment_status, $txn_id, $session_ref) {
    $m = strtolower(trim((string)$method));
    $badge = '';

    if (str_contains($m, 'koko')) {
        $badge = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-black text-[#00e5ff] border border-[#00e5ff]/40 rounded-md text-[10px] font-black uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00e5ff]"></span>
                    Koko BNPL
                  </span>';
    } elseif (str_contains($m, 'payhere')) {
        $badge = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-sky-50 text-sky-800 border border-sky-200 rounded-md text-[10px] font-black uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                    PayHere Card
                  </span>';
    } elseif (str_contains($m, 'bank') || str_contains($m, 'transfer')) {
        $badge = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-indigo-50 text-indigo-800 border border-indigo-200 rounded-md text-[10px] font-bold uppercase tracking-wider">
                    Bank Deposit
                  </span>';
    } elseif (str_contains($m, 'cod') || str_contains($m, 'cash')) {
        $badge = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 rounded-md text-[10px] font-bold uppercase tracking-wider">
                    Cash on Delivery
                  </span>';
    } else {
        $badge = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-neutral-100 text-neutral-800 border border-neutral-200 rounded-md text-[10px] font-bold uppercase tracking-wider">' . htmlspecialchars($method ?: 'Standard') . '</span>';
    }

    $out = '<div class="space-y-1.5 mt-1">';
    $out .= '<div class="flex items-center gap-1.5 flex-wrap">' . $badge;

    // Paid / Pending Status Pill
    $p_status = strtolower(trim((string)$payment_status));
    if ($p_status === 'paid') {
        $out .= '<span class="px-1.5 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded text-[9px] font-black uppercase tracking-wider">Paid</span>';
    } elseif ($p_status === 'pending' || empty($p_status)) {
        $out .= '<span class="px-1.5 py-0.5 bg-neutral-100 text-neutral-600 border border-neutral-200 rounded text-[9px] font-bold uppercase tracking-wider">Unpaid</span>';
    } else {
        $out .= '<span class="px-1.5 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 rounded text-[9px] font-bold uppercase tracking-wider">' . htmlspecialchars(strtoupper($p_status)) . '</span>';
    }
    $out .= '</div>';

    // Reference ID display
    $ref = !empty($txn_id) ? $txn_id : (!empty($session_ref) ? $session_ref : '');
    if (!empty($ref)) {
        $out .= '<div class="flex items-center gap-1 text-[10px] font-mono text-neutral-600 bg-neutral-50 border border-neutral-200 px-2 py-0.5 rounded-md max-w-fit" title="Reference / Transaction ID: ' . htmlspecialchars($ref) . '">';
        $out .= '<span class="text-[9px] uppercase font-bold text-neutral-400">Ref:</span>';
        $out .= '<span class="font-semibold text-neutral-800 select-all truncate max-w-[150px] sm:max-w-[180px]">' . htmlspecialchars($ref) . '</span>';
        $out .= '</div>';
    }

    $out .= '</div>';
    return $out;
}

// Build URL for Excel export
$export_query_params = $_GET;
$export_query_params['export_excel'] = '1';
$export_url = 'orders.php?' . http_build_query($export_query_params);

function getPaginationUrl($target_page) {
    $params = $_GET;
    $params['page'] = $target_page;
    return 'orders.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders &amp; Logistics Management | 4MEN COLLECTION Admin</title>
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
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">

        <!-- Header with Gateway Sessions Link Button -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Sales &amp; Logistics</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Orders &amp; Dispatch</h1>
                </div>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <!-- NEW: Gateway Checkout Sessions Button -->
                <a href="order_sessions.php" class="bg-white hover:bg-neutral-50 text-neutral-800 border border-neutral-300 hover:border-black px-4 py-2.5 rounded-2xl text-xs font-bold transition shadow-xs flex items-center gap-2 active:scale-98 uppercase tracking-wider" title="Inspect incomplete/abandoned and completed online gateway sessions">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Gateway Sessions</span>
                </a>

                <!-- Export Excel / CSV Button -->
                <a href="<?= htmlspecialchars($export_url); ?>" class="bg-white hover:bg-neutral-50 text-neutral-800 border border-neutral-200 hover:border-black px-4 py-2.5 rounded-2xl text-xs font-bold transition shadow-xs flex items-center gap-2 active:scale-98 uppercase tracking-wider">
                    <svg class="w-4 h-4 text-emerald-600 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Export CSV</span>
                </a>

                <!-- Create Order Button -->
                <a href="create_order.php" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98">
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Create Order</span>
                </a>
            </div>
        </header>

        <!-- Main Content Area -->
        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            <div class="w-full space-y-6">

                <!-- 4 Metrics Stats Grid -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-xs border border-neutral-200/90">
                        <span class="text-xs font-black text-neutral-400 uppercase tracking-widest block mb-1.5">Delivered Revenue</span>
                        <h3 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight">LKR <?= number_format($report_revenue, 0); ?></h3>
                        <p class="text-xs text-neutral-400 mt-1 font-medium">Completed orders in current range</p>
                    </div>

                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-xs border border-neutral-200/90">
                        <span class="text-xs font-black text-neutral-400 uppercase tracking-widest block mb-1.5">Total Orders</span>
                        <h3 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight"><?= number_format($report_total_orders); ?></h3>
                        <p class="text-xs text-neutral-400 mt-1 font-medium">Filtered customer orders</p>
                    </div>

                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-xs border border-neutral-200/90">
                        <span class="text-xs font-black text-neutral-400 uppercase tracking-widest block mb-1.5">Completed</span>
                        <h3 class="text-2xl sm:text-3xl font-black text-emerald-600 tracking-tight"><?= number_format($report_completed); ?></h3>
                        <p class="text-xs text-neutral-400 mt-1 font-medium">Successfully delivered</p>
                    </div>

                    <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-xs border border-neutral-200/90">
                        <span class="text-xs font-black text-neutral-400 uppercase tracking-widest block mb-1.5">In Progress</span>
                        <h3 class="text-2xl sm:text-3xl font-black text-amber-600 tracking-tight"><?= number_format($report_pending); ?></h3>
                        <p class="text-xs text-neutral-400 mt-1 font-medium">Pending packing &amp; dispatch</p>
                    </div>
                </div>

                <!-- Filter & Date Range Bar -->
                <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs p-5 sm:p-7">
                    <form action="orders.php" method="GET" class="flex flex-col xl:flex-row gap-3.5">

                        <!-- Search Box -->
                        <div class="flex-1">
                            <div class="relative">
                                <svg class="w-5 h-5 absolute left-4 top-3.5 text-neutral-400 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Search by Order ID, name, phone, email, or Transaction/Ref ID..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl pl-12 pr-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                            </div>
                        </div>

                        <!-- Dropdowns & Date Presets -->
                        <div class="flex flex-wrap items-center gap-3">
                            <select name="status" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 text-xs sm:text-sm font-semibold focus:bg-white focus:border-black outline-none cursor-pointer">
                                <option value="">All Statuses</option>
                                <option value="pending" <?= $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?= $filter_status == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="ready" <?= $filter_status == 'ready' ? 'selected' : ''; ?>>Ready to Ship</option>
                                <option value="packed" <?= $filter_status == 'packed' ? 'selected' : ''; ?>>Packed</option>
                                <option value="shipped" <?= $filter_status == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="completed" <?= $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?= $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="refunded" <?= $filter_status == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>

                            <select name="date_preset" id="date_preset" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 text-xs sm:text-sm font-semibold focus:bg-white focus:border-black outline-none cursor-pointer">
                                <option value="all" <?= $date_preset == 'all' ? 'selected' : ''; ?>>All Time</option>
                                <option value="today" <?= $date_preset == 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="this_month" <?= $date_preset == 'this_month' ? 'selected' : ''; ?>>This Month</option>
                                <option value="last_month" <?= $date_preset == 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                                <option value="this_year" <?= $date_preset == 'this_year' ? 'selected' : ''; ?>>This Year</option>
                                <option value="custom" <?= $date_preset == 'custom' ? 'selected' : ''; ?>>Custom Range...</option>
                            </select>

                            <div id="custom_dates" class="flex items-center gap-2 <?= $date_preset == 'custom' ? '' : 'hidden'; ?>">
                                <input type="date" name="date_from" value="<?= htmlspecialchars($date_from); ?>" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3 py-2.5 text-xs sm:text-sm outline-none focus:border-black font-semibold">
                                <span class="text-neutral-400 text-xs font-bold uppercase">To</span>
                                <input type="date" name="date_to" value="<?= htmlspecialchars($date_to); ?>" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3 py-2.5 text-xs sm:text-sm outline-none focus:border-black font-semibold">
                            </div>

                            <button type="submit" class="bg-black hover:bg-neutral-800 text-white px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">
                                Filter
                            </button>

                            <?php if(!empty($_GET)): ?>
                                <a href="orders.php" class="bg-neutral-100 hover:bg-neutral-200 text-neutral-700 px-5 py-3 border border-neutral-200 rounded-2xl text-xs sm:text-sm font-bold transition">Clear</a>
                            <?php endif; ?>
                        </div>

                    </form>
                </div>

                <!-- Desktop Table View (>= 1024px) -->
                <div class="hidden lg:block bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden w-full">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                                <th class="px-6 py-4">Order ID &amp; Placed Date</th>
                                <th class="px-6 py-4">Client Details</th>
                                <th class="px-6 py-4">Amount &amp; Gateway Details</th>
                                <th class="px-6 py-4 text-center">Fulfillment Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 text-sm">
                            <?php if(empty($orders)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-16 text-center text-neutral-400">
                                        <div class="w-14 h-14 rounded-2xl bg-neutral-100 text-neutral-400 flex items-center justify-center mx-auto mb-3.5">
                                            <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                        </div>
                                        <p class="font-black text-neutral-900 text-base uppercase tracking-wider mb-1">No orders found</p>
                                        <p class="text-neutral-400 text-sm">Try choosing a different date range, status, or search term.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($orders as $o): ?>
                                <tr class="hover:bg-neutral-50/70 transition group">
                                    
                                    <!-- Order ID & Date -->
                                    <td class="px-6 py-4">
                                        <a href="view_order.php?id=<?= $o['id']; ?>" class="font-mono font-black text-neutral-900 hover:underline text-sm sm:text-base block">
                                            #<?= htmlspecialchars($o['order_number']); ?>
                                        </a>
                                        <span class="text-xs text-neutral-400 font-medium">
                                            <?= date('M d, Y • h:i A', strtotime($o['created_at'])); ?>
                                        </span>
                                    </td>

                                    <!-- Client Details -->
                                    <td class="px-6 py-4">
                                        <p class="font-bold text-neutral-900 text-sm sm:text-base"><?= htmlspecialchars($o['customer_first_name'] . ' ' . $o['customer_last_name']); ?></p>
                                        <p class="text-xs text-neutral-400 mt-0.5"><?= htmlspecialchars($o['customer_email']); ?> <span class="mx-1">&bull;</span> <?= htmlspecialchars($o['customer_phone'] ?? ''); ?></p>
                                    </td>

                                    <!-- Amount, Gateway Badge & Reference ID -->
                                    <td class="px-6 py-4">
                                        <p class="font-black text-neutral-900 text-sm sm:text-base font-mono">LKR <?= number_format((float)$o['total_amount'], 2); ?></p>
                                        <?= renderPaymentDisplay($o['payment_method'], $o['payment_status'] ?? '', $o['transaction_id'] ?? '', $o['session_ref'] ?? ''); ?>
                                    </td>

                                    <!-- Status -->
                                    <td class="px-6 py-4 text-center">
                                        <form action="orders_action.php?<?= http_build_query($_GET); ?>" method="POST" class="inline-block">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?= $o['id']; ?>">
                                            <select name="order_status" onchange="this.form.submit()" class="text-xs font-black uppercase tracking-wider px-3.5 py-1.5 rounded-full border outline-none cursor-pointer appearance-none text-center shadow-2xs transition <?= getStatusStyle($o['order_status']); ?>" title="Update status and trigger notifications">
                                                <option value="pending" <?= $o['order_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="processing" <?= $o['order_status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                                <option value="ready" <?= $o['order_status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                                <option value="packed" <?= $o['order_status'] == 'packed' ? 'selected' : ''; ?>>Packed</option>
                                                <option value="shipped" <?= $o['order_status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                                <option value="completed" <?= $o['order_status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="cancelled" <?= $o['order_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                <option value="refunded" <?= $o['order_status'] == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                            </select>
                                        </form>
                                    </td>

                                    <!-- Actions -->
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-2 justify-end">
                                            <a href="view_order.php?id=<?= $o['id']; ?>" class="inline-flex items-center gap-1.5 text-xs bg-neutral-100 hover:bg-black hover:text-white text-neutral-800 font-bold px-3.5 py-2 rounded-xl transition shadow-2xs">
                                                <span>Manage</span>
                                                <svg class="w-3.5 h-3.5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                            <button type="button" onclick="confirmDeleteOrder(<?= $o['id']; ?>, '<?= htmlspecialchars($o['order_number'], ENT_QUOTES, 'UTF-8'); ?>')" class="inline-flex items-center justify-center p-2 text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-xl transition shadow-2xs cursor-pointer" title="Delete Order">
                                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Responsive Card Grid (Mobile & Tablet < 1024px) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:hidden gap-4">
                    <?php if(empty($orders)): ?>
                        <div class="col-span-full bg-white border border-neutral-200 rounded-3xl p-8 text-center text-neutral-400 text-sm">
                            No orders found.
                        </div>
                    <?php else: ?>
                        <?php foreach($orders as $o): ?>
                            <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex flex-col justify-between gap-4">

                                <div class="flex justify-between items-start border-b border-neutral-100 pb-3.5">
                                    <div>
                                        <a href="view_order.php?id=<?= $o['id']; ?>" class="font-mono font-black text-neutral-900 hover:underline text-sm sm:text-base">
                                            #<?= htmlspecialchars($o['order_number']); ?>
                                        </a>
                                        <p class="text-xs text-neutral-400 mt-0.5"><?= date('M d, Y • h:i A', strtotime($o['created_at'])); ?></p>
                                    </div>
                                    <form action="orders_action.php?<?= http_build_query($_GET); ?>" method="POST">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?= $o['id']; ?>">
                                        <select name="order_status" onchange="this.form.submit()" class="text-xs font-black uppercase tracking-wider px-3 py-1 rounded-full border <?= getStatusStyle($o['order_status']); ?>">
                                            <option value="pending" <?= $o['order_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="processing" <?= $o['order_status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="ready" <?= $o['order_status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                            <option value="packed" <?= $o['order_status'] == 'packed' ? 'selected' : ''; ?>>Packed</option>
                                            <option value="shipped" <?= $o['order_status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                            <option value="completed" <?= $o['order_status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?= $o['order_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            <option value="refunded" <?= $o['order_status'] == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                        </select>
                                    </form>
                                </div>

                                <div>
                                    <p class="font-bold text-neutral-900 text-sm"><?= htmlspecialchars($o['customer_first_name'] . ' ' . $o['customer_last_name']); ?></p>
                                    <p class="text-xs text-neutral-400 truncate mt-0.5"><?= htmlspecialchars($o['customer_email']); ?></p>
                                    <?php if(!empty($o['customer_phone'])): ?>
                                        <p class="text-xs text-neutral-500 font-mono mt-0.5"><?= htmlspecialchars($o['customer_phone']); ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="bg-neutral-50 p-3.5 rounded-2xl border border-neutral-100 space-y-2">
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-[10px] font-black text-neutral-400 uppercase tracking-wider">Total Amount</span>
                                        <span class="font-black text-neutral-900 text-sm font-mono">LKR <?= number_format((float)$o['total_amount'], 2); ?></span>
                                    </div>
                                    <div class="border-t border-neutral-200/60 pt-2">
                                        <?= renderPaymentDisplay($o['payment_method'], $o['payment_status'] ?? '', $o['transaction_id'] ?? '', $o['session_ref'] ?? ''); ?>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 pt-1">
                                    <a href="view_order.php?id=<?= $o['id']; ?>" class="flex-1 bg-black hover:bg-neutral-800 text-white text-center py-2.5 rounded-xl text-xs font-black uppercase tracking-wider transition shadow-2xs">
                                        Manage Order
                                    </a>
                                    <button type="button" onclick="confirmDeleteOrder(<?= $o['id']; ?>, '<?= htmlspecialchars($o['order_number'], ENT_QUOTES, 'UTF-8'); ?>')" class="p-2.5 text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition shadow-2xs cursor-pointer" title="Delete Order">
                                        <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Pagination Controls -->
                <?php if ($total_pages > 1): ?>
                    <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div class="text-xs sm:text-sm text-neutral-500 font-medium text-center sm:text-left">
                            Showing <strong class="text-neutral-900"><?= min($offset + 1, $report_total_orders); ?></strong> to 
                            <strong class="text-neutral-900"><?= min($offset + $per_page, $report_total_orders); ?></strong> of 
                            <strong class="text-black"><?= number_format($report_total_orders); ?></strong> orders
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap justify-center">
                            <?php if ($page > 1): ?>
                                <a href="<?= htmlspecialchars(getPaginationUrl($page - 1)); ?>" class="px-3.5 py-2 rounded-xl border border-neutral-200 text-xs sm:text-sm font-bold text-neutral-800 hover:bg-neutral-50 transition">
                                    &larr; Prev
                                </a>
                            <?php else: ?>
                                <span class="px-3.5 py-2 rounded-xl border border-neutral-100 text-xs sm:text-sm font-semibold text-neutral-300 cursor-not-allowed">
                                    &larr; Prev
                                </span>
                            <?php endif; ?>

                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);

                            if ($start_page > 1) {
                                echo '<a href="' . htmlspecialchars(getPaginationUrl(1)) . '" class="w-9 h-9 flex items-center justify-center rounded-xl border border-neutral-200 text-xs sm:text-sm font-bold text-neutral-800 hover:bg-neutral-50 transition">1</a>';
                                if ($start_page > 2) {
                                    echo '<span class="px-1 text-neutral-400 text-xs">...</span>';
                                }
                            }

                            for ($p = $start_page; $p <= $end_page; $p++) {
                                if ($p == $page) {
                                    echo '<span class="w-9 h-9 flex items-center justify-center rounded-xl bg-black text-white text-xs sm:text-sm font-black shadow-xs">' . $p . '</span>';
                                } else {
                                    echo '<a href="' . htmlspecialchars(getPaginationUrl($p)) . '" class="w-9 h-9 flex items-center justify-center rounded-xl border border-neutral-200 text-xs sm:text-sm font-bold text-neutral-800 hover:bg-neutral-50 transition">' . $p . '</a>';
                                }
                            }

                            if ($end_page < $total_pages) {
                                if ($end_page < $total_pages - 1) {
                                    echo '<span class="px-1 text-neutral-400 text-xs">...</span>';
                                }
                                echo '<a href="' . htmlspecialchars(getPaginationUrl($total_pages)) . '" class="w-9 h-9 flex items-center justify-center rounded-xl border border-neutral-200 text-xs sm:text-sm font-bold text-neutral-800 hover:bg-neutral-50 transition">' . $total_pages . '</a>';
                            }
                            ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="<?= htmlspecialchars(getPaginationUrl($page + 1)); ?>" class="px-3.5 py-2 rounded-xl border border-neutral-200 text-xs sm:text-sm font-bold text-neutral-800 hover:bg-neutral-50 transition">
                                    Next &rarr;
                                </a>
                            <?php else: ?>
                                <span class="px-3.5 py-2 rounded-xl border border-neutral-100 text-xs sm:text-sm font-semibold text-neutral-300 cursor-not-allowed">
                                    Next &rarr;
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <!-- Hidden Form for Safe Deletion -->
    <form id="delete-order-form" action="orders_action.php?<?= http_build_query($_GET); ?>" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_order">
        <input type="hidden" name="order_id" id="delete_order_id" value="">
    </form>

    <script>
        function confirmDeleteOrder(orderId, orderNumber) {
            Swal.fire({
                title: 'Delete Order #' + orderNumber + '?',
                text: 'This will permanently remove the order record and all associated order items. This cannot be undone!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, Delete Order',
                cancelButtonText: 'Cancel',
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_order_id').value = orderId;
                    document.getElementById('delete-order-form').submit();
                }
            });
        }

        const presetSelect = document.getElementById('date_preset');
        const customDatesBox = document.getElementById('custom_dates');

        presetSelect?.addEventListener('change', function() {
            if(this.value === 'custom') {
                customDatesBox.classList.remove('hidden');
                customDatesBox.classList.add('flex');
            } else {
                customDatesBox.classList.add('hidden');
                customDatesBox.classList.remove('flex');
            }
        });

        <?php if($message): ?>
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
        if(headerOpenBtn) {
            headerOpenBtn.addEventListener('click', function() {
                const actualOpenBtn = document.getElementById('mobile-menu-open');
                if(actualOpenBtn) actualOpenBtn.click();
            });
        }
    </script>
</body>
</html>