<?php
// 1. Get Slug from URL
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    echo "<div class='min-h-[65vh] flex flex-col items-center justify-center text-center px-4 py-20 bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-white'>
            <span class='text-[10px] font-black uppercase tracking-[0.28em] text-neutral-400 mb-2'>Status 404</span>
            <h2 class='text-3xl sm:text-4xl font-black uppercase tracking-tight mb-2'>Piece Not Found</h2>
            <p class='text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 max-w-sm mb-6 leading-relaxed font-normal'>The apparel piece you are looking for does not exist or has been moved.</p>
            <a href='/shop' class='bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] font-black text-xs uppercase tracking-[0.16em] px-8 py-4 rounded-full transition shadow-xl hover:opacity-90 active:scale-95'>Explore Catalog &rarr;</a>
          </div>";
    return;
}

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// 2. Include AJAX Actions Handler
require_once __DIR__ . '/single_product/ajax_handler.php';

// 3. Retrieve Product Data
$stmt = $pdo->prepare("SELECT p.*, b.name AS brand_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE p.slug = ? AND (p.status = 'published' OR p.status = 'publish' OR p.status = '1' OR p.status != 'draft') LIMIT 1");
$stmt->execute([$slug]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "<div class='min-h-[65vh] flex flex-col items-center justify-center text-center px-4 py-20 bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-white'>
            <span class='text-[10px] font-black uppercase tracking-[0.28em] text-neutral-400 mb-2'>Drop Archive</span>
            <h2 class='text-3xl sm:text-4xl font-black uppercase tracking-tight mb-2'>Design Unavailable</h2>
            <p class='text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 max-w-sm mb-6 leading-relaxed font-normal'>This garment is currently sold out or undergoing a seasonal restock at LOOPZ Studio.</p>
            <a href='/shop' class='bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] font-black text-xs uppercase tracking-[0.16em] px-8 py-4 rounded-full transition shadow-xl hover:opacity-90 active:scale-95'>Browse Current Drops &rarr;</a>
          </div>";
    return;
}

$product_id   = (int)$product['id'];
$product_type = $product['type'] ?? 'simple';

// 4. Resolve Product Attributes & Terms from DB
$attributes = [];
if ($product_type === 'variable') {
    try {
        $pa_stmt = $pdo->prepare("
            SELECT pa.attribute_id, pa.terms_json, a.name AS attr_name, a.slug AS attr_slug, a.type AS attr_type 
            FROM product_attributes pa
            JOIN attributes a ON pa.attribute_id = a.id
            WHERE pa.product_id = ?
            ORDER BY a.id ASC
        ");
        $pa_stmt->execute([$product_id]);
        $raw_attrs = $pa_stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($raw_attrs)) {
            $attr_ids        = array_column($raw_attrs, 'attribute_id');
            $in_placeholders = implode(',', array_fill(0, count($attr_ids), '?'));
            $t_stmt          = $pdo->prepare("SELECT id, attribute_id, name, slug, color_code FROM attribute_terms WHERE attribute_id IN ($in_placeholders) ORDER BY id ASC");
            $t_stmt->execute($attr_ids);
            $all_terms = $t_stmt->fetchAll(PDO::FETCH_ASSOC);

            // Index terms by attribute_id
            $terms_lookup = [];
            foreach ($all_terms as $t) {
                $terms_lookup[$t['attribute_id']][$t['id']] = $t;
                $terms_lookup[$t['attribute_id']]['slug_' . strtolower($t['slug'])] = $t;
                $terms_lookup[$t['attribute_id']]['name_' . strtolower($t['name'])] = $t;
            }

            foreach ($raw_attrs as $ra) {
                $aid            = (int)$ra['attribute_id'];
                $decoded        = json_decode($ra['terms_json'] ?? '[]', true);
                $resolved_terms = [];

                if (is_array($decoded)) {
                    foreach ($decoded as $item) {
                        if (is_numeric($item) && isset($terms_lookup[$aid][(int)$item])) {
                            $resolved_terms[] = $terms_lookup[$aid][(int)$item];
                        } elseif (is_string($item)) {
                            $sk = 'slug_' . strtolower(trim($item));
                            $nk = 'name_' . strtolower(trim($item));
                            if (isset($terms_lookup[$aid][$sk])) {
                                $resolved_terms[] = $terms_lookup[$aid][$sk];
                            } elseif (isset($terms_lookup[$aid][$nk])) {
                                $resolved_terms[] = $terms_lookup[$aid][$nk];
                            } else {
                                $resolved_terms[] = [
                                    'id'           => 0,
                                    'attribute_id' => $aid,
                                    'name'         => trim($item),
                                    'slug'         => strtolower(trim($item)),
                                    'color_code'   => null
                                ];
                            }
                        } elseif (is_array($item) && !empty($item['name'])) {
                            $resolved_terms[] = $item;
                        }
                    }
                }

                if (empty($resolved_terms) && !empty($terms_lookup[$aid])) {
                    foreach ($terms_lookup[$aid] as $k => $val) {
                        if (is_int($k)) $resolved_terms[] = $val;
                    }
                }

                if (!empty($resolved_terms)) {
                    $attributes[$ra['attr_name']] = [
                        'id'    => $aid,
                        'name'  => $ra['attr_name'],
                        'slug'  => $ra['attr_slug'],
                        'type'  => $ra['attr_type'] ?? 'button',
                        'terms' => $resolved_terms
                    ];
                }
            }
        }
    } catch (Throwable $e) {}
}

