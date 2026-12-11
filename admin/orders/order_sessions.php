<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// 1. Authentication & Security Check (Admin & Shop Admin Only)
$user_role = $_SESSION['user_role'] ?? '';
if (!isset($_SESSION['user_id']) || !in_array($user_role, ['admin', 'shop_admin'])) { 
    header("Location: /login"); 
    exit; 
}

// 2. Database Connection with Path Fallback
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

// 3. Handle Session Actions (Cancel / Delete / Status Change)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $session_id = (int)($_POST['session_id'] ?? 0);

    if ($action === 'mark_cancelled' && $session_id > 0) {
        $stmt = $pdo->prepare("UPDATE `payhere_sessions` SET `status` = 'cancelled', `updated_at` = NOW() WHERE `id` = ? AND `status` = 'pending'");
        $stmt->execute([$session_id]);
        $_SESSION['swal_msg'] = "Session marked as cancelled.";
        $_SESSION['swal_type'] = "info";
        header("Location: order_sessions.php");
        exit;
    }

    if ($action === 'delete_session' && $session_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM `payhere_sessions` WHERE `id` = ?");
        $stmt->execute([$session_id]);
        $_SESSION['swal_msg'] = "Checkout session record deleted.";
        $_SESSION['swal_type'] = "success";
        header("Location: order_sessions.php");
        exit;
    }
}

// Flash Message Processing
$message = $_SESSION['swal_msg'] ?? '';
$messageType = $_SESSION['swal_type'] ?? 'info';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

