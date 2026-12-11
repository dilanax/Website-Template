<?php
// Resolve Designer / Brand / Collection
$brand_label = !empty($product['brand_name']) ? (string)$product['brand_name'] : 'LOOPZ CLOTHING';

// Product Type Checks
$product_type  = $product['type'] ?? 'simple';
$is_affiliate  = ($product_type === 'affiliate');
$affiliate_url = !empty($product['affiliate_url']) ? (string)$product['affiliate_url'] : '#';
$button_text   = !empty($product['button_text']) ? (string)$product['button_text'] : 'Buy Product';

// Variable Price Range Bounds
$min_var_price               = !empty($var_prices) ? min($var_prices) : 0;
$max_var_price               = !empty($var_prices) ? max($var_prices) : 0;
$all_variations_out_of_stock = ($product_type === 'variable' && !empty($product_variations) && !$has_any_var_stock);

// Size Chart Image URL resolution
$size_chart_img = !empty($product['size_chart_image']) ? '/' . ltrim(htmlspecialchars((string)$product['size_chart_image']), '/') : '';

// Fetch Pre-Order Global System Status from store_settings
$preorders_system_enabled = 1;
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $po_set_stmt = $pdo->query("SELECT setting_value FROM store_settings WHERE setting_key = 'preorders_enabled' LIMIT 1");
        if ($po_set_stmt) {
            $val = $po_set_stmt->fetchColumn();
            if ($val !== false) {
                $preorders_system_enabled = (int)$val;
            }
        }
    } catch (Throwable $e) {
        $preorders_system_enabled = 1;
    }
}

// Retrieve WhatsApp contact number from settings
$whatsapp_num = '94771234567';
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $wa_stmt = $pdo->query("SELECT whatsapp_number FROM email_settings WHERE id = 1 LIMIT 1");
        if ($wa_stmt) {
            $raw_wa = $wa_stmt->fetchColumn();
            if (!empty($raw_wa)) {
                $clean_wa = preg_replace('/[^0-9]/', '', (string)$raw_wa);
                if (str_starts_with($clean_wa, '0')) {
                    $clean_wa = '94' . substr($clean_wa, 1);
                }
                if (!empty($clean_wa)) {
                    $whatsapp_num = $clean_wa;
                }
            }
        }
    } catch (Throwable $e) {}
}

// Countdown Timer logic
$show_sale_countdown = false;
$sale_end_iso        = '';
if ($isOnSale && !empty($product['sale_price_dates_to'])) {
    $sale_to_ts = strtotime($product['sale_price_dates_to'] . ' 23:59:59');
    if ($sale_to_ts && time() < $sale_to_ts) {
        $show_sale_countdown = true;
        $sale_end_iso        = date('Y-m-d\TH:i:s', $sale_to_ts);
    }
}

// Fetch Active BNPL Gateways (Koko & Payzy Only)
$bnpl_gateways = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $gw_stmt = $pdo->query("SELECT gateway_id, display_name, is_active, enable_handling_fee, handling_fee_percentage, handling_fee_fixed FROM payment_gateways WHERE gateway_id IN ('koko', 'payzy') AND is_active = 1");
        $rows = $gw_stmt ? $gw_stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($rows as $r) {
            $bnpl_gateways[$r['gateway_id']] = $r;
        }
    } catch (Throwable $e) {
        $bnpl_gateways = [];
    }
}

// Base price for initial installment calculations
$initial_base_price = 0.0;
if ($product_type === 'variable') {
    $initial_base_price = ($min_var_price > 0) ? (float)$min_var_price : (float)($product['regular_price'] ?? 0);
} else {
    $initial_base_price = (!empty($isOnSale) && !empty($currentPrice)) ? (float)$currentPrice : (float)($currentPrice ?? $product['regular_price'] ?? 0);
}
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* LOOPZ Variation Selector Tile Base */
    .variation-label-box {
        background-color: #FAF8F5;
        color: #111111;
        border: 1px solid #e5e5e5;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .variation-label-box:hover {
        border-color: #111111;
    }
    .variation-selector:checked + .variation-label-box {
        background-color: #111111 !important;
        color: #FAF8F5 !important;
        border-color: #111111 !important;
        box-shadow: 0 4px 12px rgba(17, 17, 17, 0.16);
    }
    .variation-selector:checked + .variation-label-box .color-check-icon {
        display: block !important;
    }

    html.dark .variation-label-box {
        background-color: #141414 !important;
        color: #f5f5f5 !important;
        border-color: #262626 !important;
    }
    html.dark .variation-label-box:hover {
        border-color: #737373 !important;
    }
    html.dark .variation-selector:checked + .variation-label-box {
        background-color: #FAF8F5 !important;
        color: #111111 !important;
        border-color: #FAF8F5 !important;
        box-shadow: 0 4px 16px rgba(255, 255, 255, 0.2);
    }
</style>

