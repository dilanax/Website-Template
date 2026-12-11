<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'shop_admin'])) {
    header("Location: /login");
    exit;
}

require_once '../../config/db.php';

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'];
    unset($_SESSION['swal_msg']);
    unset($_SESSION['swal_type']);
}

// --- CSV Export Logic ---
if (isset($_GET['export_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=4mencollection_products_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['ID', 'Name', 'SKU', 'Type', 'Regular Price', 'Sale Price', 'Status', 'Stock Status', 'Stock Qty', 'Categories', 'Brand']);
    
    $export_sql = "SELECT p.*, b.name as brand_name, 
        (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') FROM product_categories pc JOIN categories c ON pc.category_id = c.id WHERE pc.product_id = p.id) as category_names 
        FROM products p LEFT JOIN brands b ON p.brand_id = b.id ORDER BY p.id DESC";
    $export_stmt = $pdo->query($export_sql);
    
    while ($row = $export_stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['id'], $row['name'], $row['sku'], $row['type'], $row['regular_price'], $row['sale_price'], 
            $row['status'], $row['stock_status'], $row['stock_quantity'], $row['category_names'], $row['brand_name']
        ]);
    }
    fclose($output);
    exit;
}

// --- Filtering Parameters ---
$where_clauses = ["1=1"];
$params = [];

// 1. Search (Name or SKU)
$search = trim(htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'));
if (!empty($search)) {
    $where_clauses[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// 2. Status Filter
$filter_status = htmlspecialchars($_GET['status'] ?? '', ENT_QUOTES, 'UTF-8');
if (!empty($filter_status) && in_array($filter_status, ['published', 'draft'])) {
    $where_clauses[] = "p.status = ?";
    $params[] = $filter_status;
}

// 3. Stock Status Filter
$filter_stock = htmlspecialchars($_GET['stock'] ?? '', ENT_QUOTES, 'UTF-8');
if (!empty($filter_stock) && in_array($filter_stock, ['instock', 'outofstock', 'onbackorder'])) {
    $where_clauses[] = "p.stock_status = ?";
    $params[] = $filter_stock;
}

// 4. Product Type Filter
$filter_type = htmlspecialchars($_GET['type'] ?? '', ENT_QUOTES, 'UTF-8');
if (!empty($filter_type) && in_array($filter_type, ['simple', 'variable', 'affiliate'])) {
    $where_clauses[] = "p.type = ?";
    $params[] = $filter_type;
}

// 5. Brand / Atelier Filter
$filter_brand = (int)($_GET['brand'] ?? 0);
if ($filter_brand > 0) {
    $where_clauses[] = "p.brand_id = ?";
    $params[] = $filter_brand;
}

// 6. Category Filter
$filter_category = (int)($_GET['category'] ?? 0);
if ($filter_category > 0) {
    $where_clauses[] = "p.id IN (SELECT product_id FROM product_categories WHERE category_id = ?)";
    $params[] = $filter_category;
}

// 7. Publish Date Filter
$filter_date = htmlspecialchars($_GET['date'] ?? '', ENT_QUOTES, 'UTF-8');
if ($filter_date == 'today') {
    $where_clauses[] = "DATE(p.publish_date) = CURDATE()";
} elseif ($filter_date == 'this_month') {
    $where_clauses[] = "MONTH(p.publish_date) = MONTH(CURDATE()) AND YEAR(p.publish_date) = YEAR(CURDATE())";
}

$where_sql = implode(' AND ', $where_clauses);

// --- Pagination Logic (25 per page) ---
$per_page = 25;
$current_page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($current_page - 1) * $per_page;

// Count Total
$count_stmt = $pdo->prepare("SELECT COUNT(p.id) FROM products p WHERE $where_sql");
$count_stmt->execute($params);
$total_products = (int)$count_stmt->fetchColumn();
$total_pages = ceil($total_products / $per_page);

// Fetch Paginated Products
$sql = "SELECT p.*, b.name as brand_name, 
        (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') FROM product_categories pc JOIN categories c ON pc.category_id = c.id WHERE pc.product_id = p.id) as category_names,
        (SELECT MIN(COALESCE(NULLIF(pv.sale_price, 0), pv.regular_price)) FROM product_variations pv WHERE pv.product_id = p.id) as min_var_price,
        (SELECT MAX(COALESCE(NULLIF(pv.sale_price, 0), pv.regular_price)) FROM product_variations pv WHERE pv.product_id = p.id) as max_var_price,
        (SELECT SUM(pv.stock_quantity) FROM product_variations pv WHERE pv.product_id = p.id) as total_var_stock
        FROM products p 
        LEFT JOIN brands b ON p.brand_id = b.id 
        WHERE $where_sql 
        ORDER BY p.id DESC 
        LIMIT $per_page OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch Options for Filters
$categories_list = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$brands_list = $pdo->query("SELECT id, name FROM brands ORDER BY name ASC")->fetchAll();

// URL Query Builder for Pagination
$query_params = $_GET;
unset($query_params['page']);
$base_query_string = http_build_query($query_params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apparel Catalog &amp; Inventory | 4MEN COLLECTION Admin</title>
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
        
        <!-- Top Navigation Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Catalog</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">All Garments &amp; Inventory</h1>
                </div>
            </div>
            
            <div class="flex items-center gap-3 flex-wrap justify-end">
                <!-- CSV Import Form -->
                <form action="all_product_action.php" method="POST" enctype="multipart/form-data" class="flex items-center border border-neutral-200 rounded-2xl overflow-hidden bg-white shadow-xs">
                    <input type="hidden" name="action" value="import_csv">
                    <input type="file" name="import_csv" accept=".csv" required class="text-xs text-neutral-500 file:hidden cursor-pointer w-28 sm:w-auto px-3 py-2 font-medium">
                    <button type="submit" class="bg-neutral-50 hover:bg-black hover:text-white text-neutral-800 px-4 py-2.5 text-xs font-bold transition border-l border-neutral-200 uppercase tracking-wider">Import</button>
                </form>

                <!-- CSV Export Button -->
                <a href="?export_csv=1" class="text-xs font-bold text-neutral-800 hover:text-black px-4 py-2.5 border border-neutral-200 rounded-2xl bg-white shadow-xs transition hidden sm:inline-flex items-center gap-2 uppercase tracking-wider">
                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    <span>Export</span>
                </a>

                <!-- Add Product Button -->
                <a href="add_product.php" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2">
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                    <span>New Product</span>
                </a>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">

            <!-- Filter Panel -->
            <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs p-5 sm:p-7 mb-7">
                <form action="" method="GET" class="flex flex-col xl:flex-row gap-3.5">
                    
                    <!-- Search Input -->
                    <div class="flex-1">
                        <div class="relative">
                            <svg class="w-5 h-5 absolute left-4 top-3.5 text-neutral-400 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by piece title, SKU, or atelier tag..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl pl-12 pr-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                        </div>
                    </div>

                    <!-- Dropdowns Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 xl:w-3/4">
                        <select name="category" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3.5 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-semibold">
                            <option value="">All Categories</option>
                            <?php foreach ($categories_list as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $filter_category == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select name="brand" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3.5 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-semibold">
                            <option value="">All Brands / Ateliers</option>
                            <?php foreach ($brands_list as $b): ?>
                                <option value="<?php echo $b['id']; ?>" <?php echo $filter_brand == $b['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($b['name']); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select name="type" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3.5 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-semibold">
                            <option value="">All Types</option>
                            <option value="simple" <?php echo ($filter_type ?? '') == 'simple' ? 'selected' : ''; ?>>Simple</option>
                            <option value="variable" <?php echo ($filter_type ?? '') == 'variable' ? 'selected' : ''; ?>>Variable</option>
                            <option value="affiliate" <?php echo ($filter_type ?? '') == 'affiliate' ? 'selected' : ''; ?>>Partner</option>
                        </select>

                        <select name="status" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3.5 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-semibold">
                            <option value="">All Statuses</option>
                            <option value="published" <?php echo $filter_status == 'published' ? 'selected' : ''; ?>>Published</option>
                            <option value="draft" <?php echo $filter_status == 'draft' ? 'selected' : ''; ?>>Draft</option>
                        </select>

                        <select name="stock" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3.5 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-semibold">
                            <option value="">All Stock</option>
                            <option value="instock" <?php echo $filter_stock == 'instock' ? 'selected' : ''; ?>>In Stock</option>
                            <option value="outofstock" <?php echo $filter_stock == 'outofstock' ? 'selected' : ''; ?>>Sold Out</option>
                            <option value="onbackorder" <?php echo $filter_stock == 'onbackorder' ? 'selected' : ''; ?>>On Backorder</option>
                        </select>

                        <select name="date" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-3.5 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-semibold col-span-2 sm:col-span-1">
                            <option value="">Any Date</option>
                            <option value="today" <?php echo $filter_date == 'today' ? 'selected' : ''; ?>>Added Today</option>
                            <option value="this_month" <?php echo $filter_date == 'this_month' ? 'selected' : ''; ?>>This Month</option>
                        </select>
                    </div>

                    <!-- Filter Action Buttons -->
                    <div class="flex gap-2.5 shrink-0">
                        <button type="submit" class="bg-black hover:bg-neutral-800 text-white px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm flex-1 xl:flex-initial">Filter</button>
                        <?php if (!empty($_GET) && (isset($_GET['search']) || isset($_GET['category']) || isset($_GET['brand']) || isset($_GET['type']) || isset($_GET['status']) || isset($_GET['stock']) || isset($_GET['date']))): ?>
                            <a href="all_product.php" class="bg-neutral-100 hover:bg-neutral-200 text-neutral-700 px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition text-center flex-1 xl:flex-initial border border-neutral-200">Clear</a>
                        <?php endif; ?>
                    </div>

                </form>
                
                <div class="mt-5 pt-4 border-t border-neutral-100 text-xs sm:text-sm font-medium text-neutral-500 flex justify-between items-center flex-wrap gap-2">
                    <span>
                        Showing <strong class="text-neutral-900 font-bold"><?php echo min($total_products, $offset + 1); ?></strong> - <strong class="text-neutral-900 font-bold"><?php echo min($total_products, $offset + count($products)); ?></strong> of <strong class="text-neutral-900 font-bold"><?php echo $total_products; ?></strong> products
                    </span>
                    <a href="sample_import.csv" download="sample_import.csv" class="text-black hover:underline transition flex items-center gap-1.5 font-bold text-xs uppercase tracking-wider">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Download Sample CSV</span>
                    </a>
                </div>
            </div>

            <!-- Desktop Data Table -->
            <div class="hidden lg:block bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden w-full mb-7">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                            <th class="px-6 py-4 w-20">Piece</th>
                            <th class="px-6 py-4">Title &amp; SKU</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Stock</th>
                            <th class="px-6 py-4">Price</th>
                            <th class="px-6 py-4">Category &amp; Atelier</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-sm">
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $p): ?>
                            <?php 
                                $is_variable = ($p['type'] === 'variable');
                                $is_affiliate = ($p['type'] === 'affiliate');
                                $var_min = (float)($p['min_var_price'] ?? 0);
                                $var_max = (float)($p['max_var_price'] ?? 0);
                            ?>
                            <tr class="hover:bg-neutral-50/70 transition group">
                                <td class="px-6 py-4">
                                    <?php if ($p['main_image']): ?>
                                        <img src="/<?php echo htmlspecialchars(ltrim($p['main_image'], '/')); ?>" class="w-12 aspect-[3/4] rounded-xl object-cover border border-neutral-200 shadow-2xs" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                    <?php else: ?>
                                        <div class="w-12 aspect-[3/4] rounded-xl bg-neutral-100 flex items-center justify-center border border-neutral-200 text-neutral-400">
                                            <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="font-bold text-neutral-900 text-sm sm:text-base line-clamp-1 max-w-sm hover:underline leading-snug" title="<?php echo htmlspecialchars($p['name']); ?>">
                                        <a href="edit_product.php?id=<?php echo $p['id']; ?>">
                                            <?php echo htmlspecialchars($p['name']); ?>
                                        </a>
                                    </p>
                                    <div class="text-xs text-neutral-400 mt-1 font-mono flex items-center gap-2 flex-wrap">
                                        <span>SKU: <strong class="text-neutral-600 font-semibold"><?php echo !empty($p['sku']) ? htmlspecialchars($p['sku']) : 'N/A'; ?></strong></span>
                                        <span class="px-2 py-0.5 rounded-md bg-neutral-100 border border-neutral-200 text-neutral-800 font-bold uppercase text-[10px] tracking-wide"><?php echo htmlspecialchars($p['type']); ?></span>
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <?php if ($p['status'] == 'published'): ?>
                                        <span class="inline-flex items-center px-3 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-lg text-xs font-black uppercase tracking-wider">Published</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-3 py-1 bg-neutral-100 text-neutral-600 border border-neutral-200 rounded-lg text-xs font-black uppercase tracking-wider">Draft</span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <?php if ($is_affiliate): ?>
                                        <span class="inline-flex items-center px-3 py-1 bg-sky-50 text-sky-800 border border-sky-200 rounded-lg text-xs font-black uppercase tracking-wider">Partner Product</span>
                                    <?php elseif ($is_variable): ?>
                                        <?php if ($p['total_var_stock'] !== null && (int)$p['total_var_stock'] <= 0): ?>
                                            <span class="text-rose-600 font-bold flex items-center gap-1.5 text-xs sm:text-sm">
                                                <span class="w-2 h-2 rounded-full bg-rose-500"></span> Sold Out
                                            </span>
                                        <?php else: ?>
                                            <span class="text-emerald-700 font-bold flex items-center gap-1.5 text-xs sm:text-sm">
                                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> In Stock
                                                <?php echo ($p['total_var_stock'] !== null) ? '<span class="text-xs font-semibold text-neutral-400">('.(int)$p['total_var_stock'].' left)</span>' : ''; ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if ($p['stock_status'] == 'instock'): ?>
                                            <span class="text-emerald-700 font-bold flex items-center gap-1.5 text-xs sm:text-sm">
                                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> In Stock
                                            </span>
                                        <?php elseif ($p['stock_status'] == 'outofstock'): ?>
                                            <span class="text-rose-600 font-bold flex items-center gap-1.5 text-xs sm:text-sm">
                                                <span class="w-2 h-2 rounded-full bg-rose-500"></span> Sold Out
                                            </span>
                                        <?php else: ?>
                                            <span class="text-amber-600 font-bold flex items-center gap-1.5 text-xs sm:text-sm">
                                                <span class="w-2 h-2 rounded-full bg-amber-400"></span> On Backorder
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($p['manage_stock'] == 1 && $p['stock_quantity'] !== null): ?>
                                            <p class="text-xs text-neutral-400 font-semibold mt-1 ml-3.5">(<?php echo $p['stock_quantity']; ?> units)</p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <?php if ($is_variable && $var_min > 0): ?>
                                        <?php if ($var_min === $var_max): ?>
                                            <span class="text-neutral-900 font-black text-sm sm:text-base">LKR <?php echo number_format($var_min, 0); ?></span>
                                        <?php else: ?>
                                            <span class="text-neutral-900 font-black text-sm sm:text-base">LKR <?php echo number_format($var_min, 0); ?> – <?php echo number_format($var_max, 0); ?></span>
                                        <?php endif; ?>
                                    <?php elseif (!empty($p['sale_price']) && (float)$p['sale_price'] > 0): ?>
                                        <span class="line-through text-neutral-400 text-xs block font-medium">LKR <?php echo number_format($p['regular_price'], 0); ?></span>
                                        <span class="text-rose-600 font-black text-sm sm:text-base">LKR <?php echo number_format($p['sale_price'], 0); ?></span>
                                    <?php elseif (!empty($p['regular_price'])): ?>
                                        <span class="text-neutral-900 font-black text-sm sm:text-base">LKR <?php echo number_format($p['regular_price'], 0); ?></span>
                                    <?php else: ?>
                                        <span class="text-neutral-400 font-bold">-</span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="text-xs sm:text-sm font-semibold text-neutral-900 line-clamp-1">
                                        <?php echo !empty($p['category_names']) ? htmlspecialchars($p['category_names']) : '<span class="text-neutral-400 font-normal italic">Uncategorized</span>'; ?>
                                    </p>
                                    <?php if ($p['brand_name']): ?>
                                        <p class="text-xs font-bold text-neutral-400 uppercase mt-0.5 tracking-wider"><?php echo htmlspecialchars($p['brand_name']); ?></p>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="/product/<?php echo $p['slug']; ?>" target="_blank" class="p-2 text-neutral-400 hover:text-black rounded-xl hover:bg-neutral-100 transition" title="View on Storefront">
                                            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="p-2 text-neutral-700 hover:text-black rounded-xl hover:bg-neutral-100 transition" title="Edit Garment">
                                            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        <button type="button" onclick="confirmDelete(<?php echo $p['id']; ?>)" class="p-2 text-rose-500 hover:text-rose-700 rounded-xl hover:bg-rose-50 transition" title="Delete">
                                            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-neutral-100 text-neutral-400 mb-3.5">
                                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                    <p class="text-neutral-900 font-black text-base uppercase tracking-wider mb-1">No garments found</p>
                                    <p class="text-neutral-400 text-sm mb-5">Try clearing active filters or create a new apparel piece.</p>
                                    <a href="add_product.php" class="inline-block bg-black text-white px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider shadow-sm hover:bg-neutral-800 transition">Create First Piece</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-4 mb-7">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $p): ?>
                        <?php 
                            $is_variable = ($p['type'] === 'variable');
                            $is_affiliate = ($p['type'] === 'affiliate');
                            $var_min = (float)($p['min_var_price'] ?? 0);
                            $var_max = (float)($p['max_var_price'] ?? 0);
                        ?>
                        <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs relative flex flex-col gap-3.5">
                            <div class="flex gap-4 items-start pr-16">
                                <?php if ($p['main_image']): ?>
                                    <img src="/<?php echo htmlspecialchars(ltrim($p['main_image'], '/')); ?>" class="w-16 aspect-[3/4] rounded-xl object-cover border border-neutral-200 shadow-2xs shrink-0" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                <?php else: ?>
                                    <div class="w-16 aspect-[3/4] rounded-xl bg-neutral-100 flex items-center justify-center border border-neutral-200 shrink-0 text-neutral-400">
                                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                <?php endif; ?>

                                <div class="min-w-0">
                                    <h3 class="font-bold text-neutral-900 text-sm sm:text-base line-clamp-2 leading-tight mb-1.5">
                                        <a href="edit_product.php?id=<?php echo $p['id']; ?>">
                                            <?php echo htmlspecialchars($p['name']); ?>
                                        </a>
                                    </h3>
                                    <p class="text-xs font-mono text-neutral-400 mb-2">SKU: <strong class="text-neutral-600 font-semibold"><?php echo !empty($p['sku']) ? htmlspecialchars($p['sku']) : 'N/A'; ?></strong></p>
                                    
                                    <div class="flex flex-wrap gap-1.5">
                                        <?php if ($p['status'] == 'published'): ?>
                                            <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-md text-[10px] font-black uppercase tracking-wider">Published</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-0.5 bg-neutral-100 text-neutral-600 border border-neutral-200 rounded-md text-[10px] font-black uppercase tracking-wider">Draft</span>
                                        <?php endif; ?>
                                        <span class="px-2.5 py-0.5 bg-neutral-100 text-neutral-700 border border-neutral-200 rounded-md text-[10px] font-bold uppercase tracking-wider"><?php echo ucfirst($p['type']); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Mobile Actions in top right corner -->
                            <div class="absolute top-4 right-4 flex gap-1.5">
                                <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="p-2 text-neutral-700 bg-neutral-100 rounded-xl hover:bg-neutral-200 transition">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                                <button type="button" onclick="confirmDelete(<?php echo $p['id']; ?>)" class="p-2 text-rose-600 bg-rose-50 rounded-xl hover:bg-rose-100 transition">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>

                            <!-- Price & Stock Info Box -->
                            <div class="bg-neutral-50 p-3 rounded-2xl border border-neutral-100 grid grid-cols-2 gap-2.5 text-xs sm:text-sm">
                                <div>
                                    <span class="text-[10px] font-black text-neutral-400 uppercase tracking-widest block mb-0.5">Price</span>
                                    <?php if ($is_variable && $var_min > 0): ?>
                                        <span class="text-neutral-900 font-black">LKR <?php echo number_format($var_min, 0); ?><?php echo ($var_min !== $var_max) ? ' - ' . number_format($var_max, 0) : ''; ?></span>
                                    <?php elseif (!empty($p['sale_price']) && (float)$p['sale_price'] > 0): ?>
                                        <span class="text-rose-600 font-black">LKR <?php echo number_format($p['sale_price'], 0); ?></span>
                                    <?php elseif (!empty($p['regular_price'])): ?>
                                        <span class="text-neutral-900 font-black">LKR <?php echo number_format($p['regular_price'], 0); ?></span>
                                    <?php else: ?>
                                        <span class="text-neutral-400">-</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <span class="text-[10px] font-black text-neutral-400 uppercase tracking-widest block mb-0.5">Stock</span>
                                    <?php if ($is_affiliate): ?>
                                        <span class="text-sky-800 font-bold">Partner</span>
                                    <?php elseif ($is_variable): ?>
                                        <span class="<?php echo ($p['total_var_stock'] !== null && (int)$p['total_var_stock'] <= 0) ? 'text-rose-600' : 'text-emerald-700'; ?> font-bold">
                                            <?php echo ($p['total_var_stock'] !== null && (int)$p['total_var_stock'] <= 0) ? 'Sold Out' : 'In Stock'; ?>
                                        </span>
                                    <?php else: ?>
                                        <?php if ($p['stock_status'] == 'instock'): ?>
                                            <span class="text-emerald-700 font-bold">In Stock <?php echo ($p['manage_stock'] == 1 && $p['stock_quantity'] !== null) ? '('.$p['stock_quantity'].')' : ''; ?></span>
                                        <?php else: ?>
                                            <span class="text-rose-600 font-bold">Sold Out</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination Bar -->
            <?php if ($total_pages > 1): ?>
                <div class="flex items-center justify-between bg-white px-5 py-3.5 sm:px-7 rounded-2xl border border-neutral-200/90 shadow-xs mb-8 flex-wrap gap-3">
                    <div class="text-xs sm:text-sm text-neutral-600">
                        Page <strong class="text-neutral-900 font-bold"><?php echo $current_page; ?></strong> of <strong class="text-neutral-900 font-bold"><?php echo $total_pages; ?></strong>
                    </div>

                    <div class="inline-flex items-center gap-1.5">
                        <?php if ($current_page > 1): ?>
                            <a href="?page=<?php echo ($current_page - 1); ?><?php echo !empty($base_query_string) ? '&' . $base_query_string : ''; ?>" class="px-3.5 py-2 border border-neutral-200 rounded-xl text-xs sm:text-sm font-bold text-neutral-800 hover:bg-neutral-50 transition">
                                &larr; Prev
                            </a>
                        <?php endif; ?>

                        <?php 
                        $start_p = max(1, $current_page - 2);
                        $end_p = min($total_pages, $current_page + 2);
                        for ($i = $start_p; $i <= $end_p; $i++): 
                        ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($base_query_string) ? '&' . $base_query_string : ''; ?>" class="px-3.5 py-2 border rounded-xl text-xs sm:text-sm font-bold transition <?php echo ($i === $current_page) ? 'bg-black text-white border-black shadow-xs' : 'border-neutral-200 text-neutral-800 hover:bg-neutral-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($current_page < $total_pages): ?>
                            <a href="?page=<?php echo ($current_page + 1); ?><?php echo !empty($base_query_string) ? '&' . $base_query_string : ''; ?>" class="px-3.5 py-2 border border-neutral-200 rounded-xl text-xs sm:text-sm font-bold text-neutral-800 hover:bg-neutral-50 transition">
                                Next &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Hidden Form for Safe Deletion -->
    <form id="deleteForm" action="all_product_action.php" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_product">
        <input type="hidden" name="product_id" id="delete_id">
    </form>

    <script>
        // Sample CSV Generation for Menswear Products
        const sampleCSVContent = "Name,SKU,Type,Regular Price,Sale Price,Status,Stock Status,Stock Qty\nClassic Oxford Slim Fit Shirt,4M-SH-101,simple,4500,3900,published,instock,25\nTailored Wool Blend Blazer,4M-BZ-202,variable,18500,,published,instock,10\nSlim Fit Stretch Chino Trouser,4M-TR-303,simple,5200,,draft,instock,15\nItalian Silk Tie Collection,4M-AC-404,simple,2800,,published,instock,30";
        const blob = new Blob([sampleCSVContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const downloadLink = document.querySelector('a[download="sample_import.csv"]');
        if (downloadLink) { downloadLink.href = url; }

        // SweetAlert Notifications
        <?php if ($message): ?>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo addslashes($message); ?>',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        <?php endif; ?>

        // Safe Delete Confirmation Modal
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete this apparel piece?',
                text: "This will permanently remove the product, related variations, reviews, and gallery files.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_id').value = id;
                    document.getElementById('deleteForm').submit();
                }
            });
        }
        
        // Mobile Sidebar Drawer Toggle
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