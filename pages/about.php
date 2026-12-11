<?php
// Database Connection Fallback
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/../config/db.php')) {
        require_once __DIR__ . '/../config/db.php';
    } elseif (file_exists('config/db.php')) {
        require_once 'config/db.php';
    }
}

// Fetch Dynamic Business Details from email_settings (reuses $site_settings from header if present)
$about_settings = $site_settings ?? [];
if (empty($about_settings) && isset($pdo) && $pdo instanceof PDO) {
    try {
        $ab_stmt = $pdo->query("SELECT business_name, phone_number, whatsapp_number, smtp_email, website_url FROM email_settings WHERE id = 1 LIMIT 1");
        if ($ab_stmt) {
            $about_settings = $ab_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        $about_settings = [];
    }
}

$about_wa_raw   = !empty($about_settings['whatsapp_number']) ? trim($about_settings['whatsapp_number']) : (!empty($about_settings['phone_number']) ? trim($about_settings['phone_number']) : '0771234567');
$about_clean_wa = preg_replace('/[^0-9]/', '', $about_wa_raw);
if (str_starts_with($about_clean_wa, '0')) {
    $about_clean_wa = '94' . substr($about_clean_wa, 1);
}
$about_host = htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'loopzclothing.loopzglobal.com');

// SEO Meta Overrides for header.php
$custom_page_title = 'Our Story & Client Care';
$custom_meta_desc  = 'Discover the story behind LOOPZ CLOTHING. Heavyweight everyday essentials, contemporary streetwear silhouettes, official size & fit guides, islandwide delivery, and 7-day size exchanges.';
?>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black transition-colors duration-300">

    <!-- ========================================================================= -->
    <!-- 1. FULL-WIDTH EDITORIAL BRAND HERO SECTION                                -->
    <!-- ========================================================================= -->
    <section id="about-hero" class="relative isolate flex min-h-[560px] sm:min-h-[640px] lg:min-h-[720px] w-full items-center justify-center overflow-hidden bg-[#111111] text-white border-b border-neutral-800">

        <!-- Background Editorial Image -->
        <img
            src="https://images.unsplash.com/photo-1523398002811-999ca8dec234?auto=format&fit=crop&w=2000&q=85"
            alt="LOOPZ CLOTHING Studio Aesthetic"
            class="absolute inset-0 h-full w-full object-cover object-center opacity-55"
            fetchpriority="high"
        >

        <!-- Gradient Contrast Overlays -->
        <div class="absolute inset-0 bg-gradient-to-t from-[#111111] via-black/55 to-black/50 pointer-events-none"></div>
        <div class="absolute inset-0 bg-black/25 pointer-events-none"></div>

        <!-- Hero Content Overlay -->
        <div class="relative z-10 w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-20 sm:py-28 flex flex-col items-center text-center">

            <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-[10px] font-black uppercase tracking-[0.25em] text-[#FAF8F5] mb-6 shadow-xl">
                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                <span>The LOOPZ Philosophy &bull; Est. Sri Lanka</span>
            </div>

            <h1 class="text-4xl sm:text-6xl lg:text-7xl xl:text-8xl font-black uppercase tracking-tight leading-[0.92] text-white max-w-5xl">
                Built For The Daily Loop. <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#FAF8F5] via-neutral-200 to-neutral-400">
                    Crafted To Endure.
                </span>
            </h1>

            <p class="mt-6 text-xs sm:text-sm lg:text-base text-neutral-300 max-w-2xl leading-relaxed font-normal">
                LOOPZ CLOTHING was created with a simple purpose: to craft clean, heavyweight streetwear and everyday wardrobe essentials that move effortlessly with your daily rhythm — without compromising on fabric feel, drape, or durability.
            </p>

            <!-- Quick Anchor Pills -->
            <div class="mt-8 flex flex-wrap items-center justify-center gap-2">
                <a href="#our-story" class="px-4 py-2 rounded-full bg-white/10 hover:bg-[#FAF8F5] text-white hover:text-[#111111] border border-white/20 text-[11px] font-bold uppercase tracking-wider backdrop-blur-md transition">
                    Our Story
                </a>
                <a href="#size-guide" class="px-4 py-2 rounded-full bg-white/10 hover:bg-[#FAF8F5] text-white hover:text-[#111111] border border-white/20 text-[11px] font-bold uppercase tracking-wider backdrop-blur-md transition">
                    Size &amp; Fit Guide
                </a>
                <a href="#shipping" class="px-4 py-2 rounded-full bg-white/10 hover:bg-[#FAF8F5] text-white hover:text-[#111111] border border-white/20 text-[11px] font-bold uppercase tracking-wider backdrop-blur-md transition">
                    Shipping Info
                </a>
                <a href="#returns" class="px-4 py-2 rounded-full bg-white/10 hover:bg-[#FAF8F5] text-white hover:text-[#111111] border border-white/20 text-[11px] font-bold uppercase tracking-wider backdrop-blur-md transition">
                    7-Day Exchanges
                </a>
            </div>

            <!-- Full-Width Brand Metrics Strip -->
            <div class="mt-14 pt-8 border-t border-white/15 w-full grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
                <div class="space-y-1">
                    <span class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight text-white block">240+ GSM</span>
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-widest text-neutral-400">Heavyweight Cottons</span>
                </div>
                <div class="space-y-1">
                    <span class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight text-white block">Relaxed</span>
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-widest text-neutral-400">Modern Silhouettes</span>
                </div>
                <div class="space-y-1">
                    <span class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight text-white block">24–48 Hrs</span>
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-widest text-neutral-400">Priority Dispatch</span>
                </div>
                <div class="space-y-1">
                    <span class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight text-white block">7 Days</span>
                    <span class="text-[10px] sm:text-xs font-bold uppercase tracking-widest text-neutral-400">Hassle-Free Size Swaps</span>
                </div>
            </div>

        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 2. BRAND STORY & LOOKBOOK COLLAGE                                         -->
    <!-- ========================================================================= -->
    <section id="our-story" class="scroll-mt-24 w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-16 sm:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">

            <div class="lg:col-span-6 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F2EFE9] dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#111111] dark:bg-white"></span>
                    <span class="text-[10px] font-black uppercase tracking-[0.24em] text-neutral-600 dark:text-neutral-400">The LOOPZ Story</span>
                </div>

                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-black uppercase tracking-tight text-[#111111] dark:text-white leading-[1.02]">
                    Redefining Everyday Streetwear in Sri Lanka.
                </h2>

                <div class="space-y-4 text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed font-normal">
                    <p>
                        Great clothing shouldn't require loud logos to make a statement. We started <strong>LOOPZ CLOTHING</strong> after noticing a gap in local fashion: everyday tees and hoodies either lost their collar shape after three washes or felt too heavy and stifling for Sri Lanka's climate.
                    </p>
                    <p>
                        We spent months testing combed cotton weaves, French terry fleece weights, and drop-shoulder proportions to create garments that hold an architectural drape while staying breathable all day.
                    </p>
                    <p>
                        From muted earth neutrals to crisp monochrome essentials, every piece in our capsule drops is designed to be worn on repeat — easy to style, built to last, and delivered straight to your doorstep.
                    </p>
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="/shop" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-[#111111] dark:bg-[#FAF8F5] text-[#FAF8F5] dark:text-[#111111] font-black text-xs uppercase tracking-[0.15em] hover:opacity-90 transition shadow-lg active:scale-95">
                        <span>Explore The Catalog</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="https://wa.me/<?= htmlspecialchars($about_clean_wa); ?>?text=Hello%20Loopz%20Clothing,%20I%20need%20help%20choosing%20my%20size." target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center px-7 py-3.5 rounded-full bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 text-[#111111] dark:text-neutral-200 font-bold text-xs uppercase tracking-[0.14em] hover:border-[#111111] dark:hover:border-white transition">
                        Chat With Stylist
                    </a>
                </div>
            </div>

            <!-- Visual Lookbook Grid -->
            <div class="lg:col-span-6 grid grid-cols-2 gap-4">
                <div class="space-y-4">
                    <div class="aspect-[4/5] rounded-3xl overflow-hidden bg-[#111111] shadow-xl border border-neutral-200/70 dark:border-neutral-800">
                        <img
                            src="https://images.unsplash.com/photo-1552374196-1ab2a1c593e8?auto=format&fit=crop&w=1000&q=85"
                            alt="LOOPZ Relaxed Silhouette"
                            class="w-full h-full object-cover transition-transform duration-700 hover:scale-105"
                            loading="lazy"
                        >
                    </div>
                    <div class="p-5 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs space-y-1.5">
                        <h4 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Structured Drape</h4>
                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400 leading-normal">Ribbed high-retention collars and drop-shoulder patterns that keep their silhouette.</p>
                    </div>
                </div>

                <div class="space-y-4 pt-8">
                    <div class="p-5 rounded-3xl bg-[#111111] text-[#FAF8F5] border border-neutral-800 shadow-xs space-y-1.5">
                        <h4 class="text-xs font-black uppercase tracking-wider text-white">Tropical Comfort</h4>
                        <p class="text-[11px] text-neutral-400 leading-normal">100% breathable combed cottons selected specifically for all-day island wear.</p>
                    </div>
                    <div class="aspect-[4/5] rounded-3xl overflow-hidden bg-[#111111] shadow-xl border border-neutral-200/70 dark:border-neutral-800">
                        <img
                            src="https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=1000&q=85"
                            alt="LOOPZ Everyday Essentials"
                            class="w-full h-full object-cover transition-transform duration-700 hover:scale-105"
                            loading="lazy"
                        >
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 3. FULL-WIDTH BRAND PILLARS                                               -->
    <!-- ========================================================================= -->
    <section class="w-full bg-[#F2EFE9] dark:bg-neutral-950/70 border-y border-neutral-200/90 dark:border-neutral-800 py-16 sm:py-20">
        <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14">

            <div class="text-center max-w-3xl mx-auto mb-14 space-y-2">
                <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500">What Defines Us</span>
                <h2 class="text-2xl sm:text-4xl font-black uppercase tracking-tight text-[#111111] dark:text-white">
                    The 4 Pillars of LOOPZ
                </h2>
                <p class="text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 font-normal">
                    Every release goes through strict fabric, stitching, and fit benchmarks before reaching your wardrobe.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
                <!-- Pillar 1 -->
                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs space-y-3">
                    <span class="text-2xl font-black text-neutral-300 dark:text-neutral-700">01</span>
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">Relaxed Architecture</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                        Thoughtfully proportioned boxy, oversized, and regular fits tailored to flatter every build effortlessly.
                    </p>
                </div>

                <!-- Pillar 2 -->
                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs space-y-3">
                    <span class="text-2xl font-black text-neutral-300 dark:text-neutral-700">02</span>
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">High-Density Fabrics</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                        Pre-shrunk combed cotton jerseys, heavyweight fleece, and durable twills built to resist fading and pilling.
                    </p>
                </div>

                <!-- Pillar 3 -->
                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs space-y-3">
                    <span class="text-2xl font-black text-neutral-300 dark:text-neutral-700">03</span>
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">Capsule Versatility</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                        Timeless neutral palettes and clean silhouettes engineered to mix and match across seasons without going out of style.
                    </p>
                </div>

                <!-- Pillar 4 -->
                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs space-y-3">
                    <span class="text-2xl font-black text-neutral-300 dark:text-neutral-700">04</span>
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">Direct Client Care</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                        Fast WhatsApp sizing support, Cash on Delivery across Sri Lanka, and straightforward 7-day size exchanges.
                    </p>
                </div>
            </div>

        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 4. CLIENT CARE (SIZE GUIDE, SHIPPING, EXCHANGES, TERMS)                   -->
    <!-- ========================================================================= -->
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-20 space-y-24">

        <!-- A. SIZE & FIT GUIDE SECTION -->
        <div id="size-guide" class="scroll-mt-28 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-neutral-200/80 dark:border-neutral-800 pb-5">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500">Client Reference</span>
                    <h2 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-[#111111] dark:text-white mt-1">
                        Official Size &amp; Fit Guide
                    </h2>
                </div>
                <p class="text-xs text-neutral-500 max-w-md">
                    All measurements are in inches taken from garments laid flat. Size down one size if you prefer a closer regular fit on our oversized drops.
                </p>
            </div>

            <!-- Size Guide Tables Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sm:gap-8">

                <!-- Table 1: Oversized & Drop-Shoulder Tees -->
                <div class="rounded-3xl border border-neutral-200/80 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 sm:p-8 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Oversized &amp; Boxy Tees (Inches)</h3>
                        <span class="text-[9px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black">Relaxed Fit</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 dark:border-neutral-800 text-[10px] font-black uppercase text-neutral-400">
                                    <th class="py-2.5">Size</th>
                                    <th class="py-2.5">Chest</th>
                                    <th class="py-2.5">Length</th>
                                    <th class="py-2.5">Shoulder</th>
                                    <th class="py-2.5">Sleeve</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60 font-medium text-neutral-700 dark:text-neutral-300">
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">XS</td><td>40.0</td><td>26.5</td><td>20.0</td><td>8.5</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">S</td><td>42.0</td><td>27.5</td><td>21.0</td><td>9.0</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">M</td><td>44.0</td><td>28.5</td><td>22.0</td><td>9.5</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">L</td><td>46.0</td><td>29.5</td><td>23.0</td><td>10.0</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">XL</td><td>48.0</td><td>30.5</td><td>24.0</td><td>10.5</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Table 2: Heavyweight Hoodies & Crewnecks -->
                <div class="rounded-3xl border border-neutral-200/80 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 sm:p-8 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Heavyweight Hoodies &amp; Sweats (Inches)</h3>
                        <span class="text-[9px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-neutral-200">Drop Shoulder</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 dark:border-neutral-800 text-[10px] font-black uppercase text-neutral-400">
                                    <th class="py-2.5">Size</th>
                                    <th class="py-2.5">Chest</th>
                                    <th class="py-2.5">Length</th>
                                    <th class="py-2.5">Shoulder</th>
                                    <th class="py-2.5">Sleeve</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60 font-medium text-neutral-700 dark:text-neutral-300">
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">XS</td><td>42.0</td><td>26.0</td><td>21.5</td><td>22.5</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">S</td><td>44.0</td><td>27.0</td><td>22.5</td><td>23.0</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">M</td><td>46.0</td><td>28.0</td><td>23.5</td><td>23.5</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">L</td><td>48.0</td><td>29.0</td><td>24.5</td><td>24.0</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">XL</td><td>50.0</td><td>30.0</td><td>25.5</td><td>24.5</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Table 3: Cargo Pants & Everyday Trousers (Full Width) -->
                <div class="rounded-3xl border border-neutral-200/80 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 sm:p-8 shadow-xs space-y-4 lg:col-span-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Cargo Pants &amp; Relaxed Trousers (Inches)</h3>
                        <span class="text-[9px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-neutral-200">Straight / Tapered</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 dark:border-neutral-800 text-[10px] font-black uppercase text-neutral-400">
                                    <th class="py-2.5">Size / Waist</th>
                                    <th class="py-2.5">Relaxed Waist</th>
                                    <th class="py-2.5">Hip</th>
                                    <th class="py-2.5">Thigh</th>
                                    <th class="py-2.5">Outseam Length</th>
                                    <th class="py-2.5">Leg Opening</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/60 font-medium text-neutral-700 dark:text-neutral-300">
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">S (28–30)</td><td>29.0</td><td>40.0</td><td>24.5</td><td>39.0</td><td>7.5</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">M (30–32)</td><td>31.0</td><td>42.0</td><td>25.5</td><td>40.0</td><td>7.8</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">L (32–34)</td><td>33.0</td><td>44.0</td><td>26.5</td><td>40.5</td><td>8.0</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">XL (34–36)</td><td>35.0</td><td>46.0</td><td>27.5</td><td>41.0</td><td>8.3</td></tr>
                                <tr><td class="py-3 font-black text-[#111111] dark:text-white">XXL (36–38)</td><td>37.0</td><td>48.0</td><td>28.5</td><td>41.5</td><td>8.5</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <!-- B. SHIPPING & DELIVERY INFORMATION -->
        <div id="shipping" class="scroll-mt-28 space-y-6">
            <div class="border-b border-neutral-200/80 dark:border-neutral-800 pb-5">
                <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500">Doorstep Fulfillment</span>
                <h2 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-[#111111] dark:text-white mt-1">
                    Shipping &amp; Delivery Standards
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black flex items-center justify-center font-black text-xs shadow-xs">
                        COL
                    </div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">Colombo &amp; Suburbs</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                        Delivery within <strong>24 – 48 Hours</strong>. Dispatched via priority courier partners with real-time SMS &amp; tracking updates.
                    </p>
                </div>

                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black flex items-center justify-center font-black text-xs shadow-xs">
                        LK
                    </div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">Islandwide Outstation</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                        Delivery within <strong>2 – 3 Business Days</strong> across Kandy, Galle, Gampaha, Kurunegala, Jaffna, and all provincial towns.
                    </p>
                </div>

                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black flex items-center justify-center font-black text-xs shadow-xs">
                        COD
                    </div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white">Flexible Payments</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                        Cash on Delivery (COD) accepted islandwide. Instant online card payments &amp; bank transfers supported via PayHere.
                    </p>
                </div>
            </div>
        </div>

        <!-- C. EXCHANGES & RETURNS POLICY -->
        <div id="returns" class="scroll-mt-28 space-y-6">
            <div class="border-b border-neutral-200/80 dark:border-neutral-800 pb-5">
                <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500">Client Guarantee</span>
                <h2 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-[#111111] dark:text-white mt-1">
                    Exchanges &amp; Returns Policy
                </h2>
            </div>

            <div class="p-6 sm:p-10 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 space-y-6 text-xs sm:text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed font-normal">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <h4 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">7-Day Size Exchange Window</h4>
                        <p>
                            Need a different size? You can request a size exchange within <strong>7 days</strong> of receiving your parcel. Simply message our support team on WhatsApp with your Order Number and the size you'd like to swap to.
                        </p>
                    </div>

                    <div class="space-y-2">
                        <h4 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Garment Condition Criteria</h4>
                        <p>
                            Returned items must be unworn, unwashed, free from scents/marks, and packed in their original packaging with all LOOPZ hangtags intact.
                        </p>
                    </div>
                </div>

                <div class="p-5 rounded-2xl bg-[#F2EFE9] dark:bg-neutral-950/80 border border-neutral-200/80 dark:border-neutral-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-black uppercase text-[#111111] dark:text-white block">Need to swap a size?</span>
                        <span class="text-[11px] text-neutral-600 dark:text-neutral-400">Our concierge team dispatches replacement sizes within 48 hours.</span>
                    </div>
                    <a href="https://wa.me/<?= htmlspecialchars($about_clean_wa); ?>?text=Hello%20Loopz%20Clothing,%20I%20would%20like%20to%20request%20a%20size%20exchange." target="_blank" rel="noopener noreferrer" class="px-6 py-3 rounded-full bg-[#111111] dark:bg-[#FAF8F5] text-[#FAF8F5] dark:text-[#111111] font-black text-xs uppercase tracking-[0.14em] shrink-0 transition hover:opacity-85 shadow-sm">
                        WhatsApp Exchange Desk &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- D. TERMS & PRIVACY -->
        <div id="terms" class="scroll-mt-28 space-y-6">
            <div class="border-b border-neutral-200/80 dark:border-neutral-800 pb-5">
                <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500">Legal &amp; Operations</span>
                <h2 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-[#111111] dark:text-white mt-1">
                    Terms of Service &amp; Privacy
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed font-normal">
                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 space-y-2">
                    <h3 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Order Authenticity &amp; Fulfillment</h3>
                    <p>
                        All orders placed on <?= $about_host; ?> are subject to stock availability and phone verification for Cash on Delivery purchases. We reserve the right to cancel incomplete or suspicious orders.
                    </p>
                </div>

                <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 space-y-2">
                    <h3 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Privacy &amp; Client Data Security</h3>
                    <p>
                        We treat your personal information with strict confidentiality. Your phone number and delivery address are used solely for courier dispatch and order updates. Online card payments are encrypted directly via PayHere gateway protocols.
                    </p>
                </div>
            </div>
        </div>

    </section>

    <!-- ========================================================================= -->
    <!-- 5. FULL-WIDTH CALL TO ACTION BANNER                                       -->
    <!-- ========================================================================= -->
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 pb-20">
        <div class="relative overflow-hidden rounded-3xl bg-[#111111] text-[#FAF8F5] p-8 sm:p-14 lg:p-16 border border-neutral-800 text-center space-y-5 shadow-2xl">
            <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 bg-white/[0.04] rounded-full blur-3xl"></div>

            <span class="text-[10px] font-black uppercase tracking-[0.28em] text-neutral-400">Step Into The Loop</span>
            <h2 class="text-3xl sm:text-5xl lg:text-6xl font-black uppercase tracking-tight text-white leading-tight max-w-3xl mx-auto">
                Find Your Everyday Fit Today.
            </h2>
            <p class="text-xs sm:text-sm text-neutral-400 max-w-lg mx-auto font-normal">
                Explore our latest heavyweight tees, hoodies, and everyday staples crafted for comfort and durability.
            </p>
            <div class="pt-4 flex flex-wrap items-center justify-center gap-3">
                <a href="/shop" class="inline-block px-9 py-4 rounded-full bg-[#FAF8F5] hover:bg-white text-[#111111] font-black text-xs uppercase tracking-[0.16em] transition shadow-2xl hover:scale-[1.02] active:scale-95">
                    Shop The Full Collection &rarr;
                </a>
                <a href="/shop?filter=new" class="inline-block px-8 py-4 rounded-full border border-white/25 hover:border-white text-white font-bold text-xs uppercase tracking-[0.16em] transition">
                    New Drops
                </a>
            </div>
        </div>
    </section>

</div>