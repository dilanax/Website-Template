<?php
// Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Fallback for Header
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists('config/db.php')) {
        require_once 'config/db.php';
    } elseif (file_exists(__DIR__ . '/../config/db.php')) {
        require_once __DIR__ . '/../config/db.php';
    }
}

// ==========================================
// 1. FETCH SITE SETTINGS, CONTACT & SOCIALS
// ==========================================
$site_settings = [];
$free_shipping_min = 0;

try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt_settings = $pdo->query("SELECT * FROM email_settings WHERE id = 1 LIMIT 1");
        if ($stmt_settings) {
            $site_settings = $stmt_settings->fetch(PDO::FETCH_ASSOC) ?: [];
        }

        // Fetch minimum order amount for free delivery from geo_delivery_rates
        $stmt_ship = $pdo->query("SELECT MIN(min_order_free) AS min_free FROM geo_delivery_rates WHERE is_active = 1 AND min_order_free IS NOT NULL AND min_order_free > 0");
        if ($stmt_ship) {
            $ship_row = $stmt_ship->fetch(PDO::FETCH_ASSOC);
            if (!empty($ship_row['min_free'])) {
                $free_shipping_min = (float)$ship_row['min_free'];
            }
        }
    }
} catch (Throwable $e) {
    $site_settings = [];
}

// Brand & Contact Details from email_settings
$site_business_name = !empty($site_settings['business_name']) ? trim($site_settings['business_name']) : 'LOOPZ CLOTHING';

// Resolve Dynamic Logo from email_settings.business_logo (with safe root-relative normalization)
$raw_db_logo = !empty($site_settings['business_logo']) ? trim($site_settings['business_logo']) : '';
if (!empty($raw_db_logo)) {
    if (str_starts_with($raw_db_logo, 'http://') || str_starts_with($raw_db_logo, 'https://') || str_starts_with($raw_db_logo, '//')) {
        $site_logo = $raw_db_logo;
    } else {
        $site_logo = '/' . ltrim($raw_db_logo, '/');
    }
} else {
    $site_logo = '/assets/images/loopzclothinglogo.webp';
}

