<?php
if (!isset($active_gateways) && isset($pdo) && $pdo instanceof PDO) {
    try {
        $gw_fetch = $pdo->query("SELECT * FROM payment_gateways WHERE is_active = 1 ORDER BY id ASC");
        $active_gateways = $gw_fetch ? $gw_fetch->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Exception $e) {
        $active_gateways = [];
    }
}

if (!isset($active_bank_accounts) && isset($pdo) && $pdo instanceof PDO) {
    try {
        $b_fetch = $pdo->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY id ASC");
        $active_bank_accounts = $b_fetch ? $b_fetch->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Exception $e) {
        $active_bank_accounts = [];
    }
}

// Fetch WhatsApp number for bank slip submission
$wa_contact = '0770000000';
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $st_wa = $pdo->query("SELECT whatsapp_number FROM email_settings WHERE id = 1 LIMIT 1");
        if ($st_wa) {
            $row_wa = $st_wa->fetch(PDO::FETCH_ASSOC);
            if (!empty($row_wa['whatsapp_number'])) {
                $wa_contact = $row_wa['whatsapp_number'];
            }
        }
    }
} catch (Exception $e) {}

$clean_wa_contact = preg_replace('/[^0-9]/', '', $wa_contact);
if (str_starts_with($clean_wa_contact, '0')) {
    $clean_wa_contact = '94' . substr($clean_wa_contact, 1);
}

// Load Facebook Pixel Base Code if enabled
$pixel_helper = __DIR__ . '/../../../admin/orders/pixel.php';
if (file_exists($pixel_helper)) {
    require_once $pixel_helper;
    if (function_exists('renderFacebookPixelHeader') && isset($pdo) && $pdo instanceof PDO) {
        renderFacebookPixelHeader($pdo);
    }
}
?>

