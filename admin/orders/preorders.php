<?php
// Error Reporting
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
require_once '../../config/zoho.php';

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'] ?? 'info';
    unset($_SESSION['swal_msg'], $_SESSION['swal_type']);
}

// ==========================================
// 1. STORE SETTINGS TABLE & GLOBAL STATUS CHECK
// ==========================================
$preorders_enabled = 1;
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `store_settings` (
        `setting_key` VARCHAR(100) PRIMARY KEY,
        `setting_value` TEXT NOT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $set_stmt = $pdo->prepare("SELECT setting_value FROM store_settings WHERE setting_key = 'preorders_enabled' LIMIT 1");
    $set_stmt->execute();
    $db_val = $set_stmt->fetchColumn();

    if ($db_val === false) {
        $pdo->exec("INSERT INTO store_settings (setting_key, setting_value) VALUES ('preorders_enabled', '1')");
        $preorders_enabled = 1;
    } else {
        $preorders_enabled = (int)$db_val;
    }
} catch (Throwable $e) {
    $preorders_enabled = 1;
}

// ==========================================
// 2. ACTION: TOGGLE GLOBAL PRE-ORDER SWITCH
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_preorders_system') {
    $target_status = isset($_POST['preorders_enabled']) && $_POST['preorders_enabled'] === '1' ? 1 : 0;
    
    $up_stmt = $pdo->prepare("
        INSERT INTO store_settings (setting_key, setting_value) 
        VALUES ('preorders_enabled', ?) 
        ON DUPLICATE KEY UPDATE setting_value = ?
    ");
    $up_stmt->execute([$target_status, $target_status]);
    
    $_SESSION['swal_msg'] = $target_status ? "Pre-Orders & Restock system enabled successfully." : "Pre-Orders system disabled. Default 'Out of Stock' is now active.";
    $_SESSION['swal_type'] = "success";
    header("Location: preorders.php");
    exit;
}

// ==========================================
// 3. SAFE DATABASE SCHEMA CHECK (product_preorders)
// ==========================================
$has_variation_col = false;
try {
    $col_check = $pdo->query("SHOW COLUMNS FROM product_preorders LIKE 'variation_id'")->fetch();
    if ($col_check) {
        $has_variation_col = true;
    } else {
        $pdo->exec("ALTER TABLE product_preorders ADD COLUMN variation_id INT NULL DEFAULT 0 AFTER product_id, ADD COLUMN variation_name VARCHAR(255) NULL AFTER variation_id");
        $has_variation_col = true;
    }
} catch (Throwable $e) {
    $has_variation_col = false;
}

// ==========================================
// 4. ACTION: DELETE PREORDER REQUEST
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_preorder') {
    $del_id = (int)($_POST['preorder_id'] ?? 0);
    if ($del_id > 0) {
        $del_stmt = $pdo->prepare("DELETE FROM product_preorders WHERE id = ?");
        $del_stmt->execute([$del_id]);
        $_SESSION['swal_msg'] = "Restock request removed successfully.";
        $_SESSION['swal_type'] = "success";
    }
    header("Location: preorders.php");
    exit;
}

