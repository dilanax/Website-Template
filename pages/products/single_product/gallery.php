<?php
// Image URL Helper function to guarantee valid root-relative paths
if (!function_exists('format_gallery_img_url')) {
    function format_gallery_img_url($url) {
        $url = trim((string)$url);
        if (empty($url)) {
            return '/assets/images/placeholder-apparel.jpg';
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, '//')) {
            return $url;
        }
        return '/' . ltrim($url, '/');
    }
}

// 1. Resolve Main Product Image
$raw_main_img   = !empty($product['main_image']) ? $product['main_image'] : 'assets/images/placeholder-apparel.jpg';
$main_image_src = format_gallery_img_url($raw_main_img);

// 2. Build Unified Gallery Thumbnails (Only Main Image & Gallery Images)
$display_gallery = [];
if (!empty($main_image_src)) {
    $display_gallery[] = $main_image_src;
}

if (!empty($gallery_images) && is_array($gallery_images)) {
    foreach ($gallery_images as $g_img) {
        $fmt = format_gallery_img_url($g_img);
        if (!in_array($fmt, $display_gallery)) {
            $display_gallery[] = $fmt;
        }
    }
}

// 3. Accurate Sale Percentage Calculation (Supports both Simple & Variable Products)
$gallery_is_on_sale   = false;
$gallery_discount_pct = 0;

$p_type            = $product['type'] ?? 'simple';
$today             = date('Y-m-d');
$parent_sale_valid = true;

if (!empty($product['sale_price_dates_from']) && $today < $product['sale_price_dates_from']) {
    $parent_sale_valid = false;
}
if (!empty($product['sale_price_dates_to']) && $today > $product['sale_price_dates_to']) {
    $parent_sale_valid = false;
}

if ($p_type === 'variable') {
    $vars_list = !empty($product_variations) && is_array($product_variations) ? $product_variations : [];

    // Fallback query if $product_variations was not hydrated before gallery.php
    if (empty($vars_list) && isset($pdo) && $pdo instanceof PDO && !empty($product['id'])) {
        try {
            $v_q = $pdo->prepare("SELECT regular_price, sale_price FROM product_variations WHERE product_id = ?");
            $v_q->execute([(int)$product['id']]);
            $vars_list = $v_q->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $vars_list = [];
        }
    }

    $var_discounts = [];
    foreach ($vars_list as $pv) {
        $v_reg  = (float)($pv['regular_price'] ?? 0);
        $v_sale = ($pv['sale_price'] !== null && $pv['sale_price'] !== '' && (float)$pv['sale_price'] > 0 && $parent_sale_valid)
            ? (float)$pv['sale_price']
            : 0.0;

        if ($v_sale > 0 && $v_sale < $v_reg && $v_reg > 0) {
            $var_discounts[] = (int)round((($v_reg - $v_sale) / $v_reg) * 100);
        }
    }

    if (!empty($var_discounts)) {
        $gallery_discount_pct = max($var_discounts);
        $gallery_is_on_sale   = ($gallery_discount_pct > 0);
    }
} else {
    $reg_price  = (float)($product['regular_price'] ?? 0);
    $sale_price = ($parent_sale_valid && isset($product['sale_price']) && (float)$product['sale_price'] > 0)
        ? (float)$product['sale_price']
        : 0.0;

    if ($sale_price > 0 && $sale_price < $reg_price && $reg_price > 0) {
        $gallery_discount_pct = (int)round((($reg_price - $sale_price) / $reg_price) * 100);
        $gallery_is_on_sale   = ($gallery_discount_pct > 0);
    } elseif (!empty($isOnSale) && !empty($discount_percentage) && (int)$discount_percentage > 0) {
        $gallery_discount_pct = (int)$discount_percentage;
        $gallery_is_on_sale   = true;
    }
}

$total_gallery_count = count($display_gallery);
?>

