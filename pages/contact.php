<?php
// Start session for CSRF, Timecheck & flash messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Include DB fallback
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/../config/db.php')) {
        require_once __DIR__ . '/../config/db.php';
    } elseif (file_exists('config/db.php')) {
        require_once 'config/db.php';
    }
}

// 2. Load Central Zoho Mailer
if (file_exists(__DIR__ . '/../config/zoho.php')) {
    require_once __DIR__ . '/../config/zoho.php';
} elseif (file_exists('config/zoho.php')) {
    require_once 'config/zoho.php';
}

// 3. Fetch Business Contact Info & Settings
$settings = $site_settings ?? [];
if (empty($settings)) {
    try {
        if (isset($pdo) && $pdo instanceof PDO) {
            $st = $pdo->query("SELECT * FROM email_settings WHERE id = 1 LIMIT 1");
            if ($st) {
                $settings = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Throwable $e) {
        $settings = [];
    }
}

$business_name    = !empty($settings['business_name'])   ? trim((string)$settings['business_name'])   : 'LOOPZ CLOTHING';
$business_phone   = !empty($settings['phone_number'])    ? trim((string)$settings['phone_number'])    : '+94 77 123 4567';
$business_wa      = !empty($settings['whatsapp_number']) ? trim((string)$settings['whatsapp_number']) : '0771234567';
$business_email   = !empty($settings['smtp_email'])      ? trim((string)$settings['smtp_email'])      : 'hello@loopzclothing.lk';
$business_address = !empty($settings['address'])         ? trim((string)$settings['address'])         : 'LOOPZ Studio, Colombo, Sri Lanka';

$social_ig = !empty($settings['instagram_url']) ? trim((string)$settings['instagram_url']) : '';
$social_fb = !empty($settings['facebook_url'])  ? trim((string)$settings['facebook_url'])  : '';
$social_tw = !empty($settings['twitter_url'])   ? trim((string)$settings['twitter_url'])   : '';

$protocol     = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$current_host = $_SERVER['HTTP_HOST'] ?? 'loopzclothing.loopzglobal.com';
$site_url     = !empty($settings['website_url']) ? rtrim((string)$settings['website_url'], '/') : $protocol . $current_host;

// 4. Phone & WhatsApp Link Formatter
$clean_phone = preg_replace('/[^0-9+]/', '', $business_phone);
$clean_wa    = preg_replace('/[^0-9]/', '', $business_wa);
if (str_starts_with($clean_wa, '0')) {
    $clean_wa = '94' . substr($clean_wa, 1);
}
if (empty($clean_wa)) {
    $clean_wa = '94771234567';
}

// SEO Meta Overrides for header.php
$custom_page_title = 'Contact & Client Concierge';
$custom_meta_desc  = 'Get in touch with LOOPZ CLOTHING. Reach our styling and client support desk via WhatsApp, phone, or email for sizing guidance, order tracking, and 7-day size exchanges.';

$feedback      = null;
$feedback_type = '';

// ==========================================
// ANTI-BOT & SUBMISSION HANDLER
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {

    // 1. Honeypot check (Automated spam scripts fill this hidden field)
    if (!empty($_POST['contact_hp_check'])) {
        $feedback      = 'Thank you. Your inquiry has been received.';
        $feedback_type = 'success';
    }
    // 2. CSRF Token Validation
    elseif (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['contact_csrf'] ?? '', (string)$_POST['csrf_token'])) {
        $feedback      = 'Security verification failed. Please refresh the page and try again.';
        $feedback_type = 'error';
    }
    // 3. Form Submission Speed Check (Bots submit instantly in under 3 seconds)
    elseif (!isset($_POST['form_render_time']) || (time() - (int)$_POST['form_render_time'] < 3)) {
        $feedback      = 'Submission was too fast. Please take a moment to review and submit.';
        $feedback_type = 'error';
    }
    // 4. Rate Limiting (Prevent multiple submissions within 30 seconds)
    elseif (isset($_SESSION['last_contact_submit']) && (time() - (int)$_SESSION['last_contact_submit'] < 30)) {
        $wait_seconds  = 30 - (time() - (int)$_SESSION['last_contact_submit']);
        $feedback      = "Please wait {$wait_seconds} second(s) before sending another inquiry.";
        $feedback_type = 'error';
    } else {
        $name    = trim(htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8'));
        $email   = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
        $phone   = trim(htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'));
        $subject = trim(htmlspecialchars($_POST['subject'] ?? 'General Inquiry', ENT_QUOTES, 'UTF-8'));
        $message = trim(htmlspecialchars($_POST['message'] ?? '', ENT_QUOTES, 'UTF-8'));

        if (empty($name) || empty($email) || empty($message)) {
            $feedback      = 'Please provide your name, email address, and message.';
            $feedback_type = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $feedback      = 'Please enter a valid email address.';
            $feedback_type = 'error';
        } else {
            try {
                $ticket_num = 'LZ-' . date('Ymd') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);

                if (isset($pdo) && $pdo instanceof PDO) {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(150) NOT NULL,
                        email VARCHAR(150) NOT NULL,
                        phone VARCHAR(50) NULL,
                        subject VARCHAR(200) NULL,
                        message TEXT NOT NULL,
                        is_read TINYINT(1) DEFAULT 0,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )");

                    $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, phone, subject, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$name, $email, $phone, $subject, $message]);

                    $inquiry_id = (int)$pdo->lastInsertId();
                    $ticket_num = 'LZ-' . date('Ymd') . '-' . str_pad((string)$inquiry_id, 4, '0', STR_PAD_LEFT);

                    $_SESSION['last_contact_submit'] = time();

                    // ==========================================
                    // 1. DEDICATED ACKNOWLEDGEMENT EMAIL FOR CLIENT
                    // ==========================================
                    $custSubject = "Inquiry Logged [Ticket #" . $ticket_num . "] — " . $business_name;

                    $custHtml = "
                        <div style='text-align: center; margin-bottom: 24px;'>
                            <span style='background-color: #111111; color: #FAF8F5; font-size: 10px; font-weight: 800; padding: 6px 16px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.18em;'>
                                Client Support Ticket
                            </span>
                            <h3 style='font-size: 20px; font-weight: 900; color: #111111; margin: 16px 0 4px; text-transform: uppercase; letter-spacing: 0.08em;'>Inquiry Confirmed</h3>
                            <p style='font-size: 12px; color: #71717a; margin: 0;'>Reference Code: <strong style='color: #111111; font-family: monospace;'>#" . $ticket_num . "</strong></p>
                        </div>

                        <p>Hi <strong>" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                        <p>Thank you for reaching out to <strong>" . htmlspecialchars($business_name, ENT_QUOTES, 'UTF-8') . "</strong>. Our client support team has logged your inquiry regarding <strong>&ldquo;" . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "&rdquo;</strong>.</p>

                        <div style='background-color: #FAF8F5; border: 1px solid #e4e4e7; border-radius: 12px; padding: 20px; margin: 22px 0;'>
                            <table style='width: 100%; border-collapse: collapse; font-size: 12px;'>
                                <tr>
                                    <td style='padding: 6px 0; color: #71717a; width: 32%;'><strong>Subject:</strong></td>
                                    <td style='padding: 6px 0; color: #111111; font-weight: 700;'>" . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "</td>
                                </tr>
                                <tr>
                                    <td style='padding: 6px 0; color: #71717a;'><strong>Logged At:</strong></td>
                                    <td style='padding: 6px 0; color: #111111;'>" . date('F j, Y, g:i a') . "</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px 0 4px; color: #71717a; vertical-align: top;'><strong>Your Message:</strong></td>
                                    <td style='padding: 10px 0 4px; color: #27272a; line-height: 1.6;'>" . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . "</td>
                                </tr>
                            </table>
                        </div>

                        <h4 style='font-size: 13px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.08em; color: #111111; margin: 20px 0 6px;'>Response Time</h4>
                        <p style='margin: 0 0 18px; font-size: 12px; color: #52525b; line-height: 1.6;'>
                            Our team reviews every message carefully and will reply directly within <strong>2 to 4 business hours</strong>.
                        </p>

                        <div style='text-align: center; margin: 30px 0 24px;'>
                            <a href='" . htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8') . "/shop' style='background-color: #111111; color: #FAF8F5; padding: 14px 32px; border-radius: 9999px; font-weight: 800; text-decoration: none; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; display: inline-block;'>
                                Shop LOOPZ Collection &rarr;
                            </a>
                        </div>

                        <div style='border-top: 1px solid #e4e4e7; padding-top: 16px; margin-top: 24px; font-size: 11px; color: #71717a;'>
                            Need faster sizing or order help? Message us directly on WhatsApp:
                            <a href='https://wa.me/" . htmlspecialchars($clean_wa, ENT_QUOTES, 'UTF-8') . "' style='color: #111111; font-weight: bold; text-decoration: underline;'>" . htmlspecialchars($business_wa, ENT_QUOTES, 'UTF-8') . "</a>
                        </div>
                    ";

                    if (function_exists('sendZohoMail')) {
                        sendZohoMail($email, $custSubject, $custHtml, $name, false, $pdo);
                    }

                    usleep(250000);

                    // ==========================================
                    // 2. DISPATCH NOTIFICATION EMAIL TO STORE ADMIN
                    // ==========================================
                    $adminSubject = "[LOOPZ Inquiry] Ticket #" . $ticket_num . " from " . $name . " [" . $subject . "]";
                    $adminHtml = "
                        <p><strong>A new customer inquiry has been submitted via " . htmlspecialchars($business_name, ENT_QUOTES, 'UTF-8') . " Contact Page:</strong></p>
                        <div style='background-color: #FAF8F5; border: 1px solid #e4e4e7; padding: 18px; border-radius: 12px; margin: 16px 0; font-size: 12px;'>
                            <p style='margin: 4px 0;'><strong>Ticket ID:</strong> #" . $ticket_num . "</p>
                            <p style='margin: 4px 0;'><strong>Client Name:</strong> " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</p>
                            <p style='margin: 4px 0;'><strong>Email:</strong> <a href='mailto:" . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "' style='color:#111111; font-weight:bold;'>" . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</a></p>
                            <p style='margin: 4px 0;'><strong>Phone:</strong> " . htmlspecialchars($phone ?: 'Not provided', ENT_QUOTES, 'UTF-8') . "</p>
                            <p style='margin: 4px 0;'><strong>Subject:</strong> " . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "</p>
                        </div>
                        <p style='font-size: 11px; font-weight: bold; color: #71717a; text-transform: uppercase; margin-bottom: 6px;'>Client Message:</p>
                        <div style='background-color: #ffffff; border-left: 3px solid #111111; padding: 16px; font-size: 12px; line-height: 1.6; border: 1px solid #e4e4e7;'>
                            " . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . "
                        </div>
                    ";

                    if (function_exists('sendZohoAdminAlert')) {
                        sendZohoAdminAlert($adminSubject, $adminHtml, $pdo);
                    }
                }

                $feedback      = 'Thank you! Your message has been sent successfully. A confirmation email with ticket #' . $ticket_num . ' has been dispatched to your inbox.';
                $feedback_type = 'success';
            } catch (Throwable $e) {
                $feedback      = 'Thank you! Your inquiry has been received. Our support team will reach out to you shortly.';
                $feedback_type = 'success';
            }
        }
    }
}

