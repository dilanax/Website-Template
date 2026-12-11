<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }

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
    $messageType = $_SESSION['swal_type'] ?? 'info';
    unset($_SESSION['swal_msg'], $_SESSION['swal_type']);
}

// Product ID Validation
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$product_id) {
    header("Location: all_product.php");
    exit;
}

// Fetch Product Data
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header("Location: all_product.php");
    exit;
}

// Fetch Pending Pre-orders for this specific product
$pending_preorders_count = 0;
try {
    $po_stmt = $pdo->prepare("SELECT COUNT(*) FROM product_preorders WHERE product_id = ? AND status = 'pending'");
    $po_stmt->execute([$product_id]);
    $pending_preorders_count = (int)$po_stmt->fetchColumn();
} catch (Exception $e) {
    $pending_preorders_count = 0;
}

// Fetch Dropdown Data
$categories_raw = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$brands = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll();
$attributes = $pdo->query("SELECT * FROM attributes ORDER BY name ASC")->fetchAll();
$attribute_terms = $pdo->query("SELECT * FROM attribute_terms ORDER BY name ASC")->fetchAll();
$all_products = $pdo->query("SELECT id, name FROM products WHERE id != $product_id ORDER BY name ASC")->fetchAll(); 

$shipping_classes = [];
try {
    $shipping_classes = $pdo->query("SELECT id, class_name, additional_cost FROM shipping_classes ORDER BY class_name ASC")->fetchAll();
} catch (Exception $e) {}

// Fetch Selected Relational Data
$sel_cats = $pdo->prepare("SELECT category_id FROM product_categories WHERE product_id = ?");
$sel_cats->execute([$product_id]);
$selected_categories = $sel_cats->fetchAll(PDO::FETCH_COLUMN) ?: [];

// Fetch Saved Attributes cleanly
$sel_attrs = $pdo->prepare("SELECT attribute_id, terms_json FROM product_attributes WHERE product_id = ?");
$sel_attrs->execute([$product_id]);
$selected_attributes = [];
foreach ($sel_attrs->fetchAll() as $row) { 
    $selected_attributes[$row['attribute_id']] = json_decode($row['terms_json'], true) ?: []; 
}

$sel_vars = $pdo->prepare("SELECT * FROM product_variations WHERE product_id = ? ORDER BY id ASC");
$sel_vars->execute([$product_id]);
$saved_variations = $sel_vars->fetchAll();

$saved_upsells = !empty($product['upsell_ids']) ? explode(',', $product['upsell_ids']) : [];
$saved_crosssells = !empty($product['crosssell_ids']) ? explode(',', $product['crosssell_ids']) : [];

$terms_by_attr = [];
foreach ($attribute_terms as $t) { 
    $terms_by_attr[$t['attribute_id']][] = $t; 
}

// Category Tree Logic
function buildCategoryTree($elements, $parentId = 0) {
    $branch = [];
    foreach ($elements as $element) {
        if ($element['parent_id'] == $parentId) {
            $children = buildCategoryTree($elements, $element['id']);
            if ($children) { $element['children'] = $children; }
            $branch[] = $element;
        }
    }
    return $branch;
}
$categoryTree = buildCategoryTree($categories_raw);

