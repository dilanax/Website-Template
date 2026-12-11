<?php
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

// 1. Filter Parameters
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$special_filter = isset($_GET['filter']) ? trim($_GET['filter']) : '';

// Flexible Category Input Handling
$categories_filter = [];
if (isset($_GET['categories']) && is_array($_GET['categories'])) {
    $categories_filter = array_values(array_filter(array_map('trim', $_GET['categories'])));
} elseif (!empty($_GET['category'])) {
    $categories_filter = [trim($_GET['category'])];
} elseif (!empty($_GET['slug'])) {
    $categories_filter = [trim($_GET['slug'])];
}

// Flexible Brands Input Handling
$brands_filter = [];
if (isset($_GET['brands']) && is_array($_GET['brands'])) {
    $brands_filter = array_values(array_filter(array_map('intval', $_GET['brands'])));
} elseif (!empty($_GET['brand'])) {
    $brands_filter = [(int)$_GET['brand']];
}

// Colors & Size Filters (From attributes and attribute_terms)
$colors_filter = [];
if (isset($_GET['colors']) && is_array($_GET['colors'])) {
    $colors_filter = array_values(array_filter(array_map('trim', $_GET['colors'])));
} elseif (!empty($_GET['color'])) {
    $colors_filter = [trim($_GET['color'])];
}

$sizes_filter = [];
if (isset($_GET['sizes']) && is_array($_GET['sizes'])) {
    $sizes_filter = array_values(array_filter(array_map('trim', $_GET['sizes'])));
} elseif (!empty($_GET['size'])) {
    $sizes_filter = [trim($_GET['size'])];
}

$stock_filters = isset($_GET['stock']) && is_array($_GET['stock']) ? array_values(array_filter(array_map('trim', $_GET['stock']))) : [];
$min_price     = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : 0;
$max_price     = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : 100000;
$sort_by       = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';

// Dynamic Page Title & Header Copy
$shop_eyebrow  = 'Ready-to-Wear & Everyday Essentials';
$shop_heading  = 'Shop All Apparel';
if ($special_filter === 'new') {
    $shop_eyebrow = 'Fresh Off The Rack';
    $shop_heading = 'New Drops';
} elseif (!empty($search_query)) {
    $shop_eyebrow = 'Catalog Search Results';
    $shop_heading = '“' . htmlspecialchars($search_query) . '”';
} elseif (count($categories_filter) === 1) {
    $shop_eyebrow = 'Curated Collection';
    $shop_heading = ucwords(str_replace('-', ' ', $categories_filter[0]));
}

// Helper to build URL with a single filter parameter removed
function buildFilterRemoveUrl(string $key, $valToRemove = null): string {
    $q = $_GET;
    unset($q['p'], $q['action']);
    if ($valToRemove === null) {
        unset($q[$key]);
    } elseif (isset($q[$key]) && is_array($q[$key])) {
        $q[$key] = array_values(array_filter($q[$key], fn($v) => (string)$v !== (string)$valToRemove));
        if (empty($q[$key])) {
            unset($q[$key]);
        }
    } else {
        unset($q[$key]);
    }
    $qs = http_build_query($q);
    return '/shop' . ($qs !== '' ? '?' . $qs : '');
}

// 2. Pagination (20 items per page)
$items_per_page = 20;
$current_page   = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($current_page < 1) $current_page = 1;
$offset = ($current_page - 1) * $items_per_page;

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// 3. Base SQL Query
$sql_base = "FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')";
$params   = [];

if (!empty($search_query)) {
    $sql_base   .= " AND (p.name LIKE ? OR p.short_description LIKE ? OR p.sku LIKE ?)";
    $search_term = "%{$search_query}%";
    $params[]    = $search_term;
    $params[]    = $search_term;
    $params[]    = $search_term;
}

if (!empty($categories_filter)) {
    $placeholders = implode(',', array_fill(0, count($categories_filter), '?'));
    $sql_base .= " AND p.id IN (
        SELECT pc.product_id FROM product_categories pc 
        JOIN categories c ON pc.category_id = c.id 
        WHERE c.slug IN ($placeholders) 
           OR c.parent_id IN (SELECT sub.id FROM categories sub WHERE sub.slug IN ($placeholders))
    )";
    foreach ($categories_filter as $c_slug) {
        $params[] = $c_slug;
    }
    foreach ($categories_filter as $c_slug) {
        $params[] = $c_slug;
    }
}

if (!empty($brands_filter)) {
    $placeholders = implode(',', array_fill(0, count($brands_filter), '?'));
    $sql_base .= " AND b.id IN ($placeholders)";
    foreach ($brands_filter as $b_id) {
        $params[] = (int)$b_id;
    }
}

// Colors Filtering
if (!empty($colors_filter)) {
    $color_clauses = [];
    foreach ($colors_filter as $col) {
        $color_clauses[] = "pa_col.terms_json LIKE ?";
        $params[]        = "%" . $col . "%";
    }
    if (!empty($color_clauses)) {
        $sql_base .= " AND p.id IN (
            SELECT pa_col.product_id FROM product_attributes pa_col 
            JOIN attributes a_col ON pa_col.attribute_id = a_col.id 
            WHERE (a_col.slug IN ('colors', 'color') OR a_col.id = 4) 
            AND (" . implode(' OR ', $color_clauses) . ")
        )";
    }
}

