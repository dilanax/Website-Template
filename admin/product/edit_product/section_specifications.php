<div class="bg-white border border-slate-200/90 rounded-3xl overflow-hidden shadow-xs flex flex-col">
    
    <!-- Tab Bar Header -->
    <div class="bg-slate-50 border-b border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row gap-3 sm:items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-xs"></span>
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Product Specifications</h3>
        </div>
        
        <div class="flex flex-wrap items-center gap-4 w-full sm:w-auto">
            <label class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-700 cursor-pointer select-none">
                <input type="checkbox" name="is_downloadable" id="is_downloadable" value="1" <?php echo ($product['is_downloadable'] ?? 0) == 1 ? 'checked' : ''; ?> class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-0"> 
                <span>Digital / E-File</span>
            </label>
            
            <select name="product_type" id="product_type" class="bg-white border border-slate-200 text-xs sm:text-sm font-bold text-slate-900 rounded-xl px-3.5 py-2.5 outline-none focus:border-slate-800 cursor-pointer shadow-2xs">
                <option value="simple" <?php echo ($product['type'] ?? '') == 'simple' ? 'selected' : ''; ?>>Simple Product</option>
                <option value="variable" <?php echo ($product['type'] ?? '') == 'variable' ? 'selected' : ''; ?>>Variable Product (Sizes / Colors)</option>
                <option value="affiliate" <?php echo ($product['type'] ?? '') == 'affiliate' ? 'selected' : ''; ?>>Affiliate / External Product</option>
            </select>
        </div>
    </div>

    <!-- Layout: Vertical Sidebar Tabs + Panels -->
    <div class="flex flex-col md:flex-row flex-1">
        
        <!-- Tab Navigation Buttons -->
        <div class="w-full md:w-56 bg-slate-50/70 border-b md:border-b-0 md:border-r border-slate-200 flex flex-row md:flex-col overflow-x-auto md:overflow-x-visible shrink-0 p-3 gap-1.5">
            <button type="button" class="tab-btn <?php echo ($product['type'] ?? '') != 'variable' ? 'active text-slate-900 bg-white shadow-xs border border-slate-200 font-bold' : 'text-slate-500 hover:text-slate-900 font-semibold'; ?> whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-general">Pricing</button>
            <button type="button" class="tab-btn <?php echo ($product['type'] ?? '') == 'variable' ? 'active text-slate-900 bg-white shadow-xs border border-slate-200 font-bold' : 'text-slate-500 hover:text-slate-900 font-semibold'; ?> whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-inventory">Inventory / SKU</button>
            <button type="button" class="tab-btn text-slate-500 hover:text-slate-900 font-semibold whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-shipping">Shipping &amp; Parcel</button>
            <button type="button" class="tab-btn text-slate-500 hover:text-slate-900 font-semibold whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-size-chart">Size Chart Guide</button>
            <button type="button" class="tab-btn text-slate-500 hover:text-slate-900 font-semibold whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-linked">Linked Items</button>
            <button type="button" class="tab-btn text-slate-500 hover:text-slate-900 font-semibold whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-attributes">Attributes</button>
            <button type="button" class="tab-btn <?php echo ($product['type'] ?? '') == 'variable' ? '' : 'hidden'; ?> text-slate-500 hover:text-slate-900 font-semibold whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-variations" id="nav-variations">Variations</button>
            <button type="button" class="tab-btn <?php echo ($product['type'] ?? '') == 'affiliate' ? '' : 'hidden'; ?> text-slate-500 hover:text-slate-900 font-semibold whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-affiliate" id="nav-affiliate">Affiliate Link</button>
            <button type="button" class="tab-btn <?php echo ($product['is_downloadable'] ?? 0) == 1 ? '' : 'hidden'; ?> text-slate-500 hover:text-slate-900 font-semibold whitespace-nowrap text-left px-4 py-3 text-xs sm:text-sm rounded-xl transition" data-target="tab-download" id="nav-download">Digital Product</button>
        </div>

        <!-- Panels Content -->
        <div class="flex-1 p-5 sm:p-7 bg-white min-h-[340px]">
            
            <!-- 1. Pricing -->
            <div id="tab-general" class="tab-content <?php echo ($product['type'] ?? '') == 'variable' ? 'hidden' : 'block'; ?> space-y-4 sm:space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Regular Price (Rs.) *</label>
                    <input type="number" step="0.01" name="regular_price" value="<?php echo htmlspecialchars($product['regular_price'] ?? ''); ?>" placeholder="0.00" class="sm:col-span-2 bg-slate-50 border border-slate-200 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 text-sm sm:text-base font-bold outline-none focus:border-slate-800 w-full sm:w-2/3">
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-start">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right mt-2">Sale Price (Rs.)</label>
                    <div class="sm:col-span-2 w-full sm:w-2/3">
                        <input type="number" step="0.01" name="sale_price" value="<?php echo htmlspecialchars($product['sale_price'] ?? ''); ?>" placeholder="Optional" class="w-full bg-slate-50 border border-slate-200 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 text-sm sm:text-base font-semibold outline-none focus:border-slate-800">
                        <a href="#" id="schedule_btn" class="text-xs font-bold text-sky-700 hover:underline mt-2 inline-block"><?php echo (!empty($product['sale_price_dates_from'])) ? 'Close schedule' : 'Schedule Sale Duration'; ?></a>
                        
                        <div id="schedule_box" class="<?php echo (!empty($product['sale_price_dates_from'])) ? '' : 'hidden'; ?> mt-3 p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                            <div>
                                <label class="text-xs font-bold text-slate-600 block mb-1 uppercase">Sale Start Date</label>
                                <input type="date" name="sale_price_dates_from" value="<?php echo htmlspecialchars($product['sale_price_dates_from'] ?? ''); ?>" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-600 block mb-1 uppercase">Sale End Date</label>
                                <input type="date" name="sale_price_dates_to" value="<?php echo htmlspecialchars($product['sale_price_dates_to'] ?? ''); ?>" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center border-t border-slate-100 pt-4 mt-2">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Tax Status</label>
                    <select name="tax_status" class="sm:col-span-2 bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800 w-full sm:w-2/3">
                        <option value="none" <?php echo ($product['tax_status'] ?? '') == 'none' ? 'selected' : ''; ?>>None</option>
                        <option value="taxable" <?php echo ($product['tax_status'] ?? '') == 'taxable' ? 'selected' : ''; ?>>Taxable</option>
                    </select>
                </div>
            </div>

            <!-- 2. Inventory & Details -->
            <div id="tab-inventory" class="tab-content <?php echo ($product['type'] ?? '') == 'variable' ? 'block' : 'hidden'; ?> space-y-4 sm:space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Master SKU / Code</label>
                    <input type="text" name="sku" value="<?php echo htmlspecialchars($product['sku'] ?? ''); ?>" placeholder="e.g. 4M-SHIRT-01" class="sm:col-span-2 bg-slate-50 border border-slate-200 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-mono outline-none focus:border-slate-800 w-full sm:w-2/3">
                </div>

                <div id="variable-inventory-notice" class="<?php echo ($product['type'] ?? '') == 'variable' ? '' : 'hidden'; ?> p-4 bg-sky-50 border border-sky-200 rounded-2xl text-sky-900 text-xs sm:text-sm">
                    <p class="font-bold flex items-center gap-2">
                        <svg class="w-4 h-4 text-sky-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Individual Stock Control Active</span>
                    </p>
                    <p class="text-sky-700 mt-1 leading-relaxed">
                        This is a <strong>Variable Product</strong>. Quantities and specific stock limits are managed individually for each size/variation under the <strong>Variations</strong> tab.
                    </p>
                </div>

                <div class="parent-stock-control space-y-4 sm:space-y-5 <?php echo ($product['type'] ?? '') != 'simple' ? 'hidden' : ''; ?>">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                        <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Manage Stock?</label>
                        <div class="sm:col-span-2 flex items-center">
                            <input type="checkbox" id="manage_stock" name="manage_stock" value="1" <?php echo ($product['manage_stock'] ?? 0) == 1 ? 'checked' : ''; ?> class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-0 cursor-pointer">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center stock-fields <?php echo ($product['manage_stock'] ?? 0) == 1 ? '' : 'hidden'; ?>">
                        <label class="text-xs sm:text-sm font-bold text-slate-900 sm:text-right">Stock Quantity</label>
                        <input type="number" name="stock_quantity" value="<?php echo htmlspecialchars($product['stock_quantity'] ?? ''); ?>" placeholder="0" class="sm:col-span-2 bg-slate-50 border border-slate-300 text-slate-900 rounded-xl px-4 py-2.5 text-sm sm:text-base outline-none focus:border-slate-800 w-full sm:w-1/3 font-bold">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                        <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Stock Status</label>
                        <select name="stock_status" class="sm:col-span-2 bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800 w-full sm:w-2/3">
                            <option value="instock" <?php echo ($product['stock_status'] ?? '') == 'instock' ? 'selected' : ''; ?>>In stock</option>
                            <option value="outofstock" <?php echo ($product['stock_status'] ?? '') == 'outofstock' ? 'selected' : ''; ?>>Out of stock</option>
                            <option value="onbackorder" <?php echo ($product['stock_status'] ?? '') == 'onbackorder' ? 'selected' : ''; ?>>On backorder</option>
                        </select>
                    </div>

                    <div class="border-t border-slate-100 pt-4 mt-2 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                            <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Min Purchase Qty</label>
                            <input type="number" name="min_purchase_qty" value="<?php echo htmlspecialchars($product['min_purchase_qty'] ?? 1); ?>" min="1" class="sm:col-span-2 bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2 text-xs sm:text-sm outline-none focus:border-slate-800 w-full sm:w-1/3">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                            <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Max Purchase Qty</label>
                            <input type="number" name="max_purchase_qty" value="<?php echo htmlspecialchars($product['max_purchase_qty'] ?? ''); ?>" placeholder="Unlimited" class="sm:col-span-2 bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2 text-xs sm:text-sm outline-none focus:border-slate-800 w-full sm:w-1/3">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Shipping -->
            <div id="tab-shipping" class="tab-content hidden space-y-4 sm:space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Weight (kg)</label>
                    <input type="number" step="0.01" name="weight" value="<?php echo htmlspecialchars($product['weight'] ?? ''); ?>" placeholder="e.g. 0.45" class="sm:col-span-2 bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800 w-full sm:w-1/3">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-start">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right mt-2">Dimensions (cm)</label>
                    <div class="sm:col-span-2 grid grid-cols-3 gap-2.5 w-full sm:w-2/3">
                        <input type="number" step="0.1" name="length" value="<?php echo htmlspecialchars($product['length'] ?? ''); ?>" placeholder="L" class="bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-center outline-none focus:border-slate-800">
                        <input type="number" step="0.1" name="width" value="<?php echo htmlspecialchars($product['width'] ?? ''); ?>" placeholder="W" class="bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-center outline-none focus:border-slate-800">
                        <input type="number" step="0.1" name="height" value="<?php echo htmlspecialchars($product['height'] ?? ''); ?>" placeholder="H" class="bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-center outline-none focus:border-slate-800">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center border-t border-slate-100 pt-4 mt-2">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Shipping Class</label>
                    <div class="sm:col-span-2 w-full sm:w-2/3">
                        <select name="shipping_class_id" class="w-full bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800">
                            <option value="">Standard Courier Rates</option>
                            <?php if (!empty($shipping_classes)): ?>
                                <?php foreach ($shipping_classes as $sc): ?>
                                    <option value="<?php echo $sc['id']; ?>" <?php echo (isset($product['shipping_class_id']) && $product['shipping_class_id'] == $sc['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($sc['class_name']); ?> (+Rs. <?php echo number_format($sc['additional_cost'], 2); ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 4. Size Chart Guide -->
            <?php $has_existing_size_chart = !empty($product['size_chart_image']); ?>
            <div id="tab-size-chart" class="tab-content hidden space-y-5">
                <div class="bg-slate-50 border border-slate-200/90 p-4 sm:p-5 rounded-2xl">
                    <h4 class="text-xs sm:text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Atelier Measurement &amp; Size Chart</span>
                    </h4>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Upload or update the bespoke garment measurement diagram. High-resolution photos are <strong>automatically optimized &amp; compressed</strong> directly in the browser to WebP format.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    <div class="lg:col-span-2 space-y-4">
                        <input type="hidden" name="existing_size_chart_image" id="existing_size_chart_image" value="<?php echo htmlspecialchars($product['size_chart_image'] ?? ''); ?>">

                        <div class="relative border-2 border-dashed border-slate-300 hover:border-slate-800 rounded-3xl p-6 sm:p-8 text-center bg-slate-50/60 hover:bg-slate-100/60 transition cursor-pointer group" id="size-chart-dropzone">
                            <input 
                                type="file" 
                                id="size_chart_input" 
                                name="size_chart_image" 
                                accept="image/*" 
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                            >
                            
                            <div class="flex flex-col items-center justify-center space-y-2 pointer-events-none">
                                <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 text-slate-700 flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                                    <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                </div>
                                <span class="text-xs sm:text-sm font-bold text-slate-900 pt-1">
                                    <?php echo $has_existing_size_chart ? 'Click to Replace Size Chart Image' : 'Click or Drag &amp; Drop Size Chart'; ?>
                                </span>
                                <span class="text-[11px] text-slate-400 font-medium">All Formats Accepted &bull; High Resolution Auto-Compressed to WebP</span>
                            </div>
                        </div>

                        <div id="size-chart-compressing" class="hidden items-center justify-center gap-3 p-3.5 bg-sky-50 border border-sky-200 rounded-2xl text-xs font-bold text-sky-900">
                            <svg class="animate-spin h-4 w-4 text-sky-700" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>Optimizing and compressing size chart image...</span>
                        </div>

                        <div id="size-chart-metrics" class="hidden items-center justify-between p-3.5 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs font-bold text-emerald-900 flex-wrap gap-2">
                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Compression Applied: <span id="compression-savings" class="font-black text-emerald-950"></span></span>
                            </span>
                            <span class="font-mono text-[11px] text-emerald-800" id="compression-details"></span>
                        </div>
                    </div>

                    <div class="bg-slate-50 border border-slate-200 rounded-3xl p-4 sm:p-5 flex flex-col items-center justify-center text-center min-h-[220px] relative overflow-hidden">
                        <div id="size-chart-empty-preview" class="<?php echo $has_existing_size_chart ? 'hidden' : ''; ?> text-slate-400 text-xs font-medium space-y-1">
                            <svg class="w-8 h-8 mx-auto text-slate-300 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <p>No Size Chart Attached</p>
                        </div>

                        <div id="size-chart-preview-wrapper" class="<?php echo $has_existing_size_chart ? '' : 'hidden'; ?> w-full space-y-3">
                            <img 
                                id="size-chart-preview-img" 
                                src="<?php echo $has_existing_size_chart ? '/' . ltrim(htmlspecialchars($product['size_chart_image']), '/') : ''; ?>" 
                                alt="Size Chart Preview" 
                                class="w-full max-h-56 object-contain rounded-2xl border border-slate-200 bg-white shadow-2xs"
                            >
                            <button type="button" id="btn-remove-size-chart" class="text-xs font-bold text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-3 py-1.5 rounded-xl transition cursor-pointer">
                                Remove Image
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Linked Products -->
            <div id="tab-linked" class="tab-content hidden space-y-5">
                <div>
                    <label class="text-xs sm:text-sm font-bold text-slate-700 block mb-2">Upsells <span class="text-slate-400 font-normal">(Shown on single product view)</span></label>
                    <select name="upsell_ids[]" class="select2-multiple w-full" multiple="multiple">
                        <?php foreach ($all_products as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo in_array($p['id'], $saved_upsells ?? []) ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs sm:text-sm font-bold text-slate-700 block mb-2">Cross-sells <span class="text-slate-400 font-normal">(Recommended in cart summary)</span></label>
                    <select name="crosssell_ids[]" class="select2-multiple w-full" multiple="multiple">
                        <?php foreach ($all_products as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo in_array($p['id'], $saved_crosssells ?? []) ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- 6. Attributes -->
            <div id="tab-attributes" class="tab-content hidden space-y-4">
                <div class="bg-slate-50 border border-slate-200 p-4 rounded-2xl">
                    <p class="text-xs sm:text-sm font-bold text-slate-900">Configure Product Attributes</p>
                    <p class="text-xs text-slate-500 mt-0.5">Select or unselect terms below, then click <strong>Update Variations</strong> in the Variations tab to sync without losing existing data.</p>
                </div>

                <?php foreach ($attributes as $attr): ?>
                    <div class="border border-slate-200 rounded-2xl p-5 bg-slate-50/50">
                        <div class="flex items-center justify-between mb-3 border-b border-slate-200/80 pb-2.5">
                            <h4 class="font-bold text-xs sm:text-sm text-slate-900 uppercase tracking-wider flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-900"></span>
                                <?php echo htmlspecialchars($attr['name']); ?>
                            </h4>
                            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider"><?php echo htmlspecialchars($attr['type']); ?></span>
                        </div>

                        <div class="flex flex-wrap gap-2.5">
                            <?php if (isset($terms_by_attr[$attr['id']])): ?>
                                <?php foreach ($terms_by_attr[$attr['id']] as $term): ?>
                                    <?php 
                                    $isChecked = isset($selected_attributes[$attr['id']]) && in_array($term['name'], $selected_attributes[$attr['id']]); 
                                    ?>
                                    <label class="attr-term-label flex items-center gap-2.5 text-xs sm:text-sm font-semibold px-3.5 py-2.5 rounded-xl border cursor-pointer select-none transition shadow-2xs <?php echo $isChecked ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-400'; ?>">
                                        <input 
                                            type="checkbox" 
                                            name="attributes[<?php echo $attr['id']; ?>][]" 
                                            value="<?php echo htmlspecialchars($term['name']); ?>" 
                                            <?php echo $isChecked ? 'checked' : ''; ?> 
                                            class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-0 attr-checkbox" 
                                            data-attr-name="<?php echo htmlspecialchars($attr['name']); ?>" 
                                            data-term-name="<?php echo htmlspecialchars($term['name']); ?>"
                                        >
                                        <span><?php echo htmlspecialchars($term['name']); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-xs text-slate-400 italic">No terms found for this attribute.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 7. Variations (Smart Sync + AJAX Compression Upload & Progress Bar) -->
            <div id="tab-variations" class="tab-content hidden space-y-4">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 pb-4 border-b border-slate-200">
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-slate-900 uppercase">Product Variations</h4>
                        <p class="text-xs text-slate-500">Syncs selected attributes safely: preserves existing prices, stock &amp; WebP photos while adding/removing changes.</p>
                    </div>
                    <button type="button" id="btn-update-variations" class="bg-slate-900 hover:bg-black text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition shadow-xs inline-flex items-center gap-2 shrink-0 cursor-pointer">
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Update Variations</span>
                    </button>
                </div>

                <div id="variations-container" class="space-y-4 mt-3">
                    <?php if (!empty($saved_variations)): ?>
                        <?php foreach ($saved_variations as $index => $var): ?>
                            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs variation-row">
                                <div class="flex justify-between items-center mb-3.5 border-b border-slate-200 pb-2">
                                    <h4 class="font-bold text-sm text-slate-900"><?php echo htmlspecialchars($var['variation_name']); ?></h4>
                                    <input type="hidden" name="var_id[]" value="<?php echo $var['id']; ?>">
                                    <input type="hidden" name="var_name[]" value="<?php echo htmlspecialchars($var['variation_name']); ?>">
                                </div>
                                
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3.5 items-end">
                                    
                                    <!-- AJAX Variation Image Column -->
                                    <div class="col-span-2 sm:col-span-1 var-image-widget">
                                        <label class="text-xs font-bold text-slate-600 uppercase block mb-1 flex items-center justify-between">
                                            <span>Variant Photo</span>
                                            <span class="text-[10px] text-slate-400 font-mono">WebP Auto</span>
                                        </label>
                                        
                                        <!-- Path saved to Database -->
                                        <input type="hidden" name="existing_var_image[]" class="var-image-hidden-path" value="<?php echo htmlspecialchars($var['image'] ?? ''); ?>">

                                        <!-- Preview Box (Shown if image exists) -->
                                        <div class="var-image-preview-box <?php echo !empty($var['image']) ? 'flex' : 'hidden'; ?> items-center gap-2 p-1.5 bg-white border border-slate-200 rounded-xl shadow-2xs">
                                            <img src="<?php echo !empty($var['image']) ? '/' . ltrim(htmlspecialchars($var['image']), '/') : ''; ?>" class="var-preview-img h-12 w-12 object-cover rounded-lg border border-slate-100 bg-slate-50 shrink-0">
                                            <div class="flex-1 min-w-0">
                                                <button type="button" class="btn-remove-var-img text-[10.5px] font-bold text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2 py-1.5 rounded-lg transition w-full text-center flex items-center justify-center gap-1 cursor-pointer">
                                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    <span>Remove</span>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Upload Box (Shown if no image) -->
                                        <div class="var-image-upload-box <?php echo empty($var['image']) ? 'block' : 'hidden'; ?>">
                                            <label class="flex flex-col items-center justify-center border-2 border-dashed border-slate-200 hover:border-slate-800 hover:bg-slate-100 rounded-xl p-2.5 text-center cursor-pointer transition group bg-white">
                                                <input type="file" accept="image/*" class="var-image-file-input hidden">
                                                <div class="flex items-center gap-1.5 text-slate-500 group-hover:text-slate-900 pointer-events-none">
                                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                    <span class="text-xs font-bold">Pick Image</span>
                                                </div>
                                            </label>
                                        </div>

                                        <!-- Progress Bar Box (During Upload) -->
                                        <div class="var-image-progress-box hidden mt-1.5 space-y-1">
                                            <div class="flex justify-between items-center text-[10px] font-bold text-slate-600">
                                                <span class="progress-status-text">Uploading...</span>
                                                <span class="progress-percent-text">0%</span>
                                            </div>
                                            <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                                <div class="var-progress-bar bg-slate-900 h-1.5 rounded-full transition-all duration-150" style="width: 0%"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="text-xs font-bold text-slate-600 uppercase block mb-1">SKU</label>
                                        <input type="text" name="var_sku[]" value="<?php echo htmlspecialchars($var['sku'] ?? ''); ?>" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono text-slate-900 outline-none focus:border-slate-800">
                                    </div>
                                    <div>
                                        <label class="text-xs font-bold text-slate-900 uppercase block mb-1">Reg. Price *</label>
                                        <input type="number" step="0.01" name="var_regular_price[]" value="<?php echo htmlspecialchars($var['regular_price'] ?? ''); ?>" required class="w-full bg-white border border-slate-300 text-slate-900 rounded-xl px-3 py-2 text-sm font-bold outline-none focus:border-black">
                                    </div>
                                    <div>
                                        <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Sale Price</label>
                                        <input type="number" step="0.01" name="var_sale_price[]" value="<?php echo htmlspecialchars($var['sale_price'] ?? ''); ?>" class="w-full bg-white border border-slate-200 text-slate-900 rounded-xl px-3 py-2 text-sm outline-none focus:border-slate-800">
                                    </div>
                                    <div>
                                        <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Stock Qty *</label>
                                        <input type="number" name="var_stock[]" value="<?php echo htmlspecialchars($var['stock_quantity'] ?? ''); ?>" class="w-full bg-white border border-slate-200 text-slate-900 rounded-xl px-3 py-2 text-sm outline-none focus:border-slate-800 font-bold">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-variations-placeholder text-slate-400 text-xs sm:text-sm text-center py-8 border border-dashed border-slate-200 rounded-2xl bg-slate-50 font-medium">No variations configured yet. Select attributes and click "Update Variations".</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 8. Affiliate / External Product Configuration -->
            <div id="tab-affiliate" class="tab-content <?php echo ($product['type'] ?? '') == 'affiliate' ? 'block' : 'hidden'; ?> space-y-4 sm:space-y-5">
                <div class="bg-amber-50/80 border border-amber-200 p-4 rounded-2xl">
                    <p class="text-xs sm:text-sm font-bold text-amber-900">Affiliate / External Product Link</p>
                    <p class="text-xs text-amber-700 mt-0.5">When users click to purchase, they will be redirected to this external referral/affiliate URL.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Affiliate Link / URL *</label>
                    <input type="url" name="affiliate_url" value="<?php echo htmlspecialchars($product['affiliate_url'] ?? ''); ?>" placeholder="https://partner.com/product-link?ref=4mencollection" class="sm:col-span-2 bg-slate-50 border border-slate-200 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-mono outline-none focus:border-slate-800 w-full">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Button Label</label>
                    <input type="text" name="button_text" value="<?php echo htmlspecialchars($product['button_text'] ?? 'Buy on Partner Site'); ?>" placeholder="e.g. Buy Now, Check Offer" class="sm:col-span-2 bg-slate-50 border border-slate-200 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-bold outline-none focus:border-slate-800 w-full sm:w-2/3">
                </div>
            </div>

            <!-- 9. Downloadable Files -->
            <div id="tab-download" class="tab-content hidden space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">File Upload</label>
                    <div class="sm:col-span-2">
                        <?php if (!empty($product['download_file'])): ?>
                            <p class="text-xs font-bold text-slate-800 mb-2 truncate bg-slate-100 p-2.5 rounded-xl border border-slate-200">Current file: <?php echo basename($product['download_file']); ?></p>
                        <?php endif; ?>
                        <input type="hidden" name="existing_download_file" value="<?php echo htmlspecialchars($product['download_file'] ?? ''); ?>">
                        <input type="file" name="download_file" accept=".pdf,.epub,.zip" class="text-xs sm:text-sm text-slate-600 bg-slate-50 border border-slate-200 rounded-xl w-full sm:w-2/3 p-2.5 cursor-pointer">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4 items-center">
                    <label class="text-xs sm:text-sm font-bold text-slate-700 sm:text-right">Download Limit</label>
                    <input type="number" name="download_limit" value="<?php echo htmlspecialchars($product['download_limit'] ?? ''); ?>" placeholder="Leave blank for unlimited" class="sm:col-span-2 bg-slate-50 border border-slate-200 text-slate-900 rounded-xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-slate-800 w-full sm:w-1/3">
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- ⚙️ SCRIPTS: SMART VARIATION SYNC, CANVAS WEBP COMPRESSION & AJAX UPLOADER -->
<!-- ========================================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    const actionUrl = 'edit_product_action.php';

    // -------------------------------------------------------------
    // 1. ATTRIBUTE CHECKBOX PILL VISUAL TOGGLE
    // -------------------------------------------------------------
    document.querySelectorAll('.attr-checkbox').forEach(cb => {
        cb.addEventListener('change', function() {
            const lbl = this.closest('.attr-term-label');
            if (!lbl) return;
            if (this.checked) {
                lbl.classList.remove('bg-white', 'text-slate-700', 'border-slate-200', 'hover:border-slate-400');
                lbl.classList.add('bg-slate-900', 'text-white', 'border-slate-900');
            } else {
                lbl.classList.remove('bg-slate-900', 'text-white', 'border-slate-900');
                lbl.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:border-slate-400');
            }
        });
    });

    // -------------------------------------------------------------
    // 2. SMART "UPDATE VARIATIONS" (NON-DESTRUCTIVE SYNC ENGINE)
    // -------------------------------------------------------------
    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Normalizes variation names like "Black - L" and "L - Black" to identical key "black|l"
    function normalizeComboKey(name) {
        return String(name || '')
            .split(/\s*[-/]\s*/)
            .map(s => s.trim().toLowerCase())
            .filter(Boolean)
            .sort()
            .join('|');
    }

    // Generates a new Variation Row using the AJAX WebP Progress Bar Template
    function buildAjaxVariationRowHtml(comboName) {
        const safeName = escapeHtml(comboName);
        return `
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs variation-row">
            <div class="flex justify-between items-center mb-3.5 border-b border-slate-200 pb-2">
                <div class="flex items-center gap-2">
                    <h4 class="font-bold text-sm text-slate-900">${safeName}</h4>
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">New</span>
                </div>
                <input type="hidden" name="var_id[]" value="">
                <input type="hidden" name="var_name[]" value="${safeName}">
            </div>
            
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3.5 items-end">
                
                <!-- AJAX Variation Image Column -->
                <div class="col-span-2 sm:col-span-1 var-image-widget">
                    <label class="text-xs font-bold text-slate-600 uppercase block mb-1 flex items-center justify-between">
                        <span>Variant Photo</span>
                        <span class="text-[10px] text-slate-400 font-mono">WebP Auto</span>
                    </label>
                    
                    <input type="hidden" name="existing_var_image[]" class="var-image-hidden-path" value="">

                    <!-- Preview Box -->
                    <div class="var-image-preview-box hidden items-center gap-2 p-1.5 bg-white border border-slate-200 rounded-xl shadow-2xs">
                        <img src="" class="var-preview-img h-12 w-12 object-cover rounded-lg border border-slate-100 bg-slate-50 shrink-0">
                        <div class="flex-1 min-w-0">
                            <button type="button" class="btn-remove-var-img text-[10.5px] font-bold text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2 py-1.5 rounded-lg transition w-full text-center flex items-center justify-center gap-1 cursor-pointer">
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Remove</span>
                            </button>
                        </div>
                    </div>

                    <!-- Upload Box -->
                    <div class="var-image-upload-box block">
                        <label class="flex flex-col items-center justify-center border-2 border-dashed border-slate-200 hover:border-slate-800 hover:bg-slate-100 rounded-xl p-2.5 text-center cursor-pointer transition group bg-white">
                            <input type="file" accept="image/*" class="var-image-file-input hidden">
                            <div class="flex items-center gap-1.5 text-slate-500 group-hover:text-slate-900 pointer-events-none">
                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span class="text-xs font-bold">Pick Image</span>
                            </div>
                        </label>
                    </div>

                    <!-- Progress Bar Box -->
                    <div class="var-image-progress-box hidden mt-1.5 space-y-1">
                        <div class="flex justify-between items-center text-[10px] font-bold text-slate-600">
                            <span class="progress-status-text">Uploading...</span>
                            <span class="progress-percent-text">0%</span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                            <div class="var-progress-bar bg-slate-900 h-1.5 rounded-full transition-all duration-150" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-600 uppercase block mb-1">SKU</label>
                    <input type="text" name="var_sku[]" value="" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono text-slate-900 outline-none focus:border-slate-800">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-900 uppercase block mb-1">Reg. Price *</label>
                    <input type="number" step="0.01" name="var_regular_price[]" value="" required class="w-full bg-white border border-slate-300 text-slate-900 rounded-xl px-3 py-2 text-sm font-bold outline-none focus:border-black">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Sale Price</label>
                    <input type="number" step="0.01" name="var_sale_price[]" value="" class="w-full bg-white border border-slate-200 text-slate-900 rounded-xl px-3 py-2 text-sm outline-none focus:border-slate-800">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Stock Qty *</label>
                    <input type="number" name="var_stock[]" value="0" class="w-full bg-white border border-slate-200 text-slate-900 rounded-xl px-3 py-2 text-sm outline-none focus:border-slate-800 font-bold">
                </div>
            </div>
        </div>`;
    }

    document.getElementById('btn-update-variations')?.addEventListener('click', function() {
        const container = document.getElementById('variations-container');
        if (!container) return;

        // 1. Gather currently checked attributes
        let selectedAttributes = {};
        document.querySelectorAll('.attr-checkbox:checked').forEach(cb => {
            let attrName = cb.getAttribute('data-attr-name');
            let termName = cb.getAttribute('data-term-name');
            if (!selectedAttributes[attrName]) selectedAttributes[attrName] = [];
            selectedAttributes[attrName].push(termName);
        });

        let attrKeys = Object.keys(selectedAttributes);
        if (attrKeys.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Attributes Selected',
                    text: 'Please select at least one term in the Attributes tab first.',
                    confirmButtonColor: '#0f172a'
                });
            } else {
                alert('Please select terms in the Attributes tab first.');
            }
            return;
        }

        // Remove empty placeholder if present
        container.querySelectorAll('.no-variations-placeholder').forEach(el => el.remove());

        // 2. Compute new valid combinations
        const cartesian = (...a) => a.reduce((a, b) => a.flatMap(d => b.map(e => [d, e].flat())));
        let arraysToCombine = Object.values(selectedAttributes);
        let rawCombos = arraysToCombine.length > 1 ? cartesian(...arraysToCombine) : arraysToCombine[0].map(item => [item]);

        let desiredCombos = rawCombos.map(combo => {
            let comboName = Array.isArray(combo) ? combo.join(' - ') : combo;
            return {
                name: comboName,
                key: normalizeComboKey(comboName)
            };
        });

        let desiredKeysSet = new Set(desiredCombos.map(c => c.key));

        // 3. Map existing DOM variation rows & remove deselected ones
        let existingRowsMap = new Map();
        let removedCount = 0;

        container.querySelectorAll('.variation-row').forEach(row => {
            const nameInput = row.querySelector('input[name="var_name[]"]');
            const idInput = row.querySelector('input[name="var_id[]"]');
            const imgInput = row.querySelector('.var-image-hidden-path');
            const rowName = nameInput ? nameInput.value : '';
            const rowKey = normalizeComboKey(rowName);

            if (desiredKeysSet.has(rowKey) && !existingRowsMap.has(rowKey)) {
                // Keep existing row intact (preserves var_id, prices, SKU, stock & AJAX image!)
                existingRowsMap.set(rowKey, row);
            } else {
                // Combination was deselected -> remove from DOM
                // If it was an unsaved row with a temp AJAX image, delete the temp file from server
                if ((!idInput || !idInput.value) && imgInput && imgInput.value) {
                    const fd = new FormData();
                    fd.append('ajax_action', 'remove_variation_image');
                    fd.append('image_path', imgInput.value);
                    fetch(actionUrl, { method: 'POST', body: fd }).catch(() => {});
                }
                row.remove();
                removedCount++;
            }
        });

        // 4. Append only newly added combinations with the AJAX WebP template
        let addedCount = 0;
        let keptCount = existingRowsMap.size;

        desiredCombos.forEach(combo => {
            if (!existingRowsMap.has(combo.key)) {
                container.insertAdjacentHTML('beforeend', buildAjaxVariationRowHtml(combo.name));
                addedCount++;
            }
        });

        // 5. Show non-intrusive feedback toast
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `Variations Synced: ${keptCount} kept, ${addedCount} added, ${removedCount} removed`,
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true
            });
        }
    });

    // -------------------------------------------------------------
    // 3. UNIVERSAL CANVAS RESIZE & WEBP COMPRESSION FUNCTION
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
                            originalSize: file.size,
                            compressedSize: blob.size,
                            width: width,
                            height: height,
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
    // 4. VARIATIONS: AJAX UPLOAD WITH PROGRESS BAR & REMOVAL
    // -------------------------------------------------------------
    document.addEventListener('change', async function(e) {
        if (!e.target || !e.target.classList.contains('var-image-file-input')) return;

        const input = e.target;
        const file = input.files[0];
        if (!file) return;

        const widget = input.closest('.var-image-widget');
        if (!widget) return;

        const uploadBox     = widget.querySelector('.var-image-upload-box');
        const previewBox    = widget.querySelector('.var-image-preview-box');
        const previewImg    = widget.querySelector('.var-preview-img');
        const progressBox   = widget.querySelector('.var-image-progress-box');
        const progressBar   = widget.querySelector('.var-progress-bar');
        const percentText   = widget.querySelector('.progress-percent-text');
        const statusText    = widget.querySelector('.progress-status-text');
        const hiddenPath    = widget.querySelector('.var-image-hidden-path');

        if (!file.type.match('image.*')) {
            alert('Please select a valid image file (PNG, JPG, WEBP, GIF, BMP, etc.).');
            input.value = '';
            return;
        }

        uploadBox.classList.add('hidden');
        progressBox.classList.remove('hidden');
        progressBar.style.width = '0%';
        percentText.textContent = '0%';
        statusText.textContent = 'Compressing to WebP...';

        try {
            const comp = await compressToWebP(file, 1600, 1600, 0.85);

            statusText.textContent = 'Uploading...';

            const formData = new FormData();
            formData.append('ajax_action', 'upload_variation_image');
            formData.append('variation_image', comp.file);
            formData.append('old_image', hiddenPath.value || '');

            const xhr = new XMLHttpRequest();
            xhr.open('POST', actionUrl, true);

            xhr.upload.addEventListener('progress', function(ev) {
                if (ev.lengthComputable) {
                    const percent = Math.round((ev.loaded / ev.total) * 100);
                    progressBar.style.width = percent + '%';
                    percentText.textContent = percent + '%';
                    if (percent === 100) {
                        statusText.textContent = 'Saving...';
                    }
                }
            });

            xhr.onload = function() {
                progressBox.classList.add('hidden');
                input.value = '';

                try {
                    const data = JSON.parse(xhr.responseText);
                    if (xhr.status === 200 && data.status === 'success') {
                        hiddenPath.value = data.image_path;
                        previewImg.src = data.image_url;
                        previewBox.classList.remove('hidden');
                        previewBox.classList.add('flex');
                    } else {
                        throw new Error(data.message || 'Upload failed');
                    }
                } catch (err) {
                    alert('Upload Error: ' + err.message);
                    uploadBox.classList.remove('hidden');
                }
            };

            xhr.onerror = function() {
                progressBox.classList.add('hidden');
                uploadBox.classList.remove('hidden');
                alert('Network connection error while uploading variation image.');
            };

            xhr.send(formData);

        } catch (err) {
            progressBox.classList.add('hidden');
            uploadBox.classList.remove('hidden');
            input.value = '';
            alert('Image optimization failed: ' + err.message);
        }
    });

    // Event Delegation: Remove Variation Image
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-remove-var-img');
        if (!btn) return;

        const widget = btn.closest('.var-image-widget');
        if (!widget) return;

        const row        = widget.closest('.variation-row');
        const idInput    = row ? row.querySelector('input[name="var_id[]"]') : null;
        const uploadBox  = widget.querySelector('.var-image-upload-box');
        const previewBox = widget.querySelector('.var-image-preview-box');
        const previewImg = widget.querySelector('.var-preview-img');
        const hiddenPath = widget.querySelector('.var-image-hidden-path');
        const currentPath = hiddenPath.value;

        // Only immediately delete from disk if it's a brand-new unsaved variation row;
        // For existing DB rows, edit_product_action.php safely unlinks when form is saved.
        if (currentPath && (!idInput || !idInput.value)) {
            const formData = new FormData();
            formData.append('ajax_action', 'remove_variation_image');
            formData.append('image_path', currentPath);
            fetch(actionUrl, { method: 'POST', body: formData }).catch(() => {});
        }

        hiddenPath.value = '';
        previewImg.src = '';
        previewBox.classList.add('hidden');
        previewBox.classList.remove('flex');
        uploadBox.classList.remove('hidden');
    });

    // -------------------------------------------------------------
    // 5. SIZE CHART IMAGE COMPRESSION LOGIC
    // -------------------------------------------------------------
    const scInput           = document.getElementById('size_chart_input');
    const scExistingInput   = document.getElementById('existing_size_chart_image');
    const scPreviewWrapper  = document.getElementById('size-chart-preview-wrapper');
    const scEmptyPreview    = document.getElementById('size-chart-empty-preview');
    const scPreviewImg      = document.getElementById('size-chart-preview-img');
    const scRemoveBtn       = document.getElementById('btn-remove-size-chart');
    const scCompressing     = document.getElementById('size-chart-compressing');
    const scMetrics         = document.getElementById('size-chart-metrics');
    const scSavingsEl       = document.getElementById('compression-savings');
    const scDetailsEl       = document.getElementById('compression-details');

    if (scInput) {
        function formatBytes(bytes) {
            if (!bytes || bytes === 0) return '0 KB';
            const k = 1024, sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        }

        scInput.addEventListener('change', async function() {
            const file = this.files[0];
            if (!file) return;

            scCompressing?.classList.remove('hidden');
            scCompressing?.classList.add('flex');
            scMetrics?.classList.add('hidden');

            try {
                const res = await compressToWebP(file, 1600, 1600, 0.85);

                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(res.file);
                scInput.files = dataTransfer.files;

                if (scPreviewImg) scPreviewImg.src = res.dataUrl;
                scPreviewWrapper?.classList.remove('hidden');
                scEmptyPreview?.classList.add('hidden');

                scCompressing?.classList.add('hidden');
                scCompressing?.classList.remove('flex');

                const diff = Math.max(0, res.originalSize - res.compressedSize);
                const pct = Math.round((diff / res.originalSize) * 100);

                if (scSavingsEl) scSavingsEl.textContent = `${pct}% smaller`;
                if (scDetailsEl) scDetailsEl.textContent = `${formatBytes(res.originalSize)} → ${formatBytes(res.compressedSize)} (${res.width}×${res.height}px)`;
                scMetrics?.classList.remove('hidden');
                scMetrics?.classList.add('flex');
            } catch (err) {
                scCompressing?.classList.add('hidden');
            }
        });

        scRemoveBtn?.addEventListener('click', function() {
            scInput.value = '';
            if (scExistingInput) scExistingInput.value = '';
            if (scPreviewImg) scPreviewImg.src = '';
            scPreviewWrapper?.classList.add('hidden');
            scEmptyPreview?.classList.remove('hidden');
            scMetrics?.classList.add('hidden');
            scMetrics?.classList.remove('flex');
        });
    }
});
</script>