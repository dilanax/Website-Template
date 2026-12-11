<!-- Garment Details, Size Chart, Care & Client Reviews Tabs -->
<div class="bg-white dark:bg-neutral-900/70 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 p-6 sm:p-10 mb-12 transition-colors shadow-xs" id="reviews-section">

    <!-- Tab Controls -->
    <div class="flex border-b border-neutral-200/80 dark:border-neutral-800 mb-8 gap-6 sm:gap-10 overflow-x-auto">
        <button
            type="button"
            class="pb-3.5 text-xs sm:text-sm font-black uppercase tracking-[0.14em] text-[#111111] dark:text-white border-b-2 border-[#111111] dark:border-white transition-all cursor-pointer shrink-0"
            id="tab-btn-desc"
            onclick="switchTab('desc')"
        >
            Garment Details &amp; Fit
        </button>
        <button
            type="button"
            class="pb-3.5 text-xs sm:text-sm font-black uppercase tracking-[0.14em] text-neutral-400 hover:text-[#111111] dark:hover:text-white border-b-2 border-transparent transition-all cursor-pointer shrink-0"
            id="tab-btn-reviews"
            onclick="switchTab('reviews')"
        >
            Client Reviews (<span id="total-reviews-count"><?= (int)($total_reviews ?? 0); ?></span>)
        </button>
    </div>

    <!-- ========================================== -->
    <!-- Tab 1: Description, Size Chart & Care      -->
    <!-- ========================================== -->
    <div id="tab-desc" class="text-neutral-600 dark:text-neutral-300 leading-relaxed text-xs sm:text-sm space-y-6">
        <div>
            <h4 class="text-xs font-black uppercase tracking-[0.18em] text-[#111111] dark:text-white mb-3">Overview &amp; Specifications</h4>

            <!-- Rich HTML / Word Paste Formatted Description Content -->
            <div class="product-rich-description text-neutral-700 dark:text-neutral-300 font-normal leading-relaxed text-xs sm:text-sm space-y-3">
                <?php
                $raw_desc = trim((string)($product['description'] ?? ''));
                if (!empty($raw_desc)) {
                    if ($raw_desc !== strip_tags($raw_desc)) {
                        echo $raw_desc;
                    } else {
                        echo '<p>' . nl2br(htmlspecialchars($raw_desc, ENT_QUOTES, 'UTF-8')) . '</p>';
                    }
                } else {
                    echo '<p>Designed by LOOPZ CLOTHING for everyday comfort and clean street proportions. Cut from high-density breathable cotton with reinforced collar ribbing and durable double-needle stitching.</p>';
                }
                ?>
            </div>
        </div>

        <!-- Optional Product-Specific Size Chart Image (from products.size_chart_image) -->
        <?php if (!empty($product['size_chart_image'])):
            $sc_img = '/' . ltrim(htmlspecialchars((string)$product['size_chart_image'], ENT_QUOTES, 'UTF-8'), '/');
        ?>
            <div class="pt-4 border-t border-neutral-100 dark:border-neutral-800 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black uppercase tracking-[0.16em] text-[#111111] dark:text-white">Garment Size Chart</span>
                    <a href="/about#size-guide" class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 hover:text-[#111111] dark:hover:text-white underline">Full Fit Guide &rarr;</a>
                </div>
                <div class="rounded-2xl overflow-hidden border border-neutral-200/80 dark:border-neutral-800 bg-[#FAF8F5] dark:bg-neutral-950 p-3 max-w-2xl">
                    <img src="<?= $sc_img; ?>" alt="Size Chart" class="w-full h-auto rounded-xl object-contain" loading="lazy">
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-neutral-100 dark:border-neutral-800 text-xs">
            <div class="p-5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                <span class="font-black uppercase tracking-wider text-[#111111] dark:text-white block mb-1.5">Fabrication &amp; Wash Care</span>
                <p class="text-neutral-600 dark:text-neutral-400 leading-relaxed font-normal">
                    Machine wash cold inside out on a gentle cycle with similar colors. Do not bleach or tumble dry high. Hang dry in shade and steam or iron inside out on low heat.
                </p>
            </div>
            <div class="p-5 rounded-2xl bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800">
                <span class="font-black uppercase tracking-wider text-[#111111] dark:text-white block mb-1.5">Fit &amp; Size Exchange</span>
                <p class="text-neutral-600 dark:text-neutral-400 leading-relaxed font-normal">
                    True to LOOPZ sizing standards. Need another size? We offer a straightforward <strong class="text-[#111111] dark:text-white">7-day size exchange</strong> on unworn garments with tags intact.
                </p>
            </div>
        </div>

        <?php if (!empty($product['video_url'])): ?>
            <div class="pt-2">
                <a
                    href="<?= htmlspecialchars($product['video_url'], ENT_QUOTES, 'UTF-8'); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] text-xs font-black uppercase tracking-[0.14em] hover:opacity-90 transition shadow-sm"
                >
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z"/></svg>
                    <span>Watch Fit Video</span>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- Tab 2: Reviews                             -->
    <!-- ========================================== -->
    <div id="tab-reviews" class="hidden">

        <!-- Reviews Summary Bar -->
        <div class="bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl p-5 sm:p-6 mb-8 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-5 text-center sm:text-left">
                <div class="space-y-1">
                    <span class="text-4xl sm:text-5xl font-black text-[#111111] dark:text-white leading-none tracking-tight">
                        <?= number_format((float)($avg_rating ?? 0), 1); ?>
                    </span>
                    <span class="block text-[10px] uppercase font-bold tracking-widest text-neutral-400">Out of 5.0</span>
                </div>
                <div class="h-10 w-px bg-neutral-200 dark:bg-neutral-800 hidden sm:block"></div>
                <div>
                    <div class="flex items-center gap-1 text-[#111111] dark:text-white mb-1">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <svg class="w-4 h-4 <?= ($avg_rating ?? 0) >= $i ? 'fill-current text-[#111111] dark:text-white' : (($avg_rating ?? 0) >= ($i - 0.5) ? 'fill-current text-[#111111] dark:text-white opacity-60' : 'text-neutral-300 dark:text-neutral-700 fill-current'); ?>" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        <?php endfor; ?>
                    </div>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 font-medium">
                        Based on <strong class="text-[#111111] dark:text-white"><?= (int)($total_reviews ?? 0); ?></strong> verified reviews
                    </p>
                </div>
            </div>

            <div class="text-[11px] font-black uppercase tracking-wider text-neutral-600 dark:text-neutral-300 bg-white dark:bg-neutral-900 px-4 py-2 rounded-full border border-neutral-200/80 dark:border-neutral-800 shrink-0">
                100% Verified Purchases
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">

            <!-- Write Review Column -->
            <div class="lg:col-span-5">
                <h3 class="text-sm sm:text-base font-black uppercase tracking-wider text-[#111111] dark:text-white mb-4">Leave Client Feedback</h3>

                <?php if (!isset($_SESSION['user_id'])): ?>
                    <div class="bg-[#FAF8F5] dark:bg-neutral-950 p-6 sm:p-8 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 text-center space-y-3">
                        <div class="w-10 h-10 rounded-full bg-[#F2EFE9] dark:bg-neutral-800 flex items-center justify-center mx-auto text-[#111111] dark:text-neutral-300">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400">Please sign in to rate and review this LOOPZ piece.</p>
                        <a href="/login?redirect=<?= urlencode($_SERVER['REQUEST_URI'] ?? ''); ?>" class="inline-block bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] font-black text-xs uppercase tracking-[0.16em] px-6 py-3 rounded-full transition hover:opacity-90 shadow-md">Sign In to Review</a>
                    </div>
                <?php elseif (!empty($has_reviewed)): ?>
                    <div class="bg-[#FAF8F5] dark:bg-neutral-950 p-6 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 text-center space-y-2">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 flex items-center justify-center mx-auto">
                            <svg class="w-4 h-4 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <h4 class="text-xs font-black uppercase tracking-wider text-[#111111] dark:text-white">Feedback Submitted</h4>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed font-normal">
                            Thank you! Your review for this piece has been recorded.
                        </p>
                    </div>
                <?php elseif (empty($can_review)): ?>
                    <div class="bg-[#FAF8F5] dark:bg-neutral-950 p-5 rounded-2xl border border-neutral-200/80 dark:border-neutral-800 text-xs text-neutral-600 dark:text-neutral-400 leading-relaxed font-normal">
                        <strong class="text-[#111111] dark:text-white">Verified Buyers Only:</strong> You can leave a review on LOOPZ pieces once your order has been delivered and marked completed.
                    </div>
                <?php else: ?>
                    <form id="review-form" class="space-y-4">
                        <input type="hidden" name="action" value="submit_review">
                        <input type="hidden" name="product_id" value="<?= (int)$product_id; ?>">

                        <!-- Interactive Star Rating Radio Selector -->
                        <div>
                            <label class="block text-[10px] font-black text-neutral-400 uppercase tracking-widest mb-1.5">Rating (1 to 5 Stars) *</label>
                            <div class="flex flex-row-reverse justify-end items-center text-neutral-300 dark:text-neutral-700 gap-1.5 star-rating-wrap py-1">
                                <input type="radio" id="star5" name="rating" value="5" class="peer hidden" required />
                                <label for="star5" title="5 Stars - Exceptional" class="cursor-pointer text-neutral-300 dark:text-neutral-700 hover:text-[#111111] dark:hover:text-white transition-colors">
                                    <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </label>
                                <input type="radio" id="star4" name="rating" value="4" class="peer hidden" />
                                <label for="star4" title="4 Stars - Very Good" class="cursor-pointer text-neutral-300 dark:text-neutral-700 hover:text-[#111111] dark:hover:text-white transition-colors">
                                    <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </label>
                                <input type="radio" id="star3" name="rating" value="3" class="peer hidden" />
                                <label for="star3" title="3 Stars - Average" class="cursor-pointer text-neutral-300 dark:text-neutral-700 hover:text-[#111111] dark:hover:text-white transition-colors">
                                    <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </label>
                                <input type="radio" id="star2" name="rating" value="2" class="peer hidden" />
                                <label for="star2" title="2 Stars - Subpar" class="cursor-pointer text-neutral-300 dark:text-neutral-700 hover:text-[#111111] dark:hover:text-white transition-colors">
                                    <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </label>
                                <input type="radio" id="star1" name="rating" value="1" class="peer hidden" />
                                <label for="star1" title="1 Star - Poor" class="cursor-pointer text-neutral-300 dark:text-neutral-700 hover:text-[#111111] dark:hover:text-white transition-colors">
                                    <svg class="w-6 h-6 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black text-neutral-400 uppercase tracking-widest mb-1.5">Fit &amp; Fabric Review *</label>
                            <textarea
                                name="comment"
                                rows="4"
                                required
                                class="w-full bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-300 dark:border-neutral-700 rounded-2xl p-3.5 text-xs text-[#111111] dark:text-white outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                                placeholder="Share your thoughts on sizing, comfort, and fabric quality..."
                            ></textarea>
                        </div>

                        <div id="review-msg" class="hidden p-3 rounded-xl text-xs font-bold"></div>

                        <button
                            type="submit"
                            id="submit-review-btn"
                            class="bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] px-7 py-3.5 rounded-full font-black text-xs uppercase tracking-[0.16em] transition hover:opacity-90 active:scale-[0.98] shadow-md cursor-pointer flex items-center justify-center gap-2"
                        >
                            <span class="btn-text">Submit Review</span>
                            <span class="btn-loading hidden items-center gap-1.5">
                                <svg class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span>Submitting...</span>
                            </span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Existing Reviews List Column -->
            <div class="lg:col-span-7">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm sm:text-base font-black uppercase tracking-wider text-[#111111] dark:text-white">
                        Client Feedback (<span id="reviews-header-count"><?= count($reviews); ?></span>)
                    </h3>
                </div>

                <?php if (empty($reviews)): ?>
                    <div id="no-reviews-box" class="bg-[#FAF8F5] dark:bg-neutral-950 border border-dashed border-neutral-300/80 dark:border-neutral-800 rounded-2xl p-8 text-center space-y-1">
                        <span class="text-xs font-black uppercase tracking-wider text-neutral-500 dark:text-neutral-400 block">No reviews yet</span>
                        <p class="text-xs text-neutral-400 font-normal">Be the first client to share feedback on fit and fabric quality.</p>
                    </div>
                <?php else: ?>
                    <div id="reviews-list-container" class="space-y-3.5 max-h-[500px] overflow-y-auto pr-2 drawer-scrollbar">
                        <?php foreach ($reviews as $r): ?>
                            <div class="bg-[#FAF8F5] dark:bg-neutral-950 p-4 sm:p-5 rounded-2xl border border-neutral-200/80 dark:border-neutral-800 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black font-black text-xs flex items-center justify-center shrink-0">
                                            <?= strtoupper(substr((string)($r['user_name'] ?? 'C'), 0, 1)); ?>
                                        </div>
                                        <div>
                                            <span class="text-xs font-bold text-[#111111] dark:text-white block leading-tight">
                                                <?= htmlspecialchars((string)($r['user_name'] ?? 'Verified Client'), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <span class="text-[9px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Verified Buyer</span>
                                        </div>
                                    </div>
                                    <span class="text-[10px] text-neutral-400 font-medium">
                                        <?= !empty($r['created_at']) ? date('M d, Y', strtotime($r['created_at'])) : date('M d, Y'); ?>
                                    </span>
                                </div>
                                <div class="flex text-[#111111] dark:text-white text-xs">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <svg class="w-3.5 h-3.5 <?= $i <= (int)($r['rating'] ?? 5) ? 'fill-current text-[#111111] dark:text-white' : 'text-neutral-300 dark:text-neutral-700 fill-current'; ?>" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                    <?php endfor; ?>
                                </div>
                                <p class="text-xs text-neutral-600 dark:text-neutral-300 leading-relaxed font-normal">
                                    <?= nl2br(htmlspecialchars((string)($r['comment'] ?? ''), ENT_QUOTES, 'UTF-8')); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

</div>

<!-- Styles for Rich Description (Tables, Lists, Word Content) & Star Rating -->
<style>
    /* Star Rating */
    .star-rating-wrap input:checked ~ label svg,
    .star-rating-wrap label:hover svg,
    .star-rating-wrap label:hover ~ label svg {
        color: #111111 !important;
        fill: currentColor !important;
    }
    html.dark .star-rating-wrap input:checked ~ label svg,
    html.dark .star-rating-wrap label:hover svg,
    html.dark .star-rating-wrap label:hover ~ label svg {
        color: #ffffff !important;
        fill: currentColor !important;
    }

    /* Product Rich Description Typography & Word Paste Support */
    .product-rich-description h1,
    .product-rich-description h2,
    .product-rich-description h3,
    .product-rich-description h4 {
        color: #111111;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-top: 1.25rem;
        margin-bottom: 0.5rem;
    }
    html.dark .product-rich-description h1,
    html.dark .product-rich-description h2,
    html.dark .product-rich-description h3,
    html.dark .product-rich-description h4 {
        color: #f5f5f5;
    }

    .product-rich-description p {
        margin-bottom: 0.85rem;
    }

    .product-rich-description strong,
    .product-rich-description b {
        font-weight: 700;
        color: #111111;
    }
    html.dark .product-rich-description strong,
    html.dark .product-rich-description b {
        color: #ffffff;
    }

    .product-rich-description ul {
        list-style-type: disc;
        padding-left: 1.25rem;
        margin-bottom: 1rem;
    }
    .product-rich-description ol {
        list-style-type: decimal;
        padding-left: 1.25rem;
        margin-bottom: 1rem;
    }
    .product-rich-description li {
        margin-bottom: 0.25rem;
    }

    /* Word / Rich Text Tables (Size Charts, Measurements) */
    .product-rich-description table {
        width: 100% !important;
        border-collapse: collapse;
        margin: 1.25rem 0;
        font-size: 0.75rem;
        border-radius: 0.75rem;
        overflow: hidden;
    }
    .product-rich-description th,
    .product-rich-description td {
        border: 1px solid #e5e5e5;
        padding: 0.65rem 0.85rem;
        text-align: left;
    }
    html.dark .product-rich-description th,
    html.dark .product-rich-description td {
        border-color: #262626;
    }
    .product-rich-description th {
        background-color: #F2EFE9;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #111111;
    }
    html.dark .product-rich-description th {
        background-color: #141414;
        color: #f5f5f5;
    }
    .product-rich-description tr:nth-child(even) td {
        background-color: #FAF8F5;
    }
    html.dark .product-rich-description tr:nth-child(even) td {
        background-color: #0d0d0d;
    }
</style>

<!-- Review Tab Switching & Responsive Table Wrapper Script -->
<script>
    function switchTab(tab) {
        const btnDesc        = document.getElementById('tab-btn-desc');
        const btnReviews     = document.getElementById('tab-btn-reviews');
        const contentDesc    = document.getElementById('tab-desc');
        const contentReviews = document.getElementById('tab-reviews');

        if (!btnDesc || !btnReviews || !contentDesc || !contentReviews) return;

        if (tab === 'desc') {
            btnDesc.classList.add('text-[#111111]', 'dark:text-white', 'border-[#111111]', 'dark:border-white');
            btnDesc.classList.remove('text-neutral-400', 'border-transparent');

            btnReviews.classList.remove('text-[#111111]', 'dark:text-white', 'border-[#111111]', 'dark:border-white');
            btnReviews.classList.add('text-neutral-400', 'border-transparent');

            contentDesc.classList.remove('hidden');
            contentReviews.classList.add('hidden');
        } else if (tab === 'reviews') {
            btnReviews.classList.add('text-[#111111]', 'dark:text-white', 'border-[#111111]', 'dark:border-white');
            btnReviews.classList.remove('text-neutral-400', 'border-transparent');

            btnDesc.classList.remove('text-[#111111]', 'dark:text-white', 'border-[#111111]', 'dark:border-white');
            btnDesc.classList.add('text-neutral-400', 'border-transparent');

            contentReviews.classList.remove('hidden');
            contentDesc.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Wrap tables pasted from Word in responsive horizontal scroll containers
        document.querySelectorAll('.product-rich-description table').forEach(tbl => {
            if (!tbl.parentElement.classList.contains('overflow-x-auto')) {
                const wrapper = document.createElement('div');
                wrapper.className = 'w-full overflow-x-auto drawer-scrollbar my-4 rounded-xl border border-neutral-200 dark:border-neutral-800';
                tbl.parentNode.insertBefore(wrapper, tbl);
                wrapper.appendChild(tbl);
            }
        });

        // Handle AJAX Review Submission
        const reviewForm = document.getElementById('review-form');
        if (!reviewForm) return;

        reviewForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn        = document.getElementById('submit-review-btn');
            const msgBox     = document.getElementById('review-msg');
            const btnText    = btn?.querySelector('.btn-text');
            const btnLoading = btn?.querySelector('.btn-loading');

            if (btn) btn.disabled = true;
            btnText?.classList.add('hidden');
            btnLoading?.classList.remove('hidden');
            btnLoading?.classList.add('inline-flex');

            const formData = new FormData(this);

            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (btn) btn.disabled = false;
                btnText?.classList.remove('hidden');
                btnLoading?.classList.add('hidden');
                btnLoading?.classList.remove('inline-flex');

                if (data.status === 'success') {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Review Submitted',
                            text: data.message || 'Thank you! Your review has been recorded.',
                            confirmButtonColor: '#111111',
                            customClass: { popup: 'rounded-2xl' }
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        if (msgBox) {
                            msgBox.classList.remove('hidden', 'bg-rose-100', 'text-rose-800');
                            msgBox.classList.add('bg-emerald-100', 'text-emerald-800');
                            msgBox.innerText = data.message || 'Thank you! Your review has been recorded.';
                        }
                        reviewForm.reset();
                        setTimeout(() => window.location.reload(), 1500);
                    }
                } else {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Notice',
                            text: data.message || 'Could not submit your review. Please try again.',
                            confirmButtonColor: '#111111',
                            customClass: { popup: 'rounded-2xl' }
                        });
                    } else if (msgBox) {
                        msgBox.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800');
                        msgBox.classList.add('bg-rose-100', 'text-rose-800');
                        msgBox.innerText = data.message || 'Could not submit your review. Please try again.';
                    }
                }
            })
            .catch(() => {
                if (btn) btn.disabled = false;
                btnText?.classList.remove('hidden');
                btnLoading?.classList.add('hidden');
                btnLoading?.classList.remove('inline-flex');

                if (msgBox) {
                    msgBox.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800');
                    msgBox.classList.add('bg-rose-100', 'text-rose-800');
                    msgBox.innerText = 'Network error occurred. Please try again.';
                }
            });
        });
    });
</script>