// 5. Check Parent Sale Active Period
$today              = date('Y-m-d');
$parent_sale_active = true;
if (!empty($product['sale_price_dates_from']) && $today < $product['sale_price_dates_from']) {
    $parent_sale_active = false;
}
if (!empty($product['sale_price_dates_to']) && $today > $product['sale_price_dates_to']) {
    $parent_sale_active = false;
}

// 6. Fetch Variations from product_variations Table
$product_variations = [];
$var_prices         = [];
$has_any_var_stock  = false;
$has_variation_sale = false;

if ($product_type === 'variable') {
    try {
        $v_stmt = $pdo->prepare("SELECT id, product_id, variation_name, sku, image, regular_price, sale_price, stock_quantity FROM product_variations WHERE product_id = ? ORDER BY id ASC");
        $v_stmt->execute([$product_id]);
        $raw_variations = $v_stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($raw_variations as $pv) {
            $reg       = (float)($pv['regular_price'] ?? 0);
            $sale      = ($pv['sale_price'] !== null && $pv['sale_price'] !== '' && (float)$pv['sale_price'] > 0 && $parent_sale_active) ? (float)$pv['sale_price'] : null;
            $effective = ($sale !== null && $sale > 0 && $sale < $reg) ? $sale : $reg;

            if ($effective > 0) {
                $var_prices[] = $effective;
            }
            if ($sale !== null && $sale > 0 && $sale < $reg) {
                $has_variation_sale = true;
            }

            $var_stock_val = $pv['stock_quantity'];
            $is_in_stock   = false;
            if ($var_stock_val !== null && $var_stock_val !== '') {
                $is_in_stock = ((int)$var_stock_val > 0);
            } else {
                if (!empty($product['manage_stock']) && (int)$product['manage_stock'] === 1) {
                    $is_in_stock = ((int)($product['stock_quantity'] ?? 0) > 0);
                } else {
                    $is_in_stock = (($product['stock_status'] ?? 'instock') === 'instock');
                }
            }

            if ($is_in_stock) {
                $has_any_var_stock = true;
            }

            $product_variations[] = [
                'id'             => (int)$pv['id'],
                'product_id'     => (int)$pv['product_id'],
                'variation_name' => trim((string)($pv['variation_name'] ?? '')),
                'sku'            => (string)($pv['sku'] ?? ''),
                'image'          => (string)($pv['image'] ?? ''),
                'regular_price'  => $reg,
                'sale_price'     => $sale,
                'stock_quantity' => ($var_stock_val !== null && $var_stock_val !== '') ? (int)$var_stock_val : null,
                'in_stock'       => $is_in_stock
            ];
        }
    } catch (Throwable $e) {}

    // Fallback: Build attributes from variation_name if product_attributes table was empty
    if (empty($attributes) && !empty($product_variations)) {
        $unique_names = array_values(array_unique(array_filter(array_map(fn($v) => $v['variation_name'], $product_variations))));
        $terms_list   = [];
        foreach ($unique_names as $un) {
            $terms_list[] = [
                'id'           => 0,
                'attribute_id' => 0,
                'name'         => $un,
                'slug'         => strtolower($un),
                'color_code'   => null
            ];
        }
        $attributes['Option'] = [
            'id'    => 0,
            'name'  => 'Option',
            'slug'  => 'option',
            'type'  => 'button',
            'terms' => $terms_list
        ];
    }
}

