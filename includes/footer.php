<?php
// Retrieve Dynamic Business Information & Social Media from email_settings
$footer_settings = $site_settings ?? [];
if (empty($footer_settings) && isset($pdo) && $pdo instanceof PDO) {
    try {
        $ft_stmt = $pdo->query("SELECT business_name, business_logo, phone_number, whatsapp_number, smtp_email, address, website_url, facebook_url, instagram_url, twitter_url FROM email_settings WHERE id = 1 LIMIT 1");
        if ($ft_stmt) {
            $footer_settings = $ft_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        $footer_settings = [];
    }
}

$footer_biz_name = !empty($footer_settings['business_name']) ? trim($footer_settings['business_name']) : 'LOOPZ CLOTHING';

// Resolve Dynamic Logo from email_settings.business_logo (reuses $site_logo from header if available)
$footer_logo = $site_logo ?? '';
if (empty($footer_logo)) {
    $raw_ft_logo = !empty($footer_settings['business_logo']) ? trim($footer_settings['business_logo']) : '';
    if (!empty($raw_ft_logo)) {
        if (str_starts_with($raw_ft_logo, 'http://') || str_starts_with($raw_ft_logo, 'https://') || str_starts_with($raw_ft_logo, '//')) {
            $footer_logo = $raw_ft_logo;
        } else {
            $footer_logo = '/' . ltrim($raw_ft_logo, '/');
        }
    } else {
        $footer_logo = '/assets/images/loopzclothinglogo.webp';
    }
}

$footer_phone    = !empty($footer_settings['phone_number'])    ? trim($footer_settings['phone_number'])    : '+94 77 123 4567';
$footer_wa       = !empty($footer_settings['whatsapp_number']) ? trim($footer_settings['whatsapp_number']) : '';
$footer_email    = !empty($footer_settings['smtp_email'])      ? trim($footer_settings['smtp_email'])      : 'hello@loopzclothing.lk';
$footer_address  = !empty($footer_settings['address'])         ? trim($footer_settings['address'])         : '';

// Dynamic Social Links from email_settings
$footer_fb = !empty($footer_settings['facebook_url'])  ? trim($footer_settings['facebook_url'])  : '';
$footer_ig = !empty($footer_settings['instagram_url']) ? trim($footer_settings['instagram_url']) : '';
$footer_tw = !empty($footer_settings['twitter_url'])   ? trim($footer_settings['twitter_url'])   : '';

// Clean Phone & WhatsApp Numbers
$footer_clean_phone = preg_replace('/[^0-9+]/', '', $footer_phone);
$footer_wa_source   = !empty($footer_wa) ? $footer_wa : $footer_phone;
$footer_clean_wa    = preg_replace('/[^0-9]/', '', $footer_wa_source);
if (str_starts_with($footer_clean_wa, '0')) {
    $footer_clean_wa = '94' . substr($footer_clean_wa, 1);
}

// Dynamic Parent Categories for Footer Directory (reuses $category_tree from header if available)
$footer_categories = [];
if (!empty($category_tree) && is_array($category_tree)) {
    $footer_categories = array_slice($category_tree, 0, 5);
} elseif (isset($pdo) && $pdo instanceof PDO) {
    try {
        $fcat_stmt = $pdo->query("SELECT id, name, slug FROM categories WHERE parent_id = 0 OR parent_id IS NULL ORDER BY id ASC LIMIT 5");
        if ($fcat_stmt) {
            $footer_categories = $fcat_stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        $footer_categories = [];
    }
}

// Mobile Cart Item Counter
$current_path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$mob_cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $ci) {
        $mob_cart_count += (int)($ci['quantity'] ?? 1);
    }
}
?>

    </main>

    <!-- ========================================================================= -->
    <!-- LOOPZ CLOTHING FOOTER                                                     -->
    <!-- ========================================================================= -->
    <footer class="relative mt-20 w-full bg-[#111111] dark:bg-[#09090b] text-neutral-300 pb-20 md:pb-0 font-sans selection:bg-[#FAF8F5] selection:text-[#111111]">

        <!-- 1. SIMPLE TOP FOOTER MARKETING BANNER -->
        <div class="w-full bg-[#F2EFE9] dark:bg-neutral-900 border-y border-neutral-200/90 dark:border-neutral-800 text-[#111111] dark:text-white">
            <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-10 sm:py-12">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="space-y-2 max-w-2xl">
                        <span class="inline-block text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500 dark:text-neutral-400">
                            LOOPZ CLOTHING &bull; NEW SEASON EDIT
                        </span>
                        <h3 class="text-2xl sm:text-3xl font-black tracking-tight uppercase leading-tight text-[#111111] dark:text-white">
                            Everyday Essentials, Built to Last.
                        </h3>
                        <p class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            Heavyweight staples, relaxed silhouettes, and clean everyday cuts crafted for Sri Lanka. Islandwide delivery &amp; Cash on Delivery available.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <a href="/shop?filter=new" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#111111] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:hover:bg-white text-[#FAF8F5] dark:text-[#111111] text-xs font-black uppercase tracking-[0.14em] transition active:scale-95">
                            <span>Shop New Drops</span>
                            <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                        <a href="/shop" class="inline-flex items-center justify-center px-6 py-3.5 rounded-full border border-[#111111]/25 dark:border-white/20 hover:border-[#111111] dark:hover:border-white text-[#111111] dark:text-white text-xs font-bold uppercase tracking-[0.14em] transition">
                            Explore Catalog
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. MINIMAL SERVICE HIGHLIGHTS STRIP -->
        <div class="w-full border-b border-white/10">
            <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-7">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 text-[#FAF8F5] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0C2.678 5.57 2.25 6.05 2.25 6.618v11.007c0 .568.422 1.048.987 1.106a48.54 48.54 0 005.013.297"/></svg>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold text-white uppercase tracking-wider">Islandwide Courier</h4>
                            <p class="text-[11px] text-neutral-400 mt-0.5">Fast doorstep delivery across Sri Lanka</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 text-[#FAF8F5] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold text-white uppercase tracking-wider">Cash on Delivery</h4>
                            <p class="text-[11px] text-neutral-400 mt-0.5">Pay conveniently when your order arrives</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 text-[#FAF8F5] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold text-white uppercase tracking-wider">Easy Size Exchange</h4>
                            <p class="text-[11px] text-neutral-400 mt-0.5">Hassle-free fit &amp; size swap support</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 text-[#FAF8F5] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z"/></svg>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-extrabold text-white uppercase tracking-wider">Premium Fabrics</h4>
                            <p class="text-[11px] text-neutral-400 mt-0.5">Quality-checked stitching &amp; comfort</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. MAIN NAVIGATION & BRAND DIRECTORY -->
        <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-14 sm:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-12">

                <!-- Col 1: Brand Identity, Contact & Socials (Zero-Padding Dynamic Logo) -->
                <div class="lg:col-span-4 space-y-5">
                    <a href="/" class="inline-flex items-center gap-3 select-none group">
                        <div class="w-10 h-10 rounded-xl bg-[#FAF8F5] p-0 overflow-hidden flex items-center justify-center shrink-0">
                            <img
                                src="<?= htmlspecialchars($footer_logo); ?>"
                                alt="<?= htmlspecialchars($footer_biz_name); ?> Logo"
                                onerror="this.onerror=null; this.src='/assets/images/loopzclothinglogo.webp';"
                                class="w-full h-full object-contain"
                            >
                        </div>
                        <div class="flex flex-col text-left leading-none">
                            <span class="font-black text-lg tracking-[0.18em] uppercase text-white">
                                LOOPZ
                            </span>
                            <span class="text-[8.5px] uppercase tracking-[0.34em] text-neutral-400 font-bold mt-1">
                                CLOTHING
                            </span>
                        </div>
                    </a>

                    <p class="text-xs text-neutral-400 leading-relaxed max-w-sm">
                        Contemporary streetwear and everyday wardrobe staples designed for effortless versatility. Crafted with attention to detail in Sri Lanka.
                    </p>

                    <!-- Contact Directory (from email_settings) -->
                    <div class="space-y-2 pt-1 text-xs">
                        <?php if (!empty($footer_phone)): ?>
                        <div class="flex items-center gap-3 text-neutral-300">
                            <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500 w-16">Phone:</span>
                            <a href="tel:<?= htmlspecialchars($footer_clean_phone); ?>" class="hover:text-white transition font-medium"><?= htmlspecialchars($footer_phone); ?></a>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($footer_email)): ?>
                        <div class="flex items-center gap-3 text-neutral-300">
                            <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500 w-16">Email:</span>
                            <a href="mailto:<?= htmlspecialchars($footer_email); ?>" class="hover:text-white transition font-medium"><?= htmlspecialchars($footer_email); ?></a>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($footer_clean_wa)): ?>
                        <div class="flex items-center gap-3 text-neutral-300">
                            <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500 w-16">WhatsApp:</span>
                            <a href="https://wa.me/<?= htmlspecialchars($footer_clean_wa); ?>?text=Hello%20Loopz%20Clothing,%20I%20would%20like%20to%20inquire%20about%20your%20apparel." target="_blank" rel="noopener noreferrer" class="hover:text-white underline transition font-medium text-emerald-400">Chat with Us &rarr;</a>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($footer_address)): ?>
                        <div class="flex items-start gap-3 text-neutral-400 pt-1">
                            <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500 w-16 shrink-0">Studio:</span>
                            <span class="leading-relaxed"><?= nl2br(htmlspecialchars($footer_address)); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Social Icons (from email_settings) -->
                    <?php if (!empty($footer_ig) || !empty($footer_fb) || !empty($footer_tw)): ?>
                    <div class="flex items-center gap-2.5 pt-2">
                        <?php if (!empty($footer_ig)): ?>
                        <a href="<?= htmlspecialchars($footer_ig); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 text-neutral-300 hover:bg-[#FAF8F5] hover:text-[#111111] hover:border-[#FAF8F5] flex items-center justify-center transition" aria-label="Instagram">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($footer_fb)): ?>
                        <a href="<?= htmlspecialchars($footer_fb); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 text-neutral-300 hover:bg-[#FAF8F5] hover:text-[#111111] hover:border-[#FAF8F5] flex items-center justify-center transition" aria-label="Facebook">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($footer_tw)): ?>
                        <a href="<?= htmlspecialchars($footer_tw); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl bg-white/5 border border-white/10 text-neutral-300 hover:bg-[#FAF8F5] hover:text-[#111111] hover:border-[#FAF8F5] flex items-center justify-center transition" aria-label="X / Twitter">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Col 2: Shop & Dynamic Collections -->
                <div class="lg:col-span-3 space-y-4">
                    <h4 class="text-xs font-black uppercase tracking-[0.2em] text-white">Collections</h4>
                    <ul class="space-y-2.5 text-xs text-neutral-400">
                        <li><a href="/shop" class="hover:text-white transition">Shop All Apparel</a></li>
                        <li>
                            <a href="/shop?filter=new" class="hover:text-white transition inline-flex items-center gap-2">
                                <span>New Drops</span>
                                <span class="text-[9px] px-1.5 py-0.5 bg-[#FAF8F5] text-[#111111] rounded font-black tracking-wider">NEW</span>
                            </a>
                        </li>
                        <?php if (!empty($footer_categories)): ?>
                            <?php foreach ($footer_categories as $fcat): ?>
                                <li>
                                    <a href="/category/<?= htmlspecialchars($fcat['slug']); ?>" class="hover:text-white transition">
                                        <?= htmlspecialchars($fcat['name']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li><a href="/shop?search=Oversized" class="hover:text-white transition">Oversized Tees</a></li>
                            <li><a href="/shop?search=Hoodie" class="hover:text-white transition">Heavyweight Hoodies</a></li>
                            <li><a href="/shop?search=Cargo" class="hover:text-white transition">Cargo &amp; Trousers</a></li>
                            <li><a href="/shop?search=Essentials" class="hover:text-white transition">Daily Essentials</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Col 3: Client Care & Policies -->
                <div class="lg:col-span-2 space-y-4">
                    <h4 class="text-xs font-black uppercase tracking-[0.2em] text-white">Client Care</h4>
                    <ul class="space-y-2.5 text-xs text-neutral-400">
                        <li><a href="/about" class="hover:text-white transition">Our Story</a></li>
                        <li><a href="/contact" class="hover:text-white transition">Contact &amp; Help</a></li>
                        <li><a href="/about#size-guide" class="hover:text-white transition">Size &amp; Fit Guide</a></li>
                        <li><a href="/about#shipping" class="hover:text-white transition">Shipping Info</a></li>
                        <li><a href="/refund" class="hover:text-white transition">Return &amp; Refund Policy</a></li>
                        <li><a href="/policy" class="hover:text-white transition">Privacy Policy</a></li>
                        <li><a href="/terms" class="hover:text-white transition">Terms &amp; Conditions</a></li>
                    </ul>
                </div>

                <!-- Col 4: Loopz App & Payment Gateways (Zero-Padding Dynamic Logo) -->
                <div class="lg:col-span-3 space-y-4">
                    <h4 class="text-xs font-black uppercase tracking-[0.2em] text-white">Loopz Mobile App</h4>
                    <p class="text-xs text-neutral-400 leading-relaxed">
                        Install the official Loopz Clothing web app on your phone or desktop for faster checkout and instant drop alerts.
                    </p>

                    <button
                        type="button"
                        id="footer-pwa-install-btn"
                        onclick="triggerPWAInstall()"
                        class="w-full inline-flex items-center justify-center gap-3 px-4 py-3.5 rounded-2xl bg-[#FAF8F5] hover:bg-white text-[#111111] transition text-xs font-black uppercase tracking-wider cursor-pointer shadow-sm active:scale-95"
                    >
                        <div class="w-5 h-5 p-0 overflow-hidden flex items-center justify-center shrink-0">
                            <img
                                src="<?= htmlspecialchars($footer_logo); ?>"
                                alt="<?= htmlspecialchars($footer_biz_name); ?> Icon"
                                onerror="this.onerror=null; this.src='/assets/images/loopzclothinglogo.webp';"
                                class="w-full h-full object-contain"
                            >
                        </div>
                        <span>Install LOOPZ App</span>
                    </button>

                    <div class="pt-2">
                        <span class="block text-[10px] font-bold text-neutral-500 uppercase tracking-wider mb-2">Accepted Payments</span>
                        <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold text-neutral-300">
                            <span class="bg-white/5 px-2.5 py-1 rounded-lg border border-white/10 text-white">Cash on Delivery</span>
                            <span class="bg-white/5 px-2.5 py-1 rounded-lg border border-white/10">Visa</span>
                            <span class="bg-white/5 px-2.5 py-1 rounded-lg border border-white/10">Mastercard</span>
                            <span class="bg-white/5 px-2.5 py-1 rounded-lg border border-white/10">PayHere</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- 4. BOTTOM COPYRIGHT BAR -->
        <div class="w-full bg-black/50 border-t border-white/10 py-6">
            <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-neutral-400">
                <p>&copy; <?= date('Y'); ?> <strong class="text-white font-black tracking-wider uppercase">LOOPZ CLOTHING</strong>. All rights reserved.</p>
                <p class="text-neutral-500 text-[11px] flex items-center gap-1">
                    Powered by
                    <a href="https://loopzglobal.com" target="_blank" rel="noopener noreferrer" class="text-neutral-300 hover:text-white font-bold underline transition">
                        Loopz Global
                    </a>
                </p>
            </div>
        </div>

    </footer>

    <!-- ========================================================================= -->
    <!-- 5. FLOATING WHATSAPP CONCIERGE                                            -->
    <!-- ========================================================================= -->
    <?php if (!empty($footer_clean_wa)): ?>
    <a
        href="https://wa.me/<?= htmlspecialchars($footer_clean_wa); ?>?text=Hello%20Loopz%20Clothing,%20I%20would%20like%20to%20inquire%20about%20your%20apparel."
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Chat with LOOPZ CLOTHING on WhatsApp"
        class="fixed bottom-20 md:bottom-7 right-5 z-40 w-12 h-12 bg-[#111111] hover:bg-black text-[#FAF8F5] border border-white/20 hover:border-emerald-400 rounded-full flex items-center justify-center shadow-2xl hover:scale-110 active:scale-95 transition-all duration-200 group"
    >
        <svg class="w-5 h-5 fill-current text-emerald-400" viewBox="0 0 24 24">
            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
        </svg>
        <span class="hidden md:group-hover:inline-block absolute right-14 bg-[#111111] text-[#FAF8F5] text-[10px] font-bold px-2.5 py-1 rounded-md whitespace-nowrap border border-white/15 shadow-xl pointer-events-none uppercase tracking-wider">
            WhatsApp
        </span>
    </a>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- 6. MOBILE STICKY MENU WITH THEME SWITCH BUTTON                            -->
    <!-- ========================================================================= -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-[#FAF8F5]/95 dark:bg-[#09090b]/95 backdrop-blur-xl border-t border-neutral-200 dark:border-neutral-800 shadow-2xl z-50 py-1.5 px-2 grid grid-cols-5 items-center">

        <!-- 1. Home -->
        <a href="/" class="flex flex-col items-center justify-center py-1 gap-1 text-[9px] font-bold uppercase tracking-wider transition <?= ($current_path === '/' || $current_path === '/home') ? 'text-[#111111] dark:text-white' : 'text-neutral-400 hover:text-[#111111] dark:hover:text-white' ?>">
            <div class="w-6 h-6 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
            </div>
            <span>Home</span>
        </a>

        <!-- 2. Shop -->
        <a href="/shop" class="flex flex-col items-center justify-center py-1 gap-1 text-[9px] font-bold uppercase tracking-wider transition <?= (strpos($current_path, '/shop') !== false) ? 'text-[#111111] dark:text-white' : 'text-neutral-400 hover:text-[#111111] dark:hover:text-white' ?>">
            <div class="w-6 h-6 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
            </div>
            <span>Shop</span>
        </a>

        <!-- 3. Shopping Bag (Dynamic Badge) -->
        <a href="/cart" class="flex flex-col items-center justify-center py-1 gap-1 text-[9px] font-bold uppercase tracking-wider transition <?= (strpos($current_path, '/cart') !== false) ? 'text-[#111111] dark:text-white' : 'text-neutral-400 hover:text-[#111111] dark:hover:text-white' ?>">
            <div class="w-6 h-6 flex items-center justify-center relative shrink-0">
                <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                <span id="cart-badge-mobile" class="<?= $mob_cart_count > 0 ? 'flex' : 'hidden'; ?> absolute -top-1.5 -right-2 bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black text-[9px] font-black w-4 h-4 rounded-full items-center justify-center shadow-xs">
                    <?= $mob_cart_count; ?>
                </span>
            </div>
            <span>Bag</span>
        </a>

        <!-- 4. Account -->
        <a href="<?= isset($_SESSION['user_id']) ? '/account' : '/login'; ?>" class="flex flex-col items-center justify-center py-1 gap-1 text-[9px] font-bold uppercase tracking-wider transition <?= (strpos($current_path, '/account') !== false || strpos($current_path, '/login') !== false) ? 'text-[#111111] dark:text-white' : 'text-neutral-400 hover:text-[#111111] dark:hover:text-white' ?>">
            <div class="w-6 h-6 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
            </div>
            <span>Account</span>
        </a>

        <!-- 5. THEME SWITCH BUTTON -->
        <button
            type="button"
            onclick="toggleThemeMode()"
            class="flex flex-col items-center justify-center py-1 gap-1 text-[9px] font-bold uppercase tracking-wider text-neutral-400 hover:text-[#111111] dark:hover:text-white transition focus:outline-none"
            aria-label="Toggle Dark / Light Theme"
        >
            <div class="w-6 h-6 flex items-center justify-center shrink-0">
                <svg id="mob-theme-sun-icon" class="w-5 h-5 stroke-[1.8] hidden text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/>
                </svg>
                <svg id="mob-theme-moon-icon" class="w-5 h-5 stroke-[1.8] block text-neutral-600 dark:text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/>
                </svg>
            </div>
            <span id="mob-theme-text">Theme</span>
        </button>

    </nav>

    <!-- Desktop Floating Theme Toggle -->
    <button
        type="button"
        id="theme-toggle-btn"
        onclick="toggleThemeMode()"
        aria-label="Toggle Dark Mode"
        class="hidden md:flex fixed bottom-7 left-5 z-40 w-10 h-10 rounded-full items-center justify-center shadow-xl hover:scale-105 active:scale-95 transition-all duration-200 border bg-[#FAF8F5] dark:bg-neutral-900 border-neutral-300 dark:border-neutral-700 cursor-pointer"
    >
        <svg id="theme-sun-icon" class="w-4 h-4 text-white fill-current hidden" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"></path>
        </svg>
        <svg id="theme-moon-icon" class="w-4 h-4 text-[#111111] fill-current block" viewBox="0 0 20 20">
            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
        </svg>
    </button>

    <!-- ========================================================================= -->
    <!-- 7. THEME & DIRECT BROWSER PWA INSTALL DISPATCHER                          -->
    <!-- ========================================================================= -->
    <script>
        // Sync Cart Updates with Mobile Navigation Badge
        document.addEventListener('cartUpdated', function(e) {
            const mobBadge = document.getElementById('cart-badge-mobile');
            if (mobBadge && e.detail && e.detail.quantity) {
                let current = parseInt(mobBadge.innerText) || 0;
                let nextQty = current + parseInt(e.detail.quantity);
                mobBadge.innerText = nextQty;
                if (nextQty > 0) {
                    mobBadge.classList.remove('hidden');
                    mobBadge.classList.add('flex');
                }
            }
        });

        // Theme Toggle Synchronizer for both Mobile Dock & Desktop
        function updateThemeIcons() {
            const isDark = document.documentElement.classList.contains('dark');

            const sun = document.getElementById('theme-sun-icon');
            const moon = document.getElementById('theme-moon-icon');

            const mobSun = document.getElementById('mob-theme-sun-icon');
            const mobMoon = document.getElementById('mob-theme-moon-icon');
            const mobText = document.getElementById('mob-theme-text');

            if (isDark) {
                sun?.classList.remove('hidden');
                sun?.classList.add('block');
                moon?.classList.remove('block');
                moon?.classList.add('hidden');

                mobSun?.classList.remove('hidden');
                mobSun?.classList.add('block');
                mobMoon?.classList.remove('block');
                mobMoon?.classList.add('hidden');

                if (mobText) mobText.innerText = 'Light';
            } else {
                sun?.classList.remove('block');
                sun?.classList.add('hidden');
                moon?.classList.remove('hidden');
                moon?.classList.add('block');

                mobSun?.classList.remove('block');
                mobSun?.classList.add('hidden');
                mobMoon?.classList.remove('hidden');
                mobMoon?.classList.add('block');

                if (mobText) mobText.innerText = 'Dark';
            }
        }

        function toggleThemeMode() {
            const willBeDark = !document.documentElement.classList.contains('dark');
            if (willBeDark) {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            }
            updateThemeIcons();
        }

        document.addEventListener('DOMContentLoaded', updateThemeIcons);
        updateThemeIcons();

        // -------------------------------------------------------------
        // DIRECT 1-CLICK NATIVE BROWSER PWA INSTALL DISPATCHER
        // -------------------------------------------------------------
        window.deferredPrompt = null;

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            window.deferredPrompt = e;
        });

        async function triggerPWAInstall() {
            if (window.deferredPrompt) {
                window.deferredPrompt.prompt();
                const choiceResult = await window.deferredPrompt.userChoice;
                if (choiceResult && choiceResult.outcome === 'accepted') {
                    window.deferredPrompt = null;
                }
                return;
            }

            if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
                alert('LOOPZ CLOTHING is already installed as an app on your device.');
                return;
            }

            alert('To install LOOPZ CLOTHING: Click the install icon in your browser address bar or select "Install LOOPZ CLOTHING" from your browser menu.');
        }

        window.addEventListener('appinstalled', () => {
            window.deferredPrompt = null;
        });
    </script>

</body>
</html>