<!-- Right: Product Specifications & Purchasing Actions -->
<div class="w-full lg:w-7/12 p-5 sm:p-8 lg:p-10 xl:p-12 flex flex-col justify-between bg-white dark:bg-neutral-900 transition-colors not-italic">
    <div>
        <!-- Badges (Brand / Collection & Stock Status) -->
        <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
            <div class="flex items-center gap-2 flex-wrap">
                <a href="/shop?brands[]=<?= (int)($product['brand_id'] ?? 0); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-[0.16em] bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-neutral-100 border border-neutral-200/80 dark:border-neutral-700 shadow-2xs hover:border-[#111111] transition">
                    <span><?= htmlspecialchars($brand_label, ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
                <span class="text-[9.5px] font-bold uppercase tracking-[0.18em] text-neutral-400">
                    &bull; Contemporary Streetwear
                </span>
            </div>

            <!-- Stock / Type Status Pill -->
            <div id="stock-status-display" class="shrink-0">
                <?php if ($is_affiliate): ?>
                    <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider text-sky-800 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 px-3 py-1 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500 mr-1.5"></span>
                        Partner Product
                    </span>
                <?php elseif ($product_type === 'simple'): ?>
                    <?php
                    $current_qty = (int)($product['stock_quantity'] ?? 0);
                    $is_in_stock = ($current_qty > 0 && ($product['stock_status'] ?? '') !== 'outofstock');
                    ?>

                    <?php if ($is_in_stock): ?>
                        <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>
                            In Stock (<?= $current_qty; ?> left)
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 px-3 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                            Sold Out
                        </span>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($all_variations_out_of_stock): ?>
                        <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 px-3 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                            Sold Out (All Sizes)
                        </span>
                    <?php else: ?>
                        <span id="variable-stock-badge" class="inline-flex items-center text-[10px] font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-400 bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200/80 dark:border-neutral-700 px-3 py-1 rounded-full">
                            Select Size &amp; Option
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Title -->
        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black uppercase tracking-tight text-[#111111] dark:text-white mb-3 leading-tight not-italic">
            <?= htmlspecialchars((string)($product['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
        </h1>

        <!-- Rating & Client Reviews Meta Line -->
        <div class="flex items-center gap-3 mb-5 text-xs text-neutral-500 flex-wrap">
            <div class="flex items-center gap-0.5">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <?php if (($avg_rating ?? 0) >= $i): ?>
                        <svg class="w-3.5 h-3.5 text-[#111111] dark:text-white fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php else: ?>
                        <svg class="w-3.5 h-3.5 text-neutral-300 dark:text-neutral-700 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>

            <?php if (!empty($total_reviews) && $total_reviews > 0): ?>
                <span class="font-black text-[#111111] dark:text-white"><?= number_format((float)$avg_rating, 1); ?></span>
                <span class="text-neutral-400">&bull;</span>
                <a href="#reviews-section" onclick="switchTab('reviews')" class="hover:underline font-bold text-neutral-700 dark:text-neutral-300">
                    <?= (int)$total_reviews; ?> <?= $total_reviews === 1 ? 'Review' : 'Reviews'; ?>
                </a>
            <?php else: ?>
                <span class="text-neutral-400 font-medium">No reviews yet</span>
            <?php endif; ?>

            <span class="text-neutral-400">&bull;</span>
            <span class="font-mono text-neutral-400">SKU: <span id="meta-sku"><?= htmlspecialchars((string)($product['sku'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span></span>
        </div>

        <!-- Pricing Card -->
        <div class="bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-4 sm:p-5 mb-4 flex flex-wrap items-baseline gap-3" id="price-container">
            <?php if ($product_type === 'variable'): ?>
                <?php if ($min_var_price > 0): ?>
                    <?php if ($min_var_price === $max_var_price): ?>
                        <span class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111111] dark:text-white tracking-tight">LKR <?= number_format($min_var_price, 0); ?></span>
                    <?php else: ?>
                        <span class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111111] dark:text-white tracking-tight">LKR <?= number_format($min_var_price, 0); ?> – LKR <?= number_format($max_var_price, 0); ?></span>
                    <?php endif; ?>
                    <span id="price-placeholder" class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 ml-auto">Choose option for exact price</span>
                <?php else: ?>
                    <span id="price-placeholder" class="text-xs font-black uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Select Size &amp; Option Below</span>
                <?php endif; ?>
            <?php else: ?>
                <?php if (!empty($isOnSale)): ?>
                    <span class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111111] dark:text-white tracking-tight">LKR <?= number_format($currentPrice, 0); ?></span>
                    <span class="text-sm sm:text-base text-neutral-400 line-through font-bold">LKR <?= number_format((float)($product['regular_price'] ?? 0), 0); ?></span>
                    <span class="text-[10px] font-black uppercase tracking-wider text-[#FAF8F5] bg-[#111111] dark:bg-[#FAF8F5] dark:text-[#111111] px-2.5 py-0.5 rounded-full ml-auto">Save <?= (int)($discount_percentage ?? 0); ?>%</span>
                <?php else: ?>
                    <span class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111111] dark:text-white tracking-tight">LKR <?= number_format((float)($currentPrice ?? $product['regular_price'] ?? 0), 0); ?></span>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Dynamic Installment Pricing Box (Koko in 3 & Payzy in 4 - Active Only) -->
        <?php if (!empty($bnpl_gateways) && $initial_base_price > 0): ?>
            <div id="bnpl-installments-box" class="bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-3.5 sm:p-4 mb-4 space-y-2.5">
                <span class="text-[9px] font-black uppercase tracking-[0.22em] text-neutral-400 block">Buy Now, Pay Later Installments</span>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <!-- Koko Installment (3 Installments) -->
                    <?php if (isset($bnpl_gateways['koko'])):
                        $kokoGw     = $bnpl_gateways['koko'];
                        $kokoFeePct = (float)($kokoGw['handling_fee_percentage'] ?? 0);
                        $kokoFeeFix = (float)($kokoGw['handling_fee_fixed'] ?? 0);
                        $kokoHasFee = (!empty($kokoGw['enable_handling_fee']) || $kokoFeePct > 0 || $kokoFeeFix > 0);
                        $kokoTotal  = $kokoHasFee ? ($initial_base_price + ($initial_base_price * ($kokoFeePct / 100)) + $kokoFeeFix) : $initial_base_price;
                        $kokoInst   = ceil($kokoTotal / 3);
                    ?>
                        <div class="flex items-center justify-between p-2.5 bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 rounded-xl shadow-2xs">
                            <div class="flex flex-col">
                                <span class="text-[9px] uppercase font-bold text-neutral-400 tracking-wider">3 Monthly Payments</span>
                                <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white font-mono">
                                    <span id="bnpl-koko-price" data-fee-pct="<?= $kokoFeePct; ?>" data-fee-fix="<?= $kokoFeeFix; ?>">LKR <?= number_format($kokoInst, 0); ?></span> <span class="text-[10px] font-medium text-neutral-400">/mo</span>
                                </span>
                            </div>
                            <span class="inline-flex items-center px-2 py-1 bg-[#111111] rounded-lg border border-neutral-800 shrink-0 shadow-2xs">
                                <img src="https://bizadvisor.lk/paymentIcons/koko.png" alt="Koko BNPL" class="h-4 sm:h-5 w-auto max-w-[65px] object-contain">
                            </span>
                        </div>
                    <?php endif; ?>

                    <!-- Payzy Installment (4 Installments) -->
                    <?php if (isset($bnpl_gateways['payzy'])):
                        $payzyGw     = $bnpl_gateways['payzy'];
                        $payzyFeePct = (float)($payzyGw['handling_fee_percentage'] ?? 0);
                        $payzyFeeFix = (float)($payzyGw['handling_fee_fixed'] ?? 0);
                        $payzyHasFee = (!empty($payzyGw['enable_handling_fee']) || $payzyFeePct > 0 || $payzyFeeFix > 0);
                        $payzyTotal  = $payzyHasFee ? ($initial_base_price + ($initial_base_price * ($payzyFeePct / 100)) + $payzyFeeFix) : $initial_base_price;
                        $payzyInst   = ceil($payzyTotal / 4);
                    ?>
                        <div class="flex items-center justify-between p-2.5 bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 rounded-xl shadow-2xs">
                            <div class="flex flex-col">
                                <span class="text-[9px] uppercase font-bold text-neutral-400 tracking-wider">4 Monthly Payments</span>
                                <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white font-mono">
                                    <span id="bnpl-payzy-price" data-fee-pct="<?= $payzyFeePct; ?>" data-fee-fix="<?= $payzyFeeFix; ?>">LKR <?= number_format($payzyInst, 0); ?></span> <span class="text-[10px] font-medium text-neutral-400">/mo</span>
                                </span>
                            </div>
                            <span class="inline-flex items-center px-2 py-1 bg-white rounded-lg border border-neutral-200 dark:border-neutral-700 shrink-0 shadow-2xs">
                                <img src="https://payzy.lk/images/logoWordDark.png" alt="Payzy" class="h-4 sm:h-5 w-auto max-w-[70px] object-contain">
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Sale Countdown Timer -->
        <?php if ($show_sale_countdown): ?>
            <div id="sale-countdown-box" class="mb-6 p-4 rounded-2xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900/60 flex items-center justify-between gap-3 flex-wrap transition-all">
                <div class="flex items-center gap-2 text-red-600 dark:text-red-400 font-black text-xs uppercase tracking-wider">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-600"></span>
                    </span>
                    <span>Drop Offer Ends In:</span>
                </div>
                <div id="countdown-timer" class="flex items-center gap-1.5 font-mono text-red-600 dark:text-red-400 font-black">
                    <div class="flex flex-col items-center bg-white dark:bg-neutral-900 border border-red-200 dark:border-red-900/80 px-2.5 py-1.5 rounded-xl min-w-[48px] text-center shadow-2xs">
                        <span id="cd-days" class="text-base sm:text-lg font-black text-red-600 dark:text-red-400 leading-tight">00</span>
                        <span class="text-[9px] uppercase font-bold text-red-500 tracking-wider">Days</span>
                    </div>
                    <span class="font-black text-red-400">:</span>
                    <div class="flex flex-col items-center bg-white dark:bg-neutral-900 border border-red-200 dark:border-red-900/80 px-2.5 py-1.5 rounded-xl min-w-[48px] text-center shadow-2xs">
                        <span id="cd-hours" class="text-base sm:text-lg font-black text-red-600 dark:text-red-400 leading-tight">00</span>
                        <span class="text-[9px] uppercase font-bold text-red-500 tracking-wider">Hours</span>
                    </div>
                    <span class="font-black text-red-400">:</span>
                    <div class="flex flex-col items-center bg-white dark:bg-neutral-900 border border-red-200 dark:border-red-900/80 px-2.5 py-1.5 rounded-xl min-w-[48px] text-center shadow-2xs">
                        <span id="cd-mins" class="text-base sm:text-lg font-black text-red-600 dark:text-red-400 leading-tight">00</span>
                        <span class="text-[9px] uppercase font-bold text-red-500 tracking-wider">Mins</span>
                    </div>
                    <span class="font-black text-red-400">:</span>
                    <div class="flex flex-col items-center bg-white dark:bg-neutral-900 border border-red-200 dark:border-red-900/80 px-2.5 py-1.5 rounded-xl min-w-[48px] text-center shadow-2xs">
                        <span id="cd-secs" class="text-base sm:text-lg font-black text-red-600 dark:text-red-400 leading-tight">00</span>
                        <span class="text-[9px] uppercase font-bold text-red-500 tracking-wider">Secs</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Short Description -->
        <?php if (!empty($product['short_description'])): ?>
            <div class="text-neutral-600 dark:text-neutral-300 text-xs sm:text-sm leading-relaxed mb-6 font-normal">
                <?= nl2br(htmlspecialchars((string)$product['short_description'], ENT_QUOTES, 'UTF-8')); ?>
            </div>
        <?php endif; ?>

        <!-- Purchase Actions Wrapper -->
        <div id="product-action-wrapper" class="space-y-6">
            <input type="hidden" id="p_product_id" value="<?= (int)$product_id; ?>">
            <input type="hidden" id="selected_variation_id" value="">
            <input type="hidden" id="selected_variation_name" value="">

            <?php if ($is_affiliate): ?>
                <div class="space-y-3 pt-2">
                    <a
                        href="<?= htmlspecialchars($affiliate_url, ENT_QUOTES, 'UTF-8'); ?>"
                        target="_blank"
                        rel="nofollow noopener noreferrer"
                        class="w-full h-12 sm:h-14 min-h-[48px] sm:min-h-[56px] py-3 sm:py-4 px-6 font-black text-xs sm:text-sm uppercase tracking-[0.18em] rounded-full transition-all duration-200 flex items-center justify-center gap-2.5 shadow-lg active:scale-[0.98] cursor-pointer bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white"
                    >
                        <span><?= htmlspecialchars($button_text, ENT_QUOTES, 'UTF-8'); ?></span>
                        <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                    </a>
                </div>
            <?php else: ?>
                <!-- Variable Product Attributes Selector -->
                <?php if ($product_type === 'variable' && !empty($attributes)): ?>
                    <div class="space-y-4 bg-[#FAF8F5] dark:bg-neutral-950 p-4 sm:p-5 rounded-2xl border border-neutral-200/80 dark:border-neutral-800">
                        <?php foreach ($attributes as $attr_key => $attr_data): ?>
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-[10px] font-black uppercase tracking-[0.2em] text-neutral-500 dark:text-neutral-400">
                                        Select <?= htmlspecialchars((string)$attr_data['name'], ENT_QUOTES, 'UTF-8'); ?> <span class="text-[#111111] dark:text-white">*</span>
                                    </label>

                                    <!-- Size Guide Popup Trigger Button -->
                                    <?php if (stripos($attr_data['name'], 'size') !== false): ?>
                                        <button
                                            type="button"
                                            onclick="openSizeGuideModal()"
                                            class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-neutral-500 hover:text-[#111111] dark:text-neutral-400 dark:hover:text-white underline cursor-pointer transition select-none"
                                            title="View Size Chart &amp; Fit Guide"
                                        >
                                            <svg class="w-3.5 h-3.5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                            <span>Size Guide &rarr;</span>
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <div class="flex flex-wrap gap-2.5">
                                    <?php foreach ($attr_data['terms'] as $term): ?>
                                        <?php
                                        $t_name    = (string)$term['name'];
                                        $has_color = (!empty($term['color_code']) && ($attr_data['type'] ?? '') === 'color');
                                        ?>
                                        <label class="cursor-pointer select-none">
                                            <input
                                                type="radio"
                                                name="attr_<?= htmlspecialchars($attr_data['slug'], ENT_QUOTES, 'UTF-8'); ?>"
                                                value="<?= htmlspecialchars($t_name, ENT_QUOTES, 'UTF-8'); ?>"
                                                class="peer sr-only variation-selector"
                                                data-attr-name="<?= htmlspecialchars($attr_data['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                required
                                            >
                                            <div class="variation-label-box px-4 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider shadow-2xs text-center min-w-[52px] flex items-center justify-center gap-2">
                                                <?php if ($has_color): ?>
                                                    <span class="w-3.5 h-3.5 rounded-full border border-black/20 dark:border-white/20 shrink-0" style="background-color: <?= htmlspecialchars($term['color_code'], ENT_QUOTES, 'UTF-8'); ?>;"></span>
                                                <?php endif; ?>
                                                <span><?= htmlspecialchars($t_name, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <p id="variation-notice" class="text-xs font-black text-rose-500 hidden">Please select your preferred size or option before adding to bag.</p>
                    </div>
                <?php endif; ?>

                <?php
                $is_simple_out        = ($product_type === 'simple' && empty($is_in_stock));
                $hide_initial_actions = $is_simple_out || $all_variations_out_of_stock;
                ?>

                <!-- In-Stock Actions -->
                <div id="in-stock-actions" class="space-y-3 pt-1 <?= $hide_initial_actions ? 'hidden' : ''; ?>">
                    <!-- Quantity Stepper & Add to Bag -->
                    <div class="flex items-stretch gap-2.5 sm:gap-3 w-full">
                        <div class="flex items-center justify-between border border-neutral-300/90 dark:border-neutral-700 rounded-full bg-[#FAF8F5] dark:bg-neutral-950 h-12 sm:h-14 min-h-[48px] sm:min-h-[56px] w-28 sm:w-36 shrink-0 overflow-hidden px-1">
                            <button type="button" onclick="changeQty(-1)" class="w-9 sm:w-11 h-full flex items-center justify-center text-neutral-700 dark:text-neutral-200 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black rounded-full font-black text-base sm:text-lg transition select-none cursor-pointer focus:outline-none" aria-label="Decrease quantity">&minus;</button>
                            <input
                                type="number"
                                id="qty-input"
                                name="quantity"
                                value="<?= max(1, (int)($product['min_purchase_qty'] ?? 1)); ?>"
                                min="<?= max(1, (int)($product['min_purchase_qty'] ?? 1)); ?>"
                                max="<?= ($product_type === 'variable') ? 999 : (!empty($product['max_purchase_qty']) ? min((int)$product['max_purchase_qty'], $current_qty) : max(1, $current_qty)); ?>"
                                class="w-8 sm:w-12 h-full text-center font-black text-[#111111] dark:text-white border-none p-0 focus:ring-0 bg-transparent text-xs sm:text-sm select-none"
                                readonly
                            >
                            <button type="button" onclick="changeQty(1)" class="w-9 sm:w-11 h-full flex items-center justify-center text-neutral-700 dark:text-neutral-200 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black rounded-full font-black text-base sm:text-lg transition select-none cursor-pointer focus:outline-none" aria-label="Increase quantity">+</button>
                        </div>

                        <button
                            type="button"
                            id="btn-add-to-basket"
                            class="flex-1 h-12 sm:h-14 min-h-[48px] sm:min-h-[56px] py-3 sm:py-4 px-5 font-black text-[11px] sm:text-xs uppercase tracking-[0.18em] rounded-full transition-all duration-200 flex items-center justify-center gap-2 shadow-lg active:scale-[0.98] cursor-pointer bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white"
                        >
                            <span class="btn-text flex items-center justify-center gap-2 whitespace-nowrap">
                                <svg class="w-4 h-4 stroke-[2] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/></svg>
                                <span>Add to Bag</span>
                            </span>
                            <span class="btn-loading hidden items-center gap-2">
                                <svg class="animate-spin h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span>Adding...</span>
                            </span>
                        </button>
                    </div>

                    <!-- Instant Fast Checkout Button -->
                    <button
                        type="button"
                        id="btn-fast-checkout"
                        class="w-full h-12 sm:h-14 min-h-[48px] sm:min-h-[56px] py-3 sm:py-4 px-5 font-black text-[11px] sm:text-xs uppercase tracking-[0.18em] rounded-full transition-all duration-200 flex items-center justify-center gap-2 shadow-2xs border-2 border-[#111111] dark:border-[#FAF8F5] bg-transparent text-[#111111] dark:text-[#FAF8F5] hover:bg-[#111111] hover:text-[#FAF8F5] dark:hover:bg-[#FAF8F5] dark:hover:text-[#111111] active:scale-[0.98] cursor-pointer"
                    >
                        <span class="btn-text flex items-center justify-center gap-2 whitespace-nowrap">
                            <svg class="w-4 h-4 stroke-[2.2] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Buy It Now (Fast Checkout)</span>
                        </span>
                        <span class="btn-loading hidden items-center gap-2">
                            <svg class="animate-spin h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>Processing...</span>
                        </span>
                    </button>

                    <!-- Buy Now on WhatsApp Button -->
                    <button
                        type="button"
                        onclick="orderViaWhatsApp()"
                        class="w-full h-12 sm:h-14 min-h-[48px] sm:min-h-[56px] py-3 sm:py-4 px-5 font-black text-[11px] sm:text-xs uppercase tracking-[0.18em] rounded-full transition-all duration-200 flex items-center justify-center gap-2.5 shadow-md active:scale-[0.98] cursor-pointer bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white"
                    >
                        <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>
                        <span class="whitespace-nowrap">Buy Now on WhatsApp</span>
                    </button>
                </div>

                <!-- STATE A: Pre-Order / Restock Notification Alert Box (Only when Pre-Orders are ENABLED) -->
                <div id="preorder-container" class="<?= ($hide_initial_actions && $preorders_system_enabled) ? 'block' : 'hidden'; ?> mt-5 p-5 sm:p-6 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-300/90 dark:border-neutral-800 rounded-3xl">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                        <span class="text-[10px] font-black uppercase tracking-wider text-rose-600 dark:text-rose-400">Sold Out In This Size</span>
                    </div>
                    <h3 class="text-sm font-black uppercase tracking-wide text-[#111111] dark:text-white">Get Restock Notification</h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1 leading-relaxed">
                        Leave your details below. We will alert you as soon as this LOOPZ piece is restocked.
                    </p>

                    <form id="product-preorder-form" class="mt-4 space-y-3">
                        <input type="hidden" name="product_id" value="<?= (int)$product_id; ?>">
                        <input type="hidden" name="variation_id" id="preorder_var_id" value="">
                        <input type="hidden" name="variation_name" id="preorder_var_name" value="">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-400 mb-1">Your Name *</label>
                                <input type="text" name="name" required placeholder="Your Name" class="w-full bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-3.5 py-2.5 text-xs text-[#111111] dark:text-white outline-none focus:border-[#111111] dark:focus:border-white transition font-medium">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-400 mb-1">Email Address *</label>
                                <input type="email" name="email" required placeholder="you@domain.com" class="w-full bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-3.5 py-2.5 text-xs text-[#111111] dark:text-white outline-none focus:border-[#111111] dark:focus:border-white transition font-medium">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-400 mb-1">Phone / WhatsApp (Optional)</label>
                            <input type="tel" name="phone" placeholder="+94 7X XXX XXXX" class="w-full bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-3.5 py-2.5 text-xs text-[#111111] dark:text-white outline-none focus:border-[#111111] dark:focus:border-white transition font-mono">
                        </div>

                        <div id="preorder-msg" class="hidden p-3 rounded-xl text-xs font-bold"></div>

                        <button type="submit" id="preorder-submit-btn" class="w-full bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] font-black py-3.5 px-5 rounded-full text-xs uppercase tracking-[0.16em] transition hover:opacity-90 active:scale-98 flex items-center justify-center gap-2 cursor-pointer shadow-md">
                            <span>Notify Me on Restock &rarr;</span>
                        </button>
                    </form>
                </div>

                <!-- STATE B: Default Out of Stock Container (When Pre-Orders are DISABLED) -->
                <div id="default-out-of-stock-container" class="<?= ($hide_initial_actions && !$preorders_system_enabled) ? 'block' : 'hidden'; ?> space-y-3 pt-2">
                    <button type="button" disabled class="w-full h-12 sm:h-14 min-h-[48px] sm:min-h-[56px] py-3 sm:py-4 px-6 font-black text-xs sm:text-sm uppercase tracking-[0.18em] rounded-full bg-[#F2EFE9] dark:bg-neutral-800 text-neutral-400 dark:text-neutral-500 border border-neutral-200 dark:border-neutral-700 cursor-not-allowed flex items-center justify-center gap-2.5 shadow-none select-none">
                        <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <span>Sold Out / Out of Stock</span>
                    </button>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 text-center font-medium">
                        This piece is currently sold out. Check back soon or explore our latest LOOPZ drops.
                    </p>
                </div>

            <?php endif; ?>

            <!-- Trust Ribbon -->
            <div class="grid grid-cols-3 gap-2.5 pt-6 mt-6 border-t border-neutral-100 dark:border-neutral-800 text-center">
                <div class="p-3 sm:p-3.5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                    <span class="text-xs font-black text-[#111111] dark:text-white block uppercase tracking-wider">Original LOOPZ</span>
                    <span class="text-[10px] text-neutral-400 block mt-0.5">100% Quality Checked</span>
                </div>
                <div class="p-3 sm:p-3.5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                    <span class="text-xs font-black text-[#111111] dark:text-white block uppercase tracking-wider">Fast Delivery</span>
                    <span class="text-[10px] text-neutral-400 block mt-0.5">24–48 Hr Dispatch</span>
                </div>
                <div class="p-3 sm:p-3.5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                    <span class="text-xs font-black text-[#111111] dark:text-white block uppercase tracking-wider">7-Day Swap</span>
                    <span class="text-[10px] text-neutral-400 block mt-0.5">Easy Size Exchange</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Metadata -->
    <div class="mt-6 pt-4 border-t border-neutral-100 dark:border-neutral-800 text-xs text-neutral-500 dark:text-neutral-400 space-y-1.5">
        <p><span class="font-black text-neutral-800 dark:text-neutral-200 uppercase tracking-wider text-[10px]">Brand / Label:</span> <a href="/shop?brands[]=<?= (int)($product['brand_id'] ?? 0); ?>" class="text-[#111111] dark:text-neutral-100 font-bold hover:underline"><?= htmlspecialchars($brand_label, ENT_QUOTES, 'UTF-8'); ?></a></p>
        <p><span class="font-black text-neutral-800 dark:text-neutral-200 uppercase tracking-wider text-[10px]">SKU:</span> <span class="font-mono text-neutral-700 dark:text-neutral-300" id="bottom-sku"><?= htmlspecialchars((string)($product['sku'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span></p>
        <?php if (!empty($categories)): ?>
            <p><span class="font-black text-neutral-800 dark:text-neutral-200 uppercase tracking-wider text-[10px]">Collections:</span>
                <?php foreach ($categories as $index => $cat): ?>
                    <a href="/category/<?= htmlspecialchars((string)$cat['slug'], ENT_QUOTES, 'UTF-8'); ?>" class="text-[#111111] dark:text-white font-bold hover:underline">
                        <?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8'); ?><?= ($index < count($categories) - 1) ? ',' : ''; ?>
                    </a>
                <?php endforeach; ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<!-- ======================================================== -->
<!-- LOOPZ SIZE & FIT CHART POPUP MODAL                       -->
<!-- ======================================================== -->
<div id="size-guide-modal" class="fixed inset-0 z-[99999] bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-3 sm:p-5 transition-opacity duration-300 opacity-0" aria-hidden="true">
    <div class="relative w-full max-w-3xl bg-white dark:bg-[#0c0d10] border border-neutral-200 dark:border-neutral-800 rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh] transform transition-transform duration-300 scale-95" id="size-guide-box">

        <!-- Modal Top Bar -->
        <div class="p-4 sm:p-5 border-b border-neutral-100 dark:border-neutral-800 flex items-center justify-between shrink-0 bg-[#FAF8F5] dark:bg-neutral-900/70">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#111111] dark:bg-white"></span>
                <div>
                    <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white leading-tight">
                        LOOPZ Size &amp; Fit Guide
                    </h3>
                    <span class="text-[10px] text-neutral-500 font-medium">Garment measurements &amp; sizing specs</span>
                </div>
            </div>
            <button type="button" onclick="closeSizeGuideModal()" class="p-2 text-neutral-400 hover:text-[#111111] dark:hover:text-white hover:bg-black/5 dark:hover:bg-neutral-800 rounded-full transition cursor-pointer" aria-label="Close size guide">
                <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Modal Body (Image or Clear Sizing Fallback) -->
        <div class="p-4 sm:p-6 overflow-y-auto custom-scrollbar flex-1 flex flex-col items-center justify-center bg-[#FAF8F5]/60 dark:bg-neutral-950">
            <?php if (!empty($size_chart_img)): ?>
                <div class="w-full flex items-center justify-center">
                    <img
                        src="<?= $size_chart_img; ?>"
                        alt="Size Chart - <?= htmlspecialchars((string)($product['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full h-auto max-h-[70vh] object-contain rounded-2xl border border-neutral-200/80 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm"
                        loading="lazy"
                    >
                </div>
            <?php else: ?>
                <div class="text-center py-10 px-4 max-w-md my-auto">
                    <div class="w-14 h-14 rounded-2xl bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-neutral-300 flex items-center justify-center mx-auto mb-3.5 border border-neutral-200/80 dark:border-neutral-700 shadow-2xs">
                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/></svg>
                    </div>
                    <h4 class="text-sm font-black uppercase tracking-wider text-[#111111] dark:text-white mb-1.5">LOOPZ Standard Sizing</h4>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed font-normal mb-5">
                        Our pieces are cut true to standard LOOPZ sizing. Size down one size if you prefer a closer regular fit on oversized drops, or view our full measurement charts.
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2.5">
                        <a href="/about#size-guide" class="inline-flex items-center gap-1.5 bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] px-5 py-2.5 rounded-full text-xs font-black uppercase tracking-wider transition hover:opacity-90">
                            <span>Full Size Charts</span>
                            <span>&rarr;</span>
                        </a>
                        <button type="button" onclick="closeSizeGuideModal(); orderViaWhatsApp();" class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-full text-xs font-bold uppercase tracking-wider transition cursor-pointer shadow-sm">
                            <span>Ask on WhatsApp</span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Modal Bottom Bar -->
        <div class="p-3.5 sm:p-4 border-t border-neutral-100 dark:border-neutral-800 flex items-center justify-between shrink-0 bg-white dark:bg-[#0c0d10] text-[10px] sm:text-xs text-neutral-400">
            <span>Measurements in inches unless specified.</span>
            <button type="button" onclick="closeSizeGuideModal()" class="px-5 py-2 bg-[#F2EFE9] dark:bg-neutral-800 hover:bg-[#111111] hover:text-white dark:hover:bg-neutral-700 text-[#111111] dark:text-neutral-200 rounded-full font-bold uppercase tracking-wider transition cursor-pointer">
                Close
            </button>
        </div>

    </div>
</div>

<!-- ========================================== -->
<!-- PROTECTED VARIATIONS & COUNTDOWN JS        -->
<!-- ========================================== -->
<script>
    const isVariableProduct      = <?= $product_type === 'variable' ? 'true' : 'false'; ?>;
    const isAffiliateProduct     = <?= $is_affiliate ? 'true' : 'false'; ?>;
    const preordersSystemEnabled = <?= $preorders_system_enabled ? 'true' : 'false'; ?>;
    const productVariations      = <?= json_encode($product_variations, JSON_UNESCAPED_UNICODE) ?: '[]'; ?>;
    const productBaseTitle       = <?= json_encode($product['name'] ?? '', JSON_UNESCAPED_UNICODE) ?: '""'; ?>;

    // Size Guide Modal Open/Close Logic
    window.openSizeGuideModal = function() {
        const modal = document.getElementById('size-guide-modal');
        const box   = document.getElementById('size-guide-box');
        if (!modal) return;

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
            if (box) {
                box.classList.remove('scale-95');
                box.classList.add('scale-100');
            }
        });
    };

    window.closeSizeGuideModal = function() {
        const modal = document.getElementById('size-guide-modal');
        const box   = document.getElementById('size-guide-box');
        if (!modal || modal.classList.contains('hidden')) return;

        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        if (box) {
            box.classList.remove('scale-100');
            box.classList.add('scale-95');
        }

        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }, 250);
    };

    document.getElementById('size-guide-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeSizeGuideModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeSizeGuideModal();
        }
    });

    // Countdown Timer Init
    <?php if ($show_sale_countdown && !empty($sale_end_iso)): ?>
    (function initSaleCountdown() {
        const targetDate   = new Date("<?= $sale_end_iso; ?>").getTime();
        const countdownBox = document.getElementById('sale-countdown-box');
        const elDays       = document.getElementById('cd-days');
        const elHours      = document.getElementById('cd-hours');
        const elMins       = document.getElementById('cd-mins');
        const elSecs       = document.getElementById('cd-secs');

        function updateCountdown() {
            const now  = new Date().getTime();
            const diff = targetDate - now;

            if (diff <= 0) {
                if (countdownBox) countdownBox.classList.add('hidden');
                clearInterval(cdInterval);
                return;
            }

            const days  = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const mins  = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const secs  = Math.floor((diff % (1000 * 60)) / 1000);

            if (elDays) elDays.innerText   = String(days).padStart(2, '0');
            if (elHours) elHours.innerText = String(hours).padStart(2, '0');
            if (elMins) elMins.innerText   = String(mins).padStart(2, '0');
            if (elSecs) elSecs.innerText   = String(secs).padStart(2, '0');
        }

        updateCountdown();
        const cdInterval = setInterval(updateCountdown, 1000);
    })();
    <?php endif; ?>

    function changeQty(delta) {
        const input = document.getElementById('qty-input');
        if (!input) return;
        let val = parseInt(input.value) || 1;
        let min = parseInt(input.getAttribute('min')) || 1;
        let max = parseInt(input.getAttribute('max')) || 999;
        val += delta;
        if (val >= min && val <= max) {
            input.value = val;
        }
    }

    // Exact Variation Matcher: Maps chosen radio terms to product_variations.variation_name
    function findMatchingVariation(selectedTerms) {
        if (!selectedTerms.length || !productVariations.length) return null;

        const escapeRegex = (s) => s.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');

        // 1. Single Attribute Exact Match
        if (selectedTerms.length === 1) {
            const single = productVariations.find(v => (v.variation_name || '').trim().toLowerCase() === selectedTerms[0].toLowerCase());
            if (single) return single;
        }

        // 2. Direct Joined Formats (e.g. "Black - M", "Black / M", "Black M")
        const joinedHyphen = selectedTerms.join(' - ').toLowerCase();
        const joinedSlash  = selectedTerms.join(' / ').toLowerCase();
        const joinedSpace  = selectedTerms.join(' ').toLowerCase();

        let matched = productVariations.find(v => {
            const vn = (v.variation_name || '').trim().toLowerCase();
            return vn === joinedHyphen || vn === joinedSlash || vn === joinedSpace;
        });
        if (matched) return matched;

        // 3. Reversed Joined Formats (e.g. "M - Black")
        const revHyphen = [...selectedTerms].reverse().join(' - ').toLowerCase();
        const revSlash  = [...selectedTerms].reverse().join(' / ').toLowerCase();
        matched = productVariations.find(v => {
            const vn = (v.variation_name || '').trim().toLowerCase();
            return vn === revHyphen || vn === revSlash;
        });
        if (matched) return matched;

        // 4. Strict Word Boundary Match for Compound Names
        return productVariations.find(v => {
            const vn = (v.variation_name || '').toLowerCase();
            return selectedTerms.every(term => {
                const rx = new RegExp('(?:^|[\\s\\-\\/,|:;])' + escapeRegex(term) + '(?:$|[\\s\\-\\/,|:;])', 'i');
                return rx.test(vn);
            });
        });
    }

    // Evaluate Variation Selection & Update Pricing / Stock / BNPL Installments / Pre-Order State
    function evaluateVariationSelection() {
        if (!isVariableProduct || !productVariations.length) return;

        const checkedRadios     = document.querySelectorAll('.variation-selector:checked');
        const totalGroups       = new Set(Array.from(document.querySelectorAll('.variation-selector')).map(r => r.name)).size;
        const noticeEl          = document.getElementById('variation-notice');
        const priceContainer    = document.getElementById('price-container');
        const inStockActions    = document.getElementById('in-stock-actions');
        const preorderContainer = document.getElementById('preorder-container');
        const defaultOutOfStock = document.getElementById('default-out-of-stock-container');
        const stockBadge        = document.getElementById('stock-status-display');
        const metaSku           = document.getElementById('meta-sku');
        const bottomSku         = document.getElementById('bottom-sku');
        const preorderVarId     = document.getElementById('preorder_var_id');
        const preorderVarName   = document.getElementById('preorder_var_name');
        const qtyInput          = document.getElementById('qty-input');

        if (checkedRadios.length < totalGroups) {
            document.getElementById('selected_variation_id').value   = '';
            document.getElementById('selected_variation_name').value = '';
            if (preorderVarId) preorderVarId.value                   = '';
            if (preorderVarName) preorderVarName.value               = '';
            return;
        }

        const selectedTerms = Array.from(checkedRadios).map(r => r.value.trim());
        const matched       = findMatchingVariation(selectedTerms);

        if (matched) {
            document.getElementById('selected_variation_id').value   = matched.id;
            document.getElementById('selected_variation_name').value = matched.variation_name;
            if (preorderVarId) preorderVarId.value                   = matched.id;
            if (preorderVarName) preorderVarName.value               = matched.variation_name;
            if (noticeEl) noticeEl.classList.add('hidden');

            // 1. UPDATE PRICING
            const regularPrice = parseFloat(matched.regular_price) || 0;
            const salePrice    = (matched.sale_price !== null && matched.sale_price !== '') ? parseFloat(matched.sale_price) : 0;
            let priceHtml      = '';
            let activePrice    = regularPrice;

            if (salePrice > 0 && salePrice < regularPrice) {
                activePrice    = salePrice;
                const discount = Math.round(((regularPrice - salePrice) / regularPrice) * 100);
                priceHtml = `
                    <span class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111111] dark:text-white tracking-tight">LKR ${salePrice.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 })}</span>
                    <span class="text-sm sm:text-base text-neutral-400 line-through font-bold">LKR ${regularPrice.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 })}</span>
                    <span class="text-[10px] font-black uppercase tracking-wider text-[#FAF8F5] bg-[#111111] dark:bg-[#FAF8F5] dark:text-[#111111] px-2.5 py-0.5 rounded-full ml-auto">Save ${discount}%</span>
                `;
            } else {
                activePrice = regularPrice;
                priceHtml   = `<span class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111111] dark:text-white tracking-tight">LKR ${regularPrice.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 })}</span>`;
            }
            if (priceContainer) priceContainer.innerHTML = priceHtml;

            // 2. DYNAMICALLY RECALCULATE BNPL INSTALLMENTS FOR SELECTED VARIATION
            const kokoPriceEl = document.getElementById('bnpl-koko-price');
            if (kokoPriceEl && activePrice > 0) {
                const kokoFeePct = parseFloat(kokoPriceEl.getAttribute('data-fee-pct') || 0);
                const kokoFeeFix = parseFloat(kokoPriceEl.getAttribute('data-fee-fix') || 0);
                const kokoTotal  = activePrice + (activePrice * (kokoFeePct / 100)) + kokoFeeFix;
                const kokoInst   = Math.ceil(kokoTotal / 3);
                kokoPriceEl.innerText = 'LKR ' + kokoInst.toLocaleString('en-US');
            }

            const payzyPriceEl = document.getElementById('bnpl-payzy-price');
            if (payzyPriceEl && activePrice > 0) {
                const payzyFeePct = parseFloat(payzyPriceEl.getAttribute('data-fee-pct') || 0);
                const payzyFeeFix = parseFloat(payzyPriceEl.getAttribute('data-fee-fix') || 0);
                const payzyTotal  = activePrice + (activePrice * (payzyFeePct / 100)) + payzyFeeFix;
                const payzyInst   = Math.ceil(payzyTotal / 4);
                payzyPriceEl.innerText = 'LKR ' + payzyInst.toLocaleString('en-US');
            }

            // 3. UPDATE SKU
            if (matched.sku) {
                if (metaSku) metaSku.innerText     = matched.sku;
                if (bottomSku) bottomSku.innerText = matched.sku;
            }

            // 4. UPDATE VARIATION IMAGE IF PRESENT
            if (matched.image && matched.image.trim() !== '') {
                const mainImg = document.querySelector('#main-product-image, #product-featured-image, .main-product-img, [data-main-image]');
                if (mainImg) mainImg.src = matched.image;
            }

            // 5. UPDATE STOCK QUANTITY & PRE-ORDER SWITCH LOGIC FOR VARIATIONS
            const hasStockLimit = (matched.stock_quantity !== null && matched.stock_quantity !== undefined && matched.stock_quantity !== '');
            const stockQty      = hasStockLimit ? parseInt(matched.stock_quantity, 10) : 999;
            const isOutOfStock  = !matched.in_stock || (hasStockLimit && stockQty <= 0);

            if (!isOutOfStock) {
                if (stockBadge) {
                    stockBadge.innerHTML = `
                        <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>
                            In Stock ${hasStockLimit ? `(${stockQty} left)` : ''}
                        </span>
                    `;
                }
                if (inStockActions) inStockActions.classList.remove('hidden');
                if (preorderContainer) preorderContainer.classList.add('hidden');
                if (defaultOutOfStock) defaultOutOfStock.classList.add('hidden');

                if (qtyInput) {
                    qtyInput.setAttribute('max', hasStockLimit ? stockQty : 999);
                    if (parseInt(qtyInput.value, 10) > stockQty && hasStockLimit) {
                        qtyInput.value = Math.max(1, stockQty);
                    }
                }
            } else {
                if (stockBadge) {
                    stockBadge.innerHTML = `
                        <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 px-3 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                            Sold Out
                        </span>
                    `;
                }

                if (inStockActions) inStockActions.classList.add('hidden');

                if (preordersSystemEnabled) {
                    if (preorderContainer) preorderContainer.classList.remove('hidden');
                    if (defaultOutOfStock) defaultOutOfStock.classList.add('hidden');
                } else {
                    if (preorderContainer) preorderContainer.classList.add('hidden');
                    if (defaultOutOfStock) defaultOutOfStock.classList.remove('hidden');
                }
            }
        }
    }

    document.querySelectorAll('.variation-selector').forEach(radio => {
        radio.addEventListener('change', evaluateVariationSelection);
    });

    // Clean Button Listener Binding
    const rawAddBtn = document.getElementById('btn-add-to-basket');
    let addBtn      = rawAddBtn;
    if (rawAddBtn) {
        const cleanAddBtn = rawAddBtn.cloneNode(true);
        rawAddBtn.parentNode.replaceChild(cleanAddBtn, rawAddBtn);
        addBtn = cleanAddBtn;
    }

    const rawBuyBtn = document.getElementById('btn-fast-checkout');
    let buyBtn      = rawBuyBtn;
    if (rawBuyBtn) {
        const cleanBuyBtn = rawBuyBtn.cloneNode(true);
        rawBuyBtn.parentNode.replaceChild(cleanBuyBtn, rawBuyBtn);
        buyBtn = cleanBuyBtn;
    }

    let isRequestInProgress = false;

    // Order via WhatsApp
    function orderViaWhatsApp() {
        const noticeEl = document.getElementById('variation-notice');
        const varId    = document.getElementById('selected_variation_id').value;
        const varName  = document.getElementById('selected_variation_name').value;
        const qtyVal   = parseInt(document.getElementById('qty-input')?.value || 1, 10);

        if (isVariableProduct && (!varId || varId === '0')) {
            if (noticeEl) noticeEl.classList.remove('hidden');
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Please Choose Size',
                    text: 'Select your preferred size or option before ordering via WhatsApp.',
                    confirmButtonColor: '#111111',
                    customClass: { popup: 'rounded-2xl' }
                });
            }
            return;
        }

        const waNumber = "<?= htmlspecialchars($whatsapp_num, ENT_QUOTES, 'UTF-8'); ?>";
        let msg = "Hello LOOPZ CLOTHING, I would like to buy this item:\n\n";
        msg += "▪ *Item:* " + productBaseTitle + "\n";
        if (varName) {
            msg += "▪ *Size / Option:* " + varName + "\n";
        }
        msg += "▪ *Quantity:* " + qtyVal + "\n";
        const metaSku = document.getElementById('meta-sku')?.innerText;
        if (metaSku && metaSku !== 'N/A') {
            msg += "▪ *SKU:* " + metaSku + "\n";
        }
        const priceTxt = document.querySelector('#price-container .tracking-tight')?.innerText;
        if (priceTxt) {
            msg += "▪ *Price:* " + priceTxt + "\n";
        }
        msg += "▪ *Product URL:* " + window.location.href;

        const waUrl = "https://wa.me/" + waNumber + "?text=" + encodeURIComponent(msg);
        window.open(waUrl, '_blank');
    }

    function showAddedToBasketModal(title, varName, qty) {
        if (window.Swal) {
            const isDark = document.documentElement.classList.contains('dark');
            Swal.fire({
                html: `
                    <div class="text-center p-3">
                        <div class="w-14 h-14 ${isDark ? 'bg-neutral-900 border-neutral-800 text-white' : 'bg-[#F2EFE9] border-neutral-200 text-[#111111]'} rounded-2xl flex items-center justify-center mx-auto mb-3.5 border shadow-sm">
                            <svg class="w-7 h-7 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <h3 class="text-lg font-black uppercase tracking-tight ${isDark ? 'text-white' : 'text-[#111111]'} mb-1 not-italic">Added to LOOPZ Bag</h3>
                        <p class="text-xs ${isDark ? 'text-neutral-400' : 'text-neutral-600'} mb-2 leading-relaxed font-normal">
                            <span class="font-black ${isDark ? 'text-white' : 'text-[#111111]'}">${qty}</span> &times; <strong class="${isDark ? 'text-white' : 'text-[#111111]'}">${title}</strong>
                        </p>
                        ${varName ? `<div class="mb-4"><span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider ${isDark ? 'bg-neutral-900 text-neutral-300 border-neutral-800' : 'bg-[#FAF8F5] text-[#111111] border-neutral-200'} border">Option: ${varName}</span></div>` : '<div class="mb-4"></div>'}
                        <div class="flex flex-col sm:flex-row gap-2.5 pt-3 border-t ${isDark ? 'border-neutral-800' : 'border-neutral-100'}">
                            <button type="button" onclick="Swal.close()" class="w-full sm:w-1/2 py-3.5 px-4 rounded-full border ${isDark ? 'border-neutral-800 text-neutral-300 hover:bg-neutral-900' : 'border-neutral-300 text-neutral-700 hover:bg-[#FAF8F5]'} text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                                Keep Browsing
                            </button>
                            <a href="/cart" class="w-full sm:w-1/2 py-3.5 px-4 rounded-full ${isDark ? 'bg-[#FAF8F5] text-[#111111] hover:bg-white' : 'bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800'} text-xs font-black uppercase tracking-wider transition shadow-md flex items-center justify-center gap-1.5 cursor-pointer">
                                <span>View Bag</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                `,
                showConfirmButton: false,
                showCancelButton: false,
                background: isDark ? '#09090b' : '#ffffff',
                customClass: {
                    popup: `rounded-3xl border ${isDark ? 'border-neutral-800 shadow-2xl' : 'border-neutral-200 shadow-xl'} max-w-sm sm:max-w-md p-3`
                }
            });
        }
    }

    // Add to Bag AJAX
    addBtn?.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        if (isRequestInProgress) return;

        const noticeEl  = document.getElementById('variation-notice');
        const varId     = document.getElementById('selected_variation_id').value;
        const varName   = document.getElementById('selected_variation_name').value;
        const productId = document.getElementById('p_product_id').value;
        const qtyVal    = parseInt(document.getElementById('qty-input')?.value || 1, 10);

        if (isVariableProduct && (!varId || varId === '0')) {
            if (noticeEl) noticeEl.classList.remove('hidden');
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Please Choose Size',
                    text: 'Select your preferred size or option before adding to bag.',
                    confirmButtonColor: '#111111',
                    customClass: { popup: 'rounded-2xl' }
                });
            }
            return;
        }

        isRequestInProgress = true;
        const btn           = this;
        const btnText       = btn.querySelector('.btn-text');
        const btnLoading    = btn.querySelector('.btn-loading');

        btnText?.classList.add('hidden');
        btnLoading?.classList.remove('hidden');
        btnLoading?.classList.add('inline-flex');
        btn.disabled = true;

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', productId);
        formData.append('variation_id', varId);
        formData.append('quantity', qtyVal);

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.text())
        .then(text => {
            let data = null;
            try {
                data = JSON.parse(text);
            } catch (err) {
                data = { status: 'success', message: 'Piece added to your LOOPZ bag!' };
            }

            btnText?.classList.remove('hidden');
            btnLoading?.classList.add('hidden');
            btnLoading?.classList.remove('inline-flex');
            btn.disabled        = false;
            isRequestInProgress = false;

            if (data.status === 'success') {
                if (data.cart_count !== undefined) {
                    document.querySelectorAll('.cart-count, #cart-counter, [data-cart-count], #cart-badge-mobile, #cart-badge-desktop').forEach(badge => {
                        badge.innerText = data.cart_count;
                        badge.classList.remove('hidden');
                        badge.classList.add('flex');
                    });
                }
                document.dispatchEvent(new CustomEvent('cartUpdated', { detail: { quantity: qtyVal } }));
                showAddedToBasketModal(productBaseTitle, varName, qtyVal);
            } else {
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Notice', text: data.message || 'Could not add piece to shopping bag.', confirmButtonColor: '#111111' });
                }
            }
        })
        .catch(() => {
            btnText?.classList.remove('hidden');
            btnLoading?.classList.add('hidden');
            btnLoading?.classList.remove('inline-flex');
            btn.disabled        = false;
            isRequestInProgress = false;
        });
    });

    // Fast Checkout AJAX
    buyBtn?.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        if (isRequestInProgress) return;

        const noticeEl  = document.getElementById('variation-notice');
        const varId     = document.getElementById('selected_variation_id').value;
        const productId = document.getElementById('p_product_id').value;
        const qtyVal    = parseInt(document.getElementById('qty-input')?.value || 1, 10);

        if (isVariableProduct && (!varId || varId === '0')) {
            if (noticeEl) noticeEl.classList.remove('hidden');
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Please Choose Size',
                    text: 'Select your preferred size or option before fast checkout.',
                    confirmButtonColor: '#111111',
                    customClass: { popup: 'rounded-2xl' }
                });
            }
            return;
        }

        isRequestInProgress = true;
        const btn           = this;
        const btnText       = btn.querySelector('.btn-text');
        const btnLoading    = btn.querySelector('.btn-loading');

        btnText?.classList.add('hidden');
        btnLoading?.classList.remove('hidden');
        btnLoading?.classList.add('inline-flex');
        btn.disabled = true;

        const formData = new FormData();
        formData.append('action', 'buy_now');
        formData.append('product_id', productId);
        formData.append('variation_id', varId);
        formData.append('quantity', qtyVal);

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                window.location.href = '/checkout';
            }
        })
        .catch(() => {
            window.location.href = '/checkout';
        });
    });

    // Auto-select single option
    document.addEventListener('DOMContentLoaded', () => {
        if (isVariableProduct) {
            const groups = new Set(Array.from(document.querySelectorAll('.variation-selector')).map(r => r.name));
            groups.forEach(groupName => {
                const radios = document.querySelectorAll(`input[name="${groupName}"]`);
                if (radios.length === 1) {
                    radios[0].checked = true;
                }
            });
            evaluateVariationSelection();
        }
    });

    // Pre-order / Restock Request Submission
    const preorderForm = document.getElementById('product-preorder-form');
    preorderForm?.addEventListener('submit', function(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('preorder-submit-btn');
        const msgBox    = document.getElementById('preorder-msg');
        const formData  = new FormData(this);
        formData.append('action', 'preorder_request');

        if (submitBtn) {
            submitBtn.disabled  = true;
            submitBtn.innerHTML = '<span>Submitting Request...</span>';
        }

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json().catch(() => ({ status: 'success', message: 'Restock notification request logged successfully!' })))
        .then(data => {
            if (msgBox) {
                msgBox.classList.remove('hidden', 'bg-rose-100', 'text-rose-800', 'bg-emerald-100', 'text-emerald-800');
                if (data.status === 'success') {
                    msgBox.classList.add('bg-emerald-100', 'text-emerald-800');
                    msgBox.innerText = data.message || 'Thank you! We will notify you once restocked.';
                    preorderForm.reset();
                } else {
                    msgBox.classList.add('bg-rose-100', 'text-rose-800');
                    msgBox.innerText = data.message || 'Could not submit request. Please try again.';
                }
            }
            if (submitBtn) {
                submitBtn.disabled  = false;
                submitBtn.innerHTML = '<span>Notify Me on Restock &rarr;</span>';
            }
        })
        .catch(() => {
            if (submitBtn) {
                submitBtn.disabled  = false;
                submitBtn.innerHTML = '<span>Notify Me on Restock &rarr;</span>';
            }
        });
    });
</script>