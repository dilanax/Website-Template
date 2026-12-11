<!-- Title & Permalink -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs">
    <div class="flex items-center justify-between mb-2">
        <label class="block text-xs sm:text-sm font-bold uppercase tracking-wider text-slate-700">Product Title *</label>
        <span class="text-xs text-slate-400 font-semibold">Required</span>
    </div>
    <input type="text" name="name" id="product_title" value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" required placeholder="e.g. Classic Oxford Slim Fit Shirt" class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-800 text-lg sm:text-xl font-bold text-slate-900 placeholder-slate-400 rounded-2xl px-5 py-3.5 outline-none transition mb-3.5">
    
    <div class="flex flex-col sm:flex-row sm:items-center text-xs sm:text-sm text-slate-600 font-medium gap-1.5 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
        <span class="shrink-0 font-bold text-slate-700">Permalink:</span>
        <span class="truncate text-slate-400 font-mono">/product/</span>
        <input type="text" name="slug" id="product_slug" value="<?php echo htmlspecialchars($product['slug'] ?? ''); ?>" required class="bg-transparent border-none focus:ring-0 text-slate-900 p-0 font-mono font-bold text-xs sm:text-sm w-full outline-none">
    </div>
</div>

<!-- Full Description (Word-Style Rich Text Editor) -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Overview &amp; Full Description</h3>
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            Supports Word / Docs Paste
        </span>
    </div>
    <textarea name="description" id="product_description" rows="10" placeholder="Detailed product specifications, materials, design, cut and care instructions..."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
</div>

<!-- Short Synopsis / Description -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3">Short Synopsis</h3>
    <textarea name="short_description" rows="3" placeholder="Brief summary shown on catalog cards and quick views..." class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-800 text-slate-800 text-sm sm:text-base rounded-2xl p-4 sm:p-5 outline-none transition placeholder-slate-400 leading-relaxed"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
</div>

<!-- Search Engine Optimization (SEO) -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-7 shadow-xs">
    <div class="flex items-center gap-2.5 mb-5 border-b border-slate-100 pb-3.5">
        <svg class="w-5 h-5 text-slate-700 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Search Engine Optimization (SEO)</h3>
    </div>
    <div class="space-y-4">
        <div>
            <label class="text-xs sm:text-sm font-bold text-slate-700 block mb-1.5">Focus Keywords</label>
            <input type="text" name="focus_keywords" value="<?php echo htmlspecialchars($product['focus_keywords'] ?? ''); ?>" placeholder="e.g. linen shirt, formal trousers, casual wear" class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-800 text-slate-900 rounded-xl px-4 py-3 text-sm outline-none transition placeholder-slate-400">
        </div>
        <div>
            <label class="text-xs sm:text-sm font-bold text-slate-700 block mb-1.5">Meta Title</label>
            <input type="text" name="meta_title" value="<?php echo htmlspecialchars($product['meta_title'] ?? ''); ?>" id="seo_title_input" placeholder="Google search title..." class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-800 text-slate-900 rounded-xl px-4 py-3 text-sm outline-none transition placeholder-slate-400">
        </div>
        <div>
            <label class="text-xs sm:text-sm font-bold text-slate-700 block mb-1.5">Meta Description</label>
            <textarea name="meta_description" id="seo_desc_input" rows="2" placeholder="Google snippet description..." class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-800 text-slate-900 rounded-xl px-4 py-3 text-sm outline-none transition placeholder-slate-400"><?php echo htmlspecialchars($product['meta_description'] ?? ''); ?></textarea>
        </div>
    </div>
</div>

<!-- TinyMCE Word-Style Rich Text Editor Engine -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<style>
    .tox-tinymce {
        border-radius: 1rem !important;
        border: 1px solid #e2e8f0 !important;
        overflow: hidden;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }
    .tox .tox-toolbar, .tox .tox-toolbar__overflow, .tox .tox-toolbar__primary {
        background-color: #f8fafc !important;
        border-bottom: 1px solid #e2e8f0 !important;
    }
    .tox .tox-statusbar {
        border-top: 1px solid #e2e8f0 !important;
        background-color: #f8fafc !important;
    }
    .tox .tox-tbtn:hover {
        background: #e2e8f0 !important;
    }
</style>
<script>
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '#product_description',
            height: 380,
            menubar: false,
            plugins: 'advlist autolink lists link table code wordcount fullscreen paste',
            toolbar: 'undo redo | blocks | bold italic underline forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table link code fullscreen',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; font-size: 14px; line-height: 1.6; color: #1e293b; padding: 14px; } table { border-collapse: collapse; width: 100%; margin-bottom: 1rem; } table td, table th { border: 1px solid #cbd5e1; padding: 8px 12px; } th { background-color: #f8fafc; font-weight: bold; }',
            branding: false,
            promotion: false,
            paste_data_images: true,
            paste_as_text: false,
            setup: function(editor) {
                // Continuous background synchronization to textarea
                editor.on('change keyup paste input undo redo', function() {
                    editor.save();
                });
            }
        });

        // Ensure textarea is 100% updated before form submit
        const parentForm = document.querySelector('#product_description')?.closest('form');
        if (parentForm) {
            parentForm.addEventListener('submit', function() {
                if (tinymce.get('product_description')) {
                    tinymce.get('product_description').save();
                }
            });
        }
    }
</script>