// 7. Stock & Pricing Calculations
$is_out_of_stock = false;
if ($product_type === 'variable') {
    $is_out_of_stock = (!empty($product_variations) && !$has_any_var_stock);
} else {
    $simple_stock_qty = (int)($product['stock_quantity'] ?? 0);
    if ($simple_stock_qty <= 0 || ($product['stock_status'] ?? '') === 'outofstock') {
        $is_out_of_stock = true;
    }
}

$isOnSale     = false;
$currentPrice = (float)($product['regular_price'] ?? 0);
if ($product_type === 'variable' && !empty($var_prices)) {
    $currentPrice = min($var_prices);
    if ($has_variation_sale) $isOnSale = true;
} else {
    if (!empty($product['sale_price']) && (float)$product['sale_price'] > 0 && $parent_sale_active) {
        $isOnSale     = true;
        $currentPrice = (float)$product['sale_price'];
    }
}

$discount_percentage = 0;
if ($isOnSale && (float)($product['regular_price'] ?? 0) > 0 && $currentPrice < (float)$product['regular_price']) {
    $discount_percentage = round((((float)$product['regular_price'] - $currentPrice) / (float)$product['regular_price']) * 100);
}

// Gallery Images
$gallery_images = !empty($product['gallery']) ? json_decode($product['gallery'], true) : [];
if (!is_array($gallery_images)) $gallery_images = [];
if (!empty($product['main_image']) && !in_array($product['main_image'], $gallery_images)) {
    array_unshift($gallery_images, $product['main_image']);
}

// Upsell Recommendations
$upsells = [];
if (!empty($product['upsell_ids'])) {
    $upsell_ids = array_values(array_filter(array_map('trim', explode(',', (string)$product['upsell_ids']))));
    if (!empty($upsell_ids)) {
        $in = str_repeat('?,', count($upsell_ids) - 1) . '?';
        try {
            $ups_stmt = $pdo->prepare("SELECT p.*, b.name AS brand_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE p.id IN ($in) AND (p.status='published' OR p.status='publish') LIMIT 6");
            $ups_stmt->execute($upsell_ids);
            $upsells = $ups_stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}
    }
}

// Categories
$categories = [];
try {
    $cat_stmt = $pdo->prepare("SELECT c.name, c.slug FROM product_categories pc JOIN categories c ON pc.category_id = c.id WHERE pc.product_id = ?");
    $cat_stmt->execute([$product_id]);
    $categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

// Reviews check
$can_review   = false;
$has_reviewed = false;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    try {
        $chk_bought = $pdo->prepare("SELECT o.id FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE o.user_id = ? AND oi.product_id = ? AND o.order_status = 'completed' LIMIT 1");
        $chk_bought->execute([$uid, $product_id]);
        if ($chk_bought->fetch()) $can_review = true;

        $chk_rev = $pdo->prepare("SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ? LIMIT 1");
        $chk_rev->execute([$product_id, $uid]);
        if ($chk_rev->fetch()) {
            $has_reviewed = true;
            $can_review   = false;
        }
    } catch (Throwable $e) {}
}

