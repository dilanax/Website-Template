<?php
// Ensure $p is a valid array
$p = (isset($p) && is_array($p)) ? $p : [];

// 1. Strict variable initialization
$productType  = $p['type'] ?? 'simple';
$productId    = (int)($p['id'] ?? 0);
$regularPrice = (isset($p['regular_price']) && is_numeric($p['regular_price'])) ? (float)$p['regular_price'] : 0.0;
$salePrice    = (isset($p['sale_price']) && is_numeric($p['sale_price']) && (float)$p['sale_price'] > 0) ? (float)$p['sale_price'] : 0.0;
$isOutOfStock = (($p['stock_status'] ?? '') === 'outofstock');
$isAffiliate  = ($productType === 'affiliate');

// Parent sale active check
$today = date('Y-m-d');
$parentSaleActive = true;
if (!empty($p['sale_price_dates_from']) && $today < $p['sale_price_dates_from']) {
    $parentSaleActive = false;
}
if (!empty($p['sale_price_dates_to']) && $today > $p['sale_price_dates_to']) {
    $parentSaleActive = false;
}

// 2. Variable Product Pricing & Stock Resolution
$minVarPrice = 0.0;
$maxVarPrice = 0.0;
$discountPct = 0;
$isOnSale    = false;

if ($productType === 'variable') {
    if (isset($p['min_price']) && is_numeric($p['min_price']) && (float)$p['min_price'] > 0) {
        $minVarPrice = (float)$p['min_price'];
        $maxVarPrice = (isset($p['max_price']) && is_numeric($p['max_price'])) ? (float)$p['max_price'] : $minVarPrice;
    }

    if ($minVarPrice <= 0 && isset($pdo) && $pdo instanceof PDO && $productId > 0) {
        static $card_var_cache = [];
        if (!isset($card_var_cache[$productId])) {
            try {
                $vp_stmt = $pdo->prepare("SELECT regular_price, sale_price, stock_quantity FROM product_variations WHERE product_id = ?");
                $vp_stmt->execute([$productId]);
                $card_var_cache[$productId] = $vp_stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                $card_var_cache[$productId] = [];
            }
        }

        $varPrices    = [];
        $varDiscounts = [];
        $hasAnyStock  = false;

        foreach ($card_var_cache[$productId] as $vr) {
            $reg  = (float)($vr['regular_price'] ?? 0);
            $sale = ($vr['sale_price'] !== null && $vr['sale_price'] !== '' && (float)$vr['sale_price'] > 0 && $parentSaleActive) ? (float)$vr['sale_price'] : null;
            $eff  = ($sale !== null && $sale > 0 && $sale < $reg) ? $sale : $reg;

            if ($eff > 0) {
                $varPrices[] = $eff;
            }
            if ($sale !== null && $sale > 0 && $sale < $reg && $reg > 0) {
                $varDiscounts[] = round((($reg - $sale) / $reg) * 100);
            }

            $vQty = $vr['stock_quantity'];
            if ($vQty === null || $vQty === '' || (int)$vQty > 0) {
                $hasAnyStock = true;
            }
        }

        if (!empty($varPrices)) {
            $minVarPrice = min($varPrices);
            $maxVarPrice = max($varPrices);
        }

        if (!empty($card_var_cache[$productId])) {
            $isOutOfStock = !$hasAnyStock;
        }

        if (!empty($varDiscounts)) {
            $isOnSale    = true;
            $discountPct = (int)max($varDiscounts);
        }
    }

    if ($minVarPrice <= 0 && $regularPrice > 0) {
        $minVarPrice = $regularPrice;
        $maxVarPrice = $regularPrice;
    }
} else {
    // Simple & Affiliate Product Logic
    $isOnSale = ($salePrice > 0 && $parentSaleActive && ($regularPrice <= 0 || $salePrice < $regularPrice));
    if ($isOnSale && $regularPrice > 0 && $salePrice < $regularPrice) {
        $discountPct = (int)round((($regularPrice - $salePrice) / $regularPrice) * 100);
    }
    if (!$isAffiliate && !empty($p['manage_stock']) && (int)$p['manage_stock'] === 1 && (int)($p['stock_quantity'] ?? 0) <= 0) {
        $isOutOfStock = true;
    }
}

// 3. Static Cached Fetch for Active BNPL Gateways (Koko & Payzy only)
static $bnpl_gateways = null;
if ($bnpl_gateways === null) {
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
}

// Base price for installment calculation
$basePrice = 0.0;
if ($productType === 'variable') {
    $basePrice = ($minVarPrice > 0) ? $minVarPrice : $regularPrice;
} else {
    $basePrice = ($isOnSale && $salePrice > 0) ? $salePrice : $regularPrice;
}

