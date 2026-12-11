<?php
// Ensure $p is a valid array
$p = (isset($p) && is_array($p)) ? $p : [];

$regularPrice = (isset($p['regular_price']) && is_numeric($p['regular_price'])) ? (float)$p['regular_price'] : 0.0;
$salePrice    = (isset($p['sale_price']) && is_numeric($p['sale_price']) && (float)$p['sale_price'] > 0) ? (float)$p['sale_price'] : 0.0;
$isOnSale     = ($salePrice > 0 && ($regularPrice <= 0 || $salePrice < $regularPrice));
$currentPrice = $isOnSale ? $salePrice : $regularPrice;

$imageSrc     = !empty($p['main_image']) ? '/' . ltrim(htmlspecialchars($p['main_image']), '/') : '/assets/images/placeholder-apparel.jpg';
$brandName    = !empty($p['brand_name']) ? htmlspecialchars($p['brand_name']) : 'Cozy Ceylon';
$productName  = htmlspecialchars($p['name'] ?? 'Apparel');
$productSlug  = htmlspecialchars($p['slug'] ?? '');
$productUrl   = "/product/" . $productSlug;
$productType  = $p['type'] ?? 'simple';
$productId    = (int)($p['id'] ?? 0);
$isOutOfStock = (($p['stock_status'] ?? '') === 'outofstock');
?>

<!-- Pattern 3: Studio High-Fashion Card (Borderless Clean Minimal) -->
<div class="group relative flex flex-col h-full bg-transparent text-left select-none">
    
    <!-- Floating Minimal Image Container -->
    <div class="relative w-full aspect-[3/4] bg-neutral-100 dark:bg-neutral-900 rounded-2xl overflow-hidden mb-3">
        
        <?php if ($isOnSale): ?>
            <span class="absolute top-3 left-3 z-10 text-[9px] font-black uppercase tracking-widest text-black bg-white px-2 py-0.5 rounded shadow-sm">
                Drop Special
            </span>
        <?php endif; ?>

        <a href="<?= $productUrl; ?>" class="block w-full h-full">
            <img 
                src="<?= $imageSrc; ?>" 
                alt="<?= $productName; ?>" 
                class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-500 ease-out"
                loading="lazy"
            >
        </a>

        <!-- Floating Centered Quick Add Pill (Reveals on Hover) -->
        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center p-4">
            <?php if ($productType === 'variable'): ?>
                <a href="<?= $productUrl; ?>" class="px-5 py-2.5 bg-white text-black hover:bg-neutral-200 text-[10px] font-bold uppercase tracking-widest rounded-full shadow-lg transition transform translate-y-2 group-hover:translate-y-0">
                    Explore Drop &rarr;
                </a>
            <?php else: ?>
                <?php if (!$isOutOfStock): ?>
                    <button 
                        type="button" 
                        onclick="quickAddToCart(this, <?= $productId; ?>)" 
                        class="px-5 py-2.5 bg-white text-black hover:bg-neutral-200 text-[10px] font-bold uppercase tracking-widest rounded-full shadow-lg transition transform translate-y-2 group-hover:translate-y-0 group/btn"
                    >
                        <span class="group-[.is-loading]:hidden group-[.is-success]:hidden">+ Quick Add</span>
                        <span class="hidden group-[.is-loading]:inline">Adding...</span>
                        <span class="hidden group-[.is-success]:inline">&check; In Bag</span>
                    </button>
                <?php else: ?>
                    <span class="px-5 py-2 bg-neutral-900 text-neutral-400 text-[10px] font-bold uppercase tracking-widest rounded-full shadow-lg">
                        Sold Out
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>

    <!-- Editorial High-Fashion Typography -->
    <div class="space-y-1">
        <span class="text-[8px] font-bold text-neutral-400 uppercase tracking-[0.25em] block">
            <?= $brandName; ?> &bull; Drop
        </span>

        <h3 class="leading-tight">
            <a href="<?= $productUrl; ?>" class="font-bold text-xs sm:text-sm text-neutral-900 dark:text-neutral-100 hover:opacity-75 transition-opacity line-clamp-1">
                <?= $productName; ?>
            </a>
        </h3>

        <div class="flex items-baseline gap-2 pt-0.5">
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

</div>