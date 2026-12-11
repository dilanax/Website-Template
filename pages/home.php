<?php
// Database connection fallback
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/../config/db.php')) {
        require_once __DIR__ . '/../config/db.php';
    } elseif (file_exists('config/db.php')) {
        require_once 'config/db.php';
    }
}

// ----------------------------------------------------
// 1. FETCH TRENDING / BESTSELLER PRODUCTS
// ----------------------------------------------------
$trending_products = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $sql_trending = "SELECT p.*, b.name AS brand_name, 
                                COALESCE(SUM(oi.quantity), 0) AS total_sold,
                                c.name AS category_name,
                                c.slug AS category_slug
                         FROM products p
                         JOIN order_items oi ON p.id = oi.product_id
                         LEFT JOIN brands b ON p.brand_id = b.id
                         LEFT JOIN product_categories pc ON pc.product_id = p.id
                         LEFT JOIN categories c ON c.id = pc.category_id
                         WHERE (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
                         GROUP BY p.id
                         ORDER BY total_sold DESC, p.id DESC
                         LIMIT 6";
        $stmt_trending = $pdo->query($sql_trending);
        if ($stmt_trending) {
            $trending_products = $stmt_trending->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    $trending_products = [];
}

// Fallback: If no order items exist yet, show latest arrivals as trending
if (empty($trending_products) && isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt_fb = $pdo->query("SELECT p.*, b.name AS brand_name, c.name AS category_name, c.slug AS category_slug
                                FROM products p 
                                LEFT JOIN brands b ON p.brand_id = b.id 
                                LEFT JOIN product_categories pc ON pc.product_id = p.id
                                LEFT JOIN categories c ON c.id = pc.category_id
                                WHERE (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
                                GROUP BY p.id
                                ORDER BY p.id DESC LIMIT 6");
        if ($stmt_fb) {
            $trending_products = $stmt_fb->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {}
}

// ----------------------------------------------------
// 2. FETCH FEATURED CATEGORIES
// ----------------------------------------------------
$featured_categories = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $sql_cats = "SELECT c.*, 
                     (
                         SELECT COUNT(DISTINCT pc.product_id) 
                         FROM product_categories pc 
                         JOIN products p ON pc.product_id = p.id 
                         WHERE (pc.category_id = c.id OR pc.category_id IN (SELECT sub.id FROM categories sub WHERE sub.parent_id = c.id))
                         AND (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
                     ) AS product_count
                     FROM categories c 
                     WHERE c.slug NOT IN ('vinura-ransika', 'vinura_ransika', 'uncategorized') 
                     ORDER BY product_count DESC, c.id ASC
                     LIMIT 16";
        $stmt_cats = $pdo->query($sql_cats);
        if ($stmt_cats) {
            $featured_categories = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    $featured_categories = [];
}

// ----------------------------------------------------
// 3. FETCH NEW ARRIVALS
// ----------------------------------------------------
$new_arrivals = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $sql_new = "SELECT p.*, b.name AS brand_name, c.name AS category_name, c.slug AS category_slug
                    FROM products p 
                    LEFT JOIN brands b ON p.brand_id = b.id 
                    LEFT JOIN product_categories pc ON pc.product_id = p.id
                    LEFT JOIN categories c ON c.id = pc.category_id
                    WHERE (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
                    GROUP BY p.id
                    ORDER BY p.id DESC 
                    LIMIT 14";
        $stmt_new = $pdo->query($sql_new);
        if ($stmt_new) {
            $new_arrivals = $stmt_new->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    $new_arrivals = [];
}

// ----------------------------------------------------
// 4. FETCH PRODUCTS BY TOP CATEGORIES
// ----------------------------------------------------
$category_showcase = [];
if (!empty($featured_categories) && isset($pdo) && $pdo instanceof PDO) {
    foreach (array_slice($featured_categories, 0, 3) as $cat) {
        $cat_id = (int)$cat['id'];
        try {
            $stmt_prod = $pdo->prepare("SELECT DISTINCT p.*, b.name AS brand_name 
                                        FROM products p 
                                        JOIN product_categories pc ON p.id = pc.product_id 
                                        LEFT JOIN brands b ON p.brand_id = b.id 
                                        WHERE (pc.category_id = ? OR pc.category_id IN (SELECT sub.id FROM categories sub WHERE sub.parent_id = ?))
                                        AND (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
                                        ORDER BY p.id DESC 
                                        LIMIT 6");
            $stmt_prod->execute([$cat_id, $cat_id]);
            $prods = $stmt_prod->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($prods)) {
                foreach ($prods as &$pr) {
                    $pr['category_name'] = $cat['name'];
                    $pr['category_slug'] = $cat['slug'];
                }
                unset($pr);

                $category_showcase[$cat_id] = [
                    'category' => $cat,
                    'products' => $prods
                ];
            }
        } catch (Throwable $e) {}
    }
}

// ----------------------------------------------------
// 5. FETCH FEATURED BRANDS
// ----------------------------------------------------
$featured_brands = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $sql_brands = "SELECT b.id, b.name, b.slug, b.image, COUNT(p.id) AS product_count
                       FROM brands b 
                       LEFT JOIN products p ON b.id = p.brand_id 
                            AND (p.status IS NULL OR p.status = '' OR p.status IN ('published', 'publish', 'active', '1', 'enabled') OR p.status != 'draft')
                       GROUP BY b.id 
                       ORDER BY product_count DESC, b.name ASC
                       LIMIT 12";
        $stmt_brands = $pdo->query($sql_brands);
        if ($stmt_brands) {
            $featured_brands = $stmt_brands->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    $featured_brands = [];
}

// Hero Slides Configuration
$hero_slides = [
    [
        'badge'       => 'LOOPZ CLOTHING &bull; NEW DROP',
        'title_top'   => 'Redefine Your',
        'title_sub'   => 'Everyday Fit',
        'subtitle'    => 'Heavyweight oversized tees, structured cargos, and contemporary streetwear built for effortless comfort.',
        'cta_primary' => ['label' => 'Shop Collection', 'url' => '/shop'],
        'cta_second'  => ['label' => 'New Arrivals', 'url' => '/shop?filter=new'],
        'image'       => 'https://images.unsplash.com/photo-1523398002811-999ca8dec234?auto=format&fit=crop&w=2000&q=85',
    ],
    [
        'badge'       => 'SEASON CAPSULE &bull; SRI LANKA',
        'title_top'   => 'Minimal Form.',
        'title_sub'   => 'Maximum Edge.',
        'subtitle'    => 'Clean silhouettes, breathable combed cottons, and neutral tones curated for daily versatility.',
        'cta_primary' => ['label' => 'Explore New Drops', 'url' => '/shop?filter=new'],
        'cta_second'  => ['label' => 'Our Story', 'url' => '/about'],
        'image'       => 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=2000&q=85',
    ],
    [
        'badge'       => 'ISLANDWIDE COD &bull; FAST DELIVERY',
        'title_top'   => 'Elevated',
        'title_sub'   => 'Street Staples',
        'subtitle'    => 'From relaxed hoodies to tailored everyday essentials — crafted with precision stitching.',
        'cta_primary' => ['label' => 'Browse Catalog', 'url' => '/shop'],
        'cta_second'  => ['label' => 'Contact Studio', 'url' => '/contact'],
        'image'       => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=2000&q=85',
    ],
];
?>

<style>
    /* Hide native scrollbars while preserving smooth horizontal scroll */
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Mouse Drag UX States */
    .drag-scroll-track {
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
    }
    .drag-scroll-track.is-dragging {
        cursor: grabbing !important;
        scroll-behavior: auto !important;
        scroll-snap-type: none !important;
    }
    .drag-scroll-track.is-dragging * {
        cursor: grabbing !important;
    }

    /* Hero Slide Smooth Ken Burns Zoom */
    @keyframes loopzHeroZoom {
        0%   { transform: scale(1); }
        100% { transform: scale(1.07); }
    }
    .hero-slide.is-active .hero-slide-img {
        animation: loopzHeroZoom 7s ease-out forwards;
    }
    @keyframes loopzProgressFill {
        0%   { width: 0%; }
        100% { width: 100%; }
    }
    .hero-progress-active {
        animation: loopzProgressFill 6s linear forwards;
    }
</style>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black transition-colors duration-300">

    <!-- ========================================================================= -->
    <!-- 1. MODERN AUTO-SLIDER HERO SECTION (TOUCH & MOUSE DRAGGABLE)              -->
    <!-- ========================================================================= -->
    <section id="loopz-hero-slider" class="relative isolate w-full min-h-[88svh] sm:min-h-[680px] lg:min-h-[820px] overflow-hidden bg-[#111111] text-white select-none cursor-grab active:cursor-grabbing">

        <!-- Slides Container -->
        <div class="relative w-full h-full min-h-[88svh] sm:min-h-[680px] lg:min-h-[820px]">
            <?php foreach ($hero_slides as $idx => $slide):
                $is_first = ($idx === 0);
            ?>
                <div
                    class="hero-slide absolute inset-0 w-full h-full transition-opacity duration-1000 ease-out <?= $is_first ? 'opacity-100 z-10 is-active' : 'opacity-0 z-0 pointer-events-none'; ?>"
                    data-slide-index="<?= $idx; ?>"
                    aria-hidden="<?= $is_first ? 'false' : 'true'; ?>"
                >
                    <!-- Background Image -->
                    <img
                        src="<?= htmlspecialchars($slide['image']); ?>"
                        alt="<?= htmlspecialchars($slide['title_top'] . ' ' . $slide['title_sub']); ?>"
                        draggable="false"
                        class="hero-slide-img absolute inset-0 w-full h-full object-cover object-center pointer-events-none"
                        <?= $is_first ? 'fetchpriority="high"' : 'loading="lazy"'; ?>
                    >

                    <!-- Editorial Contrast Overlays (Ensures Transparent Header Readability) -->
                    <div class="absolute inset-0 bg-gradient-to-b from-black/65 via-black/30 to-black/85 pointer-events-none"></div>
                    <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/30 to-transparent pointer-events-none"></div>

                    <!-- Slide Content -->
                    <div class="relative z-10 w-full h-full min-h-[88svh] sm:min-h-[680px] lg:min-h-[820px] px-4 sm:px-6 lg:px-10 xl:px-14 pt-28 sm:pt-36 pb-20 sm:pb-24 flex flex-col justify-end">
                        <div class="max-w-4xl space-y-4 sm:space-y-6">

                            <!-- Micro Tag -->
                            <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-[#FAF8F5]">
                                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-[0.25em]">
                                    <?= $slide['badge']; ?>
                                </span>
                            </div>

                            <!-- Display Title -->
                            <h1 class="text-4xl sm:text-6xl lg:text-8xl font-black uppercase tracking-tight text-white leading-[0.92]">
                                <?= htmlspecialchars($slide['title_top']); ?> <br>
                                <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#FAF8F5] via-neutral-200 to-neutral-400">
                                    <?= htmlspecialchars($slide['title_sub']); ?>
                                </span>
                            </h1>

                            <!-- Subtitle -->
                            <p class="text-xs sm:text-sm lg:text-base text-neutral-200/90 max-w-xl font-normal leading-relaxed">
                                <?= htmlspecialchars($slide['subtitle']); ?>
                            </p>

                            <!-- Action Buttons -->
                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <a href="<?= htmlspecialchars($slide['cta_primary']['url']); ?>" draggable="false" class="inline-flex items-center gap-2.5 px-7 py-4 rounded-full bg-[#FAF8F5] hover:bg-white text-[#111111] font-black text-xs uppercase tracking-[0.16em] transition-all duration-300 hover:scale-[1.02] active:scale-95 shadow-2xl">
                                    <span><?= htmlspecialchars($slide['cta_primary']['label']); ?></span>
                                    <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                </a>
                                <a href="<?= htmlspecialchars($slide['cta_second']['url']); ?>" draggable="false" class="inline-flex items-center justify-center px-7 py-4 rounded-full bg-black/35 hover:bg-white/15 text-white font-bold text-xs uppercase tracking-[0.16em] backdrop-blur-md border border-white/25 transition-all duration-300">
                                    <?= htmlspecialchars($slide['cta_second']['label']); ?>
                                </a>
                            </div>

                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Bottom Slider Controls & Progress Indicators -->
        <div class="absolute inset-x-0 bottom-0 z-20 px-4 sm:px-6 lg:px-10 xl:px-14 pb-6 sm:pb-8">
            <div class="pt-5 border-t border-white/15 flex items-center justify-between gap-4">

                <!-- Slide Counter & Progress Bars -->
                <div class="flex items-center gap-4 flex-1 max-w-md">
                    <span id="hero-slide-counter" class="text-xs font-black tracking-[0.2em] text-white shrink-0">
                        01 / <?= str_pad((string)count($hero_slides), 2, '0', STR_PAD_LEFT); ?>
                    </span>

                    <div class="flex items-center gap-2 flex-1">
                        <?php foreach ($hero_slides as $idx => $s): ?>
                            <button
                                type="button"
                                onclick="goToHeroSlide(<?= $idx; ?>)"
                                class="hero-dot-btn group relative h-1 flex-1 rounded-full bg-white/25 overflow-hidden cursor-pointer focus:outline-none"
                                aria-label="Go to slide <?= $idx + 1; ?>"
                            >
                                <span class="hero-dot-fill block h-full bg-[#FAF8F5] rounded-full <?= $idx === 0 ? 'hero-progress-active' : 'w-0'; ?>"></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Prev / Next Arrows -->
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        onclick="prevHeroSlide()"
                        class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-black/45 hover:bg-[#FAF8F5] text-white hover:text-[#111111] border border-white/25 backdrop-blur-md flex items-center justify-center transition active:scale-95 cursor-pointer"
                        aria-label="Previous Slide"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    </button>
                    <button
                        type="button"
                        onclick="nextHeroSlide()"
                        class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-black/45 hover:bg-[#FAF8F5] text-white hover:text-[#111111] border border-white/25 backdrop-blur-md flex items-center justify-center transition active:scale-95 cursor-pointer"
                        aria-label="Next Slide"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </div>

            </div>
        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 2. SHOP BY CATEGORY — MOUSE DRAG & SCROLLABLE SLIDER                      -->
    <!-- ========================================================================= -->
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 pt-14 sm:pt-16 pb-10">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7 pb-4 border-b border-neutral-200/80 dark:border-neutral-800">
            <div>
                <span class="text-[10px] font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-[0.26em]">Curated Departments</span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white uppercase tracking-tight mt-1">
                    Shop By Category
                </h2>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-3">
                <a href="/shop" class="text-xs font-black uppercase tracking-[0.14em] text-[#111111] dark:text-white hover:opacity-65 transition inline-flex items-center gap-1.5 mr-2">
                    <span>All Collections</span>
                    <span>&rarr;</span>
                </a>

                <!-- Slider Scroll Controls -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick="scrollCarousel('category-slider-track', -1)"
                        class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white dark:bg-neutral-900 border border-neutral-300/90 dark:border-neutral-800 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black flex items-center justify-center transition active:scale-95 cursor-pointer"
                        aria-label="Scroll Categories Left"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    </button>
                    <button
                        type="button"
                        onclick="scrollCarousel('category-slider-track', 1)"
                        class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white dark:bg-neutral-900 border border-neutral-300/90 dark:border-neutral-800 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black flex items-center justify-center transition active:scale-95 cursor-pointer"
                        aria-label="Scroll Categories Right"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <?php if (!empty($featured_categories)): ?>
            <div
                id="category-slider-track"
                data-drag-scroll="true"
                class="drag-scroll-track flex items-stretch gap-3.5 sm:gap-5 overflow-x-auto scroll-smooth snap-x snap-mandatory no-scrollbar pb-2"
            >
                <?php foreach ($featured_categories as $cat):
                    $cat_slug = htmlspecialchars($cat['slug'] ?? 'all');
                    $cat_name = htmlspecialchars($cat['name'] ?? 'Apparel');
                    $count    = (int)($cat['product_count'] ?? 0);
                    $cat_img  = !empty($cat['image']) ? $cat['image'] : '/assets/images/category-placeholder.jpg';
                ?>
                    <a
                        href="/category/<?= $cat_slug; ?>"
                        draggable="false"
                        class="group relative w-[165px] sm:w-[215px] md:w-[240px] lg:w-[255px] aspect-[4/5] shrink-0 snap-start overflow-hidden rounded-2xl bg-[#111111] border border-neutral-200/70 dark:border-neutral-800 shadow-sm hover:shadow-xl transition-all duration-300"
                    >
                        <img
                            src="<?= htmlspecialchars($cat_img); ?>"
                            alt="<?= $cat_name; ?>"
                            loading="lazy"
                            draggable="false"
                            class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105 opacity-85 group-hover:opacity-95 pointer-events-none"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/25 to-transparent pointer-events-none"></div>

                        <!-- Top Right Arrow Pill -->
                        <div class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 translate-y-1 group-hover:translate-y-0 transition-all duration-300 pointer-events-none">
                            <svg class="w-3.5 h-3.5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25"/></svg>
                        </div>

                        <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5 text-white pointer-events-none">
                            <span class="inline-block text-[9px] font-bold text-neutral-300 uppercase tracking-[0.2em] mb-1">
                                <?= $count; ?> <?= $count === 1 ? 'Piece' : 'Pieces'; ?>
                            </span>
                            <h3 class="text-sm sm:text-base font-black uppercase tracking-wide leading-tight truncate">
                                <?= $cat_name; ?>
                            </h3>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 text-neutral-400 text-xs">
                No categories available yet.
            </div>
        <?php endif; ?>
    </section>

    <!-- ========================================================================= -->
    <!-- 3. NEW ARRIVALS — MOUSE DRAG & SCROLLABLE SLIDER                          -->
    <!-- ========================================================================= -->
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-10 sm:py-12">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7 pb-4 border-b border-neutral-200/80 dark:border-neutral-800">
            <div>
                <span class="text-[10px] font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-[0.26em]">Fresh Off The Rack</span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white uppercase tracking-tight mt-1">
                    New Arrivals
                </h2>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-3">
                <a href="/shop?filter=new" class="text-xs font-black uppercase tracking-[0.14em] text-[#111111] dark:text-white hover:opacity-65 transition inline-flex items-center gap-1.5 mr-2">
                    <span>View All New (<?= count($new_arrivals); ?>)</span>
                    <span>&rarr;</span>
                </a>

                <!-- Slider Scroll Controls -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick="scrollCarousel('new-arrivals-slider-track', -1)"
                        class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white dark:bg-neutral-900 border border-neutral-300/90 dark:border-neutral-800 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black flex items-center justify-center transition active:scale-95 cursor-pointer"
                        aria-label="Scroll New Arrivals Left"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    </button>
                    <button
                        type="button"
                        onclick="scrollCarousel('new-arrivals-slider-track', 1)"
                        class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white dark:bg-neutral-900 border border-neutral-300/90 dark:border-neutral-800 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black flex items-center justify-center transition active:scale-95 cursor-pointer"
                        aria-label="Scroll New Arrivals Right"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <?php if (!empty($new_arrivals)): ?>
            <div
                id="new-arrivals-slider-track"
                data-drag-scroll="true"
                class="drag-scroll-track flex items-stretch gap-3.5 sm:gap-5 overflow-x-auto scroll-smooth snap-x snap-mandatory no-scrollbar pb-2"
            >
                <?php foreach ($new_arrivals as $p): ?>
                    <div class="w-[175px] sm:w-[225px] md:w-[245px] lg:w-[265px] shrink-0 snap-start">
                        <?php include __DIR__ . '/products/cards/product_card_1.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-16 bg-white dark:bg-neutral-900 rounded-3xl border border-neutral-200 dark:border-neutral-800 text-neutral-400 text-xs">
                No new drops currently found in the catalog.
            </div>
        <?php endif; ?>
    </section>

    <!-- ========================================================================= -->
    <!-- 4. EDITORIAL MARKETING BANNER (AFTER NEW ARRIVALS)                        -->
    <!-- ========================================================================= -->
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-8 sm:py-12">
        <div class="relative overflow-hidden rounded-3xl bg-[#111111] text-[#FAF8F5] border border-neutral-800 shadow-2xl">
            <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">

                <!-- Left Content Column -->
                <div class="lg:col-span-7 p-7 sm:p-10 lg:p-14 flex flex-col justify-center space-y-5 relative z-10">
                    <div class="inline-flex items-center gap-2 w-fit px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-[10px] font-black uppercase tracking-[0.24em] text-[#FAF8F5]">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>LOOPZ STUDIO ESSENTIALS</span>
                    </div>

                    <h2 class="text-3xl sm:text-4xl lg:text-5xl font-black uppercase tracking-tight leading-[0.98] text-white">
                        Crafted for Daily <br>
                        <span class="text-neutral-400">Movement &amp; Comfort.</span>
                    </h2>

                    <p class="text-xs sm:text-sm text-neutral-300 max-w-xl leading-relaxed">
                        Every LOOPZ garment is cut from breathable, high-density fabrics engineered to hold its drape wash after wash. Designed in Sri Lanka for modern everyday wear.
                    </p>

                    <!-- Key Brand Specs -->
                    <div class="grid grid-cols-3 gap-3 pt-2 max-w-lg border-t border-white/10">
                        <div>
                            <p class="text-sm sm:text-base font-black text-white uppercase">100% Cotton</p>
                            <p class="text-[10px] text-neutral-400 uppercase tracking-wider mt-0.5">Heavyweight Feel</p>
                        </div>
                        <div>
                            <p class="text-sm sm:text-base font-black text-white uppercase">Relaxed Cut</p>
                            <p class="text-[10px] text-neutral-400 uppercase tracking-wider mt-0.5">True-to-Size Fit</p>
                        </div>
                        <div>
                            <p class="text-sm sm:text-base font-black text-white uppercase">Islandwide</p>
                            <p class="text-[10px] text-neutral-400 uppercase tracking-wider mt-0.5">COD &amp; Fast Delivery</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="/shop" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-[#FAF8F5] hover:bg-white text-[#111111] font-black text-xs uppercase tracking-[0.15em] transition active:scale-95">
                            <span>Shop The Drop</span>
                            <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                        <a href="/about#size-guide" class="inline-flex items-center justify-center px-6 py-3.5 rounded-full border border-white/25 hover:border-white text-white font-bold text-xs uppercase tracking-[0.15em] transition">
                            Size &amp; Fit Guide
                        </a>
                    </div>
                </div>

                <!-- Right Editorial Visual Column -->
                <div class="lg:col-span-5 relative min-h-[260px] sm:min-h-[340px] lg:min-h-full overflow-hidden bg-neutral-900">
                    <img
                        src="https://images.unsplash.com/photo-1552374196-1ab2a1c593e8?auto=format&fit=crop&w=1400&q=85"
                        alt="LOOPZ Clothing Studio Essentials"
                        loading="lazy"
                        class="absolute inset-0 w-full h-full object-cover object-center opacity-90 hover:scale-105 transition-transform duration-700"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t lg:bg-gradient-to-r from-[#111111] via-[#111111]/30 to-transparent"></div>
                </div>

            </div>
        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 5. TRENDING / MOST WANTED (IF AVAILABLE)                                  -->
    <!-- ========================================================================= -->
    <?php if (!empty($trending_products)): ?>
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-10">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7 pb-4 border-b border-neutral-200/80 dark:border-neutral-800">
            <div>
                <span class="text-[10px] font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-[0.26em]">Community Favorites</span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white uppercase tracking-tight mt-1">Trending Now</h2>
            </div>
            <a href="/shop" class="text-xs font-black uppercase tracking-[0.14em] text-[#111111] dark:text-white hover:opacity-65 transition">
                Shop Bestsellers &rarr;
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3.5 sm:gap-5">
            <?php foreach ($trending_products as $p): ?>
                <?php include __DIR__ . '/products/cards/product_card_1.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- 6. CURATED CAPSULE CATEGORY SHOWCASES                                     -->
    <!-- ========================================================================= -->
    <?php if (!empty($category_showcase)): ?>
        <?php foreach ($category_showcase as $cData):
            $cat      = $cData['category'];
            $products = $cData['products'];
            $cat_slug = htmlspecialchars($cat['slug']);
            $cat_name = htmlspecialchars($cat['name']);
        ?>
            <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-10">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7 pb-4 border-b border-neutral-200/80 dark:border-neutral-800">
                    <div>
                        <span class="text-[10px] font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-[0.26em]">The Capsule Edit</span>
                        <h2 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white uppercase tracking-tight mt-1"><?= $cat_name; ?></h2>
                    </div>
                    <a href="/category/<?= $cat_slug; ?>" class="text-xs font-black uppercase tracking-[0.14em] text-[#111111] dark:text-white hover:opacity-65 transition">
                        View All <?= $cat_name; ?> &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3.5 sm:gap-5">
                    <?php foreach ($products as $p): ?>
                        <?php include __DIR__ . '/products/cards/product_card_1.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- 7. FEATURED BRANDS & LABELS                                               -->
    <!-- ========================================================================= -->
    <?php if (!empty($featured_brands)): ?>
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-12 pb-16">
        <div class="flex justify-between items-end mb-7 pb-4 border-b border-neutral-200/80 dark:border-neutral-800">
            <div>
                <span class="text-[10px] font-black text-neutral-400 dark:text-neutral-500 uppercase tracking-[0.26em]">Our Labels</span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white uppercase tracking-tight mt-1">Featured Brands</h2>
            </div>
            <a href="/shop" class="text-xs font-black uppercase tracking-[0.14em] text-[#111111] dark:text-white hover:opacity-65 transition">
                All Brands &rarr;
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5 sm:gap-4">
            <?php foreach ($featured_brands as $brand):
                $b_id    = (int)$brand['id'];
                $b_name  = htmlspecialchars($brand['name'] ?? 'Label');
                $b_count = (int)($brand['product_count'] ?? 0);
            ?>
                <a href="/shop?brands[]=<?= $b_id; ?>" class="p-6 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 hover:border-[#111111] dark:hover:border-white transition-all duration-300 flex flex-col items-center justify-center text-center group shadow-xs">
                    <span class="w-10 h-10 rounded-xl bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-white font-black text-sm flex items-center justify-center mb-3 group-hover:scale-105 transition-transform">
                        <?= strtoupper(substr($b_name, 0, 1)); ?>
                    </span>
                    <h3 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white truncate max-w-full">
                        <?= $b_name; ?>
                    </h3>
                    <span class="text-[9px] font-bold text-neutral-400 mt-1">
                        <?= $b_count; ?> <?= $b_count === 1 ? 'Design' : 'Designs'; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

</div>

<!-- ========================================================================= -->
<!-- HERO AUTO-SLIDER & MOUSE-DRAG CAROUSEL CONTROLLERS                        -->
<!-- ========================================================================= -->
<script>
    // 1. Hero Auto-Slider Logic (Supports Buttons, Dots, Touch Swipe & Mouse Drag)
    (function () {
        const slider = document.getElementById('loopz-hero-slider');
        if (!slider) return;

        const slides = Array.from(slider.querySelectorAll('.hero-slide'));
        const dotFills = Array.from(slider.querySelectorAll('.hero-dot-fill'));
        const counterEl = document.getElementById('hero-slide-counter');
        const total = slides.length;
        if (total <= 1) return;

        let currentIndex = 0;
        let autoTimer = null;
        const intervalMs = 6000;

        function renderSlide(nextIndex) {
            currentIndex = (nextIndex + total) % total;

            slides.forEach((slide, idx) => {
                const active = idx === currentIndex;
                slide.classList.toggle('opacity-100', active);
                slide.classList.toggle('z-10', active);
                slide.classList.toggle('is-active', active);
                slide.classList.toggle('opacity-0', !active);
                slide.classList.toggle('z-0', !active);
                slide.classList.toggle('pointer-events-none', !active);
                slide.setAttribute('aria-hidden', String(!active));
            });

            dotFills.forEach((fill, idx) => {
                fill.classList.remove('hero-progress-active');
                void fill.offsetWidth; // Restart CSS animation cleanly
                if (idx === currentIndex) {
                    fill.style.width = '';
                    fill.classList.add('hero-progress-active');
                } else {
                    fill.style.width = idx < currentIndex ? '100%' : '0%';
                }
            });

            if (counterEl) {
                const currStr = String(currentIndex + 1).padStart(2, '0');
                const totStr = String(total).padStart(2, '0');
                counterEl.textContent = `${currStr} / ${totStr}`;
            }
        }

        function startAutoPlay() {
            stopAutoPlay();
            autoTimer = setInterval(() => {
                renderSlide(currentIndex + 1);
            }, intervalMs);
        }

        function stopAutoPlay() {
            if (autoTimer) {
                clearInterval(autoTimer);
                autoTimer = null;
            }
        }

        window.nextHeroSlide = function () {
            renderSlide(currentIndex + 1);
            startAutoPlay();
        };

        window.prevHeroSlide = function () {
            renderSlide(currentIndex - 1);
            startAutoPlay();
        };

        window.goToHeroSlide = function (index) {
            renderSlide(index);
            startAutoPlay();
        };

        // Pause autoplay on hover
        slider.addEventListener('mouseenter', stopAutoPlay);
        slider.addEventListener('mouseleave', startAutoPlay);

        // Mobile Touch Swipe Support
        let touchStartX = 0;
        slider.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        slider.addEventListener('touchend', (e) => {
            const diff = e.changedTouches[0].screenX - touchStartX;
            if (Math.abs(diff) > 45) {
                if (diff < 0) window.nextHeroSlide();
                else window.prevHeroSlide();
            }
        }, { passive: true });

        // Desktop Mouse Click & Drag Slide Support
        let mouseStartX = 0;
        let isMouseDown = false;
        let heroDragged = false;

        slider.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return; // Left click only
            isMouseDown = true;
            heroDragged = false;
            mouseStartX = e.clientX;
        });

        window.addEventListener('mousemove', (e) => {
            if (!isMouseDown) return;
            if (Math.abs(e.clientX - mouseStartX) > 10) {
                heroDragged = true;
            }
        });

        window.addEventListener('mouseup', (e) => {
            if (!isMouseDown) return;
            isMouseDown = false;
            const diff = e.clientX - mouseStartX;
            if (Math.abs(diff) > 50) {
                if (diff < 0) window.nextHeroSlide();
                else window.prevHeroSlide();
            }
        });

        // Prevent accidental CTA link click right after dragging hero
        slider.addEventListener('click', (e) => {
            if (heroDragged) {
                e.preventDefault();
                e.stopPropagation();
                heroDragged = false;
            }
        }, true);

        startAutoPlay();
    })();

    // 2. Reusable Horizontal Scroll Carousel Helper (Arrow Buttons)
    function scrollCarousel(trackId, direction) {
        const track = document.getElementById(trackId);
        if (!track) return;
        const scrollAmount = Math.max(track.clientWidth * 0.72, 260);
        track.scrollBy({
            left: direction * scrollAmount,
            behavior: 'smooth'
        });
    }

    // 3. Mouse Click-and-Drag Horizontal Scrolling for Category & Product Sliders
    (function () {
        const tracks = document.querySelectorAll('[data-drag-scroll="true"]');

        tracks.forEach((track) => {
            let isDown = false;
            let startX = 0;
            let scrollLeftStart = 0;
            let hasDragged = false;

            // Disable native browser image/link ghost dragging inside track
            track.addEventListener('dragstart', (e) => {
                e.preventDefault();
            });

            track.addEventListener('mousedown', (e) => {
                if (e.button !== 0) return; // Left mouse button only
                isDown = true;
                hasDragged = false;
                startX = e.pageX - track.offsetLeft;
                scrollLeftStart = track.scrollLeft;
                track.classList.add('is-dragging');
            });

            track.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                e.preventDefault();
                const x = e.pageX - track.offsetLeft;
                const walk = (x - startX) * 1.4; // Natural drag speed multiplier
                if (Math.abs(x - startX) > 6) {
                    hasDragged = true;
                }
                track.scrollLeft = scrollLeftStart - walk;
            });

            function endDrag() {
                if (!isDown) return;
                isDown = false;
                track.classList.remove('is-dragging');
            }

            track.addEventListener('mouseup', endDrag);
            track.addEventListener('mouseleave', endDrag);

            // Prevent opening product/category link if the user was dragging
            track.addEventListener('click', (e) => {
                if (hasDragged) {
                    e.preventDefault();
                    e.stopPropagation();
                    hasDragged = false;
                }
            }, true);
        });
    })();
</script>