// 4. Product Meta
$imageSrc    = !empty($p['main_image']) ? '/' . ltrim(htmlspecialchars($p['main_image']), '/') : '/assets/images/placeholder-apparel.jpg';
$brandName   = !empty($p['brand_name']) ? htmlspecialchars($p['brand_name']) : 'LOOPZ CLOTHING';
$productName = htmlspecialchars($p['name'] ?? 'Everyday Essential');
$productSlug = htmlspecialchars($p['slug'] ?? '');
$productUrl  = "/product/" . $productSlug;
?>

<!-- ==================== LOOPZ CLOTHING MODERN HOVER APPAREL CARD ==================== -->
<div class="group relative flex flex-col h-full bg-white dark:bg-[#111114] border border-neutral-200/80 dark:border-neutral-800/90 rounded-2xl overflow-hidden transition-all duration-300 hover:border-[#111111]/40 dark:hover:border-neutral-600 hover:shadow-[0_18px_40px_-15px_rgba(0,0,0,0.14)]">

    <!-- 1. Flush 3:4 Editorial Image Stage -->
    <div class="relative w-full aspect-[3/4] bg-[#F2EFE9] dark:bg-neutral-900 overflow-hidden shrink-0">

        <!-- Status Badges (Top Left) -->
        <div class="absolute top-2.5 left-2.5 z-10 flex flex-col gap-1.5 items-start pointer-events-none">
            <?php if ($isAffiliate): ?>
                <span class="inline-flex items-center bg-[#111111]/85 text-[#FAF8F5] border border-white/15 text-[8.5px] font-black uppercase tracking-[0.18em] px-2.5 py-1 rounded-full backdrop-blur-md">
                    Partner
                </span>
            <?php endif; ?>
            <?php if ($isOnSale && $discountPct > 0): ?>
                <span class="inline-flex items-center bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] text-[9px] font-black uppercase tracking-[0.16em] px-2.5 py-1 rounded-full shadow-md">
                    -<?= $discountPct; ?>%
                </span>
            <?php endif; ?>
            <?php if ($isOutOfStock && !$isAffiliate): ?>
                <span class="bg-neutral-900/90 text-neutral-300 text-[8.5px] font-bold uppercase tracking-[0.18em] px-2.5 py-1 rounded-full backdrop-blur-md border border-white/10">
                    Sold Out
                </span>
            <?php endif; ?>
        </div>

        <!-- Wishlist Button (Top Right — Fades in on Desktop Hover) -->
        <button
            type="button"
            class="absolute top-2.5 right-2.5 z-20 w-8 h-8 rounded-full bg-white/90 dark:bg-black/80 text-neutral-600 dark:text-neutral-300 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black border border-neutral-200/70 dark:border-neutral-800 flex items-center justify-center transition-all duration-200 backdrop-blur-md md:opacity-0 md:group-hover:opacity-100 hover:scale-105 active:scale-95 shadow-sm cursor-pointer"
            title="Save to Wishlist"
            aria-label="Save to Wishlist"
        >
            <svg class="w-3.5 h-3.5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
        </button>

        <!-- Product Image Link -->
        <a href="<?= $productUrl; ?>" draggable="false" class="block w-full h-full">
            <img
                src="<?= $imageSrc; ?>"
                alt="<?= $productName; ?>"
                draggable="false"
                class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-105 <?= ($isOutOfStock && !$isAffiliate) ? 'opacity-65 grayscale-[30%]' : ''; ?>"
                loading="lazy"
                onerror="this.onerror=null; this.src='/assets/images/placeholder-apparel.jpg';"
            >
            <!-- Subtle Bottom Vignette on Hover for Crisp Button Contrast -->
            <div class="hidden md:block absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-black/45 via-black/10 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
        </a>

        <!-- ================================================================= -->
        <!-- A. DESKTOP HOVER SLIDE-UP QUICK ACTION PILL                       -->
        <!-- ================================================================= -->
        <div class="hidden md:block absolute inset-x-3 bottom-3 z-20 transition-all duration-300 ease-out opacity-0 translate-y-3 pointer-events-none group-hover:opacity-100 group-hover:translate-y-0 group-hover:pointer-events-auto has-[.is-loading]:opacity-100 has-[.is-loading]:translate-y-0 has-[.is-success]:opacity-100 has-[.is-success]:translate-y-0">

            <?php if ($productType === 'variable'): ?>
                <?php if ($isOutOfStock): ?>
                    <div class="w-full h-10 px-4 rounded-full bg-neutral-900/90 text-neutral-400 backdrop-blur-md border border-white/10 text-[10px] font-black uppercase tracking-[0.2em] flex items-center justify-center cursor-not-allowed">
                        Sold Out
                    </div>
                <?php else: ?>
                    <a
                        href="<?= $productUrl; ?>"
                        draggable="false"
                        class="w-full h-10 px-4 rounded-full bg-[#111111]/95 hover:bg-black text-[#FAF8F5] dark:bg-[#FAF8F5]/95 dark:hover:bg-white dark:text-[#111111] backdrop-blur-md border border-white/15 dark:border-black/10 shadow-xl text-[10px] font-black uppercase tracking-[0.18em] flex items-center justify-center gap-2 transition-all active:scale-95"
                    >
                        <span>Select Size</span>
                        <svg class="w-3.5 h-3.5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </a>
                <?php endif; ?>

            <?php elseif ($isAffiliate): ?>
                <a
                    href="<?= $productUrl; ?>"
                    draggable="false"
                    class="w-full h-10 px-4 rounded-full bg-[#111111]/95 hover:bg-black text-[#FAF8F5] dark:bg-[#FAF8F5]/95 dark:hover:bg-white dark:text-[#111111] backdrop-blur-md border border-white/15 shadow-xl text-[10px] font-black uppercase tracking-[0.18em] flex items-center justify-center gap-1.5 transition-all active:scale-95"
                >
                    <span>View Item</span>
                    <svg class="w-3.5 h-3.5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                </a>

            <?php else: ?>
                <?php if (!$isOutOfStock): ?>
                    <button
                        type="button"
                        onclick="quickAddToCart(this, <?= $productId; ?>)"
                        class="group/btn w-full h-10 px-4 rounded-full bg-[#111111]/95 hover:bg-black text-[#FAF8F5] dark:bg-[#FAF8F5]/95 dark:hover:bg-white dark:text-[#111111] backdrop-blur-md border border-white/15 dark:border-black/10 shadow-xl text-[10px] font-black uppercase tracking-[0.18em] flex items-center justify-center gap-2 transition-all active:scale-95 cursor-pointer"
                        title="Add to Shopping Bag"
                    >
                        <span class="flex items-center justify-center gap-1.5 group-[.is-loading]/btn:hidden group-[.is-success]/btn:hidden">
                            <svg class="w-3.5 h-3.5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/></svg>
                            <span>Add to Bag</span>
                        </span>
                        <span class="hidden group-[.is-loading]/btn:flex items-center justify-center gap-1.5">
                            <svg class="animate-spin w-3.5 h-3.5 text-current" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>Adding...</span>
                        </span>
                        <span class="hidden group-[.is-success]/btn:flex items-center gap-1 text-emerald-400 dark:text-emerald-700 font-black">
                            &check; Added
                        </span>
                    </button>
                <?php else: ?>
                    <div class="w-full h-10 px-4 rounded-full bg-neutral-900/90 text-neutral-400 backdrop-blur-md border border-white/10 text-[10px] font-black uppercase tracking-[0.2em] flex items-center justify-center cursor-not-allowed">
                        Sold Out
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </div>

        <!-- ================================================================= -->
        <!-- B. MOBILE TOUCH QUICK-ACTION ICON BUTTON (ALWAYS ACCESSIBLE)      -->
        <!-- ================================================================= -->
        <?php if (!$isOutOfStock || $isAffiliate): ?>
            <div class="md:hidden absolute bottom-2.5 right-2.5 z-20">
                <?php if ($productType === 'variable' || $isAffiliate): ?>
                    <a
                        href="<?= $productUrl; ?>"
                        draggable="false"
                        class="w-9 h-9 rounded-full bg-[#111111]/90 text-[#FAF8F5] dark:bg-[#FAF8F5]/95 dark:text-[#111111] backdrop-blur-md border border-white/15 shadow-lg flex items-center justify-center active:scale-90 transition"
                        aria-label="Select Options"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    </a>
                <?php else: ?>
                    <button
                        type="button"
                        onclick="quickAddToCart(this, <?= $productId; ?>)"
                        class="group/mob w-9 h-9 rounded-full bg-[#111111]/90 text-[#FAF8F5] dark:bg-[#FAF8F5]/95 dark:text-[#111111] backdrop-blur-md border border-white/15 shadow-lg flex items-center justify-center active:scale-90 transition cursor-pointer"
                        aria-label="Quick Add to Bag"
                    >
                        <svg class="w-4 h-4 stroke-[2] group-[.is-loading]/mob:hidden group-[.is-success]/mob:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/></svg>
                        <svg class="hidden group-[.is-loading]/mob:block animate-spin w-3.5 h-3.5 text-current" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <span class="hidden group-[.is-success]/mob:block text-xs font-black text-emerald-400 dark:text-emerald-700">&check;</span>
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- 2. Clean Editorial Typography & Pricing Body -->
    <div class="flex flex-col flex-1 justify-between p-3.5 sm:p-4 bg-white dark:bg-[#111114]">

        <div class="space-y-1">
            <!-- Brand / Label Tag -->
            <div class="flex items-center justify-between gap-2">
                <span class="text-[8.5px] sm:text-[9px] font-black uppercase tracking-[0.22em] text-neutral-400 dark:text-neutral-500 truncate">
                    <?= $brandName; ?>
                </span>
                <?php if (!$isOutOfStock): ?>
                    <span class="inline-block w-1.5 h-1.5 rounded-full <?= $isAffiliate ? 'bg-sky-500' : 'bg-emerald-500'; ?> shrink-0" title="In Stock"></span>
                <?php endif; ?>
            </div>

            <!-- Product Title -->
            <h3 class="leading-snug">
                <a href="<?= $productUrl; ?>" draggable="false" class="font-bold text-[#111111] dark:text-neutral-100 text-xs sm:text-sm hover:opacity-70 line-clamp-1 transition-opacity tracking-tight">
                    <?= $productName; ?>
                </a>
            </h3>

            <!-- Price Display (Variable Range vs Simple Price) -->
            <div class="flex items-baseline gap-1.5 flex-wrap pt-0.5">
                <?php if ($productType === 'variable'): ?>
                    <?php if ($minVarPrice > 0): ?>
                        <?php if ($minVarPrice === $maxVarPrice): ?>
                            <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white tracking-tight">
                                LKR <?= number_format($minVarPrice, 0); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white tracking-tight">
                                LKR <?= number_format($minVarPrice, 0); ?> – <?= number_format($maxVarPrice, 0); ?>
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-[10px] sm:text-xs font-bold text-neutral-400 uppercase tracking-wider">
                            Select Options
                        </span>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($isOnSale): ?>
                        <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white tracking-tight">
                            LKR <?= number_format($salePrice, 0); ?>
                        </span>
                        <span class="text-[10px] sm:text-xs font-semibold text-neutral-400 line-through">
                            LKR <?= number_format($regularPrice, 0); ?>
                        </span>
                    <?php else: ?>
                        <span class="text-xs sm:text-sm font-black text-[#111111] dark:text-white tracking-tight">
                            LKR <?= number_format($regularPrice, 0); ?>
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. Dynamic Installment Pricing (Koko in 3 & Payzy in 4) -->
        <?php if (!empty($bnpl_gateways) && $basePrice > 0): ?>
            <div class="pt-2.5 space-y-1.5 border-t border-neutral-100 dark:border-neutral-800/80 mt-2.5">

                <!-- Koko Installment Breakdown (3 Installments) -->
                <?php if (isset($bnpl_gateways['koko'])):
                    $kokoGw     = $bnpl_gateways['koko'];
                    $kokoFeePct = (float)($kokoGw['handling_fee_percentage'] ?? 0);
                    $kokoFeeFix = (float)($kokoGw['handling_fee_fixed'] ?? 0);
                    $kokoHasFee = (!empty($kokoGw['enable_handling_fee']) || $kokoFeePct > 0 || $kokoFeeFix > 0);
                    $kokoTotal  = $kokoHasFee ? ($basePrice + ($basePrice * ($kokoFeePct / 100)) + $kokoFeeFix) : $basePrice;
                    $kokoInst   = ceil($kokoTotal / 3);
                ?>
                    <div class="flex items-center gap-1.5 text-[9px] sm:text-[9.5px] text-neutral-500 dark:text-neutral-400 font-medium">
                        <span class="truncate">
                            <?= ($productType === 'variable' && $minVarPrice !== $maxVarPrice) ? 'From' : 'Or'; ?> 3 &times; <strong class="font-bold text-[#111111] dark:text-white font-mono">LKR <?= number_format($kokoInst, 0); ?></strong> with
                        </span>
                        <span class="inline-flex items-center px-1.5 py-0.5 bg-[#111111] rounded border border-neutral-800 shrink-0">
                            <img src="https://bizadvisor.lk/paymentIcons/koko.png" alt="Koko" class="h-2.5 w-auto max-w-[40px] object-contain" loading="lazy">
                        </span>
                    </div>
                <?php endif; ?>

                <!-- Payzy Installment Breakdown (4 Installments) -->
                <?php if (isset($bnpl_gateways['payzy'])):
                    $payzyGw     = $bnpl_gateways['payzy'];
                    $payzyFeePct = (float)($payzyGw['handling_fee_percentage'] ?? 0);
                    $payzyFeeFix = (float)($payzyGw['handling_fee_fixed'] ?? 0);
                    $payzyHasFee = (!empty($payzyGw['enable_handling_fee']) || $payzyFeePct > 0 || $payzyFeeFix > 0);
                    $payzyTotal  = $payzyHasFee ? ($basePrice + ($basePrice * ($payzyFeePct / 100)) + $payzyFeeFix) : $basePrice;
                    $payzyInst   = ceil($payzyTotal / 4);
                ?>
                    <div class="flex items-center gap-1.5 text-[9px] sm:text-[9.5px] text-neutral-500 dark:text-neutral-400 font-medium">
                        <span class="truncate">
                            <?= ($productType === 'variable' && $minVarPrice !== $maxVarPrice) ? 'From' : 'Or'; ?> 4 &times; <strong class="font-bold text-[#111111] dark:text-white font-mono">LKR <?= number_format($payzyInst, 0); ?></strong> with
                        </span>
                        <span class="inline-flex items-center px-1.5 py-0.5 bg-white rounded border border-neutral-200 dark:border-neutral-700 shrink-0">
                            <img src="https://payzy.lk/images/logoWordDark.png" alt="Payzy" class="h-2.5 w-auto max-w-[44px] object-contain" loading="lazy">
                        </span>
                    </div>
                <?php endif; ?>

            </div>
        <?php endif; ?>

    </div>