// Generate Fresh CSRF Token and Render Timestamp
$_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
$render_time = time();
?>

<div class="w-full bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black transition-colors duration-300">

    <!-- ========================================================================= -->
    <!-- 1. FULL-WIDTH EDITORIAL CONTACT HERO BANNER                               -->
    <!-- ========================================================================= -->
    <section id="contact-hero" class="relative isolate flex min-h-[440px] sm:min-h-[520px] lg:min-h-[580px] w-full items-center justify-center overflow-hidden bg-[#111111] text-white border-b border-neutral-800">

        <!-- Editorial Backdrop -->
        <img
            src="https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=2000&q=85"
            alt="LOOPZ CLOTHING Client Concierge"
            class="absolute inset-0 h-full w-full object-cover object-center opacity-50"
            fetchpriority="high"
        >

        <!-- Contrast Overlays -->
        <div class="absolute inset-0 bg-gradient-to-t from-[#111111] via-black/60 to-black/50 pointer-events-none"></div>
        <div class="absolute inset-0 bg-black/25 pointer-events-none"></div>

        <!-- Hero Content -->
        <div class="relative z-10 w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-20 sm:py-24 flex flex-col items-center text-center">

            <!-- Breadcrumbs -->
            <nav class="flex items-center text-[10px] font-black tracking-[0.24em] uppercase text-neutral-400 mb-5 gap-2" aria-label="Breadcrumb">
                <a href="/" class="hover:text-white transition-colors">Home</a>
                <span class="opacity-50">/</span>
                <span class="text-[#FAF8F5]">Contact</span>
            </nav>

            <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-[10px] font-black uppercase tracking-[0.25em] text-[#FAF8F5] mb-6 shadow-xl">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Studio &amp; Client Concierge</span>
            </div>

            <h1 class="text-4xl sm:text-6xl lg:text-7xl font-black uppercase tracking-tight leading-[0.92] text-white max-w-4xl">
                Get In Touch <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#FAF8F5] via-neutral-200 to-neutral-400">
                    With LOOPZ Studio.
                </span>
            </h1>

            <p class="mt-5 text-xs sm:text-sm lg:text-base text-neutral-300 max-w-2xl leading-relaxed font-normal">
                Need help finding your ideal oversized or relaxed fit, tracking an islandwide order, or arranging a 7-day size exchange? Our team is ready to assist.
            </p>

            <!-- Quick Direct Actions -->
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="https://wa.me/<?= htmlspecialchars($clean_wa, ENT_QUOTES, 'UTF-8'); ?>?text=Hello%20Loopz%20Clothing,%20I%20would%20like%20to%20inquire%20about%20an%20item." target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#FAF8F5] hover:bg-white text-[#111111] font-black text-xs uppercase tracking-[0.14em] transition shadow-xl active:scale-95">
                    <span>WhatsApp Concierge</span>
                    <span>&rarr;</span>
                </a>
                <a href="#inquiry-form" class="inline-flex items-center justify-center px-6 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/20 font-bold text-xs uppercase tracking-[0.14em] backdrop-blur-md transition">
                    Send Email Ticket
                </a>
            </div>

        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 2. CLIENT CONCIERGE DIRECTORY & INQUIRY FORM SECTION                      -->
    <!-- ========================================================================= -->
    <section class="w-full px-4 sm:px-6 lg:px-10 xl:px-14 py-16 sm:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">

            <!-- LEFT 5 COLUMNS: DIRECT CONTACT CHANNELS -->
            <div class="lg:col-span-5 space-y-5">

                <div class="space-y-2 pb-2">
                    <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500">Direct Channels</span>
                    <h2 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-[#111111] dark:text-white">
                        Reach Our Team
                    </h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed font-normal">
                        Choose the fastest way to connect with our studio advisors.
                    </p>
                </div>

                <!-- Card 1: Direct Hotline -->
                <div class="p-6 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs hover:border-[#111111] dark:hover:border-neutral-600 transition-all duration-300">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="text-[9px] font-bold uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Telephone</span>
                            <h3 class="text-sm font-black text-[#111111] dark:text-white uppercase tracking-wider">Direct Hotline</h3>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Monday – Saturday (9:00 AM – 7:00 PM)</p>
                            <a href="tel:<?= htmlspecialchars($clean_phone, ENT_QUOTES, 'UTF-8'); ?>" class="inline-block text-xs font-black text-[#111111] dark:text-white hover:underline mt-2">
                                <?= htmlspecialchars($business_phone, ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 2: WhatsApp Concierge -->
                <div class="p-6 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs hover:border-[#111111] dark:hover:border-neutral-600 transition-all duration-300">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="text-[9px] font-bold uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Instant Chat</span>
                            <h3 class="text-sm font-black text-[#111111] dark:text-white uppercase tracking-wider">WhatsApp Styling Desk</h3>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Fast size recommendations, stock checks &amp; swaps</p>
                            <a href="https://wa.me/<?= htmlspecialchars($clean_wa, ENT_QUOTES, 'UTF-8'); ?>?text=Hello%20Loopz%20Clothing,%20I%20would%20like%20to%20inquire%20about%20your%20apparel." target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-black text-emerald-700 dark:text-emerald-400 hover:underline mt-2">
                                <span>Message Us (<?= htmlspecialchars($business_wa, ENT_QUOTES, 'UTF-8'); ?>)</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Email Inquiries -->
                <div class="p-6 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs hover:border-[#111111] dark:hover:border-neutral-600 transition-all duration-300">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="text-[9px] font-bold uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Written Support</span>
                            <h3 class="text-sm font-black text-[#111111] dark:text-white uppercase tracking-wider">Email Correspondence</h3>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Collaborations, bulk orders &amp; client care</p>
                            <a href="mailto:<?= htmlspecialchars($business_email, ENT_QUOTES, 'UTF-8'); ?>" class="inline-block text-xs font-black text-[#111111] dark:text-white hover:underline mt-2 break-all">
                                <?= htmlspecialchars($business_email, ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Studio Location & Socials -->
                <div class="p-6 rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-neutral-800 shadow-xs hover:border-[#111111] dark:hover:border-neutral-600 transition-all duration-300 space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-[#111111] text-[#FAF8F5] dark:bg-white dark:text-black flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="text-[9px] font-bold uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Dispatch &amp; Studio</span>
                            <h3 class="text-sm font-black text-[#111111] dark:text-white uppercase tracking-wider">LOOPZ Studio</h3>
                            <p class="text-xs text-neutral-600 dark:text-neutral-300 mt-1 leading-relaxed">
                                <?= nl2br(htmlspecialchars($business_address, ENT_QUOTES, 'UTF-8')); ?>
                            </p>
                        </div>
                    </div>

                    <?php if (!empty($social_ig) || !empty($social_fb) || !empty($social_tw)): ?>
                    <div class="pt-3 border-t border-neutral-100 dark:border-neutral-800 flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase tracking-[0.2em] text-neutral-400">Follow LOOPZ</span>
                        <div class="flex items-center gap-2">
                            <?php if (!empty($social_ig)): ?>
                                <a href="<?= htmlspecialchars($social_ig, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-full bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 text-[#111111] dark:text-white hover:bg-[#111111] hover:text-white flex items-center justify-center transition" aria-label="Instagram">
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($social_fb)): ?>
                                <a href="<?= htmlspecialchars($social_fb, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-full bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 text-[#111111] dark:text-white hover:bg-[#111111] hover:text-white flex items-center justify-center transition" aria-label="Facebook">
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($social_tw)): ?>
                                <a href="<?= htmlspecialchars($social_tw, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-full bg-[#FAF8F5] dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 text-[#111111] dark:text-white hover:bg-[#111111] hover:text-white flex items-center justify-center transition" aria-label="X">
                                    <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- RIGHT 7 COLUMNS: MINIMALIST INQUIRY FORM -->
            <div id="inquiry-form" class="scroll-mt-28 lg:col-span-7 bg-white dark:bg-neutral-900 p-6 sm:p-10 lg:p-12 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 shadow-xl">

                <div class="mb-8 space-y-2">
                    <span class="text-[10px] font-black uppercase tracking-[0.26em] text-neutral-500">Ticket Dispatch</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-[#111111] dark:text-white uppercase tracking-tight">
                        Send a Message
                    </h2>
                    <p class="text-neutral-500 dark:text-neutral-400 text-xs">
                        Fill in your details below and we will email your support ticket reference right away.
                    </p>
                </div>

                <?php if ($feedback): ?>
                    <div class="mb-6 p-4 rounded-2xl text-xs font-bold leading-relaxed <?= $feedback_type === 'success' ? 'bg-[#F2EFE9] dark:bg-neutral-800 text-[#111111] dark:text-white border border-[#111111] dark:border-white' : 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900' ?>">
                        <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form action="/contact" method="POST" class="space-y-4" autocomplete="on">

                    <!-- Anti-Bot Hidden Security Tokens -->
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['contact_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="form_render_time" value="<?= (int)$render_time; ?>">

                    <!-- Honeypot Input -->
                    <div style="display:none !important; visibility:hidden !important; opacity:0 !important; position:absolute !important; left:-9999px !important;">
                        <label for="contact_hp_check">Do not fill this field</label>
                        <input type="text" name="contact_hp_check" id="contact_hp_check" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">Full Name *</label>
                            <input
                                type="text"
                                name="name"
                                required
                                placeholder="Your Name"
                                class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs text-[#111111] dark:text-white focus:bg-white dark:focus:bg-black focus:border-[#111111] dark:focus:border-white outline-none transition-colors font-medium"
                            >
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">Phone / WhatsApp</label>
                            <input
                                type="tel"
                                name="phone"
                                placeholder="+94 77 123 4567"
                                class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs text-[#111111] dark:text-white focus:bg-white dark:focus:bg-black focus:border-[#111111] dark:focus:border-white outline-none transition-colors font-medium"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">Email Address *</label>
                            <input
                                type="email"
                                name="email"
                                required
                                placeholder="you@domain.com"
                                class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs text-[#111111] dark:text-white focus:bg-white dark:focus:bg-black focus:border-[#111111] dark:focus:border-white outline-none transition-colors font-medium"
                            >
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">Inquiry Topic</label>
                            <select name="subject" class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs text-[#111111] dark:text-white focus:bg-white dark:focus:bg-black focus:border-[#111111] dark:focus:border-white outline-none transition-colors cursor-pointer font-medium">
                                <option value="Size & Fit Guidance">Size &amp; Fit Guidance</option>
                                <option value="Order Tracking & Delivery">Order Tracking &amp; Delivery</option>
                                <option value="7-Day Size Exchange & Returns">7-Day Size Exchange &amp; Returns</option>
                                <option value="New Drops & Restock Inquiry">New Drops &amp; Restock Inquiry</option>
                                <option value="Bulk & Custom Apparel Orders">Bulk &amp; Custom Apparel Orders</option>
                                <option value="General Inquiry">General Inquiry</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">Message *</label>
                        <textarea
                            name="message"
                            rows="5"
                            required
                            placeholder="Share your order number, item name, or sizing question..."
                            class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs text-[#111111] dark:text-white focus:bg-white dark:focus:bg-black focus:border-[#111111] dark:focus:border-white outline-none transition-colors resize-none leading-relaxed font-medium"
                        ></textarea>
                    </div>

                    <div class="pt-3 flex flex-wrap items-center justify-between gap-4">
                        <button
                            type="submit"
                            name="send_message"
                            class="w-full sm:w-auto px-9 py-4 bg-[#111111] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:hover:bg-white text-[#FAF8F5] dark:text-[#111111] font-black text-xs uppercase tracking-[0.16em] rounded-full transition shadow-xl active:scale-[0.98] cursor-pointer"
                        >
                            Send Inquiry &rarr;
                        </button>
                        <span class="text-[11px] text-neutral-400">
                            Avg. response time: 2–4 hrs
                        </span>
                    </div>

                </form>

            </div>

        </div>

        <!-- ========================================================================= -->
        <!-- 3. FULL-WIDTH ARCHITECTURAL MAP EMBED                                     -->
        <!-- ========================================================================= -->
        <div class="mt-16 sm:mt-24 w-full overflow-hidden rounded-3xl border border-neutral-200/80 dark:border-neutral-800 h-80 sm:h-96 relative group shadow-lg">
            <iframe
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126743.58586001097!2d79.78616422321484!3d6.921833446059632!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae253d10f7a7003%3A0x320b2e4d32d3838d!2sColombo!5e0!3m2!1sen!2slk!4v1700000000000!5m2!1sen!2slk"
                class="w-full h-full border-0 filter grayscale contrast-125 dark:invert dark:contrast-100 group-hover:filter-none transition-all duration-700"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="LOOPZ CLOTHING Location Map"
            ></iframe>
        </div>

    </section>

</div>