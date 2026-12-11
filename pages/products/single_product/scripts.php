<style>
    /* Custom Scrollbar for Image Galleries & Drawers */
    .drawer-scrollbar::-webkit-scrollbar,
    .custom-scrollbar::-webkit-scrollbar { 
        height: 4px; 
        width: 4px; 
    }
    .drawer-scrollbar::-webkit-scrollbar-track,
    .custom-scrollbar::-webkit-scrollbar-track { 
        background: transparent; 
    }
    .drawer-scrollbar::-webkit-scrollbar-thumb,
    .custom-scrollbar::-webkit-scrollbar-thumb { 
        background: #d4d4d4; 
        border-radius: 9999px; 
    }
    html.dark .drawer-scrollbar::-webkit-scrollbar-thumb,
    html.dark .custom-scrollbar::-webkit-scrollbar-thumb { 
        background: #262626; 
    }
    .drawer-scrollbar::-webkit-scrollbar-thumb:hover,
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { 
        background: #737373; 
    }
</style>

<script>
    /**
     * Universal Toast Notification Trigger
     */
    window.showSiteToast = function(title = 'Bag Updated', message = 'Item added to your shopping bag.') {
        const toast = document.getElementById('toast-container');
        if (!toast) return;

        const titleEl = document.getElementById('toast-title');
        const msgEl = document.getElementById('toast-msg');

        if (titleEl) titleEl.innerText = title;
        if (msgEl) msgEl.innerText = message;

        toast.classList.remove('pointer-events-none', 'translate-x-full', 'opacity-0');
        toast.classList.add('pointer-events-auto', 'translate-x-0', 'opacity-100');

        if (window.__toastTimeout) clearTimeout(window.__toastTimeout);
        window.__toastTimeout = setTimeout(() => {
            toast.classList.remove('translate-x-0', 'opacity-100');
            toast.classList.add('translate-x-full', 'opacity-0', 'pointer-events-none');
        }, 3500);
    };

    /**
     * Global Listener for Cart Updates across the page
     */
    document.addEventListener('cartUpdated', function(e) {
        const qty = e.detail?.quantity || 1;
        const msg = e.detail?.message || `${qty} piece(s) added to shopping bag.`;
        window.showSiteToast('Bag Updated', msg);
    });

    /**
     * Smooth Anchor Scrolling for Reviews & Size Guide
     */
    document.querySelectorAll('a[href^="#reviews-section"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            if (typeof switchTab === 'function') {
                switchTab('reviews');
            }
            const target = document.getElementById('reviews-section');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    /**
     * Global Fallbacks for functions (defined only if not already declared)
     */
    if (typeof window.changeQty === 'undefined') {
        window.changeQty = function(delta) {
            const input = document.getElementById('qty-input');
            if (!input) return;
            let val = parseInt(input.value, 10) || 1;
            let min = parseInt(input.getAttribute('min'), 10) || 1;
            let max = parseInt(input.getAttribute('max'), 10) || 999;
            val += delta;
            if (val >= min && val <= max) {
                input.value = val;
            }
        };
    }

    if (typeof window.switchTab === 'undefined') {
        window.switchTab = function(tab) {
            const btnDesc = document.getElementById('tab-btn-desc');
            const btnReviews = document.getElementById('tab-btn-reviews');
            const contentDesc = document.getElementById('tab-desc');
            const contentReviews = document.getElementById('tab-reviews');

            if (!btnDesc || !btnReviews || !contentDesc || !contentReviews) return;

            if (tab === 'desc') {
                btnDesc.classList.add('text-black', 'dark:text-white', 'border-black', 'dark:border-white');
                btnDesc.classList.remove('text-neutral-400', 'border-transparent');
                btnReviews.classList.remove('text-black', 'dark:text-white', 'border-black', 'dark:border-white');
                btnReviews.classList.add('text-neutral-400', 'border-transparent');
                contentDesc.classList.remove('hidden');
                contentReviews.classList.add('hidden');
            } else {
                btnReviews.classList.add('text-black', 'dark:text-white', 'border-black', 'dark:border-white');
                btnReviews.classList.remove('text-neutral-400', 'border-transparent');
                btnDesc.classList.remove('text-black', 'dark:text-white', 'border-black', 'dark:border-white');
                btnDesc.classList.add('text-neutral-400', 'border-transparent');
                contentReviews.classList.remove('hidden');
                contentDesc.classList.add('hidden');
            }
        };
    }
</script>