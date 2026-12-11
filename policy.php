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
$custom_page_title = 'Privacy Policy | 4MENS COLLECTION';
$custom_meta_desc  = 'Learn how 4MENS COLLECTION collects, protects, and uses your personal identification, payment, and order information.';

require_once __DIR__ . '/includes/header.php';
?>

<div class="w-full bg-[#fbfbfa] dark:bg-[#09090b] text-neutral-900 dark:text-neutral-100 py-12 sm:py-16 transition-colors duration-300 not-italic">
    <div class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 max-w-5xl mx-auto">

        <!-- Header -->
        <div class="mb-12 border-b border-neutral-200 dark:border-neutral-800 pb-8 text-center sm:text-left">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-neutral-100 dark:bg-neutral-900 text-[10px] font-black uppercase tracking-[0.2em] text-neutral-500 dark:text-neutral-400 mb-3 border border-neutral-200 dark:border-neutral-800">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Data Security &amp; Privacy
            </div>
            <h1 class="text-3xl sm:text-5xl font-black uppercase tracking-tight text-neutral-950 dark:text-white leading-tight not-italic">
                Privacy Policy
            </h1>
            <p class="text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 mt-2 font-medium">
                Last Updated: <?= date('F Y'); ?> &bull; 4MEN'S COLLECTION (Pvt) Ltd
            </p>
        </div>

        <!-- Policy Body Card -->
        <div class="bg-white dark:bg-neutral-900/80 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 p-6 sm:p-12 shadow-sm space-y-10 text-xs sm:text-sm leading-relaxed text-neutral-700 dark:text-neutral-300">

            <!-- Section 1 -->
            <section class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">01</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Commitment to Privacy</h2>
                </div>
                <p>
                    At <strong>4MEN'S COLLECTION</strong>, we are committed to protecting the privacy and security of our customers' personal information. This Privacy Policy outlines how we collect, use, and safeguard your information when you visit or make a purchase on our website. By using our website, you consent to the practices described in this policy.
                </p>
            </section>

            <!-- Section 2 -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">02</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Information We Collect</h2>
                </div>
                <p>When you visit our website, we may collect certain information about you, including:</p>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>Personal identification information:</strong> (such as your name, email address, phone number, and physical shipping address) provided voluntarily by you during the registration or checkout process.</li>
                    <li><strong>Payment and billing information:</strong> necessary to process your orders, including payment confirmation tokens. Sensitive card transactions are securely handled by trusted third-party payment processors (such as PayHere) and are never stored in full on our servers.</li>
                    <li><strong>Browsing information:</strong> such as your IP address, browser type, and device information, collected automatically using cookies and similar technologies.</li>
                </ul>
            </section>

            <!-- Section 3 -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">03</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Use of Information</h2>
                </div>
                <p>We may use the collected information for the following purposes:</p>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li>To process and fulfill your orders, including delivery coordination and customer status updates.</li>
                    <li>To communicate with you regarding your purchases, provide customer support, and respond to inquiries or requests.</li>
                    <li>To personalize your shopping experience and present relevant product recommendations and promotions.</li>
                    <li>To improve our website, apparel catalog, and customer service based on your feedback and browsing patterns.</li>
                    <li>To detect and prevent fraud, unauthorized activities, and abuse of our website.</li>
                </ul>
            </section>

            <!-- Section 4 -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">04</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Information Sharing</h2>
                </div>
                <p>
                    We respect your privacy and do not sell, trade, or otherwise transfer your personal information to third parties without your consent, except in the following circumstances:
                </p>
                <ul class="list-disc pl-5 space-y-1.5 text-neutral-600 dark:text-neutral-400">
                    <li><strong>Trusted service providers:</strong> We may share your information with third-party service providers who assist us in operating our website, processing payments, and delivering products. These providers are contractually obligated to handle your data securely and confidentially.</li>
                    <li><strong>Legal requirements:</strong> We may disclose your information if required to do so by law or in response to valid legal requests or regulatory orders.</li>
                </ul>
            </section>

            <!-- Section 5 -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">05</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Data Security</h2>
                </div>
                <p>
                    We implement industry-standard security measures to protect your personal information from unauthorized access, alteration, disclosure, or destruction. However, please be aware that no method of transmission over the internet or electronic storage is 100% secure, and we cannot guarantee absolute security.
                </p>
            </section>

            <!-- Section 6 -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">06</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Cookies and Tracking Technologies</h2>
                </div>
                <p>
                    We use cookies and similar technologies to enhance your browsing experience, analyze website traffic, and gather information about your preferences and interactions with our website. You have the option to disable cookies through your browser settings, but this may limit certain features and functionality of our website.
                </p>
            </section>

            <!-- Section 7 -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">07</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Changes to the Privacy Policy</h2>
                </div>
                <p>
                    We reserve the right to update or modify this Privacy Policy at any time. Any changes will be posted on this page with a revised "last updated" date. We encourage you to review this Privacy Policy periodically to stay informed about how we collect, use, and protect your information.
                </p>
            </section>

            <!-- Section 8 -->
            <section class="space-y-3 border-t border-neutral-100 dark:border-neutral-800 pt-8">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-black text-white dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">08</span>
                    <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-neutral-950 dark:text-white not-italic">Contact Us</h2>
                </div>
                <p>
                    If you have any questions, concerns, or requests regarding our Privacy Policy or the handling of your personal information, please contact us at <a href="mailto:<?= htmlspecialchars($site_email ?? 'support@4mencollection.com'); ?>" class="text-black dark:text-white font-bold underline"><?= htmlspecialchars($site_email ?? 'support@4mencollection.com'); ?></a>.
                </p>
            </section>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>