// ==========================================
// 5. ACTION: SEND NOTIFICATION EMAIL TRIGGER
// ==========================================
if (isset($_GET['action']) && $_GET['action'] === 'notify' && isset($_GET['preorder_id'])) {
    $p_id = (int)$_GET['preorder_id'];
    
    if ($has_variation_col) {
        $stmt = $pdo->prepare("
            SELECT po.*, p.name as product_name, p.slug, p.main_image,
                   pv.variation_name as pv_name
            FROM product_preorders po 
            JOIN products p ON po.product_id = p.id 
            LEFT JOIN product_variations pv ON po.variation_id = pv.id
            WHERE po.id = ? 
            LIMIT 1
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT po.*, p.name as product_name, p.slug, p.main_image
            FROM product_preorders po 
            JOIN products p ON po.product_id = p.id 
            WHERE po.id = ? 
            LIMIT 1
        ");
    }
    
    $stmt->execute([$p_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $settings = getZohoSettings($pdo) ?: [];
        $siteUrl      = !empty($settings['website_url']) ? rtrim((string)$settings['website_url'], '/') : 'https://4mencollection.loopzglobal.com';
        $theme_color  = !empty($settings['theme_color']) ? (string)$settings['theme_color'] : '#000000';
        $biz_name     = !empty($settings['business_name']) ? (string)$settings['business_name'] : '4MEN COLLECTION';
        
        $itemUrl      = $siteUrl . "/product/" . ($row['slug'] ?: $row['product_id']);
        $itemName     = htmlspecialchars((string)$row['product_name'], ENT_QUOTES, 'UTF-8');
        $variantLabel = !empty($row['variation_name']) ? htmlspecialchars((string)$row['variation_name'], ENT_QUOTES, 'UTF-8') : (!empty($row['pv_name']) ? htmlspecialchars((string)$row['pv_name'], ENT_QUOTES, 'UTF-8') : '');
        $customerName = htmlspecialchars((string)$row['customer_name'], ENT_QUOTES, 'UTF-8');

        $subject = "Back in Stock: {$row['product_name']} - {$biz_name}";
        $htmlMsg = "
            <div style='font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, sans-serif; max-width: 580px; margin: 0 auto; color: #171717; line-height: 1.6;'>
                <div style='text-align: center; padding-bottom: 24px; border-bottom: 1px solid #e5e5e5; margin-bottom: 28px;'>
                    <h2 style='letter-spacing: 0.15em; text-transform: uppercase; font-size: 18px; margin: 0; font-weight: 900;'>{$biz_name}</h2>
                    <span style='font-size: 11px; letter-spacing: 0.25em; text-transform: uppercase; color: #737373;'>Atelier Restock Alert</span>
                </div>

                <p style='font-size: 14px;'>Dear <strong>{$customerName}</strong>,</p>
                <p style='font-size: 14px; color: #404040;'>
                    We are pleased to inform you that the bespoke garment you requested restock notification for, 
                    <strong style='color: #000000;'>&ldquo;{$itemName}&rdquo;</strong>" . ($variantLabel ? " in specification <strong>({$variantLabel})</strong>" : "") . ", 
                    has been freshly tailored and is now available in our online collection.
                </p>
                
                <div style='text-align: center; margin: 34px 0;'>
                    <a href='" . htmlspecialchars($itemUrl, ENT_QUOTES, 'UTF-8') . "' style='background-color: {$theme_color}; color: #ffffff; padding: 14px 34px; border-radius: 12px; font-weight: 800; text-decoration: none; display: inline-block; font-size: 13px; text-transform: uppercase; letter-spacing: 0.15em; box-shadow: 0 4px 14px rgba(0,0,0,0.18);'>
                        Order Your Piece Now &rarr;
                    </a>
                </div>
                
                <p style='font-size: 12px; color: #737373; border-top: 1px solid #f0f0f0; padding-top: 18px; margin-top: 28px;'>
                    Please note: Quantities in this production drop are strictly limited. We encourage placing your order promptly to secure your preferred size.
                </p>
                <p style='font-size: 11px; color: #a3a3a3; text-align: center; margin-top: 24px;'>
                    &copy; " . date('Y') . " {$biz_name}. All Rights Reserved.
                </p>
            </div>
        ";

        if (sendZohoMail($row['customer_email'], $subject, $htmlMsg, $row['customer_name'], false, $pdo)) {
            $pdo->prepare("UPDATE product_preorders SET status = 'notified', notified_at = NOW() WHERE id = ?")->execute([$p_id]);
            $_SESSION['swal_msg'] = "Restock notification email sent to {$row['customer_email']} successfully!";
            $_SESSION['swal_type'] = "success";
        } else {
            $_SESSION['swal_msg'] = "Error sending email. Please verify your Zoho SMTP settings.";
            $_SESSION['swal_type'] = "error";
        }
    }
    header("Location: preorders.php");
    exit;
}

// ==========================================
// 6. FETCH ALL PREORDERS
// ==========================================
if ($has_variation_col) {
    $preorders = $pdo->query("
        SELECT po.*, p.name as product_name, p.main_image, p.stock_quantity as parent_stock, p.stock_status, p.manage_stock, p.slug, p.type as product_type,
               pv.variation_name as pv_name, pv.stock_quantity as var_stock
        FROM product_preorders po
        JOIN products p ON po.product_id = p.id
        LEFT JOIN product_variations pv ON po.variation_id = pv.id
        ORDER BY po.status ASC, po.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $preorders = $pdo->query("
        SELECT po.*, p.name as product_name, p.main_image, p.stock_quantity as parent_stock, p.stock_status, p.manage_stock, p.slug, p.type as product_type,
               '' as pv_name, NULL as var_stock
        FROM product_preorders po
        JOIN products p ON po.product_id = p.id
        ORDER BY po.status ASC, po.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

$total_requests = count($preorders);
$pending_requests = count(array_filter($preorders, fn($r) => ($r['status'] ?? 'pending') === 'pending'));
$notified_requests = $total_requests - $pending_requests;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pre-Orders &amp; Restock Alerts | 4MEN COLLECTION Admin</title>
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

        /* Pure CSS Toggle Switch */
        .status-switch {
            position: relative;
            display: inline-block;
            width: 46px;
            height: 24px;
        }
        .status-switch input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }
        .status-slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #e5e5e5;
            transition: all 0.25s ease-in-out;
            border-radius: 9999px;
            border: 1px solid #d4d4d4;
        }
        .status-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 2px;
            bottom: 2px;
            background-color: #ffffff;
            transition: all 0.25s ease-in-out;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }
        .status-switch input:checked + .status-slider {
            background-color: #000000;
            border-color: #000000;
        }
        .status-switch input:checked + .status-slider:before {
            transform: translateX(22px);
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Top Sticky Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Inventory Inflow</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Pre-Orders &amp; Restock Alerts</h1>
                </div>
            </div>
            
            <div class="flex items-center gap-3 flex-wrap">
                <!-- Global Pre-Order Status Toggle Switch -->
                <form action="preorders.php" method="POST" class="flex items-center gap-2.5 bg-white border border-neutral-200/90 px-3.5 py-1.5 rounded-2xl shadow-2xs">
                    <input type="hidden" name="action" value="toggle_preorders_system">
                    <input type="hidden" name="preorders_enabled" value="<?= $preorders_enabled ? '0' : '1'; ?>">
                    
                    <span class="text-xs font-black uppercase tracking-wider text-neutral-700">Pre-Order Form:</span>
                    
                    <label class="status-switch" title="Toggle Pre-Order / Restock form on product details pages">
                        <input type="checkbox" <?= $preorders_enabled ? 'checked' : ''; ?> onchange="this.form.submit()">
                        <span class="status-slider"></span>
                    </label>
                    
                    <span class="text-xs font-black uppercase tracking-wider <?= $preorders_enabled ? 'text-emerald-700' : 'text-neutral-400'; ?> w-7 text-center">
                        <?= $preorders_enabled ? 'ON' : 'OFF'; ?>
                    </span>
                </form>

                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-2xl border border-neutral-200 text-xs font-bold text-neutral-700 bg-white shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Waiting: <strong class="text-neutral-900 font-black"><?= $pending_requests; ?></strong></span>
                </span>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9 space-y-6">

            <!-- System Status Announcement Banner -->
            <div class="p-4 sm:p-5 rounded-3xl border transition-all flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 <?= $preorders_enabled ? 'bg-emerald-50/70 border-emerald-200/90 text-emerald-950' : 'bg-neutral-100 border-neutral-200 text-neutral-700'; ?>">
                <div class="flex items-center gap-3">
                    <span class="w-3 h-3 rounded-full shrink-0 <?= $preorders_enabled ? 'bg-emerald-500 animate-ping' : 'bg-neutral-400'; ?>"></span>
                    <div>
                        <p class="text-xs sm:text-sm font-bold leading-tight">
                            <?= $preorders_enabled ? 'Pre-Order & Restock Request System is ENABLED' : 'Pre-Order System is DISABLED (Default Mode)'; ?>
                        </p>
                        <p class="text-xs mt-0.5 <?= $preorders_enabled ? 'text-emerald-800' : 'text-neutral-500'; ?>">
                            <?= $preorders_enabled 
                                ? 'When an apparel piece is out of stock, customers can submit their contact details to receive notification alerts.' 
                                : 'Out-of-stock garments will display the default "Out of Stock" button. The restock request form is hidden.'; ?>
                        </p>
                    </div>
                </div>

                <span class="text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-xl shrink-0 <?= $preorders_enabled ? 'bg-emerald-200/80 text-emerald-900' : 'bg-neutral-200 text-neutral-600'; ?>">
                    <?= $preorders_enabled ? 'Front-End Active' : 'Default Out of Stock'; ?>
                </span>
            </div>

            <!-- Metrics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-xs border border-neutral-200/90">
                    <span class="text-xs font-black text-neutral-400 uppercase tracking-widest block mb-1.5">Awaiting Tailoring</span>
                    <h3 class="text-2xl sm:text-3xl font-black text-amber-600 tracking-tight"><?= $pending_requests; ?></h3>
                    <p class="text-xs text-neutral-400 mt-1 font-medium">Clients waiting for piece restock</p>
                </div>

                <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-xs border border-neutral-200/90">
                    <span class="text-xs font-black text-neutral-400 uppercase tracking-widest block mb-1.5">Notified Clients</span>
                    <h3 class="text-2xl sm:text-3xl font-black text-emerald-600 tracking-tight"><?= $notified_requests; ?></h3>
                    <p class="text-xs text-neutral-400 mt-1 font-medium">Restock emails dispatched</p>
                </div>

                <div class="bg-white p-5 sm:p-6 rounded-3xl shadow-xs border border-neutral-200/90">
                    <span class="text-xs font-black text-neutral-400 uppercase tracking-widest block mb-1.5">Total Requests</span>
                    <h3 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight"><?= $total_requests; ?></h3>
                    <p class="text-xs text-neutral-400 mt-1 font-medium">All logged restock alerts</p>
                </div>
            </div>

            <!-- Desktop Data Table -->
            <div class="hidden lg:block bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden w-full mb-7">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                            <th class="px-6 py-4 w-20">Piece</th>
                            <th class="px-6 py-4">Requested Garment &amp; Spec</th>
                            <th class="px-6 py-4">Client Contact</th>
                            <th class="px-6 py-4 text-center">Live Inventory</th>
                            <th class="px-6 py-4 text-center">Alert Status</th>
                            <th class="px-6 py-4">Logged Date</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-sm">
                        <?php if (empty($preorders)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center text-neutral-400">
                                    <div class="w-14 h-14 rounded-2xl bg-neutral-100 text-neutral-400 flex items-center justify-center mx-auto mb-3.5">
                                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                    </div>
                                    <p class="font-black text-neutral-900 text-base uppercase tracking-wider mb-1">No restock requests logged</p>
                                    <p class="text-neutral-400 text-sm">Clients will appear here when they request notifications for tailored pieces.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($preorders as $row): 
                                $is_var = (!empty($row['variation_id']) && (int)$row['variation_id'] > 0);
                                $has_stock = false;
                                $stock_display_text = '';

                                if ($is_var) {
                                    $has_stock = ($row['var_stock'] === null || (int)$row['var_stock'] > 0);
                                    $stock_display_text = ($row['var_stock'] !== null) ? (int)$row['var_stock'] . ' in stock' : 'Available';
                                } else {
                                    if (!empty($row['manage_stock']) && (int)$row['manage_stock'] === 1) {
                                        $has_stock = ((int)($row['parent_stock'] ?? 0) > 0);
                                        $stock_display_text = (int)$row['parent_stock'] . ' in stock';
                                    } else {
                                        $has_stock = (($row['stock_status'] ?? 'instock') === 'instock');
                                        $stock_display_text = $has_stock ? 'In Stock' : 'Out of Stock';
                                    }
                                }

                                $spec_title = !empty($row['variation_name']) ? $row['variation_name'] : (!empty($row['pv_name']) ? $row['pv_name'] : '');
                            ?>
                            <tr class="hover:bg-neutral-50/70 transition group">
                                <td class="px-6 py-4">
                                    <?php if (!empty($row['main_image'])): ?>
                                        <img src="/<?= htmlspecialchars(ltrim((string)$row['main_image'], '/')); ?>" class="w-12 aspect-[3/4] rounded-xl object-cover border border-neutral-200 shadow-2xs" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                    <?php else: ?>
                                        <div class="w-12 aspect-[3/4] rounded-xl bg-neutral-100 flex items-center justify-center border border-neutral-200 text-neutral-400">
                                            <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="font-bold text-neutral-900 text-sm sm:text-base leading-snug">
                                        <a href="/product/<?= urlencode((string)($row['slug'] ?: $row['product_id'])); ?>" target="_blank" class="hover:underline flex items-center gap-1.5">
                                            <span><?= htmlspecialchars((string)$row['product_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <span class="text-xs text-neutral-400">&nearr;</span>
                                        </a>
                                    </p>
                                    <?php if ($spec_title): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-black uppercase tracking-wider bg-neutral-100 text-neutral-800 mt-1 border border-neutral-200">
                                            Size / Fit: <?= htmlspecialchars((string)$spec_title, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-neutral-400 mt-1 block">Full Product Drop</span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="font-bold text-neutral-900 text-sm sm:text-base"><?= htmlspecialchars((string)$row['customer_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <a href="mailto:<?= htmlspecialchars((string)$row['customer_email'], ENT_QUOTES, 'UTF-8'); ?>" class="text-xs text-neutral-600 hover:text-black hover:underline block mt-0.5">
                                        <?= htmlspecialchars((string)$row['customer_email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                    <?php if (!empty($row['customer_phone'])): ?>
                                        <a href="tel:<?= htmlspecialchars((string)$row['customer_phone'], ENT_QUOTES, 'UTF-8'); ?>" class="text-xs text-neutral-400 font-mono hover:text-black block mt-0.5">
                                            <?= htmlspecialchars((string)$row['customer_phone'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-black <?= $has_stock ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200'; ?>">
                                        <?= htmlspecialchars($stock_display_text, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <?php if (($row['status'] ?? '') === 'notified'): ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-purple-50 text-purple-800 border border-purple-200">
                                            Notified
                                        </span>
                                        <?php if (!empty($row['notified_at'])): ?>
                                            <span class="block text-[10px] text-neutral-400 mt-1 font-medium"><?= date('M d, H:i', strtotime((string)$row['notified_at'])); ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Waiting
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4 text-neutral-500 font-medium text-xs sm:text-sm">
                                    <?= date('M d, Y', strtotime((string)$row['created_at'])); ?>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2 justify-end">
                                        <?php if (($row['status'] ?? '') === 'pending'): ?>
                                            <a href="preorders.php?action=notify&preorder_id=<?= (int)$row['id']; ?>" class="inline-flex items-center gap-1.5 bg-black hover:bg-neutral-800 text-white font-black px-3.5 py-2 rounded-xl transition text-xs uppercase tracking-wider shadow-2xs active:scale-98 cursor-pointer" title="Send restock alert email now">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                                <span>Notify Client</span>
                                            </a>
                                        <?php else: ?>
                                            <a href="preorders.php?action=notify&preorder_id=<?= (int)$row['id']; ?>" class="inline-flex items-center gap-1 text-xs font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-3 py-2 rounded-xl transition cursor-pointer" title="Re-send notification email">
                                                <span>Resend</span>
                                            </a>
                                        <?php endif; ?>

                                        <button type="button" onclick="confirmDeletePreorder(<?= (int)$row['id']; ?>)" class="p-2 text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-xl transition shadow-2xs cursor-pointer" title="Delete Request">
                                            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card Grid (< 1024px) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:hidden gap-4 mb-7">
                <?php if (empty($preorders)): ?>
                    <div class="col-span-full bg-white border border-neutral-200 rounded-3xl p-8 text-center text-neutral-400 text-sm">
                        No customer restock requests at the moment.
                    </div>
                <?php else: ?>
                    <?php foreach ($preorders as $row): 
                        $is_var = (!empty($row['variation_id']) && (int)$row['variation_id'] > 0);
                        $has_stock = false;
                        $stock_display_text = '';

                        if ($is_var) {
                            $has_stock = ($row['var_stock'] === null || (int)$row['var_stock'] > 0);
                            $stock_display_text = ($row['var_stock'] !== null) ? (int)$row['var_stock'] . ' in stock' : 'Available';
                        } else {
                            if (!empty($row['manage_stock']) && (int)$row['manage_stock'] === 1) {
                                $has_stock = ((int)($row['parent_stock'] ?? 0) > 0);
                                $stock_display_text = (int)$row['parent_stock'] . ' in stock';
                            } else {
                                $has_stock = (($row['stock_status'] ?? 'instock') === 'instock');
                                $stock_display_text = $has_stock ? 'In Stock' : 'Out of Stock';
                            }
                        }

                        $spec_title = !empty($row['variation_name']) ? $row['variation_name'] : (!empty($row['pv_name']) ? $row['pv_name'] : '');
                    ?>
                        <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex flex-col justify-between gap-4">
                            <div class="flex items-start gap-3.5">
                                <?php if (!empty($row['main_image'])): ?>
                                    <img src="/<?= htmlspecialchars(ltrim((string)$row['main_image'], '/')); ?>" class="w-14 aspect-[3/4] rounded-xl object-cover border border-neutral-200 shadow-2xs shrink-0" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                <?php else: ?>
                                    <div class="w-14 aspect-[3/4] rounded-xl bg-neutral-100 flex items-center justify-center border border-neutral-200 text-neutral-400 shrink-0">
                                        <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                <?php endif; ?>

                                <div class="min-w-0 flex-1">
                                    <h3 class="font-bold text-neutral-900 text-sm leading-snug line-clamp-2">
                                        <a href="/product/<?= urlencode((string)($row['slug'] ?: $row['product_id'])); ?>" target="_blank" class="hover:underline">
                                            <?= htmlspecialchars((string)$row['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </h3>
                                    <?php if ($spec_title): ?>
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-neutral-100 text-neutral-800 mt-1 border border-neutral-200">
                                            Size: <?= htmlspecialchars((string)$spec_title, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="bg-neutral-50 p-3 rounded-2xl border border-neutral-100 space-y-1">
                                <span class="text-[10px] font-black text-neutral-400 uppercase tracking-widest block">Client Profile</span>
                                <p class="font-bold text-neutral-900 text-sm"><?= htmlspecialchars((string)$row['customer_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="text-xs text-neutral-600 truncate"><?= htmlspecialchars((string)$row['customer_email'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php if (!empty($row['customer_phone'])): ?>
                                    <p class="text-xs text-neutral-400 font-mono"><?= htmlspecialchars((string)$row['customer_phone'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="flex items-center justify-between text-xs pt-1">
                                <div>
                                    <span class="text-[10px] font-bold text-neutral-400 uppercase block">Live Inventory</span>
                                    <span class="font-bold <?= $has_stock ? 'text-emerald-700' : 'text-rose-600'; ?>"><?= htmlspecialchars($stock_display_text, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] font-bold text-neutral-400 uppercase block">Status</span>
                                    <span class="font-bold <?= ($row['status'] ?? '') === 'notified' ? 'text-purple-700' : 'text-amber-600'; ?>"><?= ucfirst($row['status'] ?? 'pending'); ?></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-2 border-t border-neutral-100">
                                <?php if (($row['status'] ?? '') === 'pending'): ?>
                                    <a href="preorders.php?action=notify&preorder_id=<?= (int)$row['id']; ?>" class="flex-1 bg-black hover:bg-neutral-800 text-white text-center py-2.5 rounded-xl text-xs font-black uppercase tracking-wider transition shadow-2xs">
                                        Notify Client
                                    </a>
                                <?php else: ?>
                                    <a href="preorders.php?action=notify&preorder_id=<?= (int)$row['id']; ?>" class="flex-1 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 text-center py-2.5 rounded-xl text-xs font-bold transition">
                                        Resend Email
                                    </a>
                                <?php endif; ?>
                                <button type="button" onclick="confirmDeletePreorder(<?= (int)$row['id']; ?>)" class="p-2.5 text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition shadow-2xs cursor-pointer" title="Delete">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <!-- Hidden Form for Deleting Preorder Request -->
    <form id="delete-preorder-form" action="preorders.php" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_preorder">
        <input type="hidden" name="preorder_id" id="delete_preorder_id" value="">
    </form>

    <script>
        // SweetAlert Confirmation for Delete Request
        function confirmDeletePreorder(id) {
            Swal.fire({
                title: 'Delete this alert request?',
                text: 'This client restock notification request will be permanently removed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, Delete Request',
                cancelButtonText: 'Cancel',
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_preorder_id').value = id;
                    document.getElementById('delete-preorder-form').submit();
                }
            });
        }

        // SweetAlert Notifications
        <?php if ($message): ?>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: '<?= $messageType; ?>',
                title: '<?= addslashes($message); ?>',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        <?php endif; ?>

        // Mobile Header Menu Toggle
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