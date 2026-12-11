<div class="bg-white dark:bg-neutral-950 p-6 sm:p-8 rounded-3xl border border-neutral-200 dark:border-neutral-800 shadow-xs space-y-6 transition-colors">
    <div class="flex items-center justify-between pb-3.5 border-b border-neutral-200 dark:border-neutral-800">
        <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-black dark:text-white">
            Delivery &amp; Billing Details
        </h2>
        <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">* Required Fields</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- First Name -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">First Name *</label>
            <input type="text" name="first_name" required placeholder="John" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition">
        </div>

        <!-- Last Name -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">Last Name *</label>
            <input type="text" name="last_name" required placeholder="Doe" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition">
        </div>

        <!-- Email -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">Email Address *</label>
            <input type="email" name="email" required placeholder="name@domain.com" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition">
        </div>

        <!-- Phone -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">Phone Number *</label>
            <input type="tel" name="phone" required placeholder="0771234567" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition">
        </div>

        <!-- Street Address -->
        <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">Street Address *</label>
            <input type="text" name="address" required placeholder="No. 123, Main Street, Avenue" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition">
        </div>

        <!-- Province Dropdown -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">Province *</label>
            <select name="province" id="checkout_province" required onchange="onProvinceChange(this.value)" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition cursor-pointer">
                <option value="">-- Select Province --</option>
                <option value="Western Province">Western Province</option>
                <option value="Central Province">Central Province</option>
                <option value="Southern Province">Southern Province</option>
                <option value="North Western Province">North Western Province</option>
                <option value="Sabaragamuwa Province">Sabaragamuwa Province</option>
                <option value="Uva Province">Uva Province</option>
                <option value="North Central Province">North Central Province</option>
                <option value="Northern Province">Northern Province</option>
                <option value="Eastern Province">Eastern Province</option>
            </select>
        </div>

        <!-- District Dropdown -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">District *</label>
            <select name="district" id="checkout_district" required onchange="onDistrictChange(this.value)" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition cursor-pointer">
                <option value="">-- Select Province First --</option>
            </select>
        </div>

        <!-- City / Town -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">City / Town *</label>
            <input type="text" name="city" required placeholder="e.g. Galle / Colombo" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition">
        </div>

        <!-- Postal / Zip Code -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">Postal Code</label>
            <input type="text" name="zip_code" placeholder="e.g. 80000" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition">
        </div>

        <!-- Order Notes -->
        <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-500 mb-1.5">Delivery Instructions (Optional)</label>
            <textarea name="order_notes" rows="2" placeholder="Special delivery notes (e.g. Call before dispatch)" class="w-full bg-neutral-50 dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-neutral-900 dark:text-white focus:bg-white dark:focus:bg-black focus:border-black dark:focus:border-white outline-none transition resize-none"></textarea>
        </div>
    </div>
</div>

<script>
    const slDistricts = {
        "Western Province": ["Colombo", "Gampaha", "Kalutara"],
        "Central Province": ["Kandy", "Matale", "Nuwara Eliya"],
        "Southern Province": ["Galle", "Matara", "Hambantota"],
        "North Western Province": ["Kurunegala", "Puttalam"],
        "Sabaragamuwa Province": ["Ratnapura", "Kegalle"],
        "Uva Province": ["Badulla", "Monaragala"],
        "North Central Province": ["Anuradhapura", "Polonnaruwa"],
        "Northern Province": ["Jaffna", "Kilinochchi", "Mannar", "Mullaitivu", "Vavuniya"],
        "Eastern Province": ["Ampara", "Batticaloa", "Trincomalee"]
    };

    function onProvinceChange(province) {
        const districtSelect = document.getElementById('checkout_district');
        districtSelect.innerHTML = '<option value="">-- Select District --</option>';

        if (province && slDistricts[province]) {
            slDistricts[province].forEach(function(district) {
                const opt = document.createElement('option');
                opt.value = district;
                opt.textContent = district + ' District';
                districtSelect.appendChild(opt);
            });
        }
    }

    function onDistrictChange(district) {
        const province = document.getElementById('checkout_province').value;
        if (!district) return;

        const formData = new FormData();
        formData.append('action', 'calculate_shipping');
        formData.append('district_name', district);
        formData.append('province_name', province);

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.methods) {
                const zoneInput = document.getElementById('hidden_zone_id');
                if (zoneInput && data.zone_id) {
                    zoneInput.value = data.zone_id;
                }

                const container = document.getElementById('shipping_methods_container');
                const message = document.getElementById('shipping_message');
                if (message) message.classList.add('hidden');
                if (container) {
                    container.classList.remove('hidden');
                    let html = '';
                    data.methods.forEach((m, idx) => {
                        const costVal = parseFloat(m.cost) || 0;
                        html += `
                            <label class="flex items-center justify-between p-3.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:border-black dark:hover:border-white cursor-pointer text-xs transition">
                                <div class="flex items-center gap-2.5">
                                    <input type="radio" name="shipping_method" value="${m.id}" data-cost="${costVal}" ${idx === 0 ? 'checked' : ''} onchange="updateShippingTotal(${costVal})" class="w-4 h-4 text-black focus:ring-black accent-black dark:accent-white cursor-pointer">
                                    <span class="font-bold text-neutral-900 dark:text-white uppercase tracking-wider text-[11px]">${m.name}</span>
                                </div>
                                <span class="font-black text-black dark:text-white">${costVal == 0 ? 'Complimentary' : 'LKR ' + m.formatted_cost}</span>
                            </label>
                        `;
                    });
                    container.innerHTML = html;

                    if (typeof window.recalculateOrderGrandTotal === 'function') {
                        window.recalculateOrderGrandTotal();
                    } else if (data.methods[0]) {
                        updateShippingTotal(data.methods[0].cost);
                    }
                }
            }
        })
        .catch(e => console.error(e));
    }

    // Recalculate Total preserving active payment discounts & surcharges
    function updateShippingTotal(shippingCost) {
        if (typeof window.recalculateOrderGrandTotal === 'function') {
            window.recalculateOrderGrandTotal();
            return;
        }

        const subtotalEl = document.getElementById('display_subtotal');
        const totalEl = document.getElementById('display_total');
        
        if (subtotalEl && totalEl) {
            let rawSubtotal = parseFloat(subtotalEl.getAttribute('data-subtotal'));
            if (isNaN(rawSubtotal) || rawSubtotal <= 0) {
                let text = subtotalEl.innerText.replace(/(LKR|Rs\.?)/gi, '').replace(/,/g, '').trim();
                rawSubtotal = parseFloat(text) || 0;
            }

            const cost = parseFloat(shippingCost) || 0;
            const newTotal = rawSubtotal + cost;

            totalEl.innerText = 'LKR ' + newTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }
</script>