<!-- 1. Publish Status Box -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Publish Status</h3>
    
    <div class="flex items-center justify-between text-xs sm:text-sm mb-3.5">
        <span class="text-slate-500 font-bold">Current Status:</span>
        <span class="font-extrabold uppercase px-2.5 py-0.5 rounded-md <?php echo ($product['status'] ?? 'draft') === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'; ?>">
            <?php echo htmlspecialchars($product['status'] ?? 'draft'); ?>
        </span>
    </div>

    <div class="mb-4">
        <label class="text-xs font-bold text-slate-600 block mb-1.5">Publish Timestamp</label>
        <input type="datetime-local" name="publish_date" value="<?php echo date('Y-m-d\TH:i', strtotime($product['publish_date'] ?? date('Y-m-d H:i:s'))); ?>" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-semibold rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800">
    </div>

    <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100">
        <button type="submit" name="save_draft" class="bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold py-3 rounded-xl text-xs sm:text-sm uppercase tracking-wider transition">Draft</button>
        <button type="submit" name="publish" class="bg-slate-900 hover:bg-black text-white font-bold py-3 rounded-xl text-xs sm:text-sm uppercase tracking-wider transition shadow-sm">Update</button>
    </div>
</div>

<!-- 2. Categories -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Categories</h3>
    <div class="max-h-64 overflow-y-auto pr-1 bg-slate-50 p-4 rounded-2xl border border-slate-200">
        <?php renderCategories($categoryTree, $selected_categories); ?>
    </div>
</div>

