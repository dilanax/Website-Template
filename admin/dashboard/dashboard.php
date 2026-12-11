<?php
// Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Strict Security Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])) {
    header("Location: /login");
    exit;
}

// 2. Database Connection
require_once '../../config/db.php';

// 3. Data Aggregation
$total_customers = 0;
$total_products = 0;
$pending_orders = 0;
$total_revenue = 0;
$recent_users = [];
$recent_orders = [];

// Chart Data Arrays
$chart_months = [];
$chart_revenue = [];
$status_labels = ['Pending', 'Processing', 'Ready / Packed', 'Shipped', 'Completed', 'Cancelled / Refunded'];
$status_counts = [0, 0, 0, 0, 0, 0];

try {
    // A. Basic Metrics
    $total_customers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_role = 'customer'")->fetchColumn();
    $total_products = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 'published'")->fetchColumn();
    $pending_orders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
    
    // B. Total Revenue (Completed Orders Only)
    $total_revenue = (float)($pdo->query("SELECT SUM(total_amount) FROM orders WHERE order_status = 'completed'")->fetchColumn() ?: 0);

    // C. Recent Clients (Last 5)
    $recent_users = $pdo->query("SELECT username, email, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    // D. Recent Orders (Last 5)
    $recent_orders = $pdo->query("SELECT id, order_number, customer_first_name, customer_last_name, total_amount, order_status, created_at FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    // E. Line Chart Data (Completed Revenue - Last 6 Months)
    $rev_stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%b') as month_name, SUM(total_amount) as monthly_total 
        FROM orders 
        WHERE order_status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY YEAR(created_at), MONTH(created_at), month_name
        ORDER BY YEAR(created_at) ASC, MONTH(created_at) ASC
    ");
    $rev_data = $rev_stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rev_data as $row) {
        $chart_months[] = $row['month_name'];
        $chart_revenue[] = (float)$row['monthly_total'];
    }
    
    if (empty($chart_months)) { 
        $chart_months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun']; 
        $chart_revenue = [0, 0, 0, 0, 0, 0]; 
    }

    // F. Doughnut Chart Data (Order Status Breakdown)
    $stat_stmt = $pdo->query("SELECT order_status, COUNT(*) as count FROM orders GROUP BY order_status");
    $stat_data = $stat_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $status_counts[0] = (int)($stat_data['pending'] ?? 0);
    $status_counts[1] = (int)($stat_data['processing'] ?? 0);
    $status_counts[2] = (int)($stat_data['ready'] ?? 0) + (int)($stat_data['packed'] ?? 0);
    $status_counts[3] = (int)($stat_data['shipped'] ?? 0);
    $status_counts[4] = (int)($stat_data['completed'] ?? 0);
    $status_counts[5] = (int)($stat_data['cancelled'] ?? 0) + (int)($stat_data['refunded'] ?? 0);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Status Badge Styling Helper
function getBadgeStyle($status) {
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
    <title>Executive Overview | 4MEN COLLECTION Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
<body class="bg-[#fafafa] flex h-screen overflow-hidden text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Intelligence</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Executive Dashboard</h1>
                </div>
            </div>
            
            <div class="flex items-center space-x-3.5">
                <div class="text-right hidden sm:block">
                    <p class="text-xs text-neutral-400 font-medium">Logged in as: <strong class="text-neutral-900 font-bold"><?php echo htmlspecialchars((string)($_SESSION['username'] ?? 'Admin')); ?></strong></p>
                    <span class="inline-block px-2.5 py-0.5 mt-0.5 bg-black text-white text-[10px] font-black uppercase tracking-widest rounded-md">
                        <?php echo ($_SESSION['user_role'] ?? '') === 'admin' ? 'Super Admin' : 'Atelier Manager'; ?>
                    </span>
                </div>
                <div class="h-10 w-10 rounded-2xl bg-black text-white flex items-center justify-center font-black text-sm shadow-xs border border-neutral-200">
                    <?php echo strtoupper(substr((string)($_SESSION['username'] ?? 'A'), 0, 1)); ?>
                </div>
            </div>
        </header>

        <!-- Main Dashboard Content -->
        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9 space-y-7">
            
            <!-- 4 Hero Metrics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                
                <div class="bg-white p-6 rounded-3xl shadow-xs border border-neutral-200/90 flex items-center justify-between hover:border-black transition group">
                    <div class="min-w-0 pr-2">
                        <p class="text-neutral-400 text-xs font-black uppercase tracking-widest mb-1.5 truncate">Delivered Revenue</p>
                        <p class="text-2xl lg:text-3xl font-black text-neutral-900 tracking-tight">LKR <?php echo number_format($total_revenue, 0); ?></p>
                        <span class="text-[11px] text-neutral-400 font-medium mt-1 block">Completed orders</span>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-neutral-100 flex items-center justify-center text-neutral-900 shrink-0 group-hover:bg-black group-hover:text-white transition-colors">
                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-3xl shadow-xs border border-neutral-200/90 flex items-center justify-between hover:border-black transition group">
                    <div class="min-w-0 pr-2">
                        <p class="text-neutral-400 text-xs font-black uppercase tracking-widest mb-1.5 truncate">Pending Orders</p>
                        <p class="text-2xl lg:text-3xl font-black <?php echo $pending_orders > 0 ? 'text-amber-600' : 'text-neutral-900'; ?> tracking-tight"><?php echo number_format($pending_orders); ?></p>
                        <span class="text-[11px] text-neutral-400 font-medium mt-1 block">Requires fulfillment</span>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-neutral-100 flex items-center justify-center text-neutral-900 shrink-0 group-hover:bg-black group-hover:text-white transition-colors">
                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-3xl shadow-xs border border-neutral-200/90 flex items-center justify-between hover:border-black transition group">
                    <div class="min-w-0 pr-2">
                        <p class="text-neutral-400 text-xs font-black uppercase tracking-widest mb-1.5 truncate">Registered Clients</p>
                        <p class="text-2xl lg:text-3xl font-black text-neutral-900 tracking-tight"><?php echo number_format($total_customers); ?></p>
                        <span class="text-[11px] text-neutral-400 font-medium mt-1 block">Customer database</span>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-neutral-100 flex items-center justify-center text-neutral-900 shrink-0 group-hover:bg-black group-hover:text-white transition-colors">
                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-3xl shadow-xs border border-neutral-200/90 flex items-center justify-between hover:border-black transition group">
                    <div class="min-w-0 pr-2">
                        <p class="text-neutral-400 text-xs font-black uppercase tracking-widest mb-1.5 truncate">Active Garments</p>
                        <p class="text-2xl lg:text-3xl font-black text-neutral-900 tracking-tight"><?php echo number_format($total_products); ?></p>
                        <span class="text-[11px] text-neutral-400 font-medium mt-1 block">Catalog collection</span>
                    </div>
                    <div class="w-14 h-14 rounded-2xl bg-neutral-100 flex items-center justify-center text-neutral-900 shrink-0 group-hover:bg-black group-hover:text-white transition-colors">
                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path></svg>
                    </div>
                </div>

            </div>

            <!-- Charts Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Revenue Line Chart -->
                <div class="lg:col-span-2 bg-white rounded-3xl shadow-xs border border-neutral-200/90 p-6 sm:p-7">
                    <div class="flex items-center justify-between mb-5 border-b border-neutral-100 pb-3.5">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-neutral-400 block mb-0.5">Sales Trend</span>
                            <h3 class="text-base sm:text-lg font-black text-neutral-900 uppercase tracking-tight">Revenue Trajectory</h3>
                        </div>
                        <span class="text-xs font-bold text-neutral-400">Past 6 Months</span>
                    </div>
                    <div class="relative h-72 w-full">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- Status Doughnut Chart -->
                <div class="bg-white rounded-3xl shadow-xs border border-neutral-200/90 p-6 sm:p-7 flex flex-col justify-between">
                    <div class="border-b border-neutral-100 pb-3.5 mb-5">
                        <span class="text-[10px] font-black uppercase tracking-widest text-neutral-400 block mb-0.5">Logistics</span>
                        <h3 class="text-base sm:text-lg font-black text-neutral-900 uppercase tracking-tight">Fulfillment Status</h3>
                    </div>
                    <div class="relative h-64 w-full flex items-center justify-center">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

            </div>

            <!-- Recent Tables Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pb-6">
                
                <!-- Recent Orders Table Card -->
                <div class="bg-white rounded-3xl shadow-xs border border-neutral-200/90 overflow-hidden flex flex-col">
                    <div class="px-6 py-5 border-b border-neutral-100 bg-neutral-50/70 flex justify-between items-center">
                        <h3 class="text-xs sm:text-sm font-black text-neutral-900 uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-black"></span>
                            Recent Orders
                        </h3>
                        <a href="/admin/orders/orders.php" class="text-xs font-bold text-neutral-800 hover:text-black uppercase tracking-wider transition">View All &rarr;</a>
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-white border-b border-neutral-100 text-neutral-400 text-[10px] uppercase tracking-widest font-black">
                                    <th class="px-6 py-3.5">Order ID</th>
                                    <th class="px-6 py-3.5">Client</th>
                                    <th class="px-6 py-3.5">Total</th>
                                    <th class="px-6 py-3.5 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 text-sm">
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $ord): ?>
                                    <tr class="hover:bg-neutral-50/60 transition">
                                        <td class="px-6 py-3.5">
                                            <a href="/admin/orders/view_order.php?id=<?php echo $ord['id']; ?>" class="font-mono font-black text-neutral-900 hover:underline text-sm block">
                                                #<?php echo htmlspecialchars((string)$ord['order_number']); ?>
                                            </a>
                                            <span class="text-[11px] text-neutral-400 font-medium"><?php echo date('M d, Y', strtotime($ord['created_at'])); ?></span>
                                        </td>
                                        <td class="px-6 py-3.5 font-bold text-neutral-900 text-sm">
                                            <?php echo htmlspecialchars((string)($ord['customer_first_name'] . ' ' . ($ord['customer_last_name'] ?? ''))); ?>
                                        </td>
                                        <td class="px-6 py-3.5 font-black text-neutral-900 text-sm">
                                            LKR <?php echo number_format((float)$ord['total_amount'], 2); ?>
                                        </td>
                                        <td class="px-6 py-3.5 text-right">
                                            <span class="inline-flex px-2.5 py-1 text-[10px] font-black rounded-lg uppercase tracking-wider border <?php echo getBadgeStyle($ord['order_status']); ?>">
                                                <?php echo htmlspecialchars((string)$ord['order_status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="px-6 py-10 text-center text-xs text-neutral-400 font-medium">No orders found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Customers Table Card -->
                <div class="bg-white rounded-3xl shadow-xs border border-neutral-200/90 overflow-hidden flex flex-col">
                    <div class="px-6 py-5 border-b border-neutral-100 bg-neutral-50/70 flex justify-between items-center">
                        <h3 class="text-xs sm:text-sm font-black text-neutral-900 uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-black"></span>
                            Registered Clients
                        </h3>
                        <a href="/admin/customer/users/users.php" class="text-xs font-bold text-neutral-800 hover:text-black uppercase tracking-wider transition">View All &rarr;</a>
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-white border-b border-neutral-100 text-neutral-400 text-[10px] uppercase tracking-widest font-black">
                                    <th class="px-6 py-3.5">Client Profile</th>
                                    <th class="px-6 py-3.5 text-right">Registered</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 text-sm">
                                <?php if (!empty($recent_users)): ?>
                                    <?php foreach ($recent_users as $user): ?>
                                    <tr class="hover:bg-neutral-50/60 transition">
                                        <td class="px-6 py-3.5 flex items-center gap-3.5">
                                            <div class="w-9 h-9 rounded-2xl bg-neutral-100 text-neutral-900 flex items-center justify-center font-black text-xs shrink-0 border border-neutral-200">
                                                <?php echo strtoupper(substr((string)$user['username'], 0, 1)); ?>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-neutral-900 truncate"><?php echo htmlspecialchars((string)$user['username']); ?></p>
                                                <p class="text-xs text-neutral-400 truncate font-mono"><?php echo htmlspecialchars((string)$user['email']); ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-3.5 text-right text-xs text-neutral-500 font-medium whitespace-nowrap">
                                            <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="2" class="px-6 py-10 text-center text-xs text-neutral-400 font-medium">No clients found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

        </div>
    </main>

    <script>
        // 1. Line Chart (Revenue Trajectory)
        const ctxRev = document.getElementById('revenueChart').getContext('2d');
        const gradientBlack = ctxRev.createLinearGradient(0, 0, 0, 300);
        gradientBlack.addColorStop(0, 'rgba(0, 0, 0, 0.16)');
        gradientBlack.addColorStop(1, 'rgba(0, 0, 0, 0)');

        new Chart(ctxRev, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_months); ?>,
                datasets: [{
                    label: 'Revenue (LKR)',
                    data: <?php echo json_encode($chart_revenue); ?>,
                    borderColor: '#000000',
                    backgroundColor: gradientBlack,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#000000',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#000000',
                        padding: 12,
                        titleFont: { family: 'Poppins', size: 12, weight: 'bold' },
                        bodyFont: { family: 'Poppins', size: 13, weight: '600' },
                        cornerRadius: 10,
                        callbacks: {
                            label: function(context) {
                                return 'LKR ' + Number(context.parsed.y).toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [4, 4], color: '#f0f0f0' },
                        border: { display: false },
                        ticks: { font: { family: 'Poppins', size: 11 }, color: '#a3a3a3' }
                    },
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { font: { family: 'Poppins', size: 11 }, color: '#737373' }
                    }
                }
            }
        });

        // 2. Doughnut Chart (Order Status Breakdown)
        const ctxStat = document.getElementById('statusChart').getContext('2d');
        new Chart(ctxStat, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($status_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($status_counts); ?>,
                    backgroundColor: [
                        '#d97706', // Pending (Amber)
                        '#2563eb', // Processing (Blue)
                        '#4338ca', // Ready/Packed (Indigo)
                        '#7e22ce', // Shipped (Purple)
                        '#059669', // Completed (Emerald)
                        '#dc2626'  // Cancelled (Rose)
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            font: { family: 'Poppins', size: 11, weight: '500' },
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            padding: 14,
                            color: '#404040'
                        }
                    }
                }
            }
        });

        // Mobile Sidebar Toggle Support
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