// Size Filtering
if (!empty($sizes_filter)) {
    $size_clauses = [];
    foreach ($sizes_filter as $sz) {
        $size_clauses[] = "pa_sz.terms_json LIKE ?";
        $params[]       = "%" . $sz . "%";
    }
    if (!empty($size_clauses)) {
        $sql_base .= " AND p.id IN (
            SELECT pa_sz.product_id FROM product_attributes pa_sz 
            JOIN attributes a_sz ON pa_sz.attribute_id = a_sz.id 
            WHERE (a_sz.slug IN ('size', 'sizes') OR a_sz.id = 6) 
            AND (" . implode(' OR ', $size_clauses) . ")
        )";
    }
}

if (!empty($stock_filters)) {
    $stock_clauses = [];
    if (in_array('instock', $stock_filters)) {
        $stock_clauses[] = "p.stock_status = 'instock'";
    }
    if (in_array('sale', $stock_filters)) {
        $stock_clauses[] = "(p.sale_price IS NOT NULL AND p.sale_price > 0)";
    }
    if (!empty($stock_clauses)) {
        $sql_base .= " AND (" . implode(' OR ', $stock_clauses) . ")";
    }
}

if ($min_price > 0 || $max_price < 100000) {
    $sql_base .= " AND (COALESCE(NULLIF(p.sale_price, 0), p.regular_price) BETWEEN ? AND ?)";
    $params[]  = $min_price;
    $params[]  = $max_price;
}

$order_by = "ORDER BY p.id DESC";
switch ($sort_by) {
    case 'price_low':
        $order_by = "ORDER BY COALESCE(NULLIF(p.sale_price, 0), p.regular_price) ASC";
        break;
    case 'price_high':
        $order_by = "ORDER BY COALESCE(NULLIF(p.sale_price, 0), p.regular_price) DESC";
        break;
    case 'name_asc':
        $order_by = "ORDER BY p.name ASC";
        break;
}

$count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT p.id) " . $sql_base);
$count_stmt->execute($params);
$total_items = (int)$count_stmt->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

$sql = "SELECT p.id, p.name, p.slug, p.main_image, p.regular_price, p.sale_price, p.sale_price_dates_from, p.sale_price_dates_to, p.manage_stock, p.stock_quantity, p.type, p.stock_status, b.name AS brand_name " . $sql_base . " " . $order_by . " LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);

foreach ($params as $key => $val) {
    $stmt->bindValue($key + 1, $val);
}
$stmt->bindValue(count($params) + 1, $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. AJAX Load More Handling (Always Card 1)
if ($is_ajax && isset($_GET['action']) && $_GET['action'] === 'load_more') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');
    ob_start();
    foreach ($products as $p) {
        include __DIR__ . '/cards/product_card_1.php';
    }
    $html = ob_get_clean();

    echo json_encode([
        'status'       => 'success',
        'html'         => $html,
        'has_more'     => ($current_page < $total_pages),
        'next_page'    => $current_page + 1,
        'loaded_count' => min($total_items, $current_page * $items_per_page),
        'total'        => $total_items
    ]);
    exit;
}