function renderCategories($tree, $selected_cats, $level = 0) {
    foreach ($tree as $cat) {
        $margin = $level * 1.5; 
        $checked = in_array($cat['id'], $selected_cats) ? 'checked' : '';
        echo '<label class="flex items-center gap-3 text-sm text-slate-700 hover:text-slate-900 cursor-pointer py-1.5 font-medium transition select-none" style="margin-left: '.$margin.'rem;">';
        echo '<input type="checkbox" name="categories[]" value="'.(int)$cat['id'].'" '.$checked.' class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-0 focus:ring-offset-0 transition cursor-pointer">';
        echo ($level > 0 ? '<span class="text-slate-400 font-bold">—</span> ' : '') . htmlspecialchars($cat['name']);
        echo '</label>';
        if (isset($cat['children'])) { renderCategories($cat['children'], $selected_cats, $level + 1); }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product | Admin Console</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    
    <style>
        body, input, textarea, select, button { font-family: 'Plus Jakarta Sans', sans-serif !important; }
        code, pre, .font-mono { font-family: 'JetBrains Mono', monospace !important; }
        
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Clean White Select2 Styling */
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            background-color: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 0.875rem !important;
            min-height: 46px !important;
            padding: 5px 10px !important;
            color: #0f172a !important;
            font-size: 0.875rem !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #0f172a !important;
            line-height: 34px !important;
            font-size: 0.875rem !important;
            font-weight: 600 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #f1f5f9 !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            border-radius: 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            padding: 3px 10px !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #64748b !important;
            margin-right: 6px !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #dc2626 !important;
        }
        .select2-dropdown {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 0.875rem !important;
            overflow: hidden !important;
            box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.08) !important;
            color: #0f172a !important;
            font-size: 0.875rem !important;
        }
        .select2-search__field {
            background-color: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            border-radius: 0.5rem !important;
            padding: 6px 10px !important;
        }
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background-color: #0f172a !important;
            color: #ffffff !important;
        }

        .drag-over {
            border-color: #0f172a !important;
            background-color: #f1f5f9 !important;
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-slate-50 text-slate-800 antialiased">

    <?php 
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#f8fafc]">
        
        <!-- Top Sticky Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/90 px-4 sm:px-8 lg:px-10 py-4 flex justify-between items-center z-10 sticky top-0 gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-slate-600 hover:text-slate-900 rounded-xl hover:bg-slate-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div class="min-w-0">
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400 block">Catalog Management</span>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight truncate">
                        Edit: <span class="text-slate-900 font-extrabold"><?php echo htmlspecialchars($product['name']); ?></span>
                    </h1>
                </div>
            </div>
            
            <div class="flex items-center gap-2.5 shrink-0">
                <?php if ($pending_preorders_count > 0): ?>
                    <a href="/admin/orders/preorders.php" target="_blank" class="text-xs font-bold text-amber-800 bg-amber-50 border border-amber-200 px-3.5 py-2 rounded-xl shadow-xs hidden sm:inline-flex items-center gap-1.5 animate-pulse">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span><?= $pending_preorders_count; ?> Pre-order<?= $pending_preorders_count > 1 ? 's' : ''; ?> Waiting</span>
                    </a>
                <?php endif; ?>

                <a href="/product/<?php echo $product['slug']; ?>" target="_blank" class="text-xs sm:text-sm font-bold text-slate-700 hover:text-slate-900 px-3.5 py-2.5 border border-slate-200 rounded-xl bg-white hover:bg-slate-50 transition shadow-xs hidden sm:inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>View Product</span>
                </a>
                <a href="all_product.php" class="text-xs sm:text-sm font-bold text-slate-700 hover:text-slate-900 px-4 py-2.5 border border-slate-200 rounded-xl bg-white hover:bg-slate-50 transition shadow-xs">
                    &larr; Back
                </a>
            </div>
        </header>

        <!-- Main Form Area (Full Width) -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 xl:p-10 w-full">

            <form id="product_main_form" action="edit_product_action.php" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 xl:gap-8 items-start w-full">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">

                <!-- Left 8 Columns -->
                <div class="lg:col-span-8 space-y-6 xl:space-y-8 w-full">
                    <!-- 1. Title, Description & SEO -->
                    <?php include 'edit_product/section_general_info.php'; ?>

                    <!-- 2. Specifications, Pricing, Stock, Smart Variations & Affiliate Tabs -->
                    <?php include 'edit_product/section_specifications.php'; ?>
                </div>

                <!-- Right 4 Columns -->
                <div class="lg:col-span-4 space-y-6 xl:space-y-8 w-full">
                    <!-- 3. Sidebar Controls, Categories & AJAX Uploaders -->
                    <?php include 'edit_product/section_sidebar.php'; ?>
                </div>

            </form>

        </div>
    </main>

    <!-- Global JavaScript Controller -->
    <script>
        // SweetAlert Flash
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

        // Select2 Dropdowns
        $(document).ready(function() {
            $('.select2-multiple, .select2-light').select2({
                placeholder: "Type or select...",
                allowClear: true,
                width: '100%' 
            });
        });

        // Slug Auto-Generation
        document.getElementById('product_title')?.addEventListener('input', function() {
            const slug = this.value
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
            document.getElementById('product_slug').value = slug;
        });

        // Sale Schedule Duration Toggle
        document.getElementById('schedule_btn')?.addEventListener('click', function(e) {
            e.preventDefault();
            const box = document.getElementById('schedule_box');
            if (box.classList.contains('hidden')) {
                box.classList.remove('hidden');
                this.innerText = 'Close schedule';
            } else {
                box.classList.add('hidden');
                this.innerText = 'Schedule Sale Duration';
                document.querySelector('input[name="sale_price_dates_from"]').value = '';
                document.querySelector('input[name="sale_price_dates_to"]').value = '';
            }
        });

        // Tabs Switching Logic
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                tabContents.forEach(c => c.classList.add('hidden'));
                tabBtns.forEach(b => {
                    b.classList.remove('active', 'text-slate-900', 'bg-white', 'shadow-xs', 'border-slate-200');
                    b.classList.add('text-slate-500', 'hover:text-slate-900');
                });
                
                const targetId = this.getAttribute('data-target');
                const targetEl = document.getElementById(targetId);
                if (targetEl) targetEl.classList.remove('hidden');

                this.classList.remove('text-slate-500', 'hover:text-slate-900');
                this.classList.add('active', 'text-slate-900', 'bg-white', 'shadow-xs', 'border', 'border-slate-200');
            });
        });

        // ==============================================================
        // PRODUCT TYPE TOGGLE & SMART STOCK / REQUIRED VALIDATION HANDLER
        // ==============================================================
        const productType = document.getElementById('product_type');
        const navVariations = document.getElementById('nav-variations');
        const navAffiliate = document.getElementById('nav-affiliate');
        const tabGeneral = document.querySelector('[data-target="tab-general"]');
        const tabShippingBtn = document.querySelector('[data-target="tab-shipping"]');
        const tabInventoryBtn = document.querySelector('[data-target="tab-inventory"]');
        const navDownload = document.getElementById('nav-download');
        const isDownloadable = document.getElementById('is_downloadable');
        const regularPriceInput = document.querySelector('input[name="regular_price"]');
        const affiliateUrlInput = document.querySelector('input[name="affiliate_url"]');
        const parentStockControls = document.querySelectorAll('.parent-stock-control');
        const variableNotice = document.getElementById('variable-inventory-notice');

        function updateUI() {
            const selectedType = productType.value;

            if (selectedType === 'variable') {
                navVariations?.classList.remove('hidden');
                tabGeneral?.classList.add('hidden');
                navAffiliate?.classList.add('hidden');
                tabShippingBtn?.classList.remove('hidden');
                tabInventoryBtn?.classList.remove('hidden');
                
                parentStockControls.forEach(el => el.classList.add('hidden'));
                if (variableNotice) variableNotice.classList.remove('hidden');

                if (regularPriceInput) regularPriceInput.removeAttribute('required');
                if (affiliateUrlInput) affiliateUrlInput.removeAttribute('required');

            } else if (selectedType === 'affiliate') {
                navVariations?.classList.add('hidden');
                tabGeneral?.classList.remove('hidden');
                navAffiliate?.classList.remove('hidden');
                
                tabShippingBtn?.classList.add('hidden');
                tabInventoryBtn?.classList.add('hidden');
                parentStockControls.forEach(el => el.classList.add('hidden'));
                if (variableNotice) variableNotice.classList.add('hidden');

                if (regularPriceInput) regularPriceInput.setAttribute('required', 'required');
                if (affiliateUrlInput) affiliateUrlInput.setAttribute('required', 'required');
                
            } else {
                navVariations?.classList.add('hidden');
                tabGeneral?.classList.remove('hidden');
                navAffiliate?.classList.add('hidden');
                tabShippingBtn?.classList.remove('hidden');
                tabInventoryBtn?.classList.remove('hidden');

                parentStockControls.forEach(el => el.classList.remove('hidden'));
                if (variableNotice) variableNotice.classList.add('hidden');

                if (regularPriceInput) regularPriceInput.setAttribute('required', 'required');
                if (affiliateUrlInput) affiliateUrlInput.removeAttribute('required');
            }

            if (isDownloadable && isDownloadable.checked && selectedType !== 'affiliate') {
                navDownload?.classList.remove('hidden');
            } else {
                navDownload?.classList.add('hidden');
            }
        }

        productType?.addEventListener('change', function() {
            updateUI();
            if (this.value === 'variable') {
                document.querySelector('[data-target="tab-inventory"]')?.click();
            } else {
                document.querySelector('[data-target="tab-general"]')?.click();
            }
        });
        isDownloadable?.addEventListener('change', updateUI);
        
        // Initial setup on load
        updateUI();

        // Stock Checkbox Toggle (for Simple Products)
        const manageStock = document.getElementById('manage_stock');
        const stockFields = document.querySelector('.stock-fields');
        manageStock?.addEventListener('change', function() {
            if (this.checked) stockFields.classList.remove('hidden');
            else stockFields.classList.add('hidden');
        });
    </script>
</body>
</html>