$reviews = [];
try {
    $rev_stmt = $pdo->prepare("SELECT r.rating, r.comment, r.created_at, COALESCE(u.username, 'Verified Customer') AS user_name FROM product_reviews r LEFT JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC");
    $rev_stmt->execute([$product_id]);
    $reviews = $rev_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$avg_rating    = 0.0;
$total_reviews = count($reviews);
if ($total_reviews > 0) {
    $sum        = array_sum(array_column($reviews, 'rating'));
    $avg_rating = round($sum / $total_reviews, 1);
}
?>

<script>
    document.title = <?= json_encode((!empty($product['meta_title']) ? $product['meta_title'] : $product['name']) . ' | LOOPZ CLOTHING', JSON_UNESCAPED_UNICODE); ?>;
    const metaDescContent = <?= json_encode((string)($product['meta_description'] ?? $product['short_description'] ?? ''), JSON_UNESCAPED_UNICODE); ?>;
    if (metaDescContent) {
        document.querySelector('meta[name="description"]')?.setAttribute("content", metaDescContent);
    }
</script>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 py-6 sm:py-10 min-h-screen relative transition-colors duration-300 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black">

    <!-- Floating Universal Toast Alert -->
    <div id="toast-container" class="fixed top-24 right-5 z-[9999] transform translate-x-full transition-all duration-300 opacity-0 pointer-events-none">
        <div class="bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] shadow-2xl p-4 sm:p-5 flex items-center gap-3.5 min-w-[300px] max-w-sm rounded-2xl border border-neutral-800 dark:border-neutral-200 pointer-events-auto">
            <div class="w-9 h-9 rounded-full bg-white/10 dark:bg-black/10 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-xs font-black uppercase tracking-wider" id="toast-title">LOOPZ Bag</h4>
                <p class="text-xs opacity-80 font-medium truncate mt-0.5" id="toast-msg">Piece added to your shopping bag.</p>
            </div>
            <a href="/cart" class="text-[11px] font-black uppercase tracking-wider underline shrink-0 hover:opacity-80">View Bag</a>
        </div>
    </div>

    <!-- Fluid Container -->
    <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14">

        <!-- Breadcrumbs -->
        <nav class="flex items-center text-[10px] font-black tracking-[0.24em] uppercase text-neutral-400 dark:text-neutral-500 mb-6 gap-2 flex-wrap" aria-label="Breadcrumb">
            <a href="/" class="hover:text-[#111111] dark:hover:text-white transition">Home</a>
            <span class="opacity-50">/</span>
            <a href="/shop" class="hover:text-[#111111] dark:hover:text-white transition">Shop</a>
            <span class="opacity-50">/</span>
            <?php if (!empty($categories[0])): ?>
                <a href="/category/<?= htmlspecialchars($categories[0]['slug'], ENT_QUOTES, 'UTF-8'); ?>" class="hover:text-[#111111] dark:hover:text-white transition">
                    <?= htmlspecialchars($categories[0]['name'], ENT_QUOTES, 'UTF-8'); ?>
                </a>
                <span class="opacity-50">/</span>
            <?php endif; ?>
            <span class="text-[#111111] dark:text-white truncate max-w-xs"><?= htmlspecialchars((string)($product['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
        </nav>

        <!-- Product Stage Card (Gallery + Details Split) -->
        <div class="w-full bg-white dark:bg-neutral-900/70 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 overflow-hidden flex flex-col lg:flex-row mb-12 shadow-sm transition-colors">
            <?php require_once __DIR__ . '/single_product/gallery.php'; ?>
            <?php require_once __DIR__ . '/single_product/details.php'; ?>
        </div>

        <!-- Garment Specifications & Client Reviews Tabs -->
        <?php require_once __DIR__ . '/single_product/reviews.php'; ?>

        <!-- Upsell Recommendations ("Style It With") -->
        <?php if (!empty($upsells)): ?>
            <div class="mb-16 pt-10 border-t border-neutral-200/80 dark:border-neutral-800">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-8 pb-2">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-400 block mb-1">Curated Pairing</span>
                        <h3 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-[#111111] dark:text-white">Complete The Fit</h3>
                    </div>
                    <a href="/shop" class="text-xs font-black uppercase tracking-[0.14em] text-[#111111] dark:text-white hover:opacity-65 transition inline-flex items-center gap-1.5 group">
                        <span>Explore Catalog</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6 gap-3.5 sm:gap-5">
                    <?php foreach ($upsells as $upsell):
                        $p = $upsell;
                        include __DIR__ . '/cards/product_card_1.php';
                    endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- Scripts and Styles -->
<?php require_once __DIR__ . '/single_product/scripts.php'; ?>