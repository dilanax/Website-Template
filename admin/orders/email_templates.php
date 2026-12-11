<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Security Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])) {
    header("Location: /login");
    exit;
}

require_once '../../config/db.php';

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'] ?? 'info';
    unset($_SESSION['swal_msg'], $_SESSION['swal_type']);
}

// Fetch Email Settings Record
try {
    $stmt = $pdo->query("SELECT * FROM email_settings WHERE id = 1 LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$settings) {
        $pdo->query("INSERT INTO email_settings (id, business_name, smtp_host, smtp_port, theme_color, website_url) VALUES (1, '4MEN COLLECTION', 'smtp.zoho.com', 587, '#000000', 'https://4mencollection.loopzglobal.com')");
        $settings = $pdo->query("SELECT * FROM email_settings WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $settings = [];
}

// Fetch Facebook Pixel & CAPI Settings from store_settings table
$fb_settings = [];
try {
    $st_stmt = $pdo->query("SELECT setting_key, setting_value FROM store_settings WHERE setting_key IN ('fb_pixel_enabled', 'fb_pixel_id', 'fb_capi_token', 'fb_test_code')");
    if ($st_stmt) {
        $fb_settings = $st_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
} catch (Exception $e) {
    $fb_settings = [];
}

$fb_pixel_enabled = $fb_settings['fb_pixel_enabled'] ?? '0';
$fb_pixel_id      = $fb_settings['fb_pixel_id'] ?? '';
$fb_capi_token    = $fb_settings['fb_capi_token'] ?? '';
$fb_test_code     = $fb_settings['fb_test_code'] ?? '';

$themeColor = !empty($settings['theme_color']) ? htmlspecialchars((string)$settings['theme_color']) : '#000000';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email, Zoho SMTP &amp; Meta Pixel Settings | 4MEN COLLECTION Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body, input, textarea, select, button { font-family: 'Poppins', sans-serif !important; }
        h1, h2, h3, .heading-font { font-family: 'Outfit', sans-serif !important; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f5f5f5; }
        ::-webkit-scrollbar-thumb { background: #d4d4d4; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #737373; }

        input[type="color"] { -webkit-appearance: none; border: none; padding: 0; border-radius: 12px; overflow: hidden; cursor: pointer; }
        input[type="color"]::-webkit-color-swatch-wrapper { padding: 0; }
        input[type="color"]::-webkit-color-swatch { border: none; border-radius: 12px; }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if(file_exists('../../sidebar.php')){ require_once '../../sidebar.php'; } 
    elseif(file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">System Settings</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">System, Email &amp; Pixel Setup</h1>
                </div>
            </div>
            
            <button type="submit" form="settings-form" class="bg-black hover:bg-neutral-800 text-white px-6 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98 cursor-pointer">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>Save All Settings</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            
            <form id="settings-form" action="email_templates_action.php" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start max-w-7xl mx-auto">
                <input type="hidden" name="action" value="save_settings">

                <!-- Left 7 Columns: Zoho SMTP & Email Configuration -->
                <div class="lg:col-span-7 space-y-6">
                    
                    <!-- Zoho SMTP Settings -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs">
                        <div class="flex items-center gap-3 mb-5 border-b border-neutral-100 pb-3.5">
                            <span class="w-3 h-3 rounded-full bg-black"></span>
                            <h3 class="text-sm sm:text-base font-black text-neutral-900 uppercase tracking-wider">Zoho SMTP Server Settings</h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">SMTP Host <span class="text-rose-500">*</span></label>
                                <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host'] ?? 'smtp.zoho.com'); ?>" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono focus:bg-white focus:border-black outline-none font-semibold">
                            </div>
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">SMTP Port <span class="text-rose-500">*</span></label>
                                <input type="number" name="smtp_port" value="<?php echo htmlspecialchars($settings['smtp_port'] ?? '587'); ?>" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono focus:bg-white focus:border-black outline-none font-semibold">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Encryption <span class="text-rose-500">*</span></label>
                                <select name="smtp_encryption" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none cursor-pointer font-semibold">
                                    <option value="tls" <?php echo ($settings['smtp_encryption'] ?? '') === 'tls' ? 'selected' : ''; ?>>TLS / STARTTLS (Port 587 - Recommended)</option>
                                    <option value="ssl" <?php echo ($settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL (Port 465)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Sender Name (From Name) <span class="text-rose-500">*</span></label>
                                <input type="text" name="from_name" value="<?php echo htmlspecialchars($settings['from_name'] ?? '4MEN COLLECTION'); ?>" required placeholder="e.g. 4MEN COLLECTION" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-medium">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Zoho Email Address (User / Account) <span class="text-rose-500">*</span></label>
                            <input type="email" name="smtp_email" value="<?php echo htmlspecialchars($settings['smtp_email'] ?? ''); ?>" required placeholder="info@4mencollection.loopzglobal.com" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono focus:bg-white focus:border-black outline-none font-medium">
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Zoho App-Specific Password / Token <span class="text-rose-500">*</span></label>
                            <input type="password" name="smtp_app_token" value="<?php echo htmlspecialchars($settings['smtp_app_token'] ?? ''); ?>" required placeholder="••••••••••••••••" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono focus:bg-white focus:border-black outline-none">
                            <p class="text-xs text-neutral-400 mt-1.5 font-medium">Generate from Zoho Accounts &rarr; Security &rarr; App Passwords.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Admin Notification Email <span class="text-rose-500">*</span></label>
                            <input type="email" name="admin_alert_email" value="<?php echo htmlspecialchars($settings['admin_alert_email'] ?? ''); ?>" placeholder="admin@4mencollection.loopzglobal.com" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono focus:bg-white focus:border-black outline-none font-medium">
                            <p class="text-xs text-neutral-400 mt-1.5 font-medium">New order notifications and stock alerts will be delivered here.</p>
                        </div>
                    </div>

                    <!-- 🚀 NEW: FACEBOOK PIXEL & CONVERSIONS API (CAPI) CONFIGURATION -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs space-y-5">
                        <div class="flex items-center justify-between border-b border-neutral-100 pb-3.5 flex-wrap gap-2">
                            <div class="flex items-center gap-3">
                                <span class="w-3 h-3 rounded-full bg-[#1877F2]"></span>
                                <h3 class="text-sm sm:text-base font-black text-neutral-900 uppercase tracking-wider">Meta Pixel &amp; Conversions API</h3>
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="fb_pixel_enabled" value="1" <?php echo $fb_pixel_enabled == '1' ? 'checked' : ''; ?> class="w-4 h-4 rounded border-neutral-300 text-black focus:ring-0 cursor-pointer">
                                <span class="text-xs font-black uppercase tracking-wider text-neutral-800">Enable Pixel &amp; CAPI</span>
                            </label>
                        </div>

                        <p class="text-xs text-neutral-500 leading-relaxed font-normal">
                            All order values, customer contacts, and Purchase events are tracked via browser <code class="bg-neutral-100 px-1 py-0.5 rounded text-neutral-800 font-bold">fbq</code> and synced server-side with <strong class="text-neutral-800">Meta Conversions API (CAPI)</strong> to bypass ad-blockers and Safari ITP limitations.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Facebook Pixel ID</label>
                                <input type="text" name="fb_pixel_id" value="<?php echo htmlspecialchars($fb_pixel_id); ?>" placeholder="e.g. 104829104819204" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono focus:bg-white focus:border-black outline-none font-semibold">
                                <p class="text-[10px] text-neutral-400 mt-1 font-medium">Found under Meta Events Manager &gt; Data Sources.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Test Event Code <span class="text-neutral-400 font-normal">(Optional)</span></label>
                                <input type="text" name="fb_test_code" value="<?php echo htmlspecialchars($fb_test_code); ?>" placeholder="e.g. TEST12345" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono focus:bg-white focus:border-black outline-none font-semibold">
                                <p class="text-[10px] text-neutral-400 mt-1 font-medium">Found in Meta Events Manager &gt; Test Events tab.</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Conversions API System Access Token (CAPI)</label>
                            <textarea name="fb_capi_token" rows="3" placeholder="EAAB..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl p-4 text-xs font-mono focus:bg-white focus:border-black outline-none font-normal"><?php echo htmlspecialchars($fb_capi_token); ?></textarea>
                            <p class="text-[10px] text-neutral-400 mt-1 font-medium">Generated from Meta Events Manager &gt; Settings &gt; Conversions API &gt; "Generate Access Token".</p>
                        </div>
                    </div>

                </div>

                <!-- Right 5 Columns: Branding, Color Selector & Socials -->
                <div class="lg:col-span-5 space-y-6">
                    
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs space-y-4">
                        <h3 class="text-sm sm:text-base font-black text-neutral-900 uppercase tracking-wider border-b border-neutral-100 pb-3.5">Atelier Brand &amp; Palette</h3>
                        
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Brand / Store Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="business_name" id="input_business_name" value="<?php echo htmlspecialchars($settings['business_name'] ?? '4MEN COLLECTION'); ?>" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-medium">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Website URL</label>
                            <input type="url" name="website_url" value="<?php echo htmlspecialchars($settings['website_url'] ?? 'https://4mencollection.loopzglobal.com'); ?>" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-mono">
                        </div>

                        <!-- 🎨 EMAIL THEME COLOR SELECTOR -->
                        <div class="p-5 rounded-2xl bg-neutral-50 border border-neutral-200 space-y-3.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-900">Email Theme Color <span class="text-rose-500">*</span></label>
                                <span class="text-xs font-bold text-neutral-400">Header &amp; Button Accent</span>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="relative w-14 h-12 rounded-2xl overflow-hidden border-2 border-neutral-300 shadow-xs shrink-0 cursor-pointer">
                                    <input type="color" id="theme_color_picker" value="<?php echo $themeColor; ?>" class="absolute -top-3 -left-3 w-24 h-24 cursor-pointer border-none p-0">
                                </div>
                                <input type="text" id="theme_color_text" name="theme_color" value="<?php echo $themeColor; ?>" required pattern="^#[a-fA-F0-9]{6}$" placeholder="#000000" class="w-full bg-white border border-neutral-300 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm font-mono font-black uppercase focus:border-black outline-none shadow-xs">
                            </div>

                            <!-- Menswear Signature Preset Colors -->
                            <div>
                                <span class="text-xs font-black uppercase tracking-wider text-neutral-400 block mb-2">Atelier Presets</span>
                                <div class="flex flex-wrap gap-2.5 items-center">
                                    <button type="button" onclick="setPresetColor('#000000')" class="w-8 h-8 rounded-xl bg-[#000000] hover:scale-110 transition-transform shadow-xs border border-neutral-300" title="Signature Black"></button>
                                    <button type="button" onclick="setPresetColor('#082153')" class="w-8 h-8 rounded-xl bg-[#082153] hover:scale-110 transition-transform shadow-xs" title="Midnight Navy"></button>
                                    <button type="button" onclick="setPresetColor('#74160E')" class="w-8 h-8 rounded-xl bg-[#74160E] hover:scale-110 transition-transform shadow-xs" title="Atelier Maroon"></button>
                                    <button type="button" onclick="setPresetColor('#262626')" class="w-8 h-8 rounded-xl bg-[#262626] hover:scale-110 transition-transform shadow-xs" title="Charcoal Tailor"></button>
                                    <button type="button" onclick="setPresetColor('#b45309')" class="w-8 h-8 rounded-xl bg-[#b45309] hover:scale-110 transition-transform shadow-xs" title="Warm Amber"></button>
                                    <button type="button" onclick="setPresetColor('#047857')" class="w-8 h-8 rounded-xl bg-[#047857] hover:scale-110 transition-transform shadow-xs" title="Forest Green"></button>
                                </div>
                            </div>

                            <!-- Live Mini-Preview of Email Header -->
                            <div class="mt-4 pt-3.5 border-t border-neutral-200">
                                <span class="text-xs font-black uppercase tracking-wider text-neutral-400 block mb-2">Live Email Header Preview</span>
                                <div id="email_live_preview" class="rounded-2xl p-5 text-center text-white transition-colors duration-300 shadow-sm" style="background-color: <?php echo $themeColor; ?>;">
                                    <h4 id="preview_biz_name" class="font-black text-sm sm:text-base tracking-widest uppercase"><?php echo htmlspecialchars($settings['business_name'] ?? '4MEN COLLECTION'); ?></h4>
                                    <p class="text-xs text-white/80 mt-1 uppercase tracking-wider text-[10px]">Order Receipt &amp; Status Notification</p>
                                </div>
                            </div>
                        </div>

                        <!-- Email Header Logo with Remove Option -->
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Email Header Logo</label>
                            <input type="hidden" id="existing_logo" name="existing_logo" value="<?php echo htmlspecialchars($settings['business_logo'] ?? ''); ?>">
                            <input type="hidden" id="remove_logo" name="remove_logo" value="0">

                            <div id="logo_dropzone" class="<?php echo !empty($settings['business_logo']) ? 'hidden' : ''; ?> relative border-2 border-dashed border-neutral-200 hover:border-black rounded-2xl p-5 text-center bg-neutral-50/50 hover:bg-neutral-100/50 transition-all cursor-pointer">
                                <input type="file" id="logo_input" name="business_logo" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                <div class="flex flex-col items-center justify-center py-1">
                                    <svg class="w-7 h-7 text-neutral-800 mb-1.5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                    <span class="text-xs font-bold text-neutral-800">Choose Brand Logo</span>
                                    <span class="text-[11px] text-neutral-400 mt-1">PNG or WEBP with transparent background</span>
                                </div>
                            </div>

                            <div id="logo_preview_container" class="<?php echo empty($settings['business_logo']) ? 'hidden' : ''; ?> mt-2.5 relative text-center bg-neutral-50 p-4 rounded-2xl border border-neutral-200">
                                <div class="relative inline-block">
                                    <div class="h-16 w-36 bg-white rounded-xl p-2 border border-neutral-300 shadow-xs flex items-center justify-center">
                                        <img id="logo_preview" src="<?php echo !empty($settings['business_logo']) ? '/' . htmlspecialchars(ltrim($settings['business_logo'], '/')) : ''; ?>" class="max-h-full max-w-full object-contain mx-auto">
                                    </div>
                                    <button type="button" id="remove_logo_btn" class="absolute -top-2.5 -right-2.5 bg-black hover:bg-neutral-800 text-white rounded-full p-1.5 shadow-md transition active:scale-95 cursor-pointer" title="Remove logo">
                                        <svg class="w-3.5 h-3.5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Support Phone Number</label>
                            <input type="text" name="phone_number" value="<?php echo htmlspecialchars($settings['phone_number'] ?? ''); ?>" placeholder="+94 77 123 4567" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-medium">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">WhatsApp Concierge Number</label>
                            <input type="text" name="whatsapp_number" value="<?php echo htmlspecialchars($settings['whatsapp_number'] ?? ''); ?>" placeholder="+94 71 987 6543" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-medium">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Atelier / Boutique Address</label>
                            <textarea name="address" rows="2" placeholder="4MEN COLLECTION Boutique, Colombo, Sri Lanka" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-medium"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Social Media Links -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl border border-neutral-200/90 shadow-xs space-y-4">
                        <h3 class="text-sm sm:text-base font-black text-neutral-900 uppercase tracking-wider border-b border-neutral-100 pb-3.5">Social Presence</h3>
                        
                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Facebook Page</label>
                            <input type="url" name="facebook_url" value="<?php echo htmlspecialchars($settings['facebook_url'] ?? ''); ?>" placeholder="https://facebook.com/4mencollection" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-2.5 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">Instagram Handle</label>
                            <input type="url" name="instagram_url" value="<?php echo htmlspecialchars($settings['instagram_url'] ?? ''); ?>" placeholder="https://instagram.com/4mencollection" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-2.5 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">TikTok / X Profile</label>
                            <input type="url" name="twitter_url" value="<?php echo htmlspecialchars($settings['twitter_url'] ?? ''); ?>" placeholder="https://tiktok.com/@4mencollection" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-2.5 text-xs sm:text-sm focus:bg-white focus:border-black outline-none font-mono">
                        </div>
                    </div>

                </div>
            </form>

        </div>
    </main>

    <script>
        // SweetAlert Flash Notifications
        <?php if ($message): ?>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo addslashes($message); ?>',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        <?php endif; ?>

        const colorPicker = document.getElementById('theme_color_picker');
        const colorText = document.getElementById('theme_color_text');
        const livePreview = document.getElementById('email_live_preview');
        const bizNameInput = document.getElementById('input_business_name');
        const previewBizName = document.getElementById('preview_biz_name');

        function updateColorPreview(hex) {
            if (/^#[0-9A-F]{6}$/i.test(hex)) {
                colorPicker.value = hex;
                colorText.value = hex.toUpperCase();
                livePreview.style.backgroundColor = hex;
            }
        }

        colorPicker?.addEventListener('input', function() {
            colorText.value = this.value.toUpperCase();
            livePreview.style.backgroundColor = this.value;
        });

        colorText?.addEventListener('input', function() {
            let val = this.value.trim();
            if (!val.startsWith('#')) val = '#' + val;
            if (/^#[0-9A-F]{6}$/i.test(val)) {
                colorPicker.value = val;
                livePreview.style.backgroundColor = val;
            }
        });

        function setPresetColor(hex) {
            updateColorPreview(hex);
        }

        bizNameInput?.addEventListener('input', function() {
            previewBizName.innerText = (this.value || '4MEN COLLECTION').toUpperCase();
        });

        // Logo Upload & Remove Controls
        const logoInput = document.getElementById('logo_input');
        const logoDropzone = document.getElementById('logo_dropzone');
        const logoPreviewContainer = document.getElementById('logo_preview_container');
        const logoPreview = document.getElementById('logo_preview');
        const existingLogo = document.getElementById('existing_logo');
        const removeLogo = document.getElementById('remove_logo');
        const removeLogoBtn = document.getElementById('remove_logo_btn');

        logoInput?.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    logoPreview.src = e.target.result;
                    logoDropzone.classList.add('hidden');
                    logoPreviewContainer.classList.remove('hidden');
                    removeLogo.value = '0';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });

        removeLogoBtn?.addEventListener('click', function() {
            logoInput.value = '';
            logoPreview.src = '';
            existingLogo.value = '';
            removeLogo.value = '1';
            logoPreviewContainer.classList.add('hidden');
            logoDropzone.classList.remove('hidden');
        });

        const headerOpenBtn = document.getElementById('mobile-menu-open-header');
        if (headerOpenBtn) {
            headerOpenBtn.addEventListener('click', function() {
                const actualOpenBtn = document.getElementById('mobile-menu-open');
                if (actualOpenBtn) actualOpenBtn.click();
            });
        }
    </script>
</body>
</html>