<!-- Left: LOOPZ Fashion Portrait Stage Gallery (3:4 Editorial Ratio) -->
<div class="w-full lg:w-5/12 p-5 sm:p-7 lg:p-9 border-b lg:border-b-0 lg:border-r border-neutral-200/80 dark:border-neutral-800 flex flex-col items-center justify-start bg-[#FAF8F5]/70 dark:bg-neutral-950/40 transition-colors select-none">

    <!-- Main Visual Stage (3:4 Ratio with Badges, Arrows, Counter & Lightbox Trigger) -->
    <div
        id="gallery-main-stage"
        class="relative w-full aspect-[3/4] bg-[#F2EFE9] dark:bg-neutral-950 rounded-2xl overflow-hidden border border-neutral-200/80 dark:border-neutral-800 mb-4 flex items-center justify-center group shadow-xs"
    >
        <!-- Top-Left: Dynamic Sale Percentage Badge -->
        <span
            id="gallery-sale-badge"
            class="<?= ($gallery_is_on_sale && $gallery_discount_pct > 0) ? '' : 'hidden'; ?> absolute top-3.5 left-3.5 bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] text-[10px] sm:text-[11px] font-black px-3 py-1 rounded-full uppercase tracking-[0.16em] z-10 shadow-md pointer-events-none"
        >
            Sale -<?= (int)$gallery_discount_pct; ?>%
        </span>

        <!-- Top-Right: Fullscreen Zoom Trigger Button -->
        <button
            type="button"
            onclick="openGalleryLightbox()"
            class="absolute top-3.5 right-3.5 z-10 w-9 h-9 rounded-full bg-white/85 dark:bg-black/75 text-[#111111] dark:text-white border border-neutral-200/70 dark:border-neutral-800 flex items-center justify-center hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black transition-all duration-200 backdrop-blur-md shadow-sm cursor-pointer"
            title="Expand Image"
            aria-label="Expand Image"
        >
            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/>
            </svg>
        </button>

        <!-- Bottom-Left: LOOPZ Studio Seal -->
        <span class="absolute bottom-3.5 left-3.5 bg-[#111111]/80 backdrop-blur-md text-[8.5px] font-black uppercase tracking-[0.22em] text-[#FAF8F5] px-3 py-1 rounded-full border border-white/15 z-10 pointer-events-none">
            LOOPZ Studio &bull; Original
        </span>

        <!-- Bottom-Right: Live Image Counter Pill -->
        <?php if ($total_gallery_count > 1): ?>
            <span
                id="gallery-image-counter"
                class="absolute bottom-3.5 right-3.5 bg-white/90 dark:bg-black/80 backdrop-blur-md text-[10px] font-mono font-black tracking-wider text-[#111111] dark:text-white px-2.5 py-1 rounded-full border border-neutral-200/70 dark:border-neutral-800 z-10 pointer-events-none"
            >
                1 / <?= $total_gallery_count; ?>
            </span>

            <!-- Prev / Next Image Controls -->
            <button
                type="button"
                onclick="stepGalleryImage(-1)"
                class="absolute left-3 top-1/2 -translate-y-1/2 z-10 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/90 dark:bg-black/80 text-[#111111] dark:text-white border border-neutral-200/70 dark:border-neutral-800 flex items-center justify-center md:opacity-0 md:group-hover:opacity-100 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black transition-all duration-200 backdrop-blur-md shadow-md active:scale-95 cursor-pointer"
                aria-label="Previous Image"
            >
                <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
            </button>
            <button
                type="button"
                onclick="stepGalleryImage(1)"
                class="absolute right-3 top-1/2 -translate-y-1/2 z-10 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/90 dark:bg-black/80 text-[#111111] dark:text-white border border-neutral-200/70 dark:border-neutral-800 flex items-center justify-center md:opacity-0 md:group-hover:opacity-100 hover:bg-[#111111] hover:text-white dark:hover:bg-white dark:hover:text-black transition-all duration-200 backdrop-blur-md shadow-md active:scale-95 cursor-pointer"
                aria-label="Next Image"
            >
                <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
            </button>
        <?php endif; ?>

        <!-- Main Image (Click to Open Lightbox) -->
        <img
            id="main-product-image"
            onclick="openGalleryLightbox()"
            src="<?= htmlspecialchars($main_image_src, ENT_QUOTES, 'UTF-8'); ?>"
            data-default-src="<?= htmlspecialchars($main_image_src, ENT_QUOTES, 'UTF-8'); ?>"
            alt="<?= htmlspecialchars((string)($product['name'] ?? 'Product Piece'), ENT_QUOTES, 'UTF-8'); ?>"
            class="w-full h-full object-cover transition-all duration-500 ease-out group-hover:scale-105 cursor-zoom-in"
            loading="eager"
            onerror="this.onerror=null; this.src='/assets/images/placeholder-apparel.jpg';"
        >
    </div>

    <!-- Gallery Thumbnails Strip -->
    <?php if ($total_gallery_count > 1): ?>
        <div class="flex gap-2.5 overflow-x-auto w-full pb-1.5 drawer-scrollbar">
            <?php foreach ($display_gallery as $index => $thumb_src): ?>
                <?php $is_initial_active = ($index === 0); ?>
                <button
                    type="button"
                    onclick="changeMainImage('<?= htmlspecialchars($thumb_src, ENT_QUOTES, 'UTF-8'); ?>', this)"
                    data-img-src="<?= htmlspecialchars($thumb_src, ENT_QUOTES, 'UTF-8'); ?>"
                    data-img-index="<?= $index; ?>"
                    class="gallery-thumb-btn relative w-16 h-20 sm:w-20 sm:h-24 bg-[#F2EFE9] dark:bg-neutral-900 rounded-xl overflow-hidden border-2 <?= $is_initial_active ? 'border-[#111111] dark:border-white opacity-100 shadow-sm' : 'border-transparent opacity-65 hover:opacity-100'; ?> transition-all duration-200 shrink-0 focus:outline-none cursor-pointer"
                    aria-label="View image <?= $index + 1; ?>"
                >
                    <img
                        src="<?= htmlspecialchars($thumb_src, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Thumbnail <?= $index + 1; ?>"
                        class="w-full h-full object-cover pointer-events-none"
                        loading="lazy"
                        onerror="this.onerror=null; this.src='/assets/images/placeholder-apparel.jpg';"
                    >
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<!-- ========================================================================= -->
<!-- FULLSCREEN GALLERY LIGHTBOX MODAL                                         -->
<!-- ========================================================================= -->
<div
    id="gallery-lightbox-modal"
    class="fixed inset-0 z-[99999] bg-black/92 backdrop-blur-md hidden items-center justify-center p-4 sm:p-8 opacity-0 transition-opacity duration-200 select-none"
    aria-hidden="true"