// 5. Fetch Filter Options from Database
$cats = $pdo->query("SELECT name, slug, (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = categories.id) AS count FROM categories WHERE slug NOT IN ('vinura-ransika', 'vinura_ransika', 'uncategorized') ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$brands = $pdo->query("SELECT id, name, (SELECT COUNT(*) FROM products p WHERE p.brand_id = brands.id AND (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')) AS count FROM brands ORDER BY count DESC, name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Colors from attribute_terms
$colors_list = [];
try {
    $colors_list = $pdo->query("
        SELECT t.id, t.name, t.slug, t.color_code,
        COALESCE((
            SELECT COUNT(DISTINCT pa.product_id) 
            FROM product_attributes pa 
            JOIN products p ON pa.product_id = p.id
            WHERE pa.attribute_id = t.attribute_id 
            AND (pa.terms_json LIKE CONCAT('%\"', t.name, '\"%') OR pa.terms_json LIKE CONCAT('%', t.name, '%'))
            AND (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
        ), 0) AS count
        FROM attribute_terms t 
        JOIN attributes a ON t.attribute_id = a.id 
        WHERE a.slug IN ('colors', 'color') OR a.id = 4
        ORDER BY t.name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    try {
        $colors_list = $pdo->query("SELECT id, name, slug, color_code, 0 AS count FROM attribute_terms WHERE attribute_id = 4 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e2) {
        $colors_list = [];
    }
}

// Sizes from attribute_terms
$sizes_list = [];
try {
    $sizes_list = $pdo->query("
        SELECT t.id, t.name, t.slug,
        COALESCE((
            SELECT COUNT(DISTINCT pa.product_id) 
            FROM product_attributes pa 
            JOIN products p ON pa.product_id = p.id
            WHERE pa.attribute_id = t.attribute_id 
            AND (pa.terms_json LIKE CONCAT('%\"', t.name, '\"%') OR pa.terms_json LIKE CONCAT('%', t.name, '%'))
            AND (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
        ), 0) AS count
        FROM attribute_terms t 
        JOIN attributes a ON t.attribute_id = a.id 
        WHERE a.slug IN ('size', 'sizes') OR a.id = 6
        ORDER BY t.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    try {
        $sizes_list = $pdo->query("SELECT id, name, slug, 0 AS count FROM attribute_terms WHERE attribute_id = 6 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e2) {
        $sizes_list = [];
    }
}

$active_filters_count = count($categories_filter) + count($brands_filter) + count($colors_filter) + count($sizes_filter) + count($stock_filters) + (!empty($search_query) ? 1 : 0) + ($min_price > 0 || $max_price < 100000 ? 1 : 0);
?>

<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 py-8 sm:py-12 min-h-screen transition-colors duration-300 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black relative">

    <!-- ==================== FIXED FLOATING FILTER TAB FOR MOBILE (LEFT SCREEN ATTACHED) ==================== -->
    <button
        type="button"
        onclick="toggleMobileFilter()"
        class="fixed left-0 top-1/2 -translate-y-1/2 z-[60] lg:hidden bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] pl-2.5 pr-3.5 py-4 rounded-r-2xl shadow-2xl flex flex-col items-center gap-2 border-y border-r border-white/15 dark:border-neutral-200 hover:scale-105 active:scale-95 transition-all cursor-pointer"
        aria-label="Open Filter Drawer"
        title="Filter Apparel"
    >
        <div class="relative">
            <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/>
            </svg>
            <?php if ($active_filters_count > 0): ?>
                <span class="absolute -top-2.5 -right-3 w-4 h-4 rounded-full bg-emerald-500 text-white text-[9px] font-black flex items-center justify-center ring-2 ring-[#111111] dark:ring-white">
                    <?= $active_filters_count; ?>
                </span>
            <?php endif; ?>
        </div>
        <span class="text-[9px] font-black tracking-[0.2em] uppercase [writing-mode:vertical-lr] rotate-180">
            Filters
        </span>
    </button>

    <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14">

        <!-- ==================== HEADER, BREADCRUMBS & QUICK DEPARTMENT BAR ==================== -->
        <div class="mb-8 sm:mb-10 border-b border-neutral-200/80 dark:border-neutral-800 pb-6 space-y-5">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <nav class="flex items-center text-[10px] font-black tracking-[0.24em] uppercase text-neutral-400 dark:text-neutral-500 mb-2.5 gap-2" aria-label="Breadcrumb">
                        <a href="/" class="hover:text-[#111111] dark:hover:text-white transition-colors">Home</a>
                        <span class="opacity-50">/</span>
                        <span class="text-[#111111] dark:text-white">Shop</span>
                    </nav>

                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F2EFE9] dark:bg-neutral-900 text-[10px] font-black uppercase tracking-[0.2em] text-neutral-600 dark:text-neutral-400 mb-2.5 border border-neutral-200/80 dark:border-neutral-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#111111] dark:bg-white"></span>
                        <span><?= $shop_eyebrow; ?></span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black uppercase tracking-tight text-[#111111] dark:text-white leading-none">
                        <?= $shop_heading; ?>
                    </h1>

                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-2.5 font-medium">
                        Showing <span id="showing-count" class="font-black text-[#111111] dark:text-white"><?= min($total_items, count($products)); ?></span> of <span id="total-count" class="font-black text-[#111111] dark:text-white"><?= $total_items; ?></span> pieces
                    </p>
                </div>

                <!-- Mobile Top Quick Filter Button -->
                <button onclick="toggleMobileFilter()" type="button" class="lg:hidden w-full md:w-auto bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-800 text-[#111111] dark:text-white px-5 py-3.5 rounded-full font-black text-xs uppercase tracking-[0.16em] flex items-center justify-center gap-2.5 transition hover:bg-[#111111] hover:text-[#FAF8F5] dark:hover:bg-white dark:hover:text-black shadow-xs cursor-pointer active:scale-[0.98]">
                    <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    <span>Filter &amp; Refine</span>
                    <?php if ($active_filters_count > 0): ?>
                        <span class="w-5 h-5 rounded-full bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black text-[10px] flex items-center justify-center font-black"><?= $active_filters_count; ?></span>
                    <?php endif; ?>
                </button>
            </div>

            <!-- Horizontal Quick Category Pills Bar -->
            <?php if (!empty($cats)): ?>
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-1">
                <a
                    href="/shop"
                    class="px-4 py-2 rounded-full text-[11px] font-black uppercase tracking-[0.14em] shrink-0 transition border <?= (empty($categories_filter) && $special_filter !== 'new') ? 'bg-[#111111] text-[#FAF8F5] border-[#111111] dark:bg-[#FAF8F5] dark:text-[#111111] dark:border-[#FAF8F5]' : 'bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 border-neutral-200/90 dark:border-neutral-800 hover:border-[#111111] dark:hover:border-white'; ?>"
                >
                    All Apparel
                </a>
                <a
                    href="/shop?filter=new"
                    class="px-4 py-2 rounded-full text-[11px] font-black uppercase tracking-[0.14em] shrink-0 transition border <?= ($special_filter === 'new' && empty($categories_filter)) ? 'bg-[#111111] text-[#FAF8F5] border-[#111111] dark:bg-[#FAF8F5] dark:text-[#111111] dark:border-[#FAF8F5]' : 'bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 border-neutral-200/90 dark:border-neutral-800 hover:border-[#111111] dark:hover:border-white'; ?>"
                >
                    New Drops
                </a>
                <?php foreach ($cats as $quickCat): if ((int)$quickCat['count'] <= 0) continue;
                    $isQuickActive = in_array($quickCat['slug'], $categories_filter);
                ?>
                    <a
                        href="/shop?category=<?= urlencode($quickCat['slug']); ?>"
                        class="px-4 py-2 rounded-full text-[11px] font-bold uppercase tracking-[0.12em] shrink-0 transition border inline-flex items-center gap-1.5 <?= $isQuickActive ? 'bg-[#111111] text-[#FAF8F5] border-[#111111] dark:bg-[#FAF8F5] dark:text-[#111111] dark:border-[#FAF8F5] font-black' : 'bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 border-neutral-200/90 dark:border-neutral-800 hover:border-[#111111] dark:hover:border-white'; ?>"
                    >
                        <span><?= htmlspecialchars($quickCat['name']); ?></span>
                        <span class="text-[9px] opacity-60">(<?= (int)$quickCat['count']; ?>)</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="flex flex-col lg:flex-row gap-8 lg:gap-10 items-start">

            <!-- Mobile Backdrop -->
            <div id="filter-overlay" onclick="toggleMobileFilter()" class="fixed inset-0 bg-black/70 z-[80] hidden lg:hidden backdrop-blur-xs transition-opacity duration-300 cursor-pointer"></div>

            <!-- ==================== 1. FILTER SIDEBAR ==================== -->
            <aside id="filter-sidebar" class="fixed inset-y-0 left-0 w-80 sm:w-88 bg-[#FAF8F5] dark:bg-neutral-950 z-[90] transform -translate-x-full transition-transform duration-300 lg:translate-x-0 lg:static lg:w-64 xl:w-72 lg:bg-transparent lg:z-10 shrink-0 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] overflow-y-auto drawer-scrollbar pr-1 border-r border-neutral-200 dark:border-neutral-800 lg:border-r-0">

                <div class="p-6 lg:p-0 flex flex-col space-y-4">

                    <!-- Mobile Drawer Header with LOOPZ Logo -->
                    <div class="flex items-center justify-between pb-4 border-b border-neutral-200/80 dark:border-neutral-800 lg:hidden">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 flex items-center justify-center shrink-0">
                                <img src="/assets/images/icon-192.png" alt="LOOPZ" class="w-full h-full object-contain">
                            </div>
                            <span class="text-xs font-black text-[#111111] dark:text-white tracking-[0.2em] uppercase">Filter Catalog</span>
                        </div>
                        <button onclick="toggleMobileFilter()" type="button" class="w-8 h-8 rounded-full bg-neutral-200/70 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:bg-[#111111] hover:text-white flex items-center justify-center transition cursor-pointer" aria-label="Close filters">
                            <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form action="/shop" method="GET" id="filter-form" class="space-y-4">
                        <?php if ($special_filter !== ''): ?>
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($special_filter, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>

                        <!-- Search Box -->
                        <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-4 rounded-3xl shadow-xs transition-colors">
                            <label class="block text-[10px] font-black uppercase tracking-[0.22em] text-neutral-400 mb-2">Search Catalog</label>
                            <div class="relative">
                                <input
                                    type="text"
                                    name="search"
                                    value="<?= htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Tees, hoodies, cargos, shirts..."
                                    class="w-full pl-9 pr-3 py-2.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 text-xs text-[#111111] dark:text-white rounded-xl focus:bg-white focus:border-[#111111] dark:focus:border-white outline-none transition-colors placeholder-neutral-400 font-medium"
                                >
                                <svg class="w-3.5 h-3.5 text-neutral-400 absolute left-3 top-3 pointer-events-none stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                        </div>

                        <!-- Categories Checkboxes -->
                        <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-4 rounded-3xl shadow-xs transition-colors">
                            <div class="flex items-center justify-between mb-3 border-b border-neutral-100 dark:border-neutral-800 pb-2">
                                <span class="text-[10px] font-black uppercase tracking-[0.22em] text-neutral-400">Categories</span>
                                <?php if (!empty($categories_filter)): ?>
                                    <span class="text-[9px] font-black text-[#111111] dark:text-white bg-[#F2EFE9] dark:bg-neutral-800 px-2 py-0.5 rounded-full uppercase tracking-wider"><?= count($categories_filter); ?> active</span>
                                <?php endif; ?>
                            </div>
                            <div class="space-y-1.5 max-h-48 overflow-y-auto drawer-scrollbar pr-1">
                                <?php foreach ($cats as $c): if ((int)$c['count'] > 0): ?>
                                    <label class="flex items-center justify-between cursor-pointer group select-none py-1 px-1.5 rounded-xl hover:bg-[#FAF8F5] dark:hover:bg-neutral-850 transition">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="relative flex items-center">
                                                <input
                                                    type="checkbox"
                                                    name="categories[]"
                                                    value="<?= htmlspecialchars($c['slug']); ?>"
                                                    <?= in_array($c['slug'], $categories_filter) ? 'checked' : ''; ?>
                                                    class="peer sr-only"
                                                >
                                                <div class="w-4 h-4 border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 peer-checked:bg-[#111111] peer-checked:border-[#111111] dark:peer-checked:bg-white dark:peer-checked:border-white flex items-center justify-center transition-all rounded shadow-2xs">
                                                    <svg class="w-2.5 h-2.5 text-[#FAF8F5] dark:text-black stroke-[3] hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                </div>
                                            </div>
                                            <span class="text-xs text-neutral-700 dark:text-neutral-300 group-hover:text-[#111111] dark:group-hover:text-white transition-colors truncate <?= in_array($c['slug'], $categories_filter) ? 'font-black text-[#111111] dark:text-white' : 'font-medium'; ?>">
                                                <?= htmlspecialchars($c['name']); ?>
                                            </span>
                                        </div>
                                        <span class="text-[10px] font-bold text-neutral-400 bg-[#FAF8F5] dark:bg-neutral-950 px-1.5 py-0.5 rounded"><?= (int)$c['count']; ?></span>
                                    </label>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>

                        <!-- SIZES FILTER (Interactive Tile Selector) -->
                        <?php if (!empty($sizes_list)): ?>
                            <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-4 rounded-3xl shadow-xs transition-colors">
                                <div class="flex items-center justify-between mb-3 border-b border-neutral-100 dark:border-neutral-800 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-[0.22em] text-neutral-400">Sizes</span>
                                    <?php if (!empty($sizes_filter)): ?>
                                        <span class="text-[9px] font-black text-[#111111] dark:text-white bg-[#F2EFE9] dark:bg-neutral-800 px-2 py-0.5 rounded-full uppercase tracking-wider"><?= count($sizes_filter); ?> active</span>
                                    <?php endif; ?>
                                </div>
                                <div class="grid grid-cols-4 gap-2 pt-1">
                                    <?php foreach ($sizes_list as $sz):
                                        $isSzChecked = in_array($sz['name'], $sizes_filter) || in_array($sz['slug'], $sizes_filter);
                                    ?>
                                        <label class="cursor-pointer group select-none">
                                            <input
                                                type="checkbox"
                                                name="sizes[]"
                                                value="<?= htmlspecialchars($sz['name']); ?>"
                                                <?= $isSzChecked ? 'checked' : ''; ?>
                                                class="peer sr-only"
                                            >
                                            <span class="flex items-center justify-center py-2 px-1 text-xs font-black rounded-xl border border-neutral-200 dark:border-neutral-800 bg-[#FAF8F5] dark:bg-neutral-950 text-[#111111] dark:text-neutral-200 peer-checked:bg-[#111111] peer-checked:text-[#FAF8F5] dark:peer-checked:bg-white dark:peer-checked:text-black peer-checked:border-[#111111] dark:peer-checked:border-white hover:border-[#111111] dark:hover:border-neutral-500 transition-all text-center">
                                                <?= htmlspecialchars($sz['name']); ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- COLORS FILTER (With Color Swatch Dots) -->
                        <?php if (!empty($colors_list)): ?>
                            <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-4 rounded-3xl shadow-xs transition-colors">
                                <div class="flex items-center justify-between mb-3 border-b border-neutral-100 dark:border-neutral-800 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-[0.22em] text-neutral-400">Colors</span>
                                    <?php if (!empty($colors_filter)): ?>
                                        <span class="text-[9px] font-black text-[#111111] dark:text-white bg-[#F2EFE9] dark:bg-neutral-800 px-2 py-0.5 rounded-full uppercase tracking-wider"><?= count($colors_filter); ?> active</span>
                                    <?php endif; ?>
                                </div>
                                <div class="space-y-1.5 max-h-48 overflow-y-auto drawer-scrollbar pr-1">
                                    <?php foreach ($colors_list as $col):
                                        $isColChecked = in_array($col['name'], $colors_filter) || in_array($col['slug'], $colors_filter);
                                        $colorCode    = !empty($col['color_code']) ? htmlspecialchars($col['color_code']) : '#111111';
                                    ?>
                                        <label class="flex items-center justify-between cursor-pointer group select-none py-1 px-1.5 rounded-xl hover:bg-[#FAF8F5] dark:hover:bg-neutral-850 transition">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <div class="relative flex items-center">
                                                    <input
                                                        type="checkbox"
                                                        name="colors[]"
                                                        value="<?= htmlspecialchars($col['name']); ?>"
                                                        <?= $isColChecked ? 'checked' : ''; ?>
                                                        class="peer sr-only"
                                                    >
                                                    <div class="w-4 h-4 border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 peer-checked:bg-[#111111] peer-checked:border-[#111111] dark:peer-checked:bg-white dark:peer-checked:border-white flex items-center justify-center transition-all rounded shadow-2xs">
                                                        <svg class="w-2.5 h-2.5 text-[#FAF8F5] dark:text-black stroke-[3] hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    </div>
                                                </div>
                                                <span class="w-3.5 h-3.5 rounded-full border border-neutral-300 dark:border-neutral-700 shrink-0 shadow-2xs" style="background-color: <?= $colorCode; ?>;"></span>
                                                <span class="text-xs text-neutral-700 dark:text-neutral-300 group-hover:text-[#111111] dark:group-hover:text-white transition-colors truncate <?= $isColChecked ? 'font-black text-[#111111] dark:text-white' : 'font-medium'; ?>">
                                                    <?= htmlspecialchars($col['name']); ?>
                                                </span>
                                            </div>
                                            <?php if ((int)$col['count'] > 0): ?>
                                                <span class="text-[10px] font-bold text-neutral-400 bg-[#FAF8F5] dark:bg-neutral-950 px-1.5 py-0.5 rounded"><?= (int)$col['count']; ?></span>
                                            <?php endif; ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- BRANDS FILTER -->
                        <?php if (!empty($brands)): ?>
                            <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-4 rounded-3xl shadow-xs transition-colors">
                                <div class="flex items-center justify-between mb-3 border-b border-neutral-100 dark:border-neutral-800 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-[0.22em] text-neutral-400">Labels</span>
                                    <?php if (!empty($brands_filter)): ?>
                                        <span class="text-[9px] font-black text-[#111111] dark:text-white bg-[#F2EFE9] dark:bg-neutral-800 px-2 py-0.5 rounded-full uppercase tracking-wider"><?= count($brands_filter); ?> active</span>
                                    <?php endif; ?>
                                </div>
                                <div class="space-y-1.5 max-h-44 overflow-y-auto drawer-scrollbar pr-1">
                                    <?php foreach ($brands as $b): if ((int)$b['count'] > 0):
                                        $isChecked = in_array((int)$b['id'], $brands_filter);
                                    ?>
                                        <label class="flex items-center justify-between cursor-pointer group select-none py-1 px-1.5 rounded-xl hover:bg-[#FAF8F5] dark:hover:bg-neutral-850 transition">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <div class="relative flex items-center">
                                                    <input
                                                        type="checkbox"
                                                        name="brands[]"
                                                        value="<?= (int)$b['id']; ?>"
                                                        <?= $isChecked ? 'checked' : ''; ?>
                                                        class="peer sr-only"
                                                    >
                                                    <div class="w-4 h-4 border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 peer-checked:bg-[#111111] peer-checked:border-[#111111] dark:peer-checked:bg-white dark:peer-checked:border-white flex items-center justify-center transition-all rounded shadow-2xs">
                                                        <svg class="w-2.5 h-2.5 text-[#FAF8F5] dark:text-black stroke-[3] hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    </div>
                                                </div>
                                                <span class="text-xs text-neutral-700 dark:text-neutral-300 group-hover:text-[#111111] dark:group-hover:text-white transition-colors truncate <?= $isChecked ? 'font-black text-[#111111] dark:text-white' : 'font-medium'; ?>">
                                                    <?= htmlspecialchars($b['name']); ?>
                                                </span>
                                            </div>
                                            <span class="text-[10px] font-bold text-neutral-400 bg-[#FAF8F5] dark:bg-neutral-950 px-1.5 py-0.5 rounded"><?= (int)$b['count']; ?></span>
                                        </label>
                                    <?php endif; endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Availability & Offers -->
                        <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-4 rounded-3xl shadow-xs transition-colors">
                            <span class="block text-[10px] font-black uppercase tracking-[0.22em] text-neutral-400 mb-3 border-b border-neutral-100 dark:border-neutral-800 pb-2">Availability</span>
                            <div class="space-y-2">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none py-0.5">
                                    <div class="relative flex items-center">
                                        <input
                                            type="checkbox"
                                            name="stock[]"
                                            value="instock"
                                            <?= in_array('instock', $stock_filters) ? 'checked' : ''; ?>
                                            class="peer sr-only"
                                        >
                                        <div class="w-4 h-4 border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 peer-checked:bg-[#111111] peer-checked:border-[#111111] dark:peer-checked:bg-white dark:peer-checked:border-white flex items-center justify-center transition-all rounded shadow-2xs">
                                            <svg class="w-2.5 h-2.5 text-[#FAF8F5] dark:text-black stroke-[3] hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </div>
                                    </div>
                                    <span class="text-xs text-neutral-700 dark:text-neutral-300 font-bold">In Stock Only</span>
                                </label>

                                <label class="flex items-center gap-2.5 cursor-pointer select-none py-0.5">
                                    <div class="relative flex items-center">
                                        <input
                                            type="checkbox"
                                            name="stock[]"
                                            value="sale"
                                            <?= in_array('sale', $stock_filters) ? 'checked' : ''; ?>
                                            class="peer sr-only"
                                        >
                                        <div class="w-4 h-4 border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 peer-checked:bg-[#111111] peer-checked:border-[#111111] dark:peer-checked:bg-white dark:peer-checked:border-white flex items-center justify-center transition-all rounded shadow-2xs">
                                            <svg class="w-2.5 h-2.5 text-[#FAF8F5] dark:text-black stroke-[3] hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </div>
                                    </div>
                                    <span class="text-xs text-[#111111] dark:text-white font-black flex items-center gap-1.5">
                                        <span>On Sale Drops</span>
                                        <span class="text-[9px] px-1.5 py-0.5 bg-emerald-600 text-white rounded font-bold">SALE</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Price Range Box -->
                        <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-4 rounded-3xl shadow-xs transition-colors">
                            <span class="block text-[10px] font-black uppercase tracking-[0.22em] text-neutral-400 mb-3 border-b border-neutral-100 dark:border-neutral-800 pb-2">Price Range (LKR)</span>
                            <div class="flex items-center gap-2 mb-1">
                                <input type="number" name="min_price" value="<?= $min_price > 0 ? $min_price : ''; ?>" placeholder="Min" class="w-full bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 text-xs px-2.5 py-2.5 text-center rounded-xl outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition-colors font-semibold">
                                <span class="text-neutral-400 text-xs">—</span>
                                <input type="number" name="max_price" value="<?= $max_price < 100000 ? $max_price : ''; ?>" placeholder="Max" class="w-full bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 text-xs px-2.5 py-2.5 text-center rounded-xl outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition-colors font-semibold">
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <button type="submit" class="w-full bg-[#111111] hover:bg-neutral-800 text-[#FAF8F5] dark:bg-[#FAF8F5] dark:hover:bg-white dark:text-[#111111] font-black text-xs py-3.5 uppercase tracking-[0.18em] rounded-full transition shadow-md active:scale-[0.98] cursor-pointer">
                            Apply Filters
                        </button>

                        <?php if ($active_filters_count > 0): ?>
                            <a href="/shop" class="block text-center text-xs font-bold text-neutral-600 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 py-3 rounded-full transition uppercase tracking-[0.14em]">
                                Reset All (<?= $active_filters_count; ?>)
                            </a>
                        <?php endif; ?>

                    </form>
                </div>
            </aside>

            <!-- ==================== 2. APPAREL GRID & SORT BAR ==================== -->
            <div class="flex-1 w-full space-y-5">

                <!-- Sort & Catalog Toolbar -->
                <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-3.5 sm:px-5 sm:py-3.5 rounded-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">

                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black uppercase tracking-[0.16em] text-[#111111] dark:text-white">LOOPZ Catalog</span>
                        <span class="text-[10px] uppercase tracking-[0.16em] text-neutral-400 font-bold hidden sm:inline">&bull; Islandwide Delivery</span>
                    </div>

                    <div class="flex items-center gap-2.5 self-end sm:self-auto">
                        <label for="shop-sort-select" class="text-[10px] font-black text-neutral-400 uppercase tracking-[0.18em] hidden sm:block">Sort:</label>
                        <div class="relative inline-block">
                            <select id="shop-sort-select" form="filter-form" name="sort" onchange="document.getElementById('filter-form').submit();" class="appearance-none text-xs bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/90 dark:border-neutral-800 pl-4 pr-9 py-2.5 font-bold text-[#111111] dark:text-white outline-none rounded-full cursor-pointer focus:border-[#111111] dark:focus:border-white transition-colors uppercase tracking-wider">
                                <option value="newest" <?= $sort_by == 'newest' ? 'selected' : ''; ?>>Newest Drops</option>
                                <option value="price_low" <?= $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?= $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="name_asc" <?= $sort_by == 'name_asc' ? 'selected' : ''; ?>>Alphabetical: A–Z</option>
                            </select>
                            <span class="absolute right-3.5 top-3 pointer-events-none text-neutral-400">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Removable Active Filter Chips Bar -->
                <?php if ($active_filters_count > 0): ?>
                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                        <span class="text-[10px] font-black uppercase tracking-[0.18em] text-neutral-400">Active:</span>

                        <?php if (!empty($search_query)): ?>
                            <a href="<?= htmlspecialchars(buildFilterRemoveUrl('search')); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-[#111111] dark:text-white hover:border-[#111111] transition shadow-2xs">
                                <span>Search: <?= htmlspecialchars($search_query); ?></span>
                                <span class="text-neutral-400 hover:text-[#111111]">&times;</span>
                            </a>
                        <?php endif; ?>

                        <?php foreach ($categories_filter as $c_slug):
                            $remCatUrl = isset($_GET['categories']) ? buildFilterRemoveUrl('categories', $c_slug) : buildFilterRemoveUrl('category');
                        ?>
                            <a href="<?= htmlspecialchars($remCatUrl); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-[#111111] dark:text-white capitalize hover:border-[#111111] transition shadow-2xs">
                                <span><?= htmlspecialchars(str_replace('-', ' ', $c_slug)); ?></span>
                                <span class="text-neutral-400 hover:text-[#111111]">&times;</span>
                            </a>
                        <?php endforeach; ?>

                        <?php foreach ($sizes_filter as $s_name):
                            $remSizeUrl = isset($_GET['sizes']) ? buildFilterRemoveUrl('sizes', $s_name) : buildFilterRemoveUrl('size');
                        ?>
                            <a href="<?= htmlspecialchars($remSizeUrl); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black transition shadow-2xs">
                                <span>Size: <?= htmlspecialchars($s_name); ?></span>
                                <span class="opacity-70 hover:opacity-100">&times;</span>
                            </a>
                        <?php endforeach; ?>

                        <?php foreach ($colors_filter as $c_name):
                            $remColUrl = isset($_GET['colors']) ? buildFilterRemoveUrl('colors', $c_name) : buildFilterRemoveUrl('color');
                        ?>
                            <a href="<?= htmlspecialchars($remColUrl); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black transition shadow-2xs">
                                <span>Color: <?= htmlspecialchars($c_name); ?></span>
                                <span class="opacity-70 hover:opacity-100">&times;</span>
                            </a>
                        <?php endforeach; ?>

                        <?php if (in_array('sale', $stock_filters)): ?>
                            <a href="<?= htmlspecialchars(buildFilterRemoveUrl('stock', 'sale')); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-[#111111] dark:text-white hover:border-[#111111] transition shadow-2xs">
                                <span>On Sale</span>
                                <span class="text-neutral-400 hover:text-[#111111]">&times;</span>
                            </a>
                        <?php endif; ?>

                        <?php if (in_array('instock', $stock_filters)): ?>
                            <a href="<?= htmlspecialchars(buildFilterRemoveUrl('stock', 'instock')); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-[#111111] dark:text-white hover:border-[#111111] transition shadow-2xs">
                                <span>In Stock</span>
                                <span class="text-neutral-400 hover:text-[#111111]">&times;</span>
                            </a>
                        <?php endif; ?>

                        <?php if ($min_price > 0 || $max_price < 100000): ?>
                            <a href="<?= htmlspecialchars(buildFilterRemoveUrl('max_price')); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-[#111111] dark:text-white hover:border-[#111111] transition shadow-2xs">
                                <span>LKR <?= number_format($min_price); ?> – <?= number_format($max_price); ?></span>
                                <span class="text-neutral-400 hover:text-[#111111]">&times;</span>
                            </a>
                        <?php endif; ?>

                        <a href="/shop" class="text-[10px] font-black uppercase tracking-[0.18em] text-neutral-500 hover:text-[#111111] dark:hover:text-white underline ml-1">
                            Clear All
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Product Cards Responsive Grid (Always Card 1) -->
                <?php if (!empty($products)): ?>
                    <div id="products-grid" class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 gap-3.5 sm:gap-5">
                        <?php foreach ($products as $p): ?>
                            <?php include __DIR__ . '/cards/product_card_1.php'; ?>
                        <?php endforeach; ?>
                    </div>

                    <!-- 20-by-20 AJAX Load More Button Container -->
                    <div id="load-more-container" class="pt-12 pb-8 text-center <?= ($current_page >= $total_pages) ? 'hidden' : ''; ?>">
                        <button
                            type="button"
                            id="load-more-btn"
                            data-page="<?= $current_page + 1; ?>"
                            data-total-pages="<?= $total_pages; ?>"
                            class="inline-flex items-center justify-center gap-2.5 bg-[#111111] hover:bg-neutral-800 text-[#FAF8F5] dark:bg-[#FAF8F5] dark:hover:bg-white dark:text-[#111111] px-9 py-4 text-xs font-black uppercase tracking-[0.18em] transition-all duration-300 rounded-full shadow-lg active:scale-95 cursor-pointer"
                        >
                            <span class="btn-text">Load More Pieces (+20)</span>
                            <span class="btn-spinner hidden">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            </span>
                        </button>
                    </div>

                <?php else: ?>
                    <!-- Empty State -->
                    <div class="bg-white dark:bg-neutral-900/70 border border-neutral-200/80 dark:border-neutral-800 p-12 sm:p-16 text-center rounded-3xl shadow-xs">
                        <div class="w-14 h-14 rounded-2xl bg-[#F2EFE9] dark:bg-neutral-800 mx-auto flex items-center justify-center mb-4 text-neutral-500 border border-neutral-200/80 dark:border-neutral-700">
                            <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <h3 class="text-sm sm:text-base font-black uppercase tracking-wider text-[#111111] dark:text-white mb-1.5">No Matching Pieces Found</h3>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 max-w-sm mx-auto mb-6 leading-relaxed">
                            We couldn't find any LOOPZ pieces matching your selected filters. Try clearing your search or adjusting size and color selections.
                        </p>
                        <a href="/shop" class="inline-block bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] text-xs font-black px-8 py-3.5 rounded-full uppercase tracking-[0.16em] hover:opacity-90 transition shadow-md active:scale-95">
                            Reset All Filters &rarr;
                        </a>
                    </div>
                <?php endif; ?>

            </div>

        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT CONTROLLERS ==================== -->
<script>
    // Mobile Drawer Toggle
    function toggleMobileFilter() {
        const sidebar = document.getElementById('filter-sidebar');
        const overlay = document.getElementById('filter-overlay');

        if (!sidebar || !overlay) return;

        if (sidebar.classList.contains('-translate-x-full')) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        } else {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    // AJAX 20-by-20 Load More Logic (Always Card 1)
    document.addEventListener("DOMContentLoaded", function() {
        const loadMoreBtn = document.getElementById('load-more-btn');
        const loadMoreContainer = document.getElementById('load-more-container');
        const productsGrid = document.getElementById('products-grid');
        const showingCountSpan = document.getElementById('showing-count');

        if (loadMoreBtn && productsGrid) {
            loadMoreBtn.addEventListener('click', function() {
                const btn = this;
                const nextPage = parseInt(btn.getAttribute('data-page')) || 2;

                const textSpan = btn.querySelector('.btn-text');
                const spinnerSpan = btn.querySelector('.btn-spinner');

                btn.disabled = true;
                if (textSpan) textSpan.classList.add('hidden');
                if (spinnerSpan) spinnerSpan.classList.remove('hidden');

                const currentUrl = new URL(window.location.href);
                currentUrl.searchParams.set('p', nextPage);
                currentUrl.searchParams.set('action', 'load_more');

                fetch(currentUrl.toString(), {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        productsGrid.insertAdjacentHTML('beforeend', data.html);

                        if (showingCountSpan) {
                            showingCountSpan.innerText = data.loaded_count;
                        }

                        if (data.has_more) {
                            btn.setAttribute('data-page', data.next_page);
                            btn.disabled = false;
                            if (textSpan) textSpan.classList.remove('hidden');
                            if (spinnerSpan) spinnerSpan.classList.add('hidden');
                        } else {
                            if (loadMoreContainer) loadMoreContainer.classList.add('hidden');
                        }
                    } else {
                        alert('Unable to load more items.');
                        btn.disabled = false;
                        if (textSpan) textSpan.classList.remove('hidden');
                        if (spinnerSpan) spinnerSpan.classList.add('hidden');
                    }
                })
                .catch(err => {
                    console.error('Load more error:', err);
                    btn.disabled = false;
                    if (textSpan) textSpan.classList.remove('hidden');
                    if (spinnerSpan) spinnerSpan.classList.add('hidden');
                });
            });
        }
    });
</script>