</div>

<?php
if (!defined('QUICK_CART_SCRIPT_LOADED')):
define('QUICK_CART_SCRIPT_LOADED', true);
?>
<script>
    function triggerUniversalToast(message = 'Piece added to your shopping bag!') {
        let toast = document.getElementById('toast-container');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'toast-container';
            toast.className = 'fixed top-24 right-5 z-[9999] transform translate-x-full transition-all duration-300 opacity-0 pointer-events-none';
            toast.innerHTML = `
                <div class="bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] shadow-2xl p-4 flex items-center gap-3.5 min-w-[280px] max-w-sm rounded-2xl border border-neutral-800 dark:border-neutral-200 pointer-events-auto">
                    <div class="w-8 h-8 rounded-full bg-white/10 dark:bg-black/10 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs font-black uppercase tracking-wider">LOOPZ Bag</h4>
                        <p id="toast-msg" class="text-xs opacity-80 truncate mt-0.5 font-medium">${message}</p>
                    </div>
                    <a href="/cart" class="text-[11px] font-black uppercase tracking-wider underline shrink-0 hover:opacity-75">View Bag</a>
                </div>
            `;
            document.body.appendChild(toast);
        } else {
            const msgEl = toast.querySelector('#toast-msg');
            if (msgEl) msgEl.innerText = message;
        }

        toast.classList.remove('translate-x-full', 'opacity-0', 'pointer-events-none');
        toast.classList.add('translate-x-0', 'opacity-100');

        if (window.cardToastTimer) clearTimeout(window.cardToastTimer);
        window.cardToastTimer = setTimeout(() => {
            toast.classList.remove('translate-x-0', 'opacity-100');
            toast.classList.add('translate-x-full', 'opacity-0', 'pointer-events-none');
        }, 2800);
    }

    function quickAddToCart(btn, productId) {
        if (!btn || btn.classList.contains('is-loading')) return;

        btn.classList.add('is-loading');
        btn.disabled = true;

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', productId);
        formData.append('quantity', 1);
        formData.append('variation_id', 0);

        fetch('/ajax_cart', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(async response => {
            const textResponse = await response.text();
            try {
                const data = JSON.parse(textResponse);
                if (response.ok && data.status === 'success') {
                    return data;
                } else {
                    throw new Error(data.message || 'Server error occurred.');
                }
            } catch (e) {
                throw new Error("Invalid response format.");
            }
        })
        .then(data => {
            btn.classList.remove('is-loading');
            btn.classList.add('is-success');

            const alertMsg = data.message || 'Piece added to your LOOPZ bag!';

            document.dispatchEvent(new CustomEvent('cartUpdated', {
                detail: {
                    quantity: 1,
                    message: alertMsg
                }
            }));

            triggerUniversalToast(alertMsg);

            setTimeout(() => {
                btn.classList.remove('is-success');
                btn.disabled = false;
            }, 1800);
        })
        .catch(error => {
            console.error('Cart Error:', error);
            btn.classList.remove('is-loading');
            btn.disabled = false;
            alert('Failed to add item to bag. Please try again.');
        });
    }
</script>
<?php endif; ?>