<!-- 3. Brand / Collection -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Brand / Collection</h3>
    <select name="brand_id" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-semibold rounded-xl px-4 py-3 text-xs sm:text-sm outline-none focus:border-slate-800 cursor-pointer">
        <option value="">Select Brand...</option>
        <?php foreach ($brands as $brand): ?>
            <option value="<?php echo $brand['id']; ?>" <?php echo ($product['brand_id'] ?? '') == $brand['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($brand['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<!-- 4. Product Tags -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
    <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider mb-3.5 border-b border-slate-100 pb-2.5">Tags</h3>
    <input type="text" name="tags" value="<?php echo htmlspecialchars($product['tags'] ?? ''); ?>" placeholder="Slim fit, Premium, Summer" class="w-full bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800 placeholder-slate-400">
    <p class="text-[11px] text-slate-400 mt-1.5">Separate tags using commas.</p>
</div>

<!-- 5. Product Cover & Gallery Images -->
<div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-6">
    
    <!-- Cover Image Section -->
    <div id="cover_image_widget">
        <div class="flex justify-between items-center border-b border-slate-100 pb-2.5 mb-3.5">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Cover Image *</h3>
            <span class="text-[11px] font-mono text-slate-400 font-semibold">Auto-WebP</span>
        </div>

        <input type="hidden" id="existing_main_image" name="existing_main_image" value="<?php echo htmlspecialchars($product['main_image'] ?? ''); ?>">
        <input type="hidden" id="remove_main_image" name="remove_main_image" value="0">

        <!-- Cover Dropzone -->
        <div id="main_image_dropzone" class="<?php echo !empty($product['main_image']) ? 'hidden' : ''; ?> relative border-2 border-dashed border-slate-200 hover:border-slate-800 rounded-2xl p-6 text-center bg-slate-50 hover:bg-slate-100 transition cursor-pointer group">
            <input type="file" id="main_image_input" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
            <div class="flex flex-col items-center justify-center py-1 pointer-events-none">
                <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 text-slate-700 flex items-center justify-center mb-2.5 group-hover:scale-105 transition shadow-2xs">
                    <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </div>
                <span class="text-sm font-bold text-slate-800">Choose Cover Image</span>
                <span class="text-xs text-slate-400 mt-0.5 font-mono">Any format &bull; Compressed to WebP</span>
            </div>
        </div>

        <!-- Cover Upload Progress Bar -->
        <div id="main_image_progress_box" class="hidden mt-3 p-3.5 bg-slate-50 border border-slate-200 rounded-2xl space-y-1.5">
            <div class="flex justify-between items-center text-xs font-bold text-slate-700">
                <span id="main_image_progress_status">Compressing image...</span>
                <span id="main_image_progress_percent" class="font-mono">0%</span>
            </div>
            <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                <div id="main_image_progress_bar" class="bg-slate-900 h-2 rounded-full transition-all duration-150" style="width: 0%"></div>
            </div>
        </div>

        <!-- Cover Preview Container -->
        <div id="main_image_preview_container" class="<?php echo empty($product['main_image']) ? 'hidden' : ''; ?> relative text-center bg-slate-50 p-4 rounded-2xl border border-slate-200 mt-3">
            <img id="main_image_preview" src="<?php echo !empty($product['main_image']) ? '/' . ltrim(htmlspecialchars($product['main_image']), '/') : ''; ?>" alt="Cover" class="w-36 aspect-[2/3] object-cover rounded-xl border border-slate-200 mx-auto shadow-sm">
            <button type="button" id="remove_main_image_btn" class="absolute top-2.5 right-2.5 bg-slate-900/80 hover:bg-rose-600 text-white rounded-full p-1.5 transition active:scale-95 shadow-xs cursor-pointer" title="Remove image">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <span class="text-xs font-mono font-semibold text-slate-600 mt-2.5 block truncate px-2" id="main_image_name"><?php echo !empty($product['main_image']) ? basename($product['main_image']) : ''; ?></span>
        </div>
    </div>

    <!-- Gallery Extra Images Section -->
    <div class="border-t border-slate-100 pt-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Gallery Images</h3>
            <span class="text-xs font-mono text-slate-400 font-semibold" id="gallery_count_text"></span>
        </div>

        <!-- Gallery Dropzone -->
        <div id="gallery_dropzone" class="relative border-2 border-dashed border-slate-200 hover:border-slate-800 rounded-2xl p-4 text-center bg-slate-50 hover:bg-slate-100 transition cursor-pointer mb-3.5 group">
            <input type="file" id="gallery_input" accept="image/*" multiple class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
            <div class="flex items-center justify-center gap-2 py-1 text-slate-700 pointer-events-none">
                <svg class="w-5 h-5 text-slate-600 stroke-[2] group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span class="text-xs sm:text-sm font-bold">Add Extra Gallery Photos</span>
            </div>
        </div>

        <!-- Gallery Upload Progress Bar Box -->
        <div id="gallery_progress_box" class="hidden mb-3.5 p-3.5 bg-slate-50 border border-slate-200 rounded-2xl space-y-1.5">
            <div class="flex justify-between items-center text-xs font-bold text-slate-700">
                <span id="gallery_progress_status">Processing gallery photos...</span>
                <span id="gallery_progress_percent" class="font-mono">0%</span>
            </div>
            <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                <div id="gallery_progress_bar" class="bg-slate-900 h-2 rounded-full transition-all duration-150" style="width: 0%"></div>
            </div>
        </div>

        <!-- Dynamic Gallery Chips Container -->
        <div id="gallery_preview_container" class="flex flex-wrap gap-3">
            <?php 
            $saved_gallery = !empty($product['gallery']) ? json_decode($product['gallery'], true) : []; 
            if (is_array($saved_gallery)):
                foreach ($saved_gallery as $g_img):
                    if (empty($g_img)) continue;
            ?>
                <div class="gallery-item relative group w-20 aspect-[2/3] rounded-2xl overflow-hidden border border-slate-200 shadow-xs bg-slate-100 shrink-0">
                    <input type="hidden" name="retained_gallery[]" value="<?php echo htmlspecialchars($g_img); ?>">
                    <img src="/<?php echo ltrim(htmlspecialchars($g_img), '/'); ?>" class="w-full h-full object-cover">
                    <button type="button" class="btn-remove-gallery-item absolute top-1.5 right-1.5 w-6 h-6 bg-slate-900/80 hover:bg-rose-600 text-white rounded-full flex items-center justify-center transition shadow-sm active:scale-95 cursor-pointer" title="Remove this photo">
                        <svg class="w-3.5 h-3.5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            <?php 
                endforeach;
            endif;
            ?>
        </div>
    </div>

</div>

<!-- ========================================================================= -->
<!-- ⚙️ SCRIPTS: SIDEBAR COVER & GALLERY AJAX COMPRESSION UPLOAD & PROGRESS     -->
<!-- ========================================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const actionUrl = 'edit_product_action.php';

    // -------------------------------------------------------------
    // 1. REUSABLE CANVAS RESIZE & WEBP COMPRESSION
    // -------------------------------------------------------------
    function compressToWebP(file, maxWidth = 1600, maxHeight = 1600, quality = 0.85) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = function(e) {
                const img = new Image();
                img.src = e.target.result;
                img.onload = function() {
                    let width = img.width;
                    let height = img.height;

                    if (width > height) {
                        if (width > maxWidth) {
                            height = Math.round((height * maxWidth) / width);
                            width = maxWidth;
                        }
                    } else {
                        if (height > maxHeight) {
                            width = Math.round((width * maxHeight) / height);
                            height = maxHeight;
                        }
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);

                    canvas.toBlob(function(blob) {
                        if (!blob) {
                            resolve({ file: file, dataUrl: e.target.result });
                            return;
                        }
                        const cleanName = (file.name ? file.name.replace(/\.[^/.]+$/, "") : "image") + ".webp";
                        const compressedFile = new File([blob], cleanName, {
                            type: 'image/webp',
                            lastModified: Date.now()
                        });
                        resolve({
                            file: compressedFile,
                            dataUrl: URL.createObjectURL(blob)
                        });
                    }, 'image/webp', quality);
                };
                img.onerror = () => reject(new Error("Image decoding failed"));
            };
            reader.onerror = () => reject(new Error("File reading failed"));
        });
    }

    // -------------------------------------------------------------
    // 2. COVER IMAGE: AJAX UPLOAD + PROGRESS + REMOVE
    // -------------------------------------------------------------
    const mainInput         = document.getElementById('main_image_input');
    const existingMainInput = document.getElementById('existing_main_image');
    const removeMainInput   = document.getElementById('remove_main_image');
    const mainDropzone      = document.getElementById('main_image_dropzone');
    const mainPreviewBox    = document.getElementById('main_image_preview_container');
    const mainPreviewImg    = document.getElementById('main_image_preview');
    const mainImageName     = document.getElementById('main_image_name');
    const removeMainBtn     = document.getElementById('remove_main_image_btn');
    const mainProgressBox   = document.getElementById('main_image_progress_box');
    const mainProgressBar   = document.getElementById('main_image_progress_bar');
    const mainStatusText    = document.getElementById('main_image_progress_status');
    const mainPercentText   = document.getElementById('main_image_progress_percent');

    if (mainInput) {
        mainInput.addEventListener('change', async function() {
            const file = this.files[0];
            if (!file) return;

            if (!file.type.match('image.*')) {
                alert('Please select a valid image file (PNG, JPG, WEBP, etc.).');
                this.value = '';
                return;
            }

            mainDropzone.classList.add('hidden');
            mainPreviewBox.classList.add('hidden');
            mainProgressBox.classList.remove('hidden');
            mainProgressBar.style.width = '0%';
            mainPercentText.textContent = '0%';
            mainStatusText.textContent = 'Compressing to WebP...';

            try {
                const comp = await compressToWebP(file, 1600, 1600, 0.85);
                mainStatusText.textContent = 'Uploading Cover Image...';

                const formData = new FormData();
                formData.append('ajax_action', 'upload_main_image');
                formData.append('main_image', comp.file);
                formData.append('old_image', existingMainInput.value || '');

                const xhr = new XMLHttpRequest();
                xhr.open('POST', actionUrl, true);

                xhr.upload.addEventListener('progress', function(ev) {
                    if (ev.lengthComputable) {
                        const percent = Math.round((ev.loaded / ev.total) * 100);
                        mainProgressBar.style.width = percent + '%';
                        mainPercentText.textContent = percent + '%';
                        if (percent === 100) mainStatusText.textContent = 'Saving WebP Image...';
                    }
                });

                xhr.onload = function() {
                    mainProgressBox.classList.add('hidden');
                    mainInput.value = '';

                    try {
                        const data = JSON.parse(xhr.responseText);
                        if (xhr.status === 200 && data.status === 'success') {
                            existingMainInput.value = data.image_path;
                            removeMainInput.value = '0';
                            mainPreviewImg.src = data.image_url;
                            if (mainImageName) mainImageName.textContent = data.image_path.split('/').pop();

                            mainPreviewBox.classList.remove('hidden');
                            mainDropzone.classList.add('hidden');
                        } else {
                            throw new Error(data.message || 'Cover upload failed');
                        }
                    } catch (err) {
                        alert('Upload Error: ' + err.message);
                        mainDropzone.classList.remove('hidden');
                    }
                };

                xhr.onerror = function() {
                    mainProgressBox.classList.add('hidden');
                    mainDropzone.classList.remove('hidden');
                    alert('Network error while uploading cover image.');
                };

                xhr.send(formData);

            } catch (err) {
                mainProgressBox.classList.add('hidden');
                mainDropzone.classList.remove('hidden');
                alert('Image optimization failed: ' + err.message);
            }
        });

        removeMainBtn?.addEventListener('click', function() {
            const currentPath = existingMainInput.value;
            if (currentPath) {
                const formData = new FormData();
                formData.append('ajax_action', 'remove_image');
                formData.append('image_path', currentPath);
                fetch(actionUrl, { method: 'POST', body: formData }).catch(() => {});
            }

            existingMainInput.value = '';
            removeMainInput.value = '1';
            mainInput.value = '';
            mainPreviewImg.src = '';
            mainPreviewBox.classList.add('hidden');
            mainDropzone.classList.remove('hidden');
        });
    }

    // -------------------------------------------------------------
    // 3. GALLERY: MULTI-IMAGE AJAX UPLOAD + PROGRESS + REMOVE
    // -------------------------------------------------------------
    const galleryInput       = document.getElementById('gallery_input');
    const galleryContainer   = document.getElementById('gallery_preview_container');
    const galleryCountText   = document.getElementById('gallery_count_text');
    const galleryProgressBox = document.getElementById('gallery_progress_box');
    const galleryProgressBar = document.getElementById('gallery_progress_bar');
    const galleryStatusText  = document.getElementById('gallery_progress_status');
    const galleryPercentText = document.getElementById('gallery_progress_percent');

    function updateGalleryCount() {
        if (!galleryCountText || !galleryContainer) return;
        const total = galleryContainer.querySelectorAll('.gallery-item').length;
        galleryCountText.textContent = total > 0 ? `(${total} photo${total > 1 ? 's' : ''})` : '';
    }
    updateGalleryCount();

    function createGalleryChipHtml(imagePath, imageUrl) {
        return `
        <div class="gallery-item relative group w-20 aspect-[2/3] rounded-2xl overflow-hidden border border-slate-200 shadow-xs bg-slate-100 shrink-0">
            <input type="hidden" name="retained_gallery[]" value="${imagePath}">
            <img src="${imageUrl}" class="w-full h-full object-cover">
            <button type="button" class="btn-remove-gallery-item absolute top-1.5 right-1.5 w-6 h-6 bg-slate-900/80 hover:bg-rose-600 text-white rounded-full flex items-center justify-center transition shadow-sm active:scale-95 cursor-pointer" title="Remove this photo">
                <svg class="w-3.5 h-3.5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>`;
    }

    function uploadSingleGalleryFile(file, index, total) {
        return new Promise(async (resolve, reject) => {
            try {
                galleryStatusText.textContent = `Optimizing (${index + 1}/${total})...`;
                const comp = await compressToWebP(file, 1600, 1600, 0.85);

                galleryStatusText.textContent = `Uploading (${index + 1}/${total})...`;

                const formData = new FormData();
                formData.append('ajax_action', 'upload_gallery_image');
                formData.append('gallery_image', comp.file);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', actionUrl, true);

                xhr.upload.addEventListener('progress', function(ev) {
                    if (ev.lengthComputable) {
                        const filePercent = Math.round((ev.loaded / ev.total) * 100);
                        const overallPercent = Math.round(((index + (filePercent / 100)) / total) * 100);
                        galleryProgressBar.style.width = overallPercent + '%';
                        galleryPercentText.textContent = overallPercent + '%';
                    }
                });

                xhr.onload = function() {
                    try {
                        const data = JSON.parse(xhr.responseText);
                        if (xhr.status === 200 && data.status === 'success') {
                            resolve(data);
                        } else {
                            reject(new Error(data.message || 'Gallery upload failed'));
                        }
                    } catch (e) {
                        reject(new Error('Invalid server response'));
                    }
                };

                xhr.onerror = () => reject(new Error('Network error'));
                xhr.send(formData);

            } catch (err) {
                reject(err);
            }
        });
    }

    if (galleryInput) {
        galleryInput.addEventListener('change', async function() {
            const files = Array.from(this.files).filter(f => f.type.match('image.*'));
            if (!files.length) return;

            galleryProgressBox.classList.remove('hidden');
            galleryProgressBar.style.width = '0%';
            galleryPercentText.textContent = '0%';

            for (let i = 0; i < files.length; i++) {
                try {
                    const result = await uploadSingleGalleryFile(files[i], i, files.length);
                    galleryContainer.insertAdjacentHTML('beforeend', createGalleryChipHtml(result.image_path, result.image_url));
                    updateGalleryCount();
                } catch (err) {
                    console.error('Gallery image upload failed:', err);
                }
            }

            galleryProgressBar.style.width = '100%';
            galleryPercentText.textContent = '100%';
            galleryStatusText.textContent = 'Complete!';

            setTimeout(() => {
                galleryProgressBox.classList.add('hidden');
                galleryInput.value = '';
            }, 600);
        });

        // Event delegation for removing any gallery item
        galleryContainer.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-remove-gallery-item');
            if (!btn) return;

            const item = btn.closest('.gallery-item');
            if (!item) return;

            const hiddenInput = item.querySelector('input[name="retained_gallery[]"]');
            const path = hiddenInput ? hiddenInput.value : '';

            if (path) {
                const formData = new FormData();
                formData.append('ajax_action', 'remove_image');
                formData.append('image_path', path);
                fetch(actionUrl, { method: 'POST', body: formData }).catch(() => {});
            }

            item.remove();
            updateGalleryCount();
        });
    }
});
</script>