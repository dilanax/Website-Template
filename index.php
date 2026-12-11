<?php
// Output Buffering
ob_start();

// Display errors during development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Fallback
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
}

// 1. Get URL Path
$route = isset($_GET['page']) ? trim($_GET['page'], '/') : '';

if (empty($route)) {
    $route = 'home';
}

// 2. Explode URL segments
$segments = explode('/', $route);
$base_page = basename($segments[0]); 

// 3. Dynamic Routing & Aliases (SEO Friendly URLs)
if ($base_page === 'product') {
    $base_page = 'single_product';
    if (isset($segments[1])) {
        $_GET['slug'] = htmlspecialchars($segments[1], ENT_QUOTES, 'UTF-8');
    } elseif (isset($_GET['slug'])) {
        $_GET['slug'] = htmlspecialchars($_GET['slug'], ENT_QUOTES, 'UTF-8');
    }
} 
elseif ($base_page === 'category') {
    $base_page = 'shop';
    if (isset($segments[1])) {
        $_GET['category'] = htmlspecialchars($segments[1], ENT_QUOTES, 'UTF-8');
        $_GET['categories'] = [$_GET['category']];
    } elseif (isset($_GET['category'])) {
        $_GET['categories'] = [htmlspecialchars($_GET['category'], ENT_QUOTES, 'UTF-8')];
    }
}
elseif ($base_page === 'blog') {
    if (isset($segments[1]) || isset($_GET['slug'])) {
        $base_page = 'single_blog';
        if (isset($segments[1])) {
            $_GET['slug'] = htmlspecialchars($segments[1], ENT_QUOTES, 'UTF-8');
        }
    } else {
        $base_page = 'blog';
    }
}
elseif ($base_page === 'account' && isset($segments[1]) && $segments[1] === 'invoice_single') {
    $base_page = 'invoice_single';
}
// Policy & Legal Route Aliases
elseif (in_array($base_page, ['return-policy', 'returns', 'refund-policy'])) {
    $base_page = 'refund';
}
elseif (in_array($base_page, ['privacy-policy', 'privacy', 'privacy-and-cookies'])) {
    $base_page = 'policy';
}
elseif (in_array($base_page, ['terms-and-conditions', 'terms-of-service', 'tos'])) {
    $base_page = 'terms';
}

// 4. Standalone / Self-Rendering Pages (Handle their own headers/footers or endpoints)
$standalonePages = [
    'logout'            => 'public/logout.php',
    'ajax_cart'         => 'pages/products/ajax_add_to_cart.php',
    'checkout_action'   => 'pages/checkout/checkout_action.php',
    'payhere_redirect'  => 'pages/checkout/payhere_redirect.php',
    'payhere_notify'    => 'pages/checkout/payhere_notify.php',
    'refund'            => file_exists('refund.php') ? 'refund.php' : 'pages/refund.php',
    'policy'            => file_exists('policy.php') ? 'policy.php' : 'pages/policy.php',
    'terms'             => file_exists('terms.php') ? 'terms.php' : 'pages/terms.php'
];

// 5. Public Authentication Pages
$publicPages = [
    'login'             => 'public/login.php',
    'register'          => 'public/register.php',
    'forgot-password'   => 'public/forgot_password.php',
    'reset-password'    => 'public/reset_password.php'
];

// 6. Custom Template Routes (Standard Storefront Views wrapped by header & footer)
$customRoutes = [
    'home'              => 'pages/home.php',
    'shop'              => 'pages/products/shop.php',
    'product'           => 'pages/products/single_product.php',
    'single_product'    => 'pages/products/single_product.php',
    'cart'              => 'pages/products/cart.php',
    'checkout'          => 'pages/products/checkout.php', 
    'account'           => 'pages/account/account.php',
    'invoice_single'    => 'pages/account/invoice_single.php',
    'single_invoice'    => 'pages/account/invoice_single.php',
    'blog'              => 'pages/blog/blog.php',
    'single_blog'       => 'pages/blog/single.php',
    'about'             => 'pages/about.php',
    'about-us'          => 'pages/about.php',
    'contact'           => 'pages/contact.php',
    'payhere_return'    => 'pages/checkout/payhere_return.php',
    'payhere_cancel'    => 'pages/checkout/payhere_cancel.php'
];

// 7. Route Execution
if (array_key_exists($base_page, $standalonePages) && file_exists($standalonePages[$base_page])) {
    require_once $standalonePages[$base_page];
    exit;
}

$pagePath = '';

if (array_key_exists($base_page, $publicPages)) {
    $pagePath = $publicPages[$base_page];
} elseif (array_key_exists($base_page, $customRoutes)) {
    $pagePath = $customRoutes[$base_page];
} else {
    // Fallback search in pages/ folder
    $possiblePath = 'pages/' . $base_page . '.php';
    if (file_exists($possiblePath)) {
        $pagePath = $possiblePath;
    }
}

if (!empty($pagePath) && file_exists($pagePath)) {
    require_once 'includes/header.php';
    require_once $pagePath;
    require_once 'includes/footer.php';
} else {
    // Rebranded 4MEN COLLECTION 404 Error Handler
    require_once 'includes/header.php';
    if (file_exists('includes/404.php')) {
        require_once 'includes/404.php';
    } else {
        echo "
        <div class='min-h-[65vh] flex flex-col items-center justify-center px-4 py-20 text-center bg-[#fbfbfa] dark:bg-[#09090b] text-neutral-900 dark:text-neutral-100 transition-colors not-italic'>
            <span class='inline-block text-[10px] font-black uppercase tracking-[0.25em] text-neutral-400 dark:text-neutral-500 mb-2'>Error Code 404</span>
            <h1 class='text-7xl sm:text-9xl font-black text-neutral-200 dark:text-neutral-800 leading-none mb-3'>404</h1>
            <h2 class='text-2xl sm:text-3xl font-black uppercase tracking-tight text-neutral-950 dark:text-white mb-2 not-italic'>Garment or Page Not Found</h2>
            <p class='text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 mb-8 max-w-md mx-auto leading-relaxed font-normal'>The apparel piece or page you are attempting to access does not exist, has been archived, or was moved to another department.</p>
            <a href='/' class='bg-black hover:bg-neutral-800 text-white dark:bg-white dark:text-black dark:hover:bg-neutral-200 font-black text-xs uppercase tracking-widest px-8 py-3.5 rounded-2xl shadow-md transition-all active:scale-95 not-italic'>
                Return to Storefront &rarr;
            </a>
        </div>";
    }
    require_once 'includes/footer.php';
}

ob_end_flush();
?>