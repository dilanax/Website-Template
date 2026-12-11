<?php
// Ensure $p is a valid array
$p = (isset($p) && is_array($p)) ? $p : [];

$regularPrice = (isset($p['regular_price']) && is_numeric($p['regular_price'])) ? (float)$p['regular_price'] : 0.0;
$salePrice    = (isset($p['sale_price']) && is_numeric($p['sale_price']) && (float)$p['sale_price'] > 0) ? (float)$p['sale_price'] : 0.0;
$isOnSale     = ($salePrice > 0 && ($regularPrice <= 0 || $salePrice < $regularPrice));
$currentPrice = $isOnSale ? $salePrice : $regularPrice;

$discountPct = 0;
if ($isOnSale && $regularPrice > 0 && $salePrice < $regularPrice) {
    $discountPct = (int)round((($regularPrice - $salePrice) / $regularPrice) * 100);
}

$imageSrc     = !empty($p['main_image']) ? '/' . ltrim(htmlspecialchars($p['main_image']), '/') : '/assets/images/placeholder-apparel.jpg';
$brandName    = !empty($p['brand_name']) ? htmlspecialchars($p['brand_name']) : 'Cozy Ceylon';
$productName  = htmlspecialchars($p['name'] ?? 'Apparel');
$productSlug  = htmlspecialchars($p['slug'] ?? '');
$productUrl   = "/product/" . $productSlug;
$productType  = $p['type'] ?? 'simple';
$productId    = (int)($p['id'] ?? 0);
$isOutOfStock = (($p['stock_status'] ?? '') === 'outofstock');
?>

<!-- Pattern 2: Clean Framed Architectural Card -->
<div class="group relative bg-white dark:bg-neutral-950 border border-neutral-300 dark:border-neutral-800 rounded-xl transition-all duration-200 flex flex-col h-full overflow-hidden hover:border-black dark:hover:border-white shadow-xs">
    
    <!-- Top Image Container with Clean Divider -->
    <div class="relative w-full aspect-[4/5] bg-neutral-100 dark:bg-neutral-900 overflow-hidden border-b border-neutral-200 dark:border-neutral-800">
        
        <?php if ($isOnSale): ?>
            <span class="absolute top-2 left-2 z-20 bg-black text-white dark:bg-white dark:text-black text-[9px] font-extrabold px-2 py-0.5 rounded-sm uppercase tracking-wider">
                Sale &bull; <?= $discountPct; ?>% Off
            </span>
        <?php endif; ?>

        <?php if ($isOutOfStock): ?>
            <span class="absolute top-2 right-2 z-20 bg-neutral-800 text-white text-[8px] font-bold px-2 py-0.5 uppercase tracking-widest rounded-sm">
                Sold Out
            </span>
        <?php endif; ?>

        <a href="<?= $productUrl; ?>" class="block w-full h-full">
            <img 
                src="<?= $imageSrc; ?>" 
                alt="<?= $productName; ?>" 
                class="w-full h-full object-cover group-hover:scale-102 transition-transform duration-300"
                loading="lazy"
            >
        </a>

        <!-- Monochrome Swatches Mockup -->
        <div class="absolute bottom-2 left-2 z-20 flex items-center gap-1 bg-white/90 dark:bg-black/90 px-1.5 py-0.5 rounded backdrop-blur-xs">
            <span class="w-2 h-2 rounded-full bg-black border border-white"></span>
            <span class="w-2 h-2 rounded-full bg-white border border-neutral-400"></span>
            <span class="w-2 h-2 rounded-full bg-neutral-500 border border-white"></span>
        </div>
    </div>

    <!-- Product Meta & Info -->
    <div class="p-3.5 flex flex-col flex-1 justify-between bg-white dark:bg-neutral-950">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1">
                <span class="text-[9px] font-bold text-neutral-400 uppercase tracking-widest truncate">
                    <?= $brandName; ?>
                </span>
                <span class="text-[8px] uppercase tracking-wider font-semibold text-neutral-500">Regular Fit</span>
            </div>

            <h3 class="leading-snug mb-2">
                <a href="<?= $productUrl; ?>" class="font-bold text-xs sm:text-sm text-neutral-900 dark:text-neutral-100 line-clamp-1 hover:underline">
                    <?= $productName; ?>
                </a>
            </h3>

            <!-- Price -->
            <div class="flex items-baseline gap-2 mb-3">
                <?php if ($isOnSale): ?>
                    <span class="text-xs sm:text-sm font-extrabold text-black dark:text-white">
                        Rs. <?= number_format($salePrice, 2); ?>
                    </span>
                    <span class="text-[10px] text-neutral-400 line-through">
                        Rs. <?= number_format($regularPrice, 2); ?>
                    </span>
                <?php else: ?>
                    <span class="text-xs sm:text-sm font-extrabold text-black dark:text-white">
                        Rs. <?= number_format($regularPrice, 2); ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Integrated Action Strip -->
        <div class="pt-2 border-t border-neutral-100 dark:border-neutral-900">
            <?php if ($productType === 'variable'): ?>
                <a href="<?= $productUrl; ?>" class="w-full py-2 bg-neutral-100 dark:bg-neutral-900 hover:bg-black hover:text-white dark:hover:bg-white dark:hover:text-black text-black dark:text-white text-[10px] font-bold uppercase tracking-wider rounded flex items-center justify-center transition">
                    View Options &rarr;
                </a>
            <?php else: ?>
                <?php if (!$isOutOfStock): ?>
                    <button 
                        type="button" 
                        onclick="quickAddToCart(this, <?= $productId; ?>)" 
                        class="w-full py-2 bg-neutral-100 dark:bg-neutral-900 hover:bg-black hover:text-white dark:hover:bg-white dark:hover:text-black text-black dark:text-white text-[10px] font-bold uppercase tracking-wider rounded flex items-center justify-center transition group/btn"
                    >
                        <span class="group-[.is-loading]:hidden group-[.is-success]:hidden">+ Quick Add</span>
                        <span class="hidden group-[.is-loading]:inline">Adding...</span>
                        <span class="hidden group-[.is-success]:inline">&check; Added</span>
                    </button>
                <?php else: ?>
                    <span class="w-full py-2 bg-neutral-100 dark:bg-neutral-900 text-neutral-400 text-[10px] font-bold uppercase text-center rounded block cursor-not-allowed">
                        Out of Stock
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>

</div>