<div class="bg-neutral-50 dark:bg-neutral-950 p-6 sm:p-7 rounded-3xl border border-neutral-200 dark:border-neutral-800 lg:sticky lg:top-24 space-y-6 shadow-xs transition-colors">
    <h2 class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 pb-3.5 border-b border-neutral-200 dark:border-neutral-800">
        Garment Order Summary
    </h2>
    
    <!-- Cart Items Preview -->
    <div class="space-y-3.5 max-h-56 overflow-y-auto pr-1.5 drawer-scrollbar">
        <?php foreach ($cart_items as $item): ?>
            <div class="flex justify-between items-start text-xs sm:text-sm gap-3">
                <div class="min-w-0 pr-2">
                    <span class="font-extrabold uppercase tracking-wide text-black dark:text-white block truncate"><?= htmlspecialchars($item['name']); ?></span>
                    <span class="text-neutral-400 text-[11px]">Quantity: <?= $item['qty']; ?></span>
                    <?php if (!empty($item['variation_name'])): ?>
                        <p class="text-[10px] uppercase font-bold tracking-wider text-neutral-500 mt-0.5">Variant: <?= htmlspecialchars($item['variation_name']); ?></p>
                    <?php endif; ?>
                </div>
                <span class="font-bold text-black dark:text-white whitespace-nowrap">LKR <?= number_format($item['total'], 2); ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Calculations -->
    <div class="space-y-3.5 border-t border-neutral-200 dark:border-neutral-800 pt-4 text-xs sm:text-sm">
        <div class="flex justify-between text-neutral-600 dark:text-neutral-400">
            <span>Bag Subtotal</span>
            <span class="font-bold text-black dark:text-white" id="display_subtotal" data-subtotal="<?= (float)$initial_subtotal; ?>">LKR <?= number_format($initial_subtotal, 2); ?></span>
        </div>
        
        <!-- Dynamic Shipping Box -->
        <div class="bg-white dark:bg-neutral-900 p-4 rounded-2xl border border-neutral-200 dark:border-neutral-800">
            <span class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2.5">Delivery Method</span>
            
            <div id="shipping_message" class="text-xs font-semibold text-neutral-600 dark:text-neutral-300 bg-neutral-100 dark:bg-neutral-800 p-3 rounded-xl border border-neutral-200 dark:border-neutral-700">
                Please select your Province &amp; District to calculate shipping.
            </div>
            
            <div id="shipping_methods_container" class="space-y-2 hidden"></div>
        </div>

        <!-- DYNAMIC PAYMENT METHOD DISCOUNT ROW -->
        <div id="payment_discount_row" class="hidden justify-between text-emerald-700 dark:text-emerald-400 text-xs sm:text-sm">
            <span id="payment_discount_label" class="font-bold">Payment Discount</span>
            <span class="font-black" id="display_payment_discount">-LKR 0.00</span>
        </div>

        <!-- DYNAMIC HANDLING / CONVENIENCE FEE ROW -->
        <div id="handling_fee_row" class="hidden justify-between text-neutral-600 dark:text-neutral-400 text-xs sm:text-sm">
            <span id="handling_fee_label" class="font-semibold text-neutral-700 dark:text-neutral-300">Gateway Surcharge</span>
            <span class="font-bold text-black dark:text-white" id="display_handling_fee">+LKR 0.00</span>
        </div>
    </div>

    <!-- Grand Total -->
    <div class="border-t border-neutral-200 dark:border-neutral-800 pt-4">
        <div class="flex justify-between items-baseline">
            <span class="text-xs font-black uppercase tracking-wider text-neutral-500">Total Due</span>
            <span class="text-2xl sm:text-3xl font-black text-black dark:text-white tracking-tight" id="display_total" data-base-total="<?= (float)$initial_subtotal; ?>">LKR <?= number_format($initial_subtotal, 2); ?></span>
        </div>
    </div>

    <!-- Payment Methods Selection -->
    <div>
        <span class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2.5">Payment Method *</span>
        
        <?php if (empty($active_gateways)): ?>
            <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-300 text-xs font-bold rounded-2xl">
                No payment gateways are currently active. Please contact support.
            </div>
        <?php else: ?>
            <div class="space-y-3" id="payment_methods_list">
                
                <?php 
                $first_selected = false;
                foreach ($active_gateways as $gw): 
                    $gid = strtolower(trim($gw['gateway_id']));
                    $is_checked = !$first_selected;
                    if ($is_checked) $first_selected = true;

                    // Fee attributes
                    $fee_percent = (float)($gw['handling_fee_percentage'] ?? 0);
                    $fee_fixed   = (float)($gw['handling_fee_fixed'] ?? 0);
                    $fee_enabled = (!empty($gw['enable_handling_fee']) || $fee_percent > 0 || $fee_fixed > 0) ? 1 : 0;

                    // Discount attributes
                    $disc_value   = (float)($gw['discount_value'] ?? 0);
                    $disc_type    = (($gw['discount_type'] ?? 'percentage') === 'fixed') ? 'fixed' : 'percentage';
                    $disc_enabled = (!empty($gw['enable_discount']) && $disc_value > 0) ? 1 : 0;
                    $disc_badge_text = $disc_type === 'fixed' 
                        ? '-LKR ' . number_format($disc_value, 0) . ' OFF' 
                        : '-' . rtrim(rtrim(number_format($disc_value, 2), '0'), '.') . '% OFF';
                ?>

                    <!-- Option A: Direct Bank Transfer -->
                    <?php if ($gid === 'bank_transfer'): ?>
                        <div class="border-2 <?= $is_checked ? 'border-black bg-white dark:border-white dark:bg-neutral-900' : 'border-neutral-300 bg-white dark:border-neutral-800 dark:bg-neutral-950'; ?> rounded-2xl p-4 transition-all payment-box cursor-pointer" id="box_bank_transfer" onclick="selectPaymentMethod('bank_transfer')">
                            <label class="flex items-center justify-between cursor-pointer select-none gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <input type="radio" name="payment_method" id="radio_bank_transfer" value="bank_transfer" 
                                           data-fee-enabled="<?= $fee_enabled; ?>" 
                                           data-fee-percent="<?= $fee_percent; ?>" 
                                           data-fee-fixed="<?= $fee_fixed; ?>" 
                                           data-disc-enabled="<?= $disc_enabled; ?>"
                                           data-disc-type="<?= htmlspecialchars($disc_type); ?>"
                                           data-disc-value="<?= $disc_value; ?>"
                                           <?= $is_checked ? 'checked' : ''; ?> 
                                           onchange="selectPaymentMethod('bank_transfer')" 
                                           class="w-4 h-4 text-black focus:ring-black accent-black dark:accent-white cursor-pointer shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-xs sm:text-sm uppercase tracking-wider text-black dark:text-white block truncate"><?= htmlspecialchars($gw['display_name'] ?: 'Direct Bank Deposit'); ?></span>
                                            <?php if ($disc_enabled): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    <?= $disc_badge_text; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[11px] text-neutral-500 block mt-0.5">Online Banking transfer, CDM or Bank counter slip.</span>
                                    </div>
                                </div>
                                <div class="w-8 h-8 rounded-lg bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5M4.5 21V10.5M21 21H3"/></svg>
                                </div>
                            </label>

                            <!-- Bank Details Box -->
                            <div id="bank_details_preview" class="mt-3.5 pt-3.5 border-t border-neutral-200 dark:border-neutral-700 space-y-3 <?= $is_checked ? 'block' : 'hidden'; ?>">
                                <?php if (!empty($active_bank_accounts)): ?>
                                    <?php foreach ($active_bank_accounts as $acc): ?>
                                        <div class="bg-neutral-50 dark:bg-neutral-900 p-3.5 rounded-xl border border-neutral-200 dark:border-neutral-800 text-xs shadow-xs space-y-1.5">
                                            <div class="flex items-center justify-between border-b border-neutral-200 dark:border-neutral-800 pb-1.5">
                                                <span class="text-neutral-500 text-[10px] uppercase font-bold">Bank:</span>
                                                <span class="font-extrabold text-black dark:text-white"><?= htmlspecialchars($acc['bank_name']); ?></span>
                                            </div>
                                            <div class="flex items-center justify-between border-b border-neutral-200 dark:border-neutral-800 pb-1.5">
                                                <span class="text-neutral-500 text-[10px] uppercase font-bold">Branch:</span>
                                                <span class="font-bold text-neutral-800 dark:text-neutral-200"><?= htmlspecialchars($acc['branch_name']); ?></span>
                                            </div>
                                            <div class="flex items-center justify-between border-b border-neutral-200 dark:border-neutral-800 pb-1.5">
                                                <span class="text-neutral-500 text-[10px] uppercase font-bold">Account Number:</span>
                                                <span class="font-mono font-black text-black dark:text-white text-xs select-all"><?= htmlspecialchars($acc['account_number']); ?></span>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <span class="text-neutral-500 text-[10px] uppercase font-bold">Account Name:</span>
                                                <span class="font-bold text-neutral-800 dark:text-neutral-200"><?= htmlspecialchars($acc['account_name']); ?></span>
                                            </div>
                                            <?php if (!empty($acc['instructions'])): ?>
                                                <div class="pt-1 text-[10px] text-neutral-400 italic">
                                                    <?= htmlspecialchars($acc['instructions']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <div class="p-3 bg-neutral-100 dark:bg-neutral-900 rounded-xl border border-neutral-300 dark:border-neutral-700 text-neutral-800 dark:text-neutral-200 text-[11px] leading-relaxed space-y-2">
                                    <p class="font-semibold">
                                        📌 <strong>Notice:</strong> Please deposit the total amount and share the payment receipt with your Order ID via WhatsApp:
                                    </p>
                                    <a href="https://wa.me/<?= htmlspecialchars($clean_wa_contact); ?>?text=Hello%204MEN%20COLLECTION,%20here%20is%20my%20bank%20deposit%20slip%20for%20my%20order." target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 bg-black text-white dark:bg-white dark:text-black font-bold px-3.5 py-2 rounded-xl text-xs uppercase tracking-wider transition hover:opacity-90 active:scale-95">
                                        <span>Submit via WhatsApp &rarr;</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                    <!-- Option B: Cash on Delivery (COD) -->
                    <?php elseif ($gid === 'cod' || $gid === 'cash_on_delivery'): ?>
                        <div class="border <?= $is_checked ? 'border-2 border-black bg-white dark:border-white dark:bg-neutral-900' : 'border-neutral-300 bg-white dark:border-neutral-800 dark:bg-neutral-950'; ?> rounded-2xl p-4 transition-all payment-box hover:border-black dark:hover:border-neutral-600 cursor-pointer" id="box_cod" onclick="selectPaymentMethod('cod')">
                            <label class="flex items-center justify-between cursor-pointer select-none gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <input type="radio" name="payment_method" id="radio_cod" value="COD" 
                                           data-fee-enabled="<?= $fee_enabled; ?>" 
                                           data-fee-percent="<?= $fee_percent; ?>" 
                                           data-fee-fixed="<?= $fee_fixed; ?>" 
                                           data-disc-enabled="<?= $disc_enabled; ?>"
                                           data-disc-type="<?= htmlspecialchars($disc_type); ?>"
                                           data-disc-value="<?= $disc_value; ?>"
                                           <?= $is_checked ? 'checked' : ''; ?> 
                                           onchange="selectPaymentMethod('cod')" 
                                           class="w-4 h-4 text-black focus:ring-black accent-black dark:accent-white cursor-pointer shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-xs sm:text-sm uppercase tracking-wider text-black dark:text-white block truncate">
                                                <?= htmlspecialchars($gw['display_name'] ?: 'Cash on Delivery (COD)'); ?>
                                            </span>
                                            <?php if ($disc_enabled): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    <?= $disc_badge_text; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[11px] text-neutral-400 block mt-0.5">Pay upon parcel arrival at your doorstep.</span>
                                    </div>
                                </div>
                                <div class="w-8 h-8 rounded-lg bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0C2.678 5.57 2.25 6.05 2.25 6.618v11.007c0 .568.422 1.048.987 1.106a48.54 48.54 0 005.013.297"/></svg>
                                </div>
                            </label>
                        </div>

                    <!-- Option C: PayHere Online Gateway -->
                    <?php elseif ($gid === 'payhere'): ?>
                        <div class="border <?= $is_checked ? 'border-2 border-black bg-white dark:border-white dark:bg-neutral-900' : 'border-neutral-300 bg-white dark:border-neutral-800 dark:bg-neutral-950'; ?> rounded-2xl p-4 transition-all payment-box hover:border-black dark:hover:border-neutral-600 cursor-pointer" id="box_payhere" onclick="selectPaymentMethod('payhere')">
                            <label class="flex items-center justify-between cursor-pointer select-none gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <input type="radio" name="payment_method" id="radio_payhere" value="payhere" 
                                           data-fee-enabled="<?= $fee_enabled; ?>" 
                                           data-fee-percent="<?= $fee_percent; ?>" 
                                           data-fee-fixed="<?= $fee_fixed; ?>" 
                                           data-disc-enabled="<?= $disc_enabled; ?>"
                                           data-disc-type="<?= htmlspecialchars($disc_type); ?>"
                                           data-disc-value="<?= $disc_value; ?>"
                                           <?= $is_checked ? 'checked' : ''; ?> 
                                           onchange="selectPaymentMethod('payhere')" 
                                           class="w-4 h-4 text-black focus:ring-black accent-black dark:accent-white cursor-pointer shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-xs sm:text-sm uppercase tracking-wider text-black dark:text-white block truncate">
                                                <?= htmlspecialchars($gw['display_name'] ?: 'Pay Online (Card / PayHere)'); ?>
                                            </span>
                                            <?php if ($disc_enabled): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    <?= $disc_badge_text; ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($fee_percent > 0): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-neutral-200 dark:bg-neutral-800 text-neutral-800 dark:text-neutral-200">
                                                    +<?= number_format($fee_percent, 1); ?>% Fee
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[11px] text-neutral-400 block mt-0.5">Visa, Mastercard, Amex, Frimi, Genie</span>
                                    </div>
                                </div>
                                <div class="shrink-0 flex items-center justify-end">
                                    <img src="https://www.payhere.lk/downloads/images/payhere_short_banner.png" alt="PayHere Secure Payments" class="h-7 max-w-[120px] object-contain rounded">
                                </div>
                            </label>
                        </div>

                    <!-- Option D: Koko Buy Now, Pay in 3 -->
                    <?php elseif ($gid === 'koko'): ?>
                        <div class="border <?= $is_checked ? 'border-2 border-black bg-white dark:border-white dark:bg-neutral-900' : 'border-neutral-300 bg-white dark:border-neutral-800 dark:bg-neutral-950'; ?> rounded-2xl p-4 transition-all payment-box hover:border-black dark:hover:border-neutral-600 cursor-pointer" id="box_koko" onclick="selectPaymentMethod('koko')">
                            <label class="flex items-center justify-between cursor-pointer select-none gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <input type="radio" name="payment_method" id="radio_koko" value="koko" 
                                           data-fee-enabled="<?= $fee_enabled; ?>" 
                                           data-fee-percent="<?= $fee_percent; ?>" 
                                           data-fee-fixed="<?= $fee_fixed; ?>" 
                                           data-disc-enabled="<?= $disc_enabled; ?>"
                                           data-disc-type="<?= htmlspecialchars($disc_type); ?>"
                                           data-disc-value="<?= $disc_value; ?>"
                                           <?= $is_checked ? 'checked' : ''; ?> 
                                           onchange="selectPaymentMethod('koko')" 
                                           class="w-4 h-4 text-black focus:ring-black accent-black dark:accent-white cursor-pointer shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-xs sm:text-sm uppercase tracking-wider text-black dark:text-white block truncate">
                                                <?= htmlspecialchars($gw['display_name'] ?: 'Koko: Buy Now, Pay in 3 (0% Interest)'); ?>
                                            </span>
                                            <?php if ($disc_enabled): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    <?= $disc_badge_text; ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($fee_percent > 0): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-[#00e5ff]/20 text-[#00e5ff] border border-[#00e5ff]/40">
                                                    +<?= number_format($fee_percent, 1); ?>% Fee
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[11px] text-neutral-400 block mt-0.5">Split payment into 3 equal monthly installments with Debit or Credit cards.</span>
                                    </div>
                                </div>
                                <div class="shrink-0 flex items-center justify-end">
                                    <span class="inline-flex items-center px-2 py-1 bg-black rounded-xl border border-neutral-800 shadow-xs">
                                        <img src="https://bizadvisor.lk/paymentIcons/koko.png" alt="Koko BNPL" class="h-6 w-auto max-w-[80px] object-contain">
                                    </span>
                                </div>
                            </label>
                        </div>

                    <!-- Option E: Payzy Gateway -->
                    <?php elseif ($gid === 'payzy'): ?>
                        <div class="border <?= $is_checked ? 'border-2 border-black bg-white dark:border-white dark:bg-neutral-900' : 'border-neutral-300 bg-white dark:border-neutral-800 dark:bg-neutral-950'; ?> rounded-2xl p-4 transition-all payment-box hover:border-black dark:hover:border-neutral-600 cursor-pointer" id="box_payzy" onclick="selectPaymentMethod('payzy')">
                            <label class="flex items-center justify-between cursor-pointer select-none gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <input type="radio" name="payment_method" id="radio_payzy" value="payzy" 
                                           data-fee-enabled="<?= $fee_enabled; ?>" 
                                           data-fee-percent="<?= $fee_percent; ?>" 
                                           data-fee-fixed="<?= $fee_fixed; ?>" 
                                           data-disc-enabled="<?= $disc_enabled; ?>"
                                           data-disc-type="<?= htmlspecialchars($disc_type); ?>"
                                           data-disc-value="<?= $disc_value; ?>"
                                           <?= $is_checked ? 'checked' : ''; ?> 
                                           onchange="selectPaymentMethod('payzy')" 
                                           class="w-4 h-4 text-black focus:ring-black accent-black dark:accent-white cursor-pointer shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-xs sm:text-sm uppercase tracking-wider text-black dark:text-white block truncate">
                                                <?= htmlspecialchars($gw['display_name'] ?: 'Payzy: Pay in Installments / Cards'); ?>
                                            </span>
                                            <?php if ($disc_enabled): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    <?= $disc_badge_text; ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($fee_percent > 0): ?>
                                                <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    +<?= number_format($fee_percent, 1); ?>% Fee
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[11px] text-neutral-400 block mt-0.5">Pay in full or installments using any Debit or Credit card.</span>
                                    </div>
                                </div>
                                <div class="shrink-0 flex items-center justify-end">
                                    <span class="inline-flex items-center px-2 py-1 bg-white rounded-xl border border-neutral-200 dark:border-neutral-700 shadow-xs">
                                        <img src="https://payzy.lk/images/logoWordDark.png" alt="Payzy" class="h-6 w-auto max-w-[85px] object-contain">
                                    </span>
                                </div>
                            </label>
                        </div>

                    <?php endif; ?>

                <?php endforeach; ?>

            </div>
        <?php endif; ?>

    </div>

    <div id="form-error" class="hidden p-3 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-xs font-bold rounded-xl border border-rose-200 dark:border-rose-900"></div>

    <!-- Place Order Button -->
    <button 
        type="submit" 
        id="place-order-btn" 
        class="w-full py-4 rounded-xl text-xs sm:text-sm font-black uppercase tracking-[0.2em] transition shadow-lg flex justify-center items-center active:scale-98 hover:opacity-90 cursor-pointer"
        style="background-color: #000000 !important; color: #ffffff !important; border: 1px solid rgba(255,255,255,0.2) !important;"
    >
        <span class="btn-text">Confirm &amp; Place Order</span>
        <span class="btn-loading hidden items-center gap-2">
            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            Processing...
        </span>
    </button>
</div>

<script>
    function showAlert(icon, title, text, callback) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: icon,
                title: title,
                text: text,
                confirmButtonColor: '#000000'
            }).then(() => {
                if (callback) callback();
            });
        } else {
            alert(title + ": " + text);
            if (callback) callback();
        }
    }

    // Dynamic Payment Method & Discount / Handling Fee Re-calculator
    function selectPaymentMethod(method) {
        const bankBox = document.getElementById('bank_details_preview');
        const boxes = document.querySelectorAll('.payment-box');
        
        boxes.forEach(b => {
            b.classList.remove('border-2', 'border-black', 'bg-white', 'dark:border-white', 'dark:bg-neutral-900');
            b.classList.add('border-neutral-300', 'bg-white', 'dark:border-neutral-800', 'dark:bg-neutral-950');
        });

        const activeBox = document.getElementById('box_' + method.toLowerCase());
        const activeRadio = document.getElementById('radio_' + method.toLowerCase());
        
        if (activeRadio) {
            activeRadio.checked = true;
        }
        if (activeBox) {
            activeBox.classList.add('border-2', 'border-black', 'bg-white', 'dark:border-white', 'dark:bg-neutral-900');
            activeBox.classList.remove('border-neutral-300', 'dark:border-neutral-800');
        }

        if (bankBox) {
            if (method.toLowerCase() === 'bank_transfer') {
                bankBox.classList.remove('hidden');
                bankBox.style.display = 'block';
            } else {
                bankBox.classList.add('hidden');
                bankBox.style.display = 'none';
            }
        }

        recalculateOrderGrandTotal();
    }

    // Live Grand Total, Discount & Surcharge Calculator
    function recalculateOrderGrandTotal() {
        const subtotalEl      = document.getElementById('display_subtotal');
        const totalEl         = document.getElementById('display_total');
        const discountRow     = document.getElementById('payment_discount_row');
        const discountLabel   = document.getElementById('payment_discount_label');
        const discountDisplay = document.getElementById('display_payment_discount');
        const feeRow          = document.getElementById('handling_fee_row');
        const feeLabel        = document.getElementById('handling_fee_label');
        const feeDisplay      = document.getElementById('display_handling_fee');
        const checkedPayment  = document.querySelector('input[name="payment_method"]:checked');
        const checkedShipping = document.querySelector('input[name="shipping_method"]:checked');

        const subtotal = parseFloat(subtotalEl?.getAttribute('data-subtotal') || 0);
        let shippingCost = 0;

        if (checkedShipping) {
            const rawCost = checkedShipping.getAttribute('data-cost');
            if (rawCost !== null && rawCost !== '') {
                shippingCost = parseFloat(rawCost) || 0;
            }
        } else {
            const firstShipRadio = document.querySelector('input[name="shipping_method"]');
            if (firstShipRadio) {
                const rawCost = firstShipRadio.getAttribute('data-cost');
                if (rawCost !== null && rawCost !== '') {
                    shippingCost = parseFloat(rawCost) || 0;
                }
            }
        }

        let discountAmount = 0;
        let handlingFee = 0;

        if (checkedPayment) {
            // 1. Calculate Payment Method Discount (Percentage on Subtotal or Fixed LKR)
            const discEnabled = parseInt(checkedPayment.getAttribute('data-disc-enabled') || 0, 10);
            const discType    = checkedPayment.getAttribute('data-disc-type') || 'percentage';
            const discValue   = parseFloat(checkedPayment.getAttribute('data-disc-value') || 0);

            if (discEnabled === 1 && discValue > 0) {
                const methodLabel = checkedPayment.value.toUpperCase().replace('_', ' ');
                if (discType === 'fixed') {
                    discountAmount = discValue;
                    if (discountLabel) discountLabel.innerText = methodLabel + ' Discount:';
                } else {
                    discountAmount = subtotal * (discValue / 100);
                    if (discountLabel) discountLabel.innerText = methodLabel + ' Discount (' + discValue + '%):';
                }

                if (discountAmount > subtotal) {
                    discountAmount = subtotal;
                }
                discountAmount = Math.round(discountAmount * 100) / 100;

                if (discountRow && discountAmount > 0) {
                    discountRow.classList.remove('hidden');
                    discountRow.classList.add('flex');
                    if (discountDisplay) discountDisplay.innerText = '-LKR ' + discountAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }
        }

        if (discountAmount === 0 && discountRow) {
            discountRow.classList.add('hidden');
            discountRow.classList.remove('flex');
        }

        const discountedBase = Math.max(0, (subtotal - discountAmount) + shippingCost);

        if (checkedPayment) {
            // 2. Calculate Gateway Handling / Convenience Surcharge
            const feeEnabled = parseInt(checkedPayment.getAttribute('data-fee-enabled') || 0, 10);
            const feePercent = parseFloat(checkedPayment.getAttribute('data-fee-percent') || 0);
            const feeFixed   = parseFloat(checkedPayment.getAttribute('data-fee-fixed') || 0);

            if (feeEnabled === 1 || feePercent > 0 || feeFixed > 0) {
                if (feePercent > 0) {
                    handlingFee += (discountedBase * (feePercent / 100));
                }
                if (feeFixed > 0) {
                    handlingFee += feeFixed;
                }
                handlingFee = Math.round(handlingFee * 100) / 100;

                if (feeRow && handlingFee > 0) {
                    feeRow.classList.remove('hidden');
                    feeRow.classList.add('flex');
                    if (feeLabel) feeLabel.innerText = checkedPayment.value.toUpperCase() + ' Surcharge (' + feePercent + '%):';
                    if (feeDisplay) feeDisplay.innerText = '+LKR ' + handlingFee.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }
        }

        if (handlingFee === 0 && feeRow) {
            feeRow.classList.add('hidden');
            feeRow.classList.remove('flex');
        }

        const finalGrandTotal = Math.max(0, discountedBase + handlingFee);
        if (totalEl) {
            totalEl.innerText = 'LKR ' + finalGrandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }

    window.recalculateOrderGrandTotal = recalculateOrderGrandTotal;

    document.addEventListener('change', function(e) {
        if (e.target && (e.target.name === 'shipping_method' || e.target.name === 'payment_method')) {
            recalculateOrderGrandTotal();
        }
    });

    let isSubmittingOrder = false;

    document.addEventListener('DOMContentLoaded', function() {
        const checkoutForm = document.getElementById('checkout-form');
        const placeOrderBtn = document.getElementById('place-order-btn');
        const btnText = placeOrderBtn?.querySelector('.btn-text');
        const btnLoading = placeOrderBtn?.querySelector('.btn-loading');

        recalculateOrderGrandTotal();

        function resetButton() {
            isSubmittingOrder = false;
            if (placeOrderBtn) placeOrderBtn.disabled = false;
            btnText?.classList.remove('hidden');
            btnLoading?.classList.add('hidden');
            btnLoading?.classList.remove('flex');
        }

        checkoutForm?.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            if (isSubmittingOrder) {
                return false;
            }

            const shippingSelected = document.querySelector('input[name="shipping_method"]:checked');
            if (!shippingSelected) {
                showAlert('warning', 'Shipping Destination Required', 'Please select a Province and District to calculate your delivery options.');
                return;
            }

            isSubmittingOrder = true;
            if (placeOrderBtn) placeOrderBtn.disabled = true;
            btnText?.classList.add('hidden');
            btnLoading?.classList.remove('hidden');
            btnLoading?.classList.add('flex');

            const formData = new FormData(checkoutForm);
            formData.set('action', 'place_order');

            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text())
            .then(rawText => {
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (jsonErr) {
                    console.error("Server Raw Response:", rawText);
                    throw new Error("Unable to parse server response.");
                }

                if (data.status === 'success') {
                    if (data.payment_type === 'payhere' && data.payhere_data) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = data.action_url;
                        for (const key in data.payhere_data) {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = key;
                            input.value = data.payhere_data[key];
                            form.appendChild(input);
                        }
                        document.body.appendChild(form);
                        form.submit();
                    } else if ((data.payment_type === 'koko' || data.payment_type === 'payzy') && data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        // Trigger Facebook Browser Pixel Purchase Event for COD & Bank Transfer
                        if (typeof fbq === 'function') {
                            fbq('track', 'Purchase', {
                                value: parseFloat(data.total) || 0,
                                currency: data.currency || 'LKR',
                                content_type: 'product',
                                content_ids: data.content_ids || [],
                                num_items: parseInt(data.num_items, 10) || 1,
                                order_id: data.order_number
                            }, { eventID: data.event_id || ('order_' + data.order_number) });
                        }

                        showAlert('success', 'Order Confirmed!', 'Your Order #' + data.order_number + ' has been registered successfully.', function() {
                            window.location.href = '/account';
                        });
                    }
                } else {
                    resetButton();
                    showAlert('error', 'Order Failed', data.message || 'Something went wrong while confirming your order.');
                }
            })
            .catch(err => {
                console.error("Order Submit Error:", err);
                resetButton();
                showAlert('error', 'Order Failed', 'Could not complete your order. Please check that connection and payment settings are active.');
            });
        });
    });
</script>