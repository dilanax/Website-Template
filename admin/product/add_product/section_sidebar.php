<!-- 1. Publish Status Box -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Publish Status</h3>
    
    <div class="mb-4">
        <label class="text-xs font-bold text-slate-600 block mb-1.5">Publish Timestamp</label>
        <input type="datetime-local" name="publish_date" value="<?php echo date('Y-m-d\TH:i'); ?>" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-semibold rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800">
        <p class="text-[11px] text-slate-400 mt-1.5">Current timestamp publishes immediately.</p>
    </div>

    <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100">
        <button type="submit" name="save_draft" class="bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold py-3 rounded-xl text-xs sm:text-sm uppercase tracking-wider transition">Draft</button>
        <button type="submit" name="publish" class="bg-slate-900 hover:bg-black text-white font-bold py-3 rounded-xl text-xs sm:text-sm uppercase tracking-wider transition shadow-sm">Publish</button>
    </div>
</div>

<!-- 2. Categories -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Categories</h3>
    <div class="max-h-64 overflow-y-auto pr-1 bg-slate-50 p-4 rounded-2xl border border-slate-200">
        <?php renderCategories($categoryTree); ?>
    </div>
</div>

<!-- 3. Brand / Collection -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Brand / Collection</h3>
    <select name="brand_id" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-semibold rounded-xl px-4 py-3 text-xs sm:text-sm outline-none focus:border-slate-800 cursor-pointer">
        <option value="">Select Brand...</option>
        <?php foreach ($brands as $brand): ?>
            <option value="<?php echo $brand['id']; ?>">
                <?php echo htmlspecialchars($brand['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<!-- 4. Product Tags -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Tags</h3>
    <input type="text" name="tags" placeholder="Slim fit, Premium, Summer" class="w-full bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800 placeholder-slate-400">
    <p class="text-[11px] text-slate-400 mt-1.5">Separate tags using commas.</p>
</div>

<!-- 5. Modern Cover & Gallery with Live AJAX Progress -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-6">
    
    <!-- Cover Image Section -->
    <div>
        <div class="flex justify-between items-center border-b border-slate-100 pb-2.5 mb-3.5">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Cover Image *</h3>
            <span class="text-[11px] font-mono text-slate-400 font-semibold">Auto-WebP</span>
        </div>

        <input type="hidden" name="main_image_path" id="main_image_path" value="">

        <!-- Dropzone -->
        <div id="main_image_dropzone" class="relative border-2 border-dashed border-slate-200 hover:border-slate-800 rounded-2xl p-6 text-center bg-slate-50 hover:bg-slate-100 transition cursor-pointer group">
            <input type="file" id="main_image_input" accept="image/png,image/jpeg,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
            <div class="flex flex-col items-center justify-center py-1">
                <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 text-slate-700 flex items-center justify-center mb-2.5 group-hover:scale-105 transition shadow-2xs">
                    <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </div>
                <span class="text-sm font-bold text-slate-800">Upload or Drag Cover</span>
                <span class="text-xs text-slate-400 mt-0.5 font-mono">PNG, JPG or WEBP</span>
            </div>
        </div>

        <!-- Live Upload Progress -->
        <div id="main_progress_box" class="hidden mt-3.5 bg-slate-50 border border-slate-200 p-3.5 rounded-2xl space-y-2">
            <div class="flex justify-between text-xs font-bold">
                <span class="text-slate-600">Compressing & Converting to WebP...</span>
                <span id="main_progress_percent" class="text-slate-900 font-mono">0%</span>
            </div>
            <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                <div id="main_progress_bar" class="bg-slate-900 h-full w-0 transition-all duration-150"></div>
            </div>
        </div>

        <!-- Preview Chip -->
        <div id="main_image_preview_container" class="hidden mt-3.5 relative text-center bg-slate-50 p-4 rounded-2xl border border-slate-200">
            <img id="main_image_preview" src="" alt="Cover" class="w-36 aspect-[2/3] object-cover rounded-xl border border-slate-200 mx-auto shadow-sm">
            <button type="button" id="remove_main_image_btn" class="absolute top-2.5 right-2.5 bg-slate-900/80 hover:bg-rose-600 text-white rounded-full p-1.5 transition active:scale-95 shadow-xs" title="Remove image">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <span class="text-xs font-mono font-semibold text-slate-600 mt-2.5 block truncate px-2" id="main_image_name"></span>
        </div>
    </div>

    <!-- Gallery Extra Images Section -->
    <div class="border-t border-slate-100 pt-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Gallery Images</h3>
            <span class="text-xs font-mono text-slate-400 font-semibold" id="gallery_count_text">0 files</span>
        </div>

        <!-- Gallery Dropzone -->
        <div id="gallery_dropzone" class="relative border-2 border-dashed border-slate-200 hover:border-slate-800 rounded-2xl p-4 text-center bg-slate-50 hover:bg-slate-100 transition cursor-pointer mb-3.5">
            <input type="file" id="gallery_input" accept="image/png,image/jpeg,image/webp" multiple class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
            <div class="flex items-center justify-center gap-2 py-1 text-slate-700">
                <svg class="w-5 h-5 text-slate-600 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span class="text-xs sm:text-sm font-bold">Add Extra Gallery Photos</span>
            </div>
        </div>

        <!-- Gallery Batch Progress -->
        <div id="gallery_progress_box" class="hidden mb-3.5 bg-slate-50 border border-slate-200 p-3.5 rounded-2xl space-y-2">
            <div class="flex justify-between text-xs font-bold">
                <span class="text-slate-600">Processing Gallery Queue...</span>
                <span id="gallery_progress_percent" class="text-slate-900 font-mono">0%</span>
            </div>
            <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                <div id="gallery_progress_bar" class="bg-slate-900 h-full w-0 transition-all duration-150"></div>
            </div>
        </div>

        <!-- Dynamic Gallery Chips Container -->
        <div id="gallery_preview_container" class="flex flex-wrap gap-3"></div>
    </div>

</div>