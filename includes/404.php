<?php
// Set response code to 404 Not Found
http_response_code(404);

// Resolve Dynamic Logo & Business Name from email_settings (reuses $site_logo from header if available)
$logo_404     = $site_logo ?? '';
$biz_name_404 = $site_business_name ?? 'LOOPZ CLOTHING';

if (empty($logo_404) && isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt_404_set = $pdo->query("SELECT business_name, business_logo FROM email_settings WHERE id = 1 LIMIT 1");
        if ($stmt_404_set) {
            $row_404_set = $stmt_404_set->fetch(PDO::FETCH_ASSOC);
            if (!empty($row_404_set['business_name'])) {
                $biz_name_404 = trim($row_404_set['business_name']);
            }
            if (!empty($row_404_set['business_logo'])) {
                $raw_404_logo = trim($row_404_set['business_logo']);
                if (str_starts_with($raw_404_logo, 'http://') || str_starts_with($raw_404_logo, 'https://') || str_starts_with($raw_404_logo, '//')) {
                    $logo_404 = $raw_404_logo;
                } else {
                    $logo_404 = '/' . ltrim($raw_404_logo, '/');
                }
            }
        }
    } catch (Throwable $e) {}
}

if (empty($logo_404)) {
    $logo_404 = '/assets/images/loopzclothinglogo.webp';
}

// Optional: Fetch up to 4 categories for quick navigation suggestions
$suggested_categories = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt_404_cat = $pdo->query("SELECT name, slug FROM categories WHERE parent_id = 0 OR parent_id IS NULL ORDER BY id ASC LIMIT 4");
        if ($stmt_404_cat) {
            $suggested_categories = $stmt_404_cat->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        $suggested_categories = [];
    }
}
?>

<section class="min-h-[78vh] flex items-center justify-center px-4 sm:px-6 py-16 sm:py-24 bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100">
    <div class="max-w-xl w-full text-center">

        <!-- Editorial 404 Watermark & Zero-Padding Brand Logo Badge -->
        <div class="relative flex items-center justify-center mb-7">
            <span class="text-[115px] sm:text-[165px] font-black text-[#EAE5DC] dark:text-neutral-900 select-none leading-none tracking-tighter">
                404
            </span>
            <div class="absolute inset-0 flex items-center justify-center">
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-white dark:bg-neutral-950 shadow-2xl border border-neutral-200/90 dark:border-neutral-800 p-0 overflow-hidden flex items-center justify-center transform -rotate-3 hover:rotate-0 transition-transform duration-300">
                    <img
                        src="<?= htmlspecialchars($logo_404); ?>"
                        alt="<?= htmlspecialchars($biz_name_404); ?>"
                        onerror="this.onerror=null; this.src='/assets/images/loopzclothinglogo.webp';"
                        class="w-full h-full object-contain"
                    >
                </div>
            </div>
        </div>

        <!-- Micro Badge & Heading -->
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F2EFE9] dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-[#111111] dark:bg-white"></span>
            <span class="text-[10px] font-black uppercase tracking-[0.24em] text-neutral-600 dark:text-neutral-400">
                Out of the Loop &bull; Error 404
            </span>
        </div>

        <h1 class="text-2xl sm:text-4xl font-black text-[#111111] dark:text-white tracking-tight uppercase mb-3">
            Piece Not Found
        </h1>

        <p class="text-xs sm:text-sm text-neutral-500 dark:text-neutral-400 max-w-md mx-auto leading-relaxed mb-8">
            The drop, collection, or page you are looking for may have sold out, moved, or no longer exists.
        </p>

        <!-- Minimal Pill Search Box -->
        <form action="/shop" method="GET" class="max-w-md mx-auto mb-6">
            <div class="flex items-center rounded-full border border-neutral-300 dark:border-neutral-700 focus-within:border-[#111111] dark:focus-within:border-white bg-white dark:bg-neutral-900 p-1.5 transition shadow-xs">
                <span class="pl-3.5 text-neutral-400 shrink-0">
                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                </span>
                <input
                    type="text"
                    name="search"
                    placeholder="Search oversized tees, hoodies, cargos..."
                    class="w-full bg-transparent text-xs sm:text-sm text-[#111111] dark:text-white px-3 py-2 outline-none placeholder-neutral-400 font-medium"
                    required
                >
                <button type="submit" class="bg-[#111111] text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] px-5 py-2.5 rounded-full font-black text-[11px] uppercase tracking-[0.14em] transition hover:opacity-90 active:scale-95 shrink-0 cursor-pointer">
                    Search
                </button>
            </div>
        </form>

        <!-- Quick Category / Trending Suggestions -->
        <div class="flex flex-wrap items-center justify-center gap-2 mb-9">
            <span class="text-[10px] uppercase font-bold tracking-[0.18em] text-neutral-400 mr-1">Explore:</span>
            <?php if (!empty($suggested_categories)): ?>
                <?php foreach ($suggested_categories as $scat): ?>
                    <a href="/category/<?= htmlspecialchars($scat['slug']); ?>" class="text-[11px] font-semibold px-3 py-1 rounded-full bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 text-neutral-700 dark:text-neutral-300 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black transition">
                        <?= htmlspecialchars($scat['name']); ?>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <a href="/shop?filter=new" class="text-[11px] font-semibold px-3 py-1 rounded-full bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 text-neutral-700 dark:text-neutral-300 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black transition">New Drops</a>
                <a href="/shop?search=Oversized" class="text-[11px] font-semibold px-3 py-1 rounded-full bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 text-neutral-700 dark:text-neutral-300 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black transition">Oversized Tees</a>
                <a href="/shop?search=Hoodie" class="text-[11px] font-semibold px-3 py-1 rounded-full bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 text-neutral-700 dark:text-neutral-300 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black transition">Hoodies</a>
                <a href="/shop?search=Cargo" class="text-[11px] font-semibold px-3 py-1 rounded-full bg-white dark:bg-neutral-900 border border-neutral-200/90 dark:border-neutral-800 text-neutral-700 dark:text-neutral-300 hover:bg-[#111111] hover:text-[#FAF8F5] hover:border-[#111111] dark:hover:bg-white dark:hover:text-black transition">Cargos</a>
            <?php endif; ?>
        </div>

        <!-- Primary Action Buttons -->
        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="/" class="inline-flex items-center gap-2 bg-[#111111] hover:bg-neutral-800 text-[#FAF8F5] dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white font-black text-xs uppercase tracking-[0.14em] px-6 py-3.5 rounded-full transition active:scale-95">
                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
                </svg>
                <span>Back to Home</span>
            </a>
            <a href="/shop" class="inline-flex items-center gap-2 bg-white hover:bg-[#F2EFE9] text-[#111111] dark:bg-neutral-900 dark:text-white dark:hover:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 font-bold text-xs uppercase tracking-[0.14em] px-6 py-3.5 rounded-full transition active:scale-95">
                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/>
                </svg>
                <span>Shop All Apparel</span>
            </a>
        </div>

    </div>
</section>