>
    <!-- Top Controls -->
    <div class="absolute top-4 sm:top-6 inset-x-4 sm:inset-x-8 flex items-center justify-between z-20 text-white">
        <span id="lightbox-counter" class="text-xs font-mono font-black tracking-widest uppercase bg-white/10 border border-white/15 px-3.5 py-1.5 rounded-full">
            1 / <?= max(1, $total_gallery_count); ?>
        </span>

        <button
            type="button"
            onclick="closeGalleryLightbox()"
            class="w-10 h-10 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#111111] border border-white/20 flex items-center justify-center transition cursor-pointer"
            aria-label="Close Fullscreen View"
        >
            <svg class="w-5 h-5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <?php if ($total_gallery_count > 1): ?>
        <button
            type="button"
            onclick="stepGalleryImage(-1)"
            class="absolute left-3 sm:left-8 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#111111] border border-white/20 flex items-center justify-center transition cursor-pointer"
            aria-label="Previous Image"
        >
            <svg class="w-5 h-5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </button>

        <button
            type="button"
            onclick="stepGalleryImage(1)"
            class="absolute right-3 sm:right-8 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#111111] border border-white/20 flex items-center justify-center transition cursor-pointer"
            aria-label="Next Image"
        >
            <svg class="w-5 h-5 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        </button>
    <?php endif; ?>

    <div class="max-w-3xl w-full max-h-[85vh] flex items-center justify-center">
        <img
            id="lightbox-modal-image"
            src="<?= htmlspecialchars($main_image_src, ENT_QUOTES, 'UTF-8'); ?>"
            alt="<?= htmlspecialchars((string)($product['name'] ?? 'Product Piece'), ENT_QUOTES, 'UTF-8'); ?>"
            class="max-h-[85vh] max-w-full w-auto h-auto object-contain rounded-2xl shadow-2xl"
        >
    </div>