// Detect Favicon MIME type dynamically based on uploaded logo extension
$logo_ext = strtolower(pathinfo(parse_url($site_logo, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
$favicon_mime = match ($logo_ext) {
    'png'         => 'image/png',
    'jpg', 'jpeg' => 'image/jpeg',
    'svg'         => 'image/svg+xml',
    'ico'         => 'image/x-icon',
    default       => 'image/webp',
};

$site_phone         = !empty($site_settings['phone_number'])    ? trim($site_settings['phone_number'])    : '+94 77 123 4567';
$site_whatsapp      = !empty($site_settings['whatsapp_number']) ? trim($site_settings['whatsapp_number']) : '';
$site_email         = !empty($site_settings['smtp_email'])      ? trim($site_settings['smtp_email'])      : 'hello@loopzclothing.lk';
$site_address       = !empty($site_settings['address'])         ? trim($site_settings['address'])         : '';
$site_website       = !empty($site_settings['website_url'])     ? trim($site_settings['website_url'])     : '';

// Social Media URLs from email_settings
$site_facebook      = !empty($site_settings['facebook_url'])    ? trim($site_settings['facebook_url'])    : '';
$site_instagram     = !empty($site_settings['instagram_url'])   ? trim($site_settings['instagram_url'])   : '';
$site_twitter       = !empty($site_settings['twitter_url'])     ? trim($site_settings['twitter_url'])     : '';
$has_any_social     = (!empty($site_facebook) || !empty($site_instagram) || !empty($site_twitter));

// Clean numbers for tel: and wa.me links
$phone_clean     = preg_replace('/[^0-9+]/', '', $site_phone);
$whatsapp_source = !empty($site_whatsapp) ? $site_whatsapp : $site_phone;
$whatsapp_clean  = preg_replace('/[^0-9]/', '', $whatsapp_source);
if (str_starts_with($whatsapp_clean, '0')) {
    $whatsapp_clean = '94' . substr($whatsapp_clean, 1);
}

// ==========================================
// 2. SEO META DATA & OPEN GRAPH
// ==========================================
$protocol      = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$current_host  = $_SERVER['HTTP_HOST'] ?? 'loopzclothing.loopzglobal.com';
$canonical_url = $protocol . $current_host . explode('?', $_SERVER['REQUEST_URI'] ?? '/')[0];
$current_uri   = $_SERVER['REQUEST_URI'] ?? '/';

$absolute_logo_url = (str_starts_with($site_logo, 'http://') || str_starts_with($site_logo, 'https://'))
    ? $site_logo
    : $protocol . $current_host . $site_logo;

$seo_title = isset($custom_page_title)
    ? $custom_page_title . ' | LOOPZ CLOTHING'
    : 'LOOPZ CLOTHING | Contemporary Streetwear & Everyday Essentials Sri Lanka';

$seo_description = isset($custom_meta_desc)
    ? $custom_meta_desc
    : 'Discover LOOPZ CLOTHING — contemporary apparel, oversized tees, tailored essentials, and modern streetwear crafted for everyday comfort in Sri Lanka. Islandwide delivery & Cash on Delivery available.';

$seo_keywords = 'LOOPZ CLOTHING, Loopz Sri Lanka, streetwear Sri Lanka, clothing brand Colombo, oversized t-shirts, minimalist fashion, hoodies, cargo pants, menswear, womenswear';

// Excluded category slugs/names
$excluded_category_names = ['vinura ransika', 'vinura-ransika', 'vinura_ransika', 'uncategorized'];

// Fetch categories from Database (retained for Footer directory reuse)
$db_categories = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt_nav_cat = $pdo->query("SELECT * FROM categories ORDER BY parent_id ASC, id ASC");
        if ($stmt_nav_cat) {
            $db_categories = $stmt_nav_cat->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    $db_categories = [];
}

// Build Category Hierarchy Tree
$category_tree  = [];
$sub_categories = [];

foreach ($db_categories as $cat) {
    $slug = strtolower(trim($cat['slug'] ?? ''));
    $name = strtolower(trim($cat['name'] ?? ''));
    if (in_array($slug, $excluded_category_names) || in_array($name, $excluded_category_names)) {
        continue;
    }

    $pid = (int)($cat['parent_id'] ?? 0);
    if ($pid === 0) {
        $category_tree[$cat['id']]             = $cat;
        $category_tree[$cat['id']]['children'] = [];
    } else {
        $sub_categories[$pid][] = $cat;
    }
}

foreach ($sub_categories as $pid => $children) {
    if (isset($category_tree[$pid])) {
        $category_tree[$pid]['children'] = $children;
    }
}

// ==========================================
// 3. CART QUANTITY & TOTAL CALCULATION
// ==========================================
$cart_count = 0;
$cart_total = 0.00;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $qty = (int)($item['quantity'] ?? 1);
        $cart_count += $qty;

        $item_price = 0.00;
        if (isset($item['price']) && (float)$item['price'] > 0) {
            $item_price = (float)$item['price'];
        } elseif (isset($pdo) && $pdo instanceof PDO && !empty($item['product_id'])) {
            if (!empty($item['variation_id'])) {
                $vp_stmt = $pdo->prepare("SELECT regular_price, sale_price FROM product_variations WHERE id = ? LIMIT 1");
                $vp_stmt->execute([(int)$item['variation_id']]);
                $v_row = $vp_stmt->fetch(PDO::FETCH_ASSOC);
                if ($v_row) {
                    $item_price = ((float)$v_row['sale_price'] > 0) ? (float)$v_row['sale_price'] : (float)$v_row['regular_price'];
                }
            }
            if ($item_price <= 0) {
                $p_stmt = $pdo->prepare("SELECT regular_price, sale_price, sale_price_dates_from, sale_price_dates_to FROM products WHERE id = ? LIMIT 1");
                $p_stmt->execute([(int)$item['product_id']]);
                $p_row = $p_stmt->fetch(PDO::FETCH_ASSOC);
                if ($p_row) {
                    $today   = date('Y-m-d');
                    $on_sale = false;
                    if (!empty($p_row['sale_price']) && (float)$p_row['sale_price'] > 0) {
                        $s_from = $p_row['sale_price_dates_from'] ?? null;
                        $s_to   = $p_row['sale_price_dates_to'] ?? null;
                        if ((empty($s_from) || $s_from <= $today) && (empty($s_to) || $s_to >= $today)) {
                            $on_sale = true;
                        }
                    }
                    $item_price = $on_sale ? (float)$p_row['sale_price'] : (float)$p_row['regular_price'];
                }
            }
        }
        $cart_total += ($qty * $item_price);
    }
}

// User Display Name
$display_name = 'Member';
if (!empty($_SESSION['user_name'])) {
    $display_name = $_SESSION['user_name'];
} elseif (!empty($_SESSION['username'])) {
    $display_name = $_SESSION['username'];
}

$parsed_path  = parse_url($current_uri, PHP_URL_PATH);
$is_home_hero = ($parsed_path === '/' || $parsed_path === '/home' || $parsed_path === '/index.php');
$is_sale_page = (isset($_GET['stock']) && is_array($_GET['stock']) && in_array('sale', $_GET['stock'])) || (isset($_GET['filter']) && $_GET['filter'] === 'sale');
$is_new_page  = (isset($_GET['filter']) && $_GET['filter'] === 'new');
$is_shop_page = (strpos($current_uri, '/shop') !== false && !$is_new_page && !$is_sale_page);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">

    <!-- ==================== SEO META TAGS ==================== -->
    <title><?= htmlspecialchars($seo_title); ?></title>
    <meta name="description" content="<?= htmlspecialchars($seo_description); ?>">
    <meta name="keywords" content="<?= htmlspecialchars($seo_keywords); ?>">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <link rel="canonical" href="<?= htmlspecialchars($canonical_url); ?>">
    <meta name="author" content="LOOPZ CLOTHING">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($canonical_url); ?>">
    <meta property="og:title" content="<?= htmlspecialchars($seo_title); ?>">
    <meta property="og:description" content="<?= htmlspecialchars($seo_description); ?>">
    <meta property="og:site_name" content="LOOPZ CLOTHING">
    <meta property="og:locale" content="en_US">
    <meta property="og:image" content="<?= htmlspecialchars($protocol . $current_host); ?>/assets/images/og-cover.jpg">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($seo_title); ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($seo_description); ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($protocol . $current_host); ?>/assets/images/og-cover.jpg">

    <!-- Mobile Theme Styling -->
    <meta name="theme-color" content="#111111">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="LOOPZ">

    <!-- Dynamic Favicon & PWA Web App Manifest (From email_settings.business_logo) -->
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="<?= htmlspecialchars($favicon_mime); ?>" sizes="192x192" href="<?= htmlspecialchars($site_logo); ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($site_logo); ?>">
    <link rel="shortcut icon" href="<?= htmlspecialchars($site_logo); ?>" type="<?= htmlspecialchars($favicon_mime); ?>">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        loopz: {
                            cream: '#FAF8F5',
                            sand: '#F2EFE9',
                            ink: '#111111',
                            charcoal: '#1C1C1E'
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    letterSpacing: {
                        'widest-luxury': '0.26em',
                    }
                }
            }
        };
    </script>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- ==================== STRUCTURED DATA (JSON-LD) ==================== -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "ClothingStore",
      "name": "<?= htmlspecialchars($site_business_name); ?>",
      "url": "<?= htmlspecialchars($protocol . $current_host); ?>",
      "logo": "<?= htmlspecialchars($absolute_logo_url); ?>",
      "description": "<?= htmlspecialchars($seo_description); ?>",
      "priceRange": "$$",
      "currenciesAccepted": "LKR",
      "paymentAccepted": "Cash on Delivery, Visa, Mastercard, PayHere",
      "telephone": "<?= htmlspecialchars($site_phone); ?>",
      "email": "<?= htmlspecialchars($site_email); ?>"
    }
    </script>

    <style>
        body, * { font-family: 'Plus Jakarta Sans', sans-serif; }
        .drawer-scrollbar::-webkit-scrollbar { width: 4px; }
        .drawer-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .drawer-scrollbar::-webkit-scrollbar-thumb { background: #27272a; border-radius: 9999px; }
        .drawer-scrollbar::-webkit-scrollbar-thumb:hover { background: #52525b; }

        /* Loopz Warm Canvas Navbar Base & Blur */
        .loopz-navbar {
            background-color: rgba(250, 248, 245, 0.90);
            backdrop-filter: saturate(180%) blur(16px);
            -webkit-backdrop-filter: saturate(180%) blur(16px);
            border-bottom: 1px solid rgba(17, 17, 17, 0.08);
            transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease, color 0.3s ease;
        }
        html.dark .loopz-navbar {
            background-color: rgba(9, 9, 11, 0.88);
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        /* Transparent Hero State */
        .loopz-navbar.home-hero-navbar {
            margin-bottom: -80px;
            background-color: transparent !important;
            border-bottom-color: transparent !important;
            box-shadow: none !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }

        /* Scrolled Solid State */
        .loopz-navbar.scrolled {
            background-color: rgba(250, 248, 245, 0.97) !important;
            border-bottom-color: rgba(17, 17, 17, 0.09) !important;
            box-shadow: 0 12px 32px -16px rgba(0, 0, 0, 0.12) !important;
            backdrop-filter: blur(14px) !important;
            -webkit-backdrop-filter: blur(14px) !important;
        }
        html.dark .loopz-navbar.scrolled {
            background-color: rgba(9, 9, 11, 0.96) !important;
            border-bottom-color: rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 12px 32px -16px rgba(0, 0, 0, 0.75) !important;
        }

        /* Hero Text & Icon Contrast Over Banner */
        .loopz-navbar.home-hero-navbar:not(.scrolled) .nav-elem,
        .loopz-navbar.home-hero-navbar:not(.scrolled) .universal-drawer-trigger,
        .loopz-navbar.home-hero-navbar:not(.scrolled) .header-icon-btn,
        .loopz-navbar.home-hero-navbar:not(.scrolled) .brand-text-main,
        .loopz-navbar.home-hero-navbar:not(.scrolled) .brand-text-sub {
            color: #ffffff !important;
        }
        .loopz-navbar.home-hero-navbar:not(.scrolled) .nav-line {
            background-color: #ffffff !important;
        }
        .loopz-navbar.home-hero-navbar:not(.scrolled) .header-bag-pill {
            background-color: rgba(255, 255, 255, 0.16) !important;
            border-color: rgba(255, 255, 255, 0.3) !important;
            color: #ffffff !important;
        }

        /* Dropdown Visibility */
        .group:hover .nav-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .nav-dropdown-menu {
            opacity: 0;
            visibility: hidden;
            transform: translateY(8px);
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }
    </style>

    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 flex flex-col min-h-screen antialiased selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black">

    <!-- ========================================================================= -->
    <!-- 1. TOP UTILITY BAR (DYNAMIC CONTACT & SOCIALS FROM email_settings)        -->
    <!-- ========================================================================= -->
    <div class="relative z-50 bg-[#111111] dark:bg-black text-[#FAF8F5] border-b border-white/10 text-[11px]">
        <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 h-9 flex items-center justify-between gap-4">

            <!-- Left: Direct Contact Links (Phone, WhatsApp, Email) -->
            <div class="hidden md:flex items-center gap-4 text-neutral-300 shrink-0">
                <?php if (!empty($site_phone)): ?>
                    <a href="tel:<?= htmlspecialchars($phone_clean); ?>" class="inline-flex items-center gap-1.5 hover:text-white transition font-medium">
                        <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                        </svg>
                        <span><?= htmlspecialchars($site_phone); ?></span>
                    </a>
                <?php endif; ?>

                <?php if (!empty($site_whatsapp)): ?>
                    <span class="text-neutral-700">|</span>
                    <a href="https://wa.me/<?= htmlspecialchars($whatsapp_clean); ?>?text=Hello%20Loopz%20Clothing,%20I%20would%20like%20to%20inquire%20about%20an%20item." target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 hover:text-emerald-400 transition font-medium">
                        <svg class="w-3.5 h-3.5 text-emerald-400 fill-current" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                        </svg>
                        <span>WhatsApp</span>
                    </a>
                <?php endif; ?>

                <?php if (!empty($site_email)): ?>
                    <span class="hidden xl:inline text-neutral-700">|</span>
                    <a href="mailto:<?= htmlspecialchars($site_email); ?>" class="hidden xl:inline-flex items-center gap-1.5 hover:text-white transition font-medium">
                        <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                        </svg>
                        <span><?= htmlspecialchars($site_email); ?></span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Center: Brand Announcement / Shipping Perk -->
            <div class="flex-1 text-center truncate">
                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.18em] text-[#FAF8F5]">
                    <?php if ($free_shipping_min > 0): ?>
                        Free Islandwide Delivery on Orders Over LKR <?= number_format($free_shipping_min); ?>
                    <?php else: ?>
                        Islandwide Delivery &bull; Cash on Delivery Available
                    <?php endif; ?>
                </p>
            </div>

            <!-- Right: Social Media Icons from email_settings -->
            <div class="hidden md:flex items-center gap-3 shrink-0">
                <?php if ($has_any_social): ?>
                    <span class="text-[10px] uppercase tracking-[0.16em] text-neutral-500 font-bold">Follow</span>
                    <div class="flex items-center gap-2.5 text-neutral-300">
                        <?php if (!empty($site_instagram)): ?>
                            <a href="<?= htmlspecialchars($site_instagram); ?>" target="_blank" rel="noopener noreferrer" class="hover:text-white transition" aria-label="Instagram" title="Instagram">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($site_facebook)): ?>
                            <a href="<?= htmlspecialchars($site_facebook); ?>" target="_blank" rel="noopener noreferrer" class="hover:text-white transition" aria-label="Facebook" title="Facebook">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($site_twitter)): ?>
                            <a href="<?= htmlspecialchars($site_twitter); ?>" target="_blank" rel="noopener noreferrer" class="hover:text-white transition" aria-label="X (Twitter)" title="X (Twitter)">
                                <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <a href="/contact" class="text-[10px] font-bold uppercase tracking-[0.16em] text-neutral-400 hover:text-white transition">Need Help? Contact Us &rarr;</a>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 2. MOBILE SLIDE-OUT DRAWER                                                -->
    <!-- ========================================================================= -->
    <div id="drawer-overlay" class="fixed inset-0 bg-black/65 backdrop-blur-sm z-[998] opacity-0 pointer-events-none transition-opacity duration-300 ease-in-out"></div>

    <aside id="main-drawer" class="fixed top-0 left-0 h-full w-[315px] sm:w-[365px] bg-[#FAF8F5] dark:bg-neutral-950 z-[999] shadow-2xl transform -translate-x-full transition-transform duration-300 ease-in-out flex flex-col overflow-hidden border-r border-neutral-200/80 dark:border-neutral-800">

        <!-- Drawer Header with Dynamic Logo from email_settings -->
        <div class="p-5 border-b border-neutral-200/70 dark:border-neutral-800 flex items-center justify-between bg-white dark:bg-neutral-950">
            <a href="/" class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center shrink-0">
                    <img src="<?= htmlspecialchars($site_logo); ?>" alt="<?= htmlspecialchars($site_business_name); ?> Logo" onerror="this.onerror=null; this.src='/assets/images/loopzclothinglogo.webp';" class="w-full h-full object-contain">
                </div>
                <div class="flex flex-col leading-none">
                    <span class="text-base font-black tracking-[0.18em] text-[#111111] dark:text-white uppercase">LOOPZ</span>
                    <span class="text-[8.5px] font-bold tracking-[0.34em] text-neutral-500 uppercase mt-1">CLOTHING</span>
                </div>
            </a>

            <button type="button" id="drawer-close-btn" class="w-9 h-9 rounded-full bg-neutral-200/70 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black flex items-center justify-center transition focus:outline-none" aria-label="Close menu">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Drawer Content -->
        <div class="flex-1 overflow-y-auto drawer-scrollbar p-5 space-y-6">

            <!-- Quick Mobile Search -->
            <form action="/shop" method="GET">
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        placeholder="Search tees, hoodies, cargos, shirts..."
                        class="w-full pl-10 pr-4 py-3 bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 rounded-xl text-xs text-[#111111] dark:text-white placeholder-neutral-400 focus:outline-none focus:border-[#111111] dark:focus:border-white font-medium transition"
                    >
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-neutral-400">
                        <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    </span>
                </div>
            </form>

            <!-- Navigation Links -->
            <div>
                <p class="text-[10px] font-bold tracking-[0.24em] text-neutral-400 uppercase mb-2.5">Navigation</p>
                <div class="space-y-1">
                    <a href="/" class="flex items-center justify-between p-3 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= ($parsed_path === '/' || $parsed_path === '/home') ? 'bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black' : 'text-[#111111] dark:text-white hover:bg-black/5 dark:hover:bg-neutral-900' ?>">
                        <span>Home</span>
                    </a>
                    <a href="/shop" class="flex items-center justify-between p-3 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= $is_shop_page ? 'bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black' : 'text-[#111111] dark:text-white hover:bg-black/5 dark:hover:bg-neutral-900' ?>">
                        <span>Shop All</span>
                        <span class="text-[9px] bg-neutral-200/80 text-[#111111] dark:bg-neutral-800 dark:text-neutral-200 px-1.5 py-0.5 rounded font-black">ALL</span>
                    </a>
                    <a href="/shop?filter=new" class="flex items-center justify-between p-3 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= $is_new_page ? 'bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black' : 'text-[#111111] dark:text-white hover:bg-black/5 dark:hover:bg-neutral-900' ?>">
                        <span>New Drops</span>
                        <span class="text-[9px] bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black px-1.5 py-0.5 rounded font-black">NEW</span>
                    </a>
                    <a href="/shop?stock[]=sale" class="flex items-center justify-between p-3 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= $is_sale_page ? 'bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black' : 'text-[#111111] dark:text-white hover:bg-black/5 dark:hover:bg-neutral-900' ?>">
                        <span>Sale</span>
                        <span class="text-[9px] bg-rose-600 text-white px-2 py-0.5 rounded-full font-black tracking-wider">SALE</span>
                    </a>
                    <a href="/about" class="flex items-center justify-between p-3 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= (strpos($current_uri, '/about') !== false) ? 'bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black' : 'text-[#111111] dark:text-white hover:bg-black/5 dark:hover:bg-neutral-900' ?>">
                        <span>Our Story</span>
                    </a>
                    <a href="/contact" class="flex items-center justify-between p-3 rounded-xl text-xs font-bold uppercase tracking-wider transition <?= (strpos($current_uri, '/contact') !== false) ? 'bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black' : 'text-[#111111] dark:text-white hover:bg-black/5 dark:hover:bg-neutral-900' ?>">
                        <span>Contact</span>
                    </a>
                </div>
            </div>

            <!-- Contact & Social Box (Pulled from email_settings) -->
            <div class="bg-white dark:bg-neutral-900 p-4 rounded-2xl border border-neutral-200/80 dark:border-neutral-800 space-y-2.5 text-xs">
                <p class="text-[10px] font-black uppercase tracking-[0.2em] text-neutral-400">Client Concierge</p>

                <?php if (!empty($site_phone)): ?>
                    <p class="text-neutral-700 dark:text-neutral-300 font-semibold flex items-center gap-2">
                        <span class="text-neutral-400">Tel:</span>
                        <a href="tel:<?= htmlspecialchars($phone_clean); ?>" class="hover:underline"><?= htmlspecialchars($site_phone); ?></a>
                    </p>
                <?php endif; ?>

                <?php if (!empty($site_whatsapp)): ?>
                    <p class="text-emerald-700 dark:text-emerald-400 font-semibold flex items-center gap-2">
                        <span class="text-neutral-400">WA:</span>
                        <a href="https://wa.me/<?= htmlspecialchars($whatsapp_clean); ?>" target="_blank" rel="noopener noreferrer" class="hover:underline"><?= htmlspecialchars($site_whatsapp); ?></a>
                    </p>
                <?php endif; ?>

                <?php if (!empty($site_email)): ?>
                    <p class="text-neutral-700 dark:text-neutral-300 font-medium flex items-center gap-2 truncate">
                        <span class="text-neutral-400">Email:</span>
                        <a href="mailto:<?= htmlspecialchars($site_email); ?>" class="hover:underline truncate"><?= htmlspecialchars($site_email); ?></a>
                    </p>
                <?php endif; ?>

                <?php if (!empty($site_address)): ?>
                    <p class="text-neutral-500 text-[11px] leading-relaxed pt-1 border-t border-neutral-100 dark:border-neutral-800">
                        <?= nl2br(htmlspecialchars($site_address)); ?>
                    </p>
                <?php endif; ?>

                <?php if ($has_any_social): ?>
                    <div class="flex items-center gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                        <?php if (!empty($site_instagram)): ?>
                            <a href="<?= htmlspecialchars($site_instagram); ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 flex items-center justify-center text-[#111111] dark:text-white hover:bg-[#111111] hover:text-white transition" aria-label="Instagram">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($site_facebook)): ?>
                            <a href="<?= htmlspecialchars($site_facebook); ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 flex items-center justify-center text-[#111111] dark:text-white hover:bg-[#111111] hover:text-white transition" aria-label="Facebook">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($site_twitter)): ?>
                            <a href="<?= htmlspecialchars($site_twitter); ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 flex items-center justify-center text-[#111111] dark:text-white hover:bg-[#111111] hover:text-white transition" aria-label="X">
                                <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Drawer Footer Account Bar -->
        <div class="p-4 border-t border-neutral-200/70 dark:border-neutral-800 bg-white dark:bg-neutral-950">
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black font-extrabold flex items-center justify-center text-xs">
                            <?= strtoupper(substr($display_name, 0, 1)); ?>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-[9px] text-neutral-400 font-bold uppercase tracking-wider">Signed in</span>
                            <span class="text-xs font-bold text-[#111111] dark:text-white leading-tight truncate max-w-[140px]"><?= htmlspecialchars($display_name, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                    <a href="/account" class="text-xs font-bold text-[#111111] dark:text-white hover:underline">My Account</a>
                </div>
                <a href="/logout" class="block text-center w-full py-2.5 text-xs font-bold text-rose-600 bg-rose-50 dark:bg-rose-950/40 rounded-xl transition">Sign Out</a>
            <?php else: ?>
                <div class="grid grid-cols-2 gap-2">
                    <a href="/login" class="text-center py-2.5 text-xs font-bold text-[#111111] dark:text-white border border-neutral-300 dark:border-neutral-700 rounded-xl hover:bg-neutral-100 dark:hover:bg-neutral-900 transition">Sign In</a>
                    <a href="/register" class="text-center py-2.5 text-xs font-bold text-[#FAF8F5] bg-[#111111] dark:bg-white dark:text-black hover:bg-neutral-800 rounded-xl transition">Register</a>
                </div>
            <?php endif; ?>
        </div>
    </aside>

    <!-- ========================================================================= -->
    <!-- 3. MAIN LOOPZ CLOTHING NAVIGATION BAR                                     -->
    <!-- ========================================================================= -->
    <header id="main-navbar" class="loopz-navbar <?= $is_home_hero ? 'home-hero-navbar' : ''; ?> sticky top-0 z-40 w-full transition-all">
        <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14">
            <div class="flex items-center justify-between h-20 gap-3 sm:gap-4">

                <!-- Left: Hamburger (Mobile) & LOOPZ CLOTHING Brand Identity (Dynamic Logo from email_settings) -->
                <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                    <button type="button" class="universal-drawer-trigger lg:hidden rounded-xl p-2 text-[#111111] dark:text-neutral-200 transition hover:bg-black/5 dark:hover:bg-white/10 focus:outline-none" aria-label="Open Navigation">
                        <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>

                    <!-- Brand Mark: Dynamic Logo + Stacked Wordmark -->
                    <a href="/" class="flex items-center gap-2.5 sm:gap-3 group transition-transform duration-200 hover:scale-[1.01] shrink-0">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 flex items-center justify-center shrink-0">
                            <img src="<?= htmlspecialchars($site_logo); ?>" alt="<?= htmlspecialchars($site_business_name); ?> Logo" onerror="this.onerror=null; this.src='/assets/images/loopzclothinglogo.webp';" class="w-full h-full object-contain">
                        </div>
                        <div class="flex flex-col text-left leading-none shrink-0">
                            <span class="brand-text-main text-lg sm:text-xl font-black tracking-[0.18em] text-[#111111] dark:text-white uppercase whitespace-nowrap transition-colors">LOOPZ</span>
                            <span class="brand-text-sub text-[8.5px] sm:text-[9px] font-bold tracking-[0.36em] text-neutral-500 uppercase mt-1 whitespace-nowrap transition-colors">CLOTHING</span>
                        </div>
                    </a>
                </div>

                <!-- Center: Desktop Editorial Links with Sale Badge -->
                <nav class="hidden lg:flex items-center justify-center flex-1 flex-nowrap gap-5 xl:gap-9 text-[11px] font-bold uppercase tracking-[0.15em] whitespace-nowrap px-4" aria-label="Main navigation">
                    <a href="/" class="nav-elem relative py-2 text-neutral-700 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition group shrink-0 <?= ($parsed_path === '/' || $parsed_path === '/home') ? 'font-black text-[#111111]' : '' ?>">
                        <span>HOME</span>
                        <span class="nav-line absolute bottom-0 left-0 h-[1.5px] bg-[#111111] dark:bg-white transition-all duration-200 <?= ($parsed_path === '/' || $parsed_path === '/home') ? 'w-full' : 'w-0 group-hover:w-full' ?>"></span>
                    </a>

                    <a href="/shop" class="nav-elem relative py-2 text-neutral-700 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition group shrink-0 <?= $is_shop_page ? 'font-black text-[#111111]' : '' ?>">
                        <span>SHOP</span>
                        <span class="nav-line absolute bottom-0 left-0 h-[1.5px] bg-[#111111] dark:bg-white transition-all duration-200 <?= $is_shop_page ? 'w-full' : 'w-0 group-hover:w-full' ?>"></span>
                    </a>

                    <a href="/shop?filter=new" class="nav-elem relative py-2 text-neutral-700 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition group shrink-0 <?= $is_new_page ? 'font-black text-[#111111]' : '' ?>">
                        <span>NEW DROPS</span>
                        <span class="nav-line absolute bottom-0 left-0 h-[1.5px] bg-[#111111] dark:bg-white transition-all duration-200 <?= $is_new_page ? 'w-full' : 'w-0 group-hover:w-full' ?>"></span>
                    </a>

                    <!-- SALE OPTION WITH SALE BADGE -->
                    <a href="/shop?stock[]=sale" class="nav-elem relative py-2 inline-flex items-center gap-1.5 text-neutral-700 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition group shrink-0 <?= $is_sale_page ? 'font-black text-[#111111]' : '' ?>">
                        <span>SALE</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-600 text-white text-[8.5px] font-black uppercase tracking-[0.14em] leading-none shadow-xs">
                            <span class="w-1 h-1 rounded-full bg-white animate-pulse"></span>
                            <span>HOT</span>
                        </span>
                        <span class="nav-line absolute bottom-0 left-0 h-[1.5px] bg-[#111111] dark:bg-white transition-all duration-200 <?= $is_sale_page ? 'w-full' : 'w-0 group-hover:w-full' ?>"></span>
                    </a>

                    <a href="/about" class="nav-elem relative py-2 text-neutral-700 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition group shrink-0 <?= (strpos($current_uri, '/about') !== false) ? 'font-black text-[#111111]' : '' ?>">
                        <span>OUR STORY</span>
                        <span class="nav-line absolute bottom-0 left-0 h-[1.5px] bg-[#111111] dark:bg-white transition-all duration-200 <?= (strpos($current_uri, '/about') !== false) ? 'w-full' : 'w-0 group-hover:w-full' ?>"></span>
                    </a>

                    <a href="/contact" class="nav-elem relative py-2 text-neutral-700 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white transition group shrink-0 <?= (strpos($current_uri, '/contact') !== false) ? 'font-black text-[#111111]' : '' ?>">
                        <span>CONTACT</span>
                        <span class="nav-line absolute bottom-0 left-0 h-[1.5px] bg-[#111111] dark:bg-white transition-all duration-200 <?= (strpos($current_uri, '/contact') !== false) ? 'w-full' : 'w-0 group-hover:w-full' ?>"></span>
                    </a>
                </nav>

                <!-- Right Side Action Icons (Search, Account, Shopping Bag) -->
                <div class="flex items-center justify-end gap-1.5 sm:gap-2.5 shrink-0">

                    <!-- Search Trigger -->
                    <button type="button" id="search-toggle-btn" onclick="toggleSearchOverlay()" class="header-icon-btn rounded-full p-2.5 text-neutral-800 dark:text-neutral-200 transition hover:bg-black/5 dark:hover:bg-white/10 focus:outline-none" title="Search Loopz Catalog" aria-label="Search" aria-controls="search-overlay" aria-expanded="false">
                        <svg class="w-5 h-5 stroke-[1.9]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    </button>

                    <!-- Account Profile Dropdown (100% Solid Opaque Background — Zero Transparency) -->
                    <div class="relative group">
                        <a href="<?= isset($_SESSION['user_id']) ? '/account' : '/login'; ?>" class="header-icon-btn flex items-center rounded-full p-2.5 text-neutral-800 dark:text-neutral-200 transition hover:bg-black/5 dark:hover:bg-white/10" title="My Account" aria-label="Account">
                            <svg class="w-5 h-5 stroke-[1.9]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                        </a>

                        <?php if (isset($_SESSION['user_id'])): ?>
                            <div class="nav-dropdown-menu absolute right-0 top-full mt-2 w-52 rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-[#FAF8F5] dark:bg-[#09090b] p-2.5 shadow-2xl z-50">
                                <div class="px-3 py-2 border-b border-neutral-200 dark:border-neutral-800">
                                    <p class="text-[10px] uppercase font-bold tracking-wider text-neutral-500">Signed in as</p>
                                    <p class="text-xs font-bold text-[#111111] dark:text-white truncate"><?= htmlspecialchars($display_name, ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <div class="space-y-1 mt-1.5">
                                    <a href="/account" class="block px-3 py-2 text-xs font-medium text-neutral-700 dark:text-neutral-300 hover:text-[#111111] dark:hover:text-white hover:bg-black/5 dark:hover:bg-neutral-900 rounded-xl transition">My Orders & Profile</a>
                                    <?php if (in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])): ?>
                                        <a href="/admin" class="block px-3 py-2 text-xs font-bold text-[#111111] dark:text-white hover:bg-black/5 dark:hover:bg-neutral-900 rounded-xl transition">Admin Dashboard</a>
                                    <?php endif; ?>
                                    <a href="/logout" class="block px-3 py-2 text-xs font-bold text-rose-500 hover:bg-rose-500/10 rounded-xl transition">Sign Out</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Shopping Bag / Cart -->
                    <a href="/cart" class="header-icon-btn header-bag-pill relative flex items-center gap-2 rounded-full px-3 py-2 text-neutral-800 dark:text-neutral-200 sm:bg-white sm:dark:bg-neutral-900 sm:border sm:border-neutral-200/90 sm:dark:border-neutral-800 transition hover:border-[#111111] dark:hover:border-white" title="Shopping Bag" aria-label="Cart">
                        <svg class="w-5 h-5 stroke-[1.9]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>

                        <span class="hidden xl:inline text-[11px] font-bold tracking-wider">
                            LKR <span id="cart-total-desktop"><?= number_format($cart_total, 2); ?></span>
                        </span>

                        <span id="cart-badge-desktop" class="<?= $cart_count > 0 ? 'flex' : 'hidden'; ?> bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black text-[9px] font-black min-w-[1.15rem] h-[1.15rem] px-1 rounded-full items-center justify-center shadow-xs">
                            <?= $cart_count; ?>
                        </span>
                    </a>

                </div>

            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 4. SLIDE-DOWN SEARCH BAR OVERLAY                                          -->
        <!-- ========================================================================= -->
        <div id="search-overlay" class="hidden border-t border-neutral-200/80 dark:border-neutral-800 bg-[#FAF8F5] dark:bg-[#09090b] px-4 py-5 shadow-xl sm:px-8 transition-all">
            <div class="max-w-3xl mx-auto">
                <form action="/shop" method="GET" class="relative flex items-center">
                    <input
                        type="text"
                        name="search"
                        id="search-input"
                        placeholder="Search oversized tees, hoodies, cargo pants, essentials..."
                        class="w-full pl-12 pr-12 py-3.5 bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 focus:outline-none focus:border-[#111111] dark:focus:border-white font-medium transition"
                    >
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-neutral-400">
                        <svg class="w-5 h-5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    </span>
                    <button type="button" onclick="toggleSearchOverlay()" class="absolute inset-y-0 right-0 flex items-center pr-4 text-neutral-400 hover:text-[#111111] dark:hover:text-white transition" aria-label="Close Search">
                        <svg class="w-5 h-5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </form>

                <div class="flex items-center gap-2 mt-3 text-[11px] text-neutral-500 overflow-x-auto pb-1">
                    <span class="font-bold uppercase tracking-wider text-neutral-400 shrink-0">Trending:</span>
                    <a href="/shop?search=Oversized" class="px-2.5 py-1 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black transition shrink-0 font-medium">Oversized Tees</a>
                    <a href="/shop?search=Hoodie" class="px-2.5 py-1 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black transition shrink-0 font-medium">Heavyweight Hoodies</a>
                    <a href="/shop?search=Cargo" class="px-2.5 py-1 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black transition shrink-0 font-medium">Cargo Trousers</a>
                    <a href="/shop?stock[]=sale" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-900 hover:bg-rose-600 hover:text-white transition shrink-0 font-bold">On Sale</a>
                </div>
            </div>
        </div>
    </header>

    <!-- ========================================================================= -->
    <!-- 5. CONTROLLERS & SCROLL SCRIPT                                            -->
    <!-- ========================================================================= -->
    <script>
        // Transparent to solid header background on scroll
        function updateNavbarOnScroll() {
            const navbar = document.getElementById('main-navbar');
            if (!navbar) return;
            if (window.scrollY > 24) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        }
        window.addEventListener('scroll', updateNavbarOnScroll, { passive: true });
        updateNavbarOnScroll();

        // Slide-down Search Overlay Toggle
        function toggleSearchOverlay() {
            const overlay = document.getElementById('search-overlay');
            const input = document.getElementById('search-input');
            const toggle = document.getElementById('search-toggle-btn');
            if (!overlay) return;

            const isOpening = overlay.classList.contains('hidden');
            overlay.classList.toggle('hidden', !isOpening);
            if (toggle) toggle.setAttribute('aria-expanded', String(isOpening));

            if (isOpening && input) {
                setTimeout(() => input.focus(), 60);
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            // Mobile Drawer Logic
            const triggers = document.querySelectorAll('.universal-drawer-trigger');
            const closeBtn = document.getElementById('drawer-close-btn');
            const drawer = document.getElementById('main-drawer');
            const overlay = document.getElementById('drawer-overlay');

            function openDrawer() {
                if (!drawer || !overlay) return;
                drawer.classList.remove('-translate-x-full');
                overlay.classList.remove('opacity-0', 'pointer-events-none');
                overlay.classList.add('opacity-100');
                document.body.classList.add('overflow-hidden');
            }

            function closeDrawer() {
                if (!drawer || !overlay) return;
                drawer.classList.add('-translate-x-full');
                overlay.classList.remove('opacity-100');
                overlay.classList.add('opacity-0', 'pointer-events-none');
                document.body.classList.remove('overflow-hidden');
            }

            triggers.forEach(btn => btn.addEventListener('click', openDrawer));
            if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
            if (overlay) overlay.addEventListener('click', closeDrawer);

            // Escape key listener
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    if (drawer && !drawer.classList.contains('-translate-x-full')) closeDrawer();
                    const searchOverlay = document.getElementById('search-overlay');
                    if (searchOverlay && !searchOverlay.classList.contains('hidden')) {
                        searchOverlay.classList.add('hidden');
                        document.getElementById('search-toggle-btn')?.setAttribute('aria-expanded', 'false');
                    }
                }
            });
        });

        // Global Cart Counter Sync
        function updateCartBadgeGlobal(quantity, total = null, priceDelta = null) {
            const deskBadge = document.getElementById('cart-badge-desktop');
            const deskTotal = document.getElementById('cart-total-desktop');

            if (deskBadge) {
                let currentCount = parseInt(deskBadge.innerText) || 0;
                let newCount = currentCount + parseInt(quantity);
                deskBadge.innerText = newCount;
                if (newCount > 0) {
                    deskBadge.classList.remove('hidden');
                    deskBadge.classList.add('flex');
                }
            }

            if (deskTotal) {
                let newTotalVal = null;
                if (total !== null && !isNaN(parseFloat(total))) {
                    newTotalVal = parseFloat(total);
                } else if (priceDelta !== null && !isNaN(parseFloat(priceDelta))) {
                    let currentVal = parseFloat(deskTotal.innerText.replace(/,/g, '')) || 0.00;
                    newTotalVal = currentVal + parseFloat(priceDelta);
                }

                if (newTotalVal !== null) {
                    deskTotal.innerText = newTotalVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }
        }

        document.addEventListener('cartUpdated', function(e) {
            if (e.detail && e.detail.quantity) {
                updateCartBadgeGlobal(
                    e.detail.quantity,
                    e.detail.total !== undefined ? e.detail.total : null,
                    e.detail.priceDelta !== undefined ? e.detail.priceDelta : null
                );
            }
        });
    </script>

    <!-- Main Container Open -->
    <main class="flex-1 w-full">