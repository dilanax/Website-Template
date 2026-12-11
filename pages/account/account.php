<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($pdo)) {
    if (file_exists(__DIR__ . '/../../config/db.php')) {
        require_once __DIR__ . '/../../config/db.php';
    } elseif (file_exists('config/db.php')) {
        require_once 'config/db.php';
    }
}

// Redirect unauthenticated guests to login
if (!isset($_SESSION['user_id'])) {
    header("Location: /login");
    exit;
}

$user_id     = (int)$_SESSION['user_id'];
$message     = '';
$messageType = '';

// ==========================================
// 1. PROFILE & SECURITY / PASSWORD UPDATES
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'change_password') {
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass     = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        if (strlen($new_pass) < 8) {
            $message     = "New password must be at least 8 characters long.";
            $messageType = "error";
        } elseif ($new_pass !== $confirm_pass) {
            $message     = "New passwords do not match!";
            $messageType = "error";
        } else {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_pass_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user_pass_data && password_verify($current_pass, $user_pass_data['password'])) {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($update->execute([$hashed, $user_id])) {
                    $message     = "Your password has been updated successfully!";
                    $messageType = "success";
                }
            } else {
                $message     = "Current password verification failed. Please try again.";
                $messageType = "error";
            }
        }
    }
}

// ==========================================
// 2. FETCH USER DATA & ORDERS
// ==========================================
$stmt = $pdo->prepare("SELECT id, username, email, user_role, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$o_stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$o_stmt->execute([$user_id]);
$orders = $o_stmt->fetchAll(PDO::FETCH_ASSOC);

// High-Contrast Status Badge Formatter (Dark & Light Mode Safe)
function getCustomerStatusStyle($status) {
    switch (strtolower(trim((string)$status))) {
        case 'pending':
            return 'bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950/70 dark:text-amber-300 dark:border-amber-700';
        case 'processing':
        case 'packed':
        case 'ready':
            return 'bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] border border-[#111111] dark:border-[#FAF8F5]';
        case 'shipped':
            return 'bg-blue-100 text-blue-900 border border-blue-300 dark:bg-blue-950/70 dark:text-blue-300 dark:border-blue-700';
        case 'completed':
            return 'bg-emerald-100 text-emerald-950 border border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-300 dark:border-emerald-700';
        case 'cancelled':
        case 'refunded':
            return 'bg-rose-100 text-rose-950 border border-rose-300 dark:bg-rose-950/70 dark:text-rose-300 dark:border-rose-700';
        default:
            return 'bg-[#F2EFE9] text-neutral-800 dark:bg-neutral-800 dark:text-neutral-200 border border-neutral-300 dark:border-neutral-700';
    }
}

// Order Statistics
$total_orders     = count($orders);
$completed_count  = count(array_filter($orders, fn($o) => strtolower($o['order_status'] ?? '') === 'completed'));
$processing_count = count(array_filter($orders, fn($o) => in_array(strtolower($o['order_status'] ?? ''), ['pending', 'processing', 'ready', 'packed', 'shipped'])));
$total_spent      = array_sum(array_column(array_filter($orders, fn($o) => strtolower($o['order_status'] ?? '') !== 'cancelled'), 'total_amount'));
?>

<script>
    document.title = "My Account | LOOPZ CLOTHING";
</script>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 py-8 sm:py-14 min-h-screen transition-colors duration-300 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black">
    <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14">

        <!-- Header & Breadcrumbs -->
        <div class="mb-8 sm:mb-10 border-b border-neutral-200/80 dark:border-neutral-800 pb-6 sm:pb-8">
            <nav class="flex items-center text-[10px] font-black tracking-[0.24em] uppercase text-neutral-400 dark:text-neutral-500 mb-2.5 gap-2" aria-label="Breadcrumb">
                <a href="/" class="hover:text-[#111111] dark:hover:text-white transition-colors">Home</a>
                <span class="opacity-50">/</span>
                <span class="text-[#111111] dark:text-white">My Account</span>
            </nav>

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F2EFE9] dark:bg-neutral-900 text-[10px] font-black uppercase tracking-[0.2em] text-neutral-600 dark:text-neutral-300 mb-2.5 border border-neutral-200/80 dark:border-neutral-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>LOOPZ Member Portal</span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black uppercase tracking-tight text-[#111111] dark:text-white leading-none">
                        Account Dashboard
                    </h1>
                </div>

                <div class="flex items-center gap-3">
                    <span class="text-xs font-mono font-bold text-neutral-600 dark:text-neutral-300 bg-white dark:bg-neutral-900 px-4 py-1.5 rounded-full border border-neutral-200/80 dark:border-neutral-800 tracking-wider shadow-2xs">
                        Member ID: #<?= str_pad((string)$user_id, 5, '0', STR_PAD_LEFT); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Alert Notification -->
        <?php if (!empty($message)): ?>
            <div class="mb-8 p-4 rounded-2xl <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-950 border border-emerald-200 dark:bg-emerald-950/70 dark:text-emerald-200 dark:border-emerald-800' : 'bg-rose-50 text-rose-950 border border-rose-200 dark:bg-rose-950/70 dark:text-rose-200 dark:border-rose-800'; ?> flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-3.5">
                    <div class="w-8 h-8 rounded-full bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] flex items-center justify-center shrink-0 shadow-xs">
                        <?php if ($messageType === 'success'): ?>
                            <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?php else: ?>
                            <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        <?php endif; ?>
                    </div>
                    <span class="text-xs sm:text-sm font-bold"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Full-Width Responsive Workspace -->
        <div class="flex flex-col lg:flex-row gap-8 lg:gap-10 items-start w-full">

            <!-- Left Sidebar Navigation -->
            <div class="w-full lg:w-72 xl:w-80 shrink-0">
                <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 overflow-hidden sticky top-24 shadow-sm">

                    <!-- User Profile Snapshot -->
                    <div class="p-6 border-b border-neutral-100 dark:border-neutral-800 flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] flex items-center justify-center text-lg font-black uppercase shrink-0 shadow-md">
                            <?= strtoupper(substr($user['username'] ?? 'L', 0, 1)); ?>
                        </div>
                        <div class="min-w-0">
                            <p class="font-black text-[#111111] dark:text-white text-sm uppercase tracking-wide truncate"><?= htmlspecialchars($user['username'] ?? 'Member', ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="text-[11px] text-neutral-500 dark:text-neutral-400 font-medium truncate mt-0.5"><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                            <span class="inline-block mt-1.5 text-[8.5px] font-black uppercase tracking-widest px-2.5 py-0.5 rounded-full bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-neutral-300 border border-neutral-200/80 dark:border-neutral-700">
                                LOOPZ Member
                            </span>
                        </div>
                    </div>

                    <!-- Navigation Links -->
                    <nav class="p-3 space-y-1.5">
                        <button type="button" onclick="showTab('dashboard')" id="btn-dashboard" class="account-tab-btn w-full flex items-center gap-3 px-4 py-3 text-xs font-black uppercase tracking-[0.14em] rounded-2xl transition-all duration-200 text-left bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] shadow-xs cursor-pointer">
                            <svg class="w-4 h-4 stroke-[2] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                            <span>Overview</span>
                        </button>

                        <button type="button" onclick="showTab('orders')" id="btn-orders" class="account-tab-btn group w-full flex items-center justify-between px-4 py-3 text-xs font-black uppercase tracking-[0.14em] rounded-2xl transition-all duration-200 text-left text-neutral-600 dark:text-neutral-400 hover:text-[#111111] dark:hover:text-white hover:bg-[#FAF8F5] dark:hover:bg-neutral-800 cursor-pointer">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4 stroke-[2] shrink-0 text-neutral-500 dark:text-neutral-400 group-hover:text-[#111111] dark:group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                                <span>My Orders</span>
                            </span>
                            <span class="text-[10px] font-black bg-[#F2EFE9] dark:bg-neutral-700 text-[#111111] dark:text-neutral-100 px-2.5 py-0.5 rounded-full border border-neutral-200/80 dark:border-neutral-600"><?= $total_orders; ?></span>
                        </button>

                        <button type="button" onclick="showTab('details')" id="btn-details" class="account-tab-btn group w-full flex items-center gap-3 px-4 py-3 text-xs font-black uppercase tracking-[0.14em] rounded-2xl transition-all duration-200 text-left text-neutral-600 dark:text-neutral-400 hover:text-[#111111] dark:hover:text-white hover:bg-[#FAF8F5] dark:hover:bg-neutral-800 cursor-pointer">
                            <svg class="w-4 h-4 stroke-[2] shrink-0 text-neutral-500 dark:text-neutral-400 group-hover:text-[#111111] dark:group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <span>Profile &amp; Password</span>
                        </button>

                        <div class="pt-2 border-t border-neutral-100 dark:border-neutral-800 my-1"></div>

                        <a href="/logout" class="group flex items-center gap-3 px-4 py-3 text-xs font-black uppercase tracking-[0.14em] rounded-2xl text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors">
                            <svg class="w-4 h-4 stroke-[2] text-rose-600 dark:text-rose-400 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                            <span>Sign Out</span>
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Right Area: Tab Contents -->
            <div class="flex-1 w-full min-w-0">

                <!-- ==================== 1. DASHBOARD TAB ==================== -->
                <div id="tab-dashboard" class="account-content block space-y-6">

                    <!-- Welcome Hero Banner -->
                    <div class="relative overflow-hidden bg-white dark:bg-neutral-900/80 p-6 sm:p-10 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 flex flex-col md:flex-row md:items-center justify-between gap-6 shadow-sm">
                        <div class="space-y-2 max-w-xl">
                            <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-400 dark:text-neutral-500 block">LOOPZ CLOTHING &bull; ACCOUNT</span>
                            <h2 class="text-2xl sm:text-4xl font-black uppercase tracking-tight text-[#111111] dark:text-white leading-tight">
                                Welcome Back, <?= htmlspecialchars($user['username'] ?? 'Member', ENT_QUOTES, 'UTF-8'); ?>
                            </h2>
                            <p class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-300 font-normal leading-relaxed">
                                Track your islandwide deliveries, view order invoices, and manage your account security from one place.
                            </p>
                        </div>
                        <a href="/shop?filter=new" class="inline-flex items-center gap-2.5 bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white font-black text-xs uppercase tracking-[0.16em] px-8 py-4 rounded-full transition-all duration-200 hover:scale-[1.02] active:scale-95 shadow-xl shrink-0 self-start md:self-auto cursor-pointer">
                            <span>Shop New Drops</span> &rarr;
                        </a>
                    </div>

                    <!-- Statistics Summary Strip -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">

                        <div class="bg-white dark:bg-neutral-900/80 p-6 sm:p-7 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 hover:border-[#111111]/40 dark:hover:border-neutral-700 transition-all flex items-center gap-4 shadow-xs">
                            <div class="w-12 h-12 rounded-2xl bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-white flex items-center justify-center shrink-0 border border-neutral-200/80 dark:border-neutral-700">
                                <svg class="w-5 h-5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white leading-none"><?= $total_orders; ?></h3>
                                <p class="text-[10px] font-black uppercase tracking-widest text-neutral-400 dark:text-neutral-500 mt-1.5">Total Orders</p>
                            </div>
                        </div>

                        <div class="bg-white dark:bg-neutral-900/80 p-6 sm:p-7 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 hover:border-[#111111]/40 dark:hover:border-neutral-700 transition-all flex items-center gap-4 shadow-xs">
                            <div class="w-12 h-12 rounded-2xl bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-white flex items-center justify-center shrink-0 border border-neutral-200/80 dark:border-neutral-700">
                                <svg class="w-5 h-5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white leading-none"><?= $processing_count; ?></h3>
                                <p class="text-[10px] font-black uppercase tracking-widest text-neutral-400 dark:text-neutral-500 mt-1.5">Active Shipments</p>
                            </div>
                        </div>

                        <div class="bg-white dark:bg-neutral-900/80 p-6 sm:p-7 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 hover:border-[#111111]/40 dark:hover:border-neutral-700 transition-all flex items-center gap-4 shadow-xs">
                            <div class="w-12 h-12 rounded-2xl bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-white flex items-center justify-center shrink-0 border border-neutral-200/80 dark:border-neutral-700">
                                <svg class="w-5 h-5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white leading-none"><?= $completed_count; ?></h3>
                                <p class="text-[10px] font-black uppercase tracking-widest text-neutral-400 dark:text-neutral-500 mt-1.5">Delivered Orders</p>
                            </div>
                        </div>

                    </div>

                    <!-- Recent Orders Quick List -->
                    <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 overflow-hidden shadow-xs">
                        <div class="p-6 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between">
                            <div>
                                <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">Recent Orders</h3>
                                <p class="text-[11px] text-neutral-400 dark:text-neutral-500">Your latest LOOPZ Clothing purchases</p>
                            </div>
                            <button type="button" onclick="showTab('orders')" class="text-[11px] font-black uppercase tracking-widest text-neutral-500 hover:text-[#111111] dark:text-neutral-400 dark:hover:text-white underline transition-colors cursor-pointer">
                                View All (<?= $total_orders; ?>) &rarr;
                            </button>
                        </div>

                        <?php if (empty($orders)): ?>
                            <div class="p-12 text-center text-xs text-neutral-400 font-medium">You haven't placed any orders yet.</div>
                        <?php else: ?>
                            <div class="divide-y divide-neutral-100 dark:divide-neutral-800/80">
                                <?php foreach (array_slice($orders, 0, 5) as $o): ?>
                                    <a href="/invoice_single?id=<?= (int)$o['id']; ?>" class="p-4 sm:p-5 flex items-center justify-between gap-4 hover:bg-[#FAF8F5] dark:hover:bg-neutral-800/60 transition-colors group block">
                                        <div class="flex items-center gap-3.5">
                                            <div class="w-10 h-10 rounded-xl bg-[#F2EFE9] dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 flex items-center justify-center shrink-0 border border-neutral-200/80 dark:border-neutral-700 group-hover:text-[#111111] dark:group-hover:text-white transition-colors">
                                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            </div>
                                            <div>
                                                <span class="font-mono text-xs sm:text-sm font-bold text-[#111111] dark:text-white group-hover:underline block">#<?= htmlspecialchars($o['order_number'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="text-[10px] text-neutral-400 dark:text-neutral-500 font-medium"><?= date('M d, Y &bull; g:i A', strtotime($o['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        <div class="text-right flex items-center gap-4">
                                            <div>
                                                <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white block">LKR <?= number_format((float)$o['total_amount'], 2); ?></span>
                                                <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-full text-[8.5px] font-black uppercase tracking-wider <?= getCustomerStatusStyle($o['order_status']); ?>">
                                                    <?= htmlspecialchars($o['order_status'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </div>
                                            <span class="text-[10px] font-black uppercase tracking-wider text-[#111111] dark:text-white border border-neutral-300 dark:border-neutral-700 group-hover:bg-[#111111] group-hover:text-[#FAF8F5] dark:group-hover:bg-white dark:group-hover:text-black group-hover:border-[#111111] dark:group-hover:border-white px-4 py-1.5 rounded-full hidden sm:inline-block shadow-2xs transition-all duration-200">
                                                Invoice &rarr;
                                            </span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- ==================== 2. ORDERS HISTORY TAB ==================== -->
                <div id="tab-orders" class="account-content hidden">
                    <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 overflow-hidden shadow-sm">
                        <div class="p-6 border-b border-neutral-100 dark:border-neutral-800 bg-[#FAF8F5]/70 dark:bg-neutral-950/40 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-[#111111] dark:text-white">Order History</h2>
                                <p class="text-xs text-neutral-400 dark:text-neutral-500 mt-0.5">Click any order to view item breakdowns, courier tracking, and download your invoice.</p>
                            </div>
                            <span class="text-xs font-mono font-bold text-neutral-600 dark:text-neutral-300 bg-white dark:bg-neutral-900 px-3.5 py-1 rounded-full border border-neutral-200 dark:border-neutral-800">
                                Total: <?= $total_orders; ?>
                            </span>
                        </div>

                        <?php if (empty($orders)): ?>
                            <div class="p-16 text-center max-w-sm mx-auto">
                                <div class="w-14 h-14 bg-[#F2EFE9] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 rounded-2xl flex items-center justify-center mx-auto mb-4 text-neutral-500">
                                    <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                                </div>
                                <h3 class="text-base font-black text-[#111111] dark:text-white uppercase mb-1">No Orders Found</h3>
                                <p class="text-xs text-neutral-400 mb-6 leading-relaxed">You haven't placed any orders with LOOPZ CLOTHING yet.</p>
                                <a href="/shop" class="inline-block bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] px-8 py-3.5 rounded-full font-black text-xs uppercase tracking-[0.16em] transition hover:opacity-90 shadow-md">Explore Drops</a>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse min-w-[700px]">
                                    <thead>
                                        <tr class="bg-[#FAF8F5] dark:bg-neutral-950/60 border-b border-neutral-100 dark:border-neutral-800 text-neutral-400 dark:text-neutral-500 text-[10px] uppercase tracking-widest font-black">
                                            <th class="py-4 px-6">Order ID</th>
                                            <th class="py-4 px-6">Date</th>
                                            <th class="py-4 px-6">Total Amount</th>
                                            <th class="py-4 px-6">Status</th>
                                            <th class="py-4 px-6">Courier Tracking</th>
                                            <th class="py-4 px-6 text-right">Invoice</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/80 text-xs">
                                        <?php foreach ($orders as $o): ?>
                                            <tr class="hover:bg-[#FAF8F5] dark:hover:bg-neutral-800/60 transition-colors cursor-pointer group" onclick="window.location.href='/invoice_single?id=<?= (int)$o['id']; ?>'">
                                                <td class="py-4.5 px-6 font-mono font-bold text-[#111111] dark:text-white">
                                                    <a href="/invoice_single?id=<?= (int)$o['id']; ?>" class="text-[#111111] dark:text-white hover:underline transition-colors" onclick="event.stopPropagation();">
                                                        #<?= htmlspecialchars($o['order_number'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </a>
                                                </td>
                                                <td class="py-4.5 px-6 text-neutral-500 dark:text-neutral-400 font-medium">
                                                    <?= date('M d, Y', strtotime($o['created_at'])); ?>
                                                </td>
                                                <td class="py-4.5 px-6 font-black text-[#111111] dark:text-white">
                                                    LKR <?= number_format((float)$o['total_amount'], 2); ?>
                                                </td>
                                                <td class="py-4.5 px-6">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[8.5px] font-black uppercase tracking-wider <?= getCustomerStatusStyle($o['order_status']); ?>">
                                                        <?= htmlspecialchars($o['order_status'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                </td>
                                                <td class="py-4.5 px-6">
                                                    <?php if (!empty($o['tracking_number'])): ?>
                                                        <div class="inline-flex flex-col items-start gap-1">
                                                            <div class="flex items-center gap-1.5">
                                                                <span class="text-[9px] font-black bg-[#F2EFE9] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 px-2 py-0.5 rounded text-neutral-800 dark:text-neutral-200 uppercase">
                                                                    <?= htmlspecialchars($o['tracking_provider'] ?: 'Courier', ENT_QUOTES, 'UTF-8'); ?>
                                                                </span>
                                                                <span class="font-mono font-bold text-[#111111] dark:text-white text-[11px]"><?= htmlspecialchars($o['tracking_number'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                            </div>
                                                            <?php if (!empty($o['tracking_link'])): ?>
                                                                <a href="<?= htmlspecialchars($o['tracking_link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation();" class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 underline inline-flex items-center gap-1 mt-0.5 transition-colors">
                                                                    <span>Track Parcel</span> &rarr;
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-[11px] text-neutral-400 dark:text-neutral-500">Preparing at LOOPZ Studio</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-4.5 px-6 text-right">
                                                    <a href="/invoice_single?id=<?= (int)$o['id']; ?>" onclick="event.stopPropagation();" class="inline-flex items-center gap-1.5 bg-[#FAF8F5] hover:bg-[#111111] hover:text-[#FAF8F5] dark:bg-neutral-800 dark:hover:bg-white dark:hover:text-black text-[#111111] dark:text-neutral-100 border border-neutral-300 dark:border-neutral-700 hover:border-[#111111] dark:hover:border-white px-4 py-1.5 rounded-full font-black text-[10px] uppercase tracking-widest transition-all duration-200 shadow-2xs">
                                                        <span>View</span> &rarr;
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ==================== 3. SECURITY & DETAILS TAB ==================== -->
                <div id="tab-details" class="account-content hidden space-y-6">

                    <!-- Profile Information Overview -->
                    <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 p-6 sm:p-10 shadow-sm">
                        <div class="flex items-center justify-between pb-4 mb-6 border-b border-neutral-100 dark:border-neutral-800">
                            <div>
                                <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-[#111111] dark:text-white">
                                    Account Details
                                </h2>
                                <p class="text-xs text-neutral-400 dark:text-neutral-500">Registered profile details in the LOOPZ Clothing directory</p>
                            </div>
                            <div class="w-9 h-9 rounded-xl bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200/80 dark:border-neutral-700 p-1.5 flex items-center justify-center shrink-0">
                                <img src="/assets/images/icon-192.png" alt="LOOPZ" class="w-full h-full object-contain">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 text-xs sm:text-sm">
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                                <span class="block font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-widest text-[9px] mb-1">Username</span>
                                <p class="font-extrabold text-[#111111] dark:text-white text-sm"><?= htmlspecialchars($user['username'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                                <span class="block font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-widest text-[9px] mb-1">Primary Email</span>
                                <p class="font-extrabold text-[#111111] dark:text-white text-sm truncate"><?= htmlspecialchars($user['email'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                                <span class="block font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-widest text-[9px] mb-1">Account Role</span>
                                <span class="inline-block font-black text-[#111111] dark:text-white bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 px-2.5 py-0.5 rounded-full text-[10px] tracking-wider uppercase mt-0.5">
                                    <?= htmlspecialchars($user['user_role'] ?? 'Customer', ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                                <span class="block font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-widest text-[9px] mb-1">Member Since</span>
                                <p class="text-neutral-700 dark:text-neutral-300 font-bold text-sm"><?= isset($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : 'N/A'; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Change Password Card -->
                    <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 p-6 sm:p-10 shadow-sm">
                        <div class="max-w-lg space-y-2 mb-6">
                            <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-[#111111] dark:text-white">Change Password</h2>
                            <p class="text-xs text-neutral-400 dark:text-neutral-500">Use at least 8 characters to keep your LOOPZ account secure.</p>
                        </div>

                        <form action="/account" method="POST" class="space-y-4 max-w-lg">
                            <input type="hidden" name="action" value="change_password">

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 dark:text-neutral-400 mb-1.5">Current Password *</label>
                                <input type="password" name="current_password" required placeholder="Enter existing password" class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 focus:bg-white focus:border-[#111111] dark:focus:border-white outline-none transition font-medium">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 dark:text-neutral-400 mb-1.5">New Password *</label>
                                    <input type="password" name="new_password" required minlength="8" placeholder="Min 8 characters" class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 focus:bg-white focus:border-[#111111] dark:focus:border-white outline-none transition font-medium">
                                </div>

                                <div>
                                    <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 dark:text-neutral-400 mb-1.5">Confirm Password *</label>
                                    <input type="password" name="confirm_password" required minlength="8" placeholder="Re-enter new password" class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 focus:bg-white focus:border-[#111111] dark:focus:border-white outline-none transition font-medium">
                                </div>
                            </div>

                            <div class="pt-3">
                                <button type="submit" class="bg-[#111111] hover:bg-neutral-800 text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white font-black text-xs uppercase tracking-[0.16em] px-8 py-4 rounded-full transition-all duration-200 shadow-md active:scale-95 cursor-pointer">
                                    Update Password &rarr;
                                </button>
                            </div>
                        </form>
                    </div>

                </div>

            </div>
        </div>

    </div>
</div>

<script>
    function showTab(tabName) {
        document.querySelectorAll('.account-content').forEach(el => {
            el.classList.add('hidden');
            el.classList.remove('block');
        });

        document.querySelectorAll('.account-tab-btn').forEach(el => {
            el.classList.remove('bg-[#111111]', 'text-[#FAF8F5]', 'dark:bg-[#FAF8F5]', 'dark:text-[#111111]', 'shadow-xs');
            el.classList.add('text-neutral-600', 'dark:text-neutral-400', 'hover:text-[#111111]', 'dark:hover:text-white', 'hover:bg-[#FAF8F5]', 'dark:hover:bg-neutral-800');

            const svg = el.querySelector('svg');
            if (svg) {
                svg.classList.remove('text-[#FAF8F5]', 'dark:text-[#111111]');
                svg.classList.add('text-neutral-500', 'dark:text-neutral-400');
            }
        });

        const targetTab = document.getElementById('tab-' + tabName);
        if (targetTab) {
            targetTab.classList.remove('hidden');
            targetTab.classList.add('block');
        }

        const activeBtn = document.getElementById('btn-' + tabName);
        if (activeBtn) {
            activeBtn.classList.remove('text-neutral-600', 'dark:text-neutral-400', 'hover:text-[#111111]', 'dark:hover:text-white', 'hover:bg-[#FAF8F5]', 'dark:hover:bg-neutral-800');
            activeBtn.classList.add('bg-[#111111]', 'text-[#FAF8F5]', 'dark:bg-[#FAF8F5]', 'dark:text-[#111111]', 'shadow-xs');

            const activeSvg = activeBtn.querySelector('svg');
            if (activeSvg) {
                activeSvg.classList.remove('text-neutral-500', 'dark:text-neutral-400');
                activeSvg.classList.add('text-[#FAF8F5]', 'dark:text-[#111111]');
            }
        }
    }
</script>