// 4. Filters, Search & Pagination
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$gateway_filter = trim($_GET['gateway'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$where_clauses = ["1=1"];
$params = [];

if ($search !== '') {
    $where_clauses[] = "(
        order_reference LIKE ? OR 
        customer_first_name LIKE ? OR 
        customer_last_name LIKE ? OR 
        customer_email LIKE ? OR 
        customer_phone LIKE ? OR 
        payhere_payment_id LIKE ? OR 
        created_order_number LIKE ?
    )";
    $term = "%{$search}%";
    array_push($params, $term, $term, $term, $term, $term, $term, $term);
}

if ($status_filter !== '' && in_array($status_filter, ['pending', 'completed', 'cancelled'])) {
    $where_clauses[] = "status = ?";
    $params[] = $status_filter;
}

if ($gateway_filter === 'koko') {
    $where_clauses[] = "order_reference LIKE 'KOKO-%'";
} elseif ($gateway_filter === 'payhere') {
    $where_clauses[] = "order_reference LIKE 'PH-%'";
}

if ($date_from !== '') {
    $where_clauses[] = "DATE(created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to !== '') {
    $where_clauses[] = "DATE(created_at) <= ?";
    $params[] = $date_to;
}

$where_sql = implode(' AND ', $where_clauses);

// Count Total & Metrics
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM `payhere_sessions` WHERE {$where_sql}");
$count_stmt->execute($params);
$total_records = (int)$count_stmt->fetchColumn();
$total_pages = max(1, ceil($total_records / $per_page));

// Quick Counters
$metrics = [
    'total'     => (int)$pdo->query("SELECT COUNT(*) FROM `payhere_sessions`")->fetchColumn(),
    'pending'   => (int)$pdo->query("SELECT COUNT(*) FROM `payhere_sessions` WHERE status = 'pending'")->fetchColumn(),
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM `payhere_sessions` WHERE status = 'completed'")->fetchColumn(),
    'cancelled' => (int)$pdo->query("SELECT COUNT(*) FROM `payhere_sessions` WHERE status = 'cancelled'")->fetchColumn(),
];

// Fetch Sessions Records
$fetch_sql = "SELECT * FROM `payhere_sessions` WHERE {$where_sql} ORDER BY `id` DESC LIMIT {$per_page} OFFSET {$offset}";
$stmt = $pdo->prepare($fetch_sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway Sessions | 4MEN COLLECTION Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body, input, select, textarea, button, table { font-family: 'Poppins', sans-serif !important; }
        h1, h2, h3, .heading-font { font-family: 'Outfit', sans-serif !important; }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-xs sm:text-sm">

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
        
        <!-- Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Payment Inflow Diagnostics</span>
                    <h1 class="text-lg sm:text-xl font-black text-black uppercase tracking-tight">Gateway Checkout Sessions</h1>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="order_sessions.php" class="px-3.5 py-2 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 rounded-xl font-bold text-xs uppercase tracking-wider transition">
                    Refresh Feed
                </a>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 sm:p-7 space-y-6">

            <!-- Metrics Strip -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white p-4 rounded-2xl border border-neutral-200 shadow-2xs">
                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-400 block mb-1">Total Tracked</span>
                    <span class="text-xl sm:text-2xl font-black text-neutral-900"><?= number_format($metrics['total']); ?></span>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-neutral-200 shadow-2xs">
                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-500 block mb-1">Pending / Abandoned</span>
                    <span class="text-xl sm:text-2xl font-black text-amber-600"><?= number_format($metrics['pending']); ?></span>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-neutral-200 shadow-2xs">
                    <span class="text-[10px] font-black uppercase tracking-wider text-emerald-500 block mb-1">Converted Orders</span>
                    <span class="text-xl sm:text-2xl font-black text-emerald-600"><?= number_format($metrics['completed']); ?></span>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-neutral-200 shadow-2xs">
                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-400 block mb-1">Cancelled Sessions</span>
                    <span class="text-xl sm:text-2xl font-black text-neutral-500"><?= number_format($metrics['cancelled']); ?></span>
                </div>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="order_sessions.php" class="bg-white p-4 rounded-2xl border border-neutral-200 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-400 mb-1">Search Keywords</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Ref, Name, Email, Phone, Trans ID..." class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-medium outline-none focus:bg-white focus:border-black">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-400 mb-1">Status</label>
                    <select name="status" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-bold outline-none focus:bg-white focus:border-black">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : ''; ?>>Pending / Unpaid</option>
                        <option value="completed" <?= $status_filter === 'completed' ? 'selected' : ''; ?>>Completed / Paid</option>
                        <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-400 mb-1">Gateway</label>
                    <select name="gateway" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-bold outline-none focus:bg-white focus:border-black">
                        <option value="">All Gateways</option>
                        <option value="koko" <?= $gateway_filter === 'koko' ? 'selected' : ''; ?>>Koko BNPL</option>
                        <option value="payhere" <?= $gateway_filter === 'payhere' ? 'selected' : ''; ?>>PayHere Card</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-neutral-400 mb-1">Created Date</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($date_from); ?>" class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 text-xs font-medium outline-none focus:bg-white focus:border-black">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full bg-black hover:bg-neutral-800 text-white font-bold py-2 px-4 rounded-xl text-xs uppercase tracking-wider transition">
                        Filter
                    </button>
                    <?php if ($search || $status_filter || $gateway_filter || $date_from || $date_to): ?>
                        <a href="order_sessions.php" class="p-2 bg-neutral-100 hover:bg-neutral-200 text-neutral-600 rounded-xl text-xs transition" title="Reset Filters">
                            &times;
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Sessions Table -->
            <div class="bg-white rounded-3xl border border-neutral-200 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-neutral-50/75 border-b border-neutral-200 text-[10px] font-black uppercase tracking-wider text-neutral-500">
                                <th class="p-3.5 sm:p-4">Session Ref</th>
                                <th class="p-3.5 sm:p-4">Customer Details</th>
                                <th class="p-3.5 sm:p-4">Cart Breakdown</th>
                                <th class="p-3.5 sm:p-4">Total Amount</th>
                                <th class="p-3.5 sm:p-4">Gateway Txn ID</th>
                                <th class="p-3.5 sm:p-4">Converted Order</th>
                                <th class="p-3.5 sm:p-4">Status</th>
                                <th class="p-3.5 sm:p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 font-medium">
                            <?php if (empty($sessions)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-12 text-neutral-400">
                                        No checkout session logs found matching the selected parameters.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($sessions as $s): 
                                    $ref = (string)$s['order_reference'];
                                    $is_koko = str_starts_with($ref, 'KOKO-');
                                    $is_payhere = str_starts_with($ref, 'PH-');
                                    $cart_data = json_decode((string)$s['cart_items_json'], true) ?: [];
                                    $item_count = count($cart_data);
                                    $status = (string)$s['status'];
                                ?>
                                    <tr class="hover:bg-neutral-50/60 transition">
                                        
                                        <!-- Ref & Gateway Badge -->
                                        <td class="p-3.5 sm:p-4 whitespace-nowrap">
                                            <div class="font-mono font-bold text-neutral-900"><?= htmlspecialchars($ref); ?></div>
                                            <div class="mt-1 flex items-center gap-1.5">
                                                <?php if ($is_koko): ?>
                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider bg-black text-[#00e5ff] border border-[#00e5ff]/30">Koko BNPL</span>
                                                <?php elseif ($is_payhere): ?>
                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider bg-sky-50 text-sky-800 border border-sky-200">PayHere</span>
                                                <?php else: ?>
                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider bg-neutral-100 text-neutral-700 border border-neutral-200">Online Gateway</span>
                                                <?php endif; ?>
                                                <span class="text-[10px] text-neutral-400 font-mono">#<?= (int)$s['id']; ?></span>
                                            </div>
                                        </td>

                                        <!-- Customer Details -->
                                        <td class="p-3.5 sm:p-4">
                                            <div class="font-bold text-neutral-900"><?= htmlspecialchars($s['customer_first_name'] . ' ' . $s['customer_last_name']); ?></div>
                                            <div class="text-[11px] text-neutral-500 font-mono"><?= htmlspecialchars($s['customer_phone']); ?></div>
                                            <div class="text-[11px] text-neutral-400 truncate max-w-[170px]" title="<?= htmlspecialchars($s['customer_email']); ?>"><?= htmlspecialchars($s['customer_email']); ?></div>
                                            <div class="text-[10px] text-neutral-400 mt-0.5"><?= htmlspecialchars($s['billing_city'] ?: $s['billing_district']); ?></div>
                                        </td>

                                        <!-- Cart Items Overview -->
                                        <td class="p-3.5 sm:p-4">
                                            <button 
                                                type="button" 
                                                onclick='openCartModal(<?= (int)$s['id']; ?>, <?= json_encode($cart_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, <?= json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' 
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-neutral-100 hover:bg-neutral-200 rounded-xl text-[11px] font-bold text-neutral-800 transition cursor-pointer"
                                            >
                                                <span><?= $item_count; ?> Piece<?= $item_count === 1 ? '' : 's'; ?></span>
                                                <svg class="w-3.5 h-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                        </td>

                                        <!-- Total Amount -->
                                        <td class="p-3.5 sm:p-4 whitespace-nowrap">
                                            <span class="font-bold font-mono text-neutral-900 text-sm">LKR <?= number_format((float)$s['total_amount'], 2); ?></span>
                                            <span class="block text-[10px] text-neutral-400">Ship: LKR <?= number_format((float)$s['shipping_cost'], 2); ?></span>
                                        </td>

                                        <!-- Gateway Txn ID -->
                                        <td class="p-3.5 sm:p-4 whitespace-nowrap">
                                            <?php if (!empty($s['payhere_payment_id'])): ?>
                                                <span class="font-mono text-neutral-700 bg-neutral-100 px-2 py-0.5 rounded text-[11px] select-all font-semibold"><?= htmlspecialchars($s['payhere_payment_id']); ?></span>
                                            <?php else: ?>
                                                <span class="text-neutral-400 text-[11px] italic">Not captured</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Converted Order -->
                                        <td class="p-3.5 sm:p-4 whitespace-nowrap">
                                            <?php if (!empty($s['created_order_number'])): ?>
                                                <a href="/admin/orders/view_order.php?id=<?= (int)$s['created_order_id']; ?>" class="inline-flex items-center gap-1 text-black font-black hover:underline">
                                                    <span>#<?= htmlspecialchars($s['created_order_number']); ?></span>
                                                    <span class="text-[10px]">&rarr;</span>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-[10px] text-neutral-400 font-mono">Unconverted</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Status Badge -->
                                        <td class="p-3.5 sm:p-4 whitespace-nowrap">
                                            <?php if ($status === 'completed'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Completed
                                                </span>
                                            <?php elseif ($status === 'cancelled'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-neutral-100 text-neutral-600 border border-neutral-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                                                    Cancelled
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                    Pending Payment
                                                </span>
                                            <?php endif; ?>
                                            <span class="block text-[10px] text-neutral-400 mt-1 font-mono"><?= date('M d, H:i', strtotime($s['created_at'])); ?></span>
                                        </td>

                                        <!-- Actions -->
                                        <td class="p-3.5 sm:p-4 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <?php if ($status === 'pending'): ?>
                                                    <form method="POST" action="order_sessions.php" onsubmit="return confirm('Mark this pending session as cancelled?');">
                                                        <input type="hidden" name="action" value="mark_cancelled">
                                                        <input type="hidden" name="session_id" value="<?= (int)$s['id']; ?>">
                                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-neutral-100 hover:bg-neutral-200 text-neutral-700 text-[10px] font-bold uppercase transition" title="Mark as Cancelled">
                                                            Cancel
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <form method="POST" action="order_sessions.php" onsubmit="return confirm('Permanently delete this session record?');">
                                                    <input type="hidden" name="action" value="delete_session">
                                                    <input type="hidden" name="session_id" value="<?= (int)$s['id']; ?>">
                                                    <button type="submit" class="p-1.5 rounded-lg text-neutral-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Delete Log">
                                                        <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="px-5 py-4 border-t border-neutral-200 bg-white flex items-center justify-between flex-wrap gap-3">
                        <span class="text-xs text-neutral-500 font-medium">
                            Showing page <?= $page; ?> of <?= $total_pages; ?> (<?= number_format($total_records); ?> sessions)
                        </span>
                        <div class="flex items-center gap-1.5">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?= $page - 1; ?>&search=<?= urlencode($search); ?>&status=<?= urlencode($status_filter); ?>&gateway=<?= urlencode($gateway_filter); ?>&date_from=<?= urlencode($date_from); ?>" class="px-3 py-1.5 bg-neutral-100 hover:bg-neutral-200 rounded-xl text-xs font-bold transition">&larr; Prev</a>
                            <?php endif; ?>
                            
                            <span class="px-3 py-1.5 bg-black text-white rounded-xl text-xs font-bold"><?= $page; ?></span>

                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?= $page + 1; ?>&search=<?= urlencode($search); ?>&status=<?= urlencode($status_filter); ?>&gateway=<?= urlencode($gateway_filter); ?>&date_from=<?= urlencode($date_from); ?>" class="px-3 py-1.5 bg-neutral-100 hover:bg-neutral-200 rounded-xl text-xs font-bold transition">Next &rarr;</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <!-- Modal for Cart Breakdown & Delivery Details -->
    <div id="cartModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4 z-50 transition-opacity">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 space-y-5 border border-neutral-200 shadow-2xl relative max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-3">
                <div>
                    <h3 class="font-black text-sm uppercase tracking-wide text-black" id="modalRefTitle">Session Overview</h3>
                    <p class="text-[11px] text-neutral-400" id="modalCustomerTitle"></p>
                </div>
                <button type="button" onclick="closeCartModal()" class="text-neutral-400 hover:text-black p-1 text-lg font-bold leading-none">&times;</button>
            </div>

            <div class="overflow-y-auto space-y-4 flex-1 pr-1" id="modalContent">
                <!-- Injected via JavaScript -->
            </div>

            <div class="pt-3 border-t border-neutral-100 flex justify-end">
                <button type="button" onclick="closeCartModal()" class="px-5 py-2.5 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 rounded-xl font-bold text-xs uppercase tracking-wider transition">
                    Close Details
                </button>
            </div>
        </div>
    </div>

    <script>
        function openCartModal(id, items, session) {
            const modal = document.getElementById('cartModal');
            const refTitle = document.getElementById('modalRefTitle');
            const custTitle = document.getElementById('modalCustomerTitle');
            const content = document.getElementById('modalContent');

            refTitle.textContent = session.order_reference + ' (Session #' + id + ')';
            custTitle.textContent = session.customer_first_name + ' ' + session.customer_last_name + ' • ' + session.customer_phone;

            let itemsHtml = '<div class="space-y-2">';
            itemsHtml += '<span class="text-[10px] font-black uppercase tracking-wider text-neutral-400 block">Garment Pieces in Cart</span>';

            if (Array.isArray(items) && items.length > 0) {
                items.forEach(it => {
                    const name = it.p_name || it.name || 'Tailored Item';
                    const varName = it.v_name || it.variation_name || '';
                    const qty = it.qty || it.quantity || 1;
                    const price = parseFloat(it.price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 });
                    const total = parseFloat(it.total || (price * qty)).toLocaleString('en-US', { minimumFractionDigits: 2 });

                    itemsHtml += `
                        <div class="p-3 bg-neutral-50 rounded-2xl border border-neutral-200/70 flex justify-between items-center text-xs">
                            <div>
                                <span class="font-bold text-neutral-900 block">${name}</span>
                                ${varName ? `<span class="text-[10px] text-neutral-500 uppercase font-medium">Variant: ${varName}</span>` : ''}
                                <span class="text-[11px] text-neutral-400 block font-mono">Qty: ${qty} &times; LKR ${price}</span>
                            </div>
                            <span class="font-bold font-mono text-neutral-900">LKR ${total}</span>
                        </div>
                    `;
                });
            } else {
                itemsHtml += '<p class="text-xs text-neutral-400 italic">No cart items data encoded.</p>';
            }
            itemsHtml += '</div>';

            // Delivery Details Block
            itemsHtml += `
                <div class="p-3.5 bg-neutral-50 rounded-2xl border border-neutral-200/70 text-xs space-y-1.5">
                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-400 block mb-1">Destination Address</span>
                    <p class="font-semibold text-neutral-800">${session.billing_address || 'N/A'}</p>
                    <p class="text-neutral-500">${session.billing_city || ''}, ${session.billing_district || ''} ${session.billing_zip_code ? '(' + session.billing_zip_code + ')' : ''}</p>
                    <p class="text-neutral-500">${session.billing_province || ''}</p>
                    ${session.order_notes ? `<div class="mt-2 pt-2 border-t border-neutral-200 text-neutral-600"><strong>Note:</strong> ${session.order_notes}</div>` : ''}
                </div>
            `;

            content.innerHTML = itemsHtml;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCartModal() {
            const modal = document.getElementById('cartModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        // Close on backdrop click
        document.getElementById('cartModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeCartModal();
        });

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