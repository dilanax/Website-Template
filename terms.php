<?php
// Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Fallback
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists('config/db.php')) {
        require_once 'config/db.php';
    } elseif (file_exists(__DIR__ . '/config/db.php')) {
        require_once __DIR__ . '/config/db.php';
    }
}

// SEO Overrides for header.php
$custom_page_title = 'Terms and Conditions | 4MENS COLLECTION';
$custom_meta_desc  = 'Official Terms and Conditions governing your use of 4MEN COLLECTION website and all product purchases.';

require_once __DIR__ . '/includes/header.php';
?>

<div class="w-full bg-[#fbfbfa] dark:bg-[#09090b] text-neutral-900 dark:text-neutral-100 py-12 sm:py-16 transition-colors duration-300 not-italic">
    <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 max-w-5xl mx-auto">

        <!-- Header -->
        <div class="mb-12 border-b border-neutral-200 dark:border-neutral-800 pb-8 text-center sm:text-left">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-neutral-100 dark:bg-neutral-900 text-[10px] font-black uppercase tracking-[0.2em] text-neutral-500 dark:text-neutral-400 mb-3 border border-neutral-200 dark:border-neutral-800">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Terms of Service
            </div>
            <h1 class="text-3xl sm:text-5xl font-black uppercase tracking-tight text-neutral-950 dark:text-white leading-tight not-italic">
                Terms and Conditions
            </h1>
            <p class="text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 mt-2 font-medium">
                Last Updated: <?= date('F Y'); ?> &bull; 4MEN'S COLLECTION (Pvt) Ltd
            </p>
        </div>

        <!-- Terms Body Card -->
        <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 p-6 sm:p-12 shadow-sm space-y-10 text-xs sm:text-sm leading-relaxed text-neutral-700 dark:text-neutral-300">

            <!-- Introduction -->
            <section class="space-y-3">
                <p>
                    Welcome to <strong>4MEN'S COLLECTION</strong>. These Terms and Conditions govern your use of our website and the purchase and sale of products from our platform. By accessing and using our website, you agree to comply with these terms. Please read them carefully before proceeding with any transactions.
                </p>
            </section>

            <!-- Section 1: Use of Website -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">01</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Use of the Website</h2>
                </div>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>a.</strong> You must be at least <strong>16 years old</strong> to use our website or make purchases.</li>
                    <li><strong>b.</strong> You are responsible for maintaining the confidentiality of your account information, including your username and password.</li>
                    <li><strong>c.</strong> You agree to provide accurate and current information during the registration and checkout process.</li>
                    <li><strong>d.</strong> You may not use our website for any unlawful or unauthorized purposes.</li>
                </ul>
            </section>

            <!-- Section 2: Product Information and Pricing -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">02</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Product Information and Pricing</h2>
                </div>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>a.</strong> We strive to provide accurate product descriptions, images, and pricing information. However, we do not guarantee the accuracy or completeness of such information.</li>
                    <li><strong>b.</strong> Prices are subject to change without notice. Any promotions or discounts are valid for a limited time and may be subject to additional terms and conditions.</li>
                </ul>
            </section>

            <!-- Section 3: Orders and Payments -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">03</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Orders and Payments</h2>
                </div>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>a.</strong> By placing an order on our website, you are making an offer to purchase the selected products.</li>
                    <li><strong>b.</strong> We reserve the right to refuse or cancel any order for any reason, including but not limited to product availability, errors in pricing or product information, or suspected fraudulent activity.</li>
                    <li><strong>c.</strong> You agree to provide valid and up-to-date payment information and authorize us to charge the total order amount, including applicable taxes and shipping fees, to your chosen payment method.</li>
                    <li><strong>d.</strong> We use trusted third-party payment processors to handle your payment information securely. We do not store or have access to your full payment details.</li>
                </ul>
            </section>

            <!-- Section 4: Shipping and Delivery -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">04</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Shipping and Delivery</h2>
                </div>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>a.</strong> We will make reasonable efforts to ensure timely shipping and delivery of your orders.</li>
                    <li><strong>b.</strong> Shipping and delivery times provided are estimates and may vary based on your location and courier logistics.</li>
                </ul>
            </section>

            <!-- Section 5: Returns and Refunds -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">05</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Returns and Refunds</h2>
                </div>
                <p>
                    Our <a href="/refund" class="text-black dark:text-white font-bold underline">Refund Policy</a> governs the process and conditions for returning products and seeking refunds. Returns are accepted within <strong>7 days</strong> of purchase, and approved requests are processed within <strong>5 business days</strong> of receipt.
                </p>
            </section>

            <!-- Section 6: Intellectual Property -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">06</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Intellectual Property</h2>
                </div>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>a.</strong> All content and materials on our website, including but not limited to text, images, logos, product designs, and graphics, are protected by intellectual property rights and are the property of 4MEN'S COLLECTION or its licensors.</li>
                    <li><strong>b.</strong> You may not use, reproduce, distribute, or modify any content from our website without our prior written consent.</li>
                </ul>
            </section>

            <!-- Section 7: Limitation of Liability -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">07</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Limitation of Liability</h2>
                </div>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>a.</strong> In no event shall 4MEN'S COLLECTION, its directors, employees, or affiliates be liable for any direct, indirect, incidental, special, or consequential damages arising out of or in connection with your use of our website or the purchase and use of our products.</li>
                    <li><strong>b.</strong> We make no warranties or representations, express or implied, regarding the quality, accuracy, or suitability of the products offered on our website beyond statutory guarantees.</li>
                </ul>
            </section>

            <!-- Section 8: Amendments and Termination -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">08</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Amendments and Termination</h2>
                </div>
                <p>
                    We reserve the right to modify, update, or terminate these Terms and Conditions at any time without prior notice. It is your responsibility to review these terms periodically for any changes.
                </p>
            </section>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>