</div>

<!-- Gallery Image, Lightbox & Live Sale Percentage Switching Script -->
<script>
    /**
     * Swaps main image with smooth fade effect, updates thumbnail active states, counter & lightbox
     */
    function changeMainImage(src, btnElement = null) {
        const mainImg     = document.getElementById('main-product-image');
        const lightboxImg = document.getElementById('lightbox-modal-image');
        const counterEl   = document.getElementById('gallery-image-counter');
        const lbCounterEl = document.getElementById('lightbox-counter');
        if (!mainImg || !src) return;

        let cleanSrc = src.trim();
        if (!cleanSrc.startsWith('http://') && !cleanSrc.startsWith('https://') && !cleanSrc.startsWith('//') && !cleanSrc.startsWith('/')) {
            cleanSrc = '/' + cleanSrc;
        }

        if (lightboxImg) {
            lightboxImg.src = cleanSrc;
        }

        if (mainImg.getAttribute('src') !== cleanSrc) {
            mainImg.classList.add('opacity-40');

            const tempImg = new Image();
            tempImg.onload = () => {
                mainImg.src = cleanSrc;
                mainImg.classList.remove('opacity-40');
            };
            tempImg.onerror = () => {
                mainImg.src = cleanSrc;
                mainImg.classList.remove('opacity-40');
            };
            tempImg.src = cleanSrc;
        }

        const thumbs = Array.from(document.querySelectorAll('.gallery-thumb-btn'));
        thumbs.forEach(btn => {
            btn.classList.remove('border-[#111111]', 'dark:border-white', 'opacity-100', 'shadow-sm');
            btn.classList.add('border-transparent', 'opacity-65');
        });

        let activeBtn = btnElement;
        if (!activeBtn && thumbs.length > 0) {
            activeBtn = thumbs.find(b => {
                const bSrc   = (b.getAttribute('data-img-src') || '').trim();
                const bClean = bSrc.startsWith('/') ? bSrc : '/' + bSrc;
                return bClean === cleanSrc || cleanSrc.endsWith(bSrc);
            }) || null;
        }

        if (activeBtn) {
            activeBtn.classList.remove('border-transparent', 'opacity-65');
            activeBtn.classList.add('border-[#111111]', 'dark:border-white', 'opacity-100', 'shadow-sm');

            const idx = parseInt(activeBtn.getAttribute('data-img-index') || '0', 10);
            const label = `${idx + 1} / ${thumbs.length}`;
            if (counterEl) counterEl.textContent = label;
            if (lbCounterEl) lbCounterEl.textContent = label;
        }
    }

    /**
     * Step forward/backward through gallery thumbnails
     */
    function stepGalleryImage(direction) {
        const thumbs = Array.from(document.querySelectorAll('.gallery-thumb-btn'));
        if (thumbs.length <= 1) return;

        const mainImg = document.getElementById('main-product-image');
        const currSrc = mainImg ? mainImg.getAttribute('src') : '';
        let currIdx   = thumbs.findIndex(b => {
            const bSrc   = (b.getAttribute('data-img-src') || '').trim();
            const bClean = bSrc.startsWith('/') ? bSrc : '/' + bSrc;
            return bClean === currSrc || currSrc.endsWith(bSrc);
        });
        if (currIdx < 0) currIdx = 0;

        const nextIdx = (currIdx + direction + thumbs.length) % thumbs.length;
        const nextBtn = thumbs[nextIdx];
        if (nextBtn) {
            changeMainImage(nextBtn.getAttribute('data-img-src'), nextBtn);
        }
    }

    /**
     * Fullscreen Lightbox Open / Close
     */
    function openGalleryLightbox() {
        const modal       = document.getElementById('gallery-lightbox-modal');
        const mainImg     = document.getElementById('main-product-image');
        const lightboxImg = document.getElementById('lightbox-modal-image');
        if (!modal) return;

        if (mainImg && lightboxImg) {
            lightboxImg.src = mainImg.getAttribute('src');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
        });
    }

    function closeGalleryLightbox() {
        const modal = document.getElementById('gallery-lightbox-modal');
        if (!modal || modal.classList.contains('hidden')) return;

        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');

        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }, 200);
    }

    /**
     * Globally accessible method called when variations change
     */
    window.setProductMainImage = function(src) {
        const mainImg = document.getElementById('main-product-image');
        if (!mainImg) return;

        if (!src || src.trim() === '') {
            const defaultSrc = mainImg.getAttribute('data-default-src');
            if (defaultSrc) changeMainImage(defaultSrc);
        } else {
            changeMainImage(src);
        }
    };

    /**
     * Auto-sync variation selection, Touch Swipe, and Lightbox Keyboard Controls
     */
    document.addEventListener('DOMContentLoaded', () => {
        const saleBadge = document.getElementById('gallery-sale-badge');
        const stage     = document.getElementById('gallery-main-stage');
        const lbModal   = document.getElementById('gallery-lightbox-modal');

        // 1. Variation Selection Sync (Main Image & Live Sale Percentage Badge)
        document.querySelectorAll('.variation-selector').forEach(radio => {
            radio.addEventListener('change', () => {
                setTimeout(() => {
                    const varId = document.getElementById('selected_variation_id')?.value;
                    if (varId && typeof productVariations !== 'undefined' && Array.isArray(productVariations)) {
                        const matched = productVariations.find(v => String(v.id) === String(varId));
                        if (matched) {
                            if (matched.image && matched.image.trim() !== '') {
                                window.setProductMainImage(matched.image);
                            } else {
                                const mainImg = document.getElementById('main-product-image');
                                if (mainImg) {
                                    window.setProductMainImage(mainImg.getAttribute('data-default-src'));
                                }
                            }

                            if (saleBadge) {
                                const reg  = parseFloat(matched.regular_price) || 0;
                                const sale = (matched.sale_price !== null && matched.sale_price !== '') ? parseFloat(matched.sale_price) : 0;

                                if (sale > 0 && sale < reg && reg > 0) {
                                    const pct = Math.round(((reg - sale) / reg) * 100);
                                    if (pct > 0) {
                                        saleBadge.textContent = `Sale -${pct}%`;
                                        saleBadge.classList.remove('hidden');
                                    } else {
                                        saleBadge.classList.add('hidden');
                                    }
                                } else {
                                    saleBadge.classList.add('hidden');
                                }
                            }
                        }
                    }
                }, 50);
            });
        });

        // 2. Touch Swipe on Main Stage
        if (stage) {
            let touchStartX = 0;
            stage.addEventListener('touchstart', (e) => {
                touchStartX = e.changedTouches[0].screenX;
            }, { passive: true });

            stage.addEventListener('touchend', (e) => {
                const diff = e.changedTouches[0].screenX - touchStartX;
                if (Math.abs(diff) > 40) {
                    stepGalleryImage(diff < 0 ? 1 : -1);
                }
            }, { passive: true });
        }

        // 3. Lightbox Backdrop Click & Keyboard Navigation
        lbModal?.addEventListener('click', (e) => {
            if (e.target === lbModal) closeGalleryLightbox();
        });

        document.addEventListener('keydown', (e) => {
            if (!lbModal || lbModal.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeGalleryLightbox();
            if (e.key === 'ArrowRight') stepGalleryImage(1);
            if (e.key === 'ArrowLeft') stepGalleryImage(-1);
        });
    });
</script>