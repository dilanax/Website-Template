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
$custom_page_title = 'Returns & Exchanges Policy | 4MENS COLLECTION';
$custom_meta_desc  = 'Learn about 4MENS COLLECTION return, exchange, and refund policies. 7-day returns and 5 business day processing time.';

require_once __DIR__ . '/includes/header.php';
?>

<div class="w-full bg-[#fbfbfa] dark:bg-[#09090b] text-neutral-900 dark:text-neutral-100 py-12 sm:py-16 transition-colors duration-300 not-italic">
    <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 max-w-5xl mx-auto">

        <!-- Header -->
        <div class="mb-12 border-b border-neutral-200 dark:border-neutral-800 pb-8 text-center sm:text-left">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-neutral-100 dark:bg-neutral-900 text-[10px] font-black uppercase tracking-[0.2em] text-neutral-500 dark:text-neutral-400 mb-3 border border-neutral-200 dark:border-neutral-800">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Client Care &amp; Assurance
            </div>
            <h1 class="text-3xl sm:text-5xl font-black uppercase tracking-tight text-neutral-950 dark:text-white leading-tight not-italic">
                Refund &amp; Return Policy
            </h1>
            <p class="text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 mt-2 font-medium">
                Last Updated: <?= date('F Y'); ?> &bull; 4MEN'S COLLECTION (Pvt) Ltd
            </p>
        </div>

        <!-- Policy Body Card -->
        <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 p-6 sm:p-12 shadow-sm space-y-10 text-xs sm:text-sm leading-relaxed text-neutral-700 dark:text-neutral-300">

            <!-- Introduction -->
            <section class="space-y-3">
                <p>
                    Thank you for shopping at <strong>4MEN'S COLLECTION</strong>. We value your satisfaction and strive to provide you with the best online shopping experience possible. If, for any reason, you are not completely satisfied with your purchase, we are here to help.
                </p>
            </section>

            <!-- Returns -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">01</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Returns</h2>
                </div>
                <p>
                    We accept returns within <strong>7 days</strong> from the date of purchase. To be eligible for a return, your item must be unused and in the same condition that you received it. It must also be in the original packaging with all brand tags and seals intact.
                </p>
            </section>

            <!-- Refunds -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">02</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Refunds</h2>
                </div>
                <p>
                    Once we receive your return and inspect the item, we will notify you of the status of your refund. If your return is approved, we will initiate a refund to your original method of payment. Please note that the refund amount will exclude any shipping charges incurred during the initial purchase.
                </p>
            </section>

            <!-- Exchanges -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">03</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Exchanges</h2>
                </div>
                <p>
                    If you would like to exchange your item for a different size, color, or style, please contact our customer support team within <strong>7 days</strong> of receiving your order. We will provide you with further instructions on how to proceed with the exchange.
                </p>
            </section>

            <!-- Non-Returnable Items -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">04</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Non-Returnable Items</h2>
                </div>
                <p>Certain items are non-returnable and non-refundable. These include:</p>
                <ul class="list-disc pl-5 space-y-1 text-neutral-600 dark:text-neutral-400">
                    <li>Gift cards and promotional vouchers</li>
                    <li>Downloadable digital products or gift receipts</li>
                    <li>Personalized, bespoke, or custom-tailored items</li>
                    <li>Perishable goods or personal wear hygiene essentials (innerwear, socks)</li>
                </ul>
            </section>

            <!-- Damaged or Defective Items -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">05</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Damaged or Defective Items</h2>
                </div>
                <p>
                    In the unfortunate event that your item arrives damaged or defective, please contact us immediately. We will arrange for a replacement or issue a refund, depending on your preference and product availability.
                </p>
            </section>

            <!-- Return Shipping -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">06</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Return Shipping</h2>
                </div>
                <p>
                    You will be responsible for paying the shipping costs for returning your item unless the return is due to our error (e.g., wrong item shipped, defective product). In such cases, we will provide you with a prepaid shipping label or arrange return pickup.
                </p>
            </section>

            <!-- Processing Time -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">07</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Processing Time</h2>
                </div>
                <p>
                    Refunds and exchanges will be processed within <strong>5 business days</strong> after we receive your returned item. Please note that it may take additional time for the refund to appear in your account, depending on your payment provider.
                </p>
            </section>

            <!-- Contact Box -->
            <div class="p-6 rounded-2xl bg-neutral-50 dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 flex flex-col sm:flex-row items-center justify-between gap-4 mt-8">
                <div>
                    <h4 class="text-xs font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Need Help With Your Return?</h4>
                    <p class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-0.5">Our client concierge team is here to assist and ensure your experience is seamless.</p>
                </div>
                <a href="https://wa.me/<?= htmlspecialchars($whatsapp_clean ?? '94771234567'); ?>?text=Hello%204MENs,%20I%20would%20like%20to%20inquire%20about%20a%20return%20or%20exchange." target="_blank" class="px-6 py-3 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs uppercase tracking-widest hover:opacity-85 transition shrink-0 shadow-sm not-italic">
                    Contact Concierge &rarr;
                </a>
            </div>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>