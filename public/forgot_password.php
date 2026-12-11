<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect authenticated clients to Home
if (isset($_SESSION['user_id'])) {
    header("Location: /");
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/zoho.php';

// Fetch Branding & Settings from Central Zoho Helper
$settings = getZohoSettings($pdo) ?: [];
$biz_name = !empty($settings['business_name']) ? trim($settings['business_name']) : 'LOOPZ CLOTHING';

// Resolve Dynamic Logo from email_settings.business_logo
$biz_logo = '/assets/images/loopzclothinglogo.webp';
$raw_logo = !empty($settings['business_logo']) ? trim($settings['business_logo']) : '';
if (empty($raw_logo) && isset($pdo) && $pdo instanceof PDO) {
    try {
        $l_stmt = $pdo->query("SELECT business_logo FROM email_settings WHERE id = 1 LIMIT 1");
        if ($l_stmt) {
            $raw_logo = trim((string)$l_stmt->fetchColumn());
        }
    } catch (Throwable $e) {}
}
if (!empty($raw_logo)) {
    $biz_logo = (str_starts_with($raw_logo, 'http://') || str_starts_with($raw_logo, 'https://') || str_starts_with($raw_logo, '//'))
        ? $raw_logo
        : '/' . ltrim($raw_logo, '/');
}

$protocol     = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$current_host = $_SERVER['HTTP_HOST'] ?? 'loopzclothing.loopzglobal.com';
$site_url     = !empty($settings['website_url']) ? rtrim($settings['website_url'], '/') : $protocol . $current_host;

$message     = '';
$messageType = '';

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'forgot_password') {

    // CSRF Check
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        die("Security Validation Failed (CSRF).");
    }

    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // 1. Check if email exists in database
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // 2. Generate secure token (1 hour expiry)
            $token       = bin2hex(random_bytes(32));
            $expire_time = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // 3. Update token in database
            $upd_stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expire = ? WHERE id = ?");
            if ($upd_stmt->execute([$token, $expire_time, $user['id']])) {

                // 4. Generate Reset URL & Send Branded Email
                $reset_link = $site_url . "/reset-password?token=" . urlencode($token);

                $subject = "Password Reset — " . $biz_name;
                $body    = "
                    <div style='text-align: center; margin-bottom: 24px;'>
                        <span style='background-color: #111111; color: #FAF8F5; font-size: 10px; font-weight: 800; padding: 6px 16px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.18em;'>
                            Password Recovery
                        </span>
                        <h3 style='font-size: 20px; font-weight: 900; color: #111111; margin: 16px 0 4px; text-transform: uppercase; letter-spacing: 0.08em;'>Reset Your Password</h3>
                    </div>

                    <p>Hello <strong>" . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                    <p>We received a request to reset the password for your <strong>" . htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8') . "</strong> account. Click the button below to set a new password:</p>

                    <div style='text-align: center; margin: 28px 0;'>
                        <a href='" . htmlspecialchars($reset_link, ENT_QUOTES, 'UTF-8') . "' style='background-color: #111111; color: #FAF8F5; padding: 14px 32px; border-radius: 9999px; text-decoration: none; font-weight: 800; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; display: inline-block;'>
                            Reset My Password &rarr;
                        </a>
                    </div>

                    <div style='background-color: #FAF8F5; border: 1px solid #e4e4e7; border-radius: 12px; padding: 16px; font-size: 11px; color: #71717a; line-height: 1.6;'>
                        <strong>Security Notice:</strong> This link will expire in <strong>1 hour</strong>.<br>
                        If you did not request this, you can safely disregard this email. Your account remains secure.
                    </div>
                ";

                if (sendZohoMail($email, $subject, $body, $user['username'], false, $pdo)) {
                    $message     = "A password reset link has been sent to your email address.";
                    $messageType = "success";
                } else {
                    $message     = "Could not send reset email. Please try again or contact support.";
                    $messageType = "error";
                }
            } else {
                $message     = "A database error occurred. Please try again.";
                $messageType = "error";
            }
        } else {
            // Privacy protection response
            $message     = "If that email is registered with us, we have sent a password reset link.";
            $messageType = "success";
        }
    } else {
        $message     = "Please enter a valid email address.";
        $messageType = "error";
    }
}
?>

<script>document.title = "Forgot Password | <?= htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8'); ?>";</script>

<div class="min-h-[82vh] flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8 bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 transition-colors duration-300 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">

        <!-- LOOPZ CLOTHING Brand Mark (0 Padding & 0 Border Radius) -->
        <a href="/" class="inline-flex flex-col items-center justify-center group mb-6 select-none">
            <div class="w-14 h-14 rounded-none p-0 overflow-hidden flex items-center justify-center group-hover:scale-105 transition-transform duration-200 shrink-0 mb-3">
                <img
                    src="<?= htmlspecialchars($biz_logo, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?= htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8'); ?> Logo"
                    onerror="this.onerror=null; this.src='/assets/images/loopzclothinglogo.webp';"
                    class="w-full h-full object-contain rounded-none p-0"
                >
            </div>
            <span class="font-black text-xl sm:text-2xl tracking-[0.22em] uppercase text-[#111111] dark:text-white leading-none">
                LOOPZ
            </span>
            <span class="text-[9px] uppercase tracking-[0.36em] text-neutral-500 font-bold mt-1.5">
                CLOTHING
            </span>
        </a>

        <h2 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-[#111111] dark:text-white">
            Reset Password
        </h2>
        <p class="mt-2 text-xs text-neutral-500 dark:text-neutral-400 max-w-sm mx-auto leading-relaxed font-medium">
            Enter your registered email address and we will send you an instant password reset link.
        </p>
    </div>

    <div class="mt-7 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white dark:bg-neutral-900/80 py-8 px-6 sm:px-10 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 shadow-xl transition-colors">

            <?php if ($message): ?>
                <div class="mb-5 p-4 rounded-2xl text-xs font-bold leading-relaxed flex items-start gap-3 <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-950 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800' : 'bg-rose-50 text-rose-950 border border-rose-200 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800'; ?>">
                    <span class="shrink-0 mt-0.5">
                        <?php if ($messageType === 'success'): ?>
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?php else: ?>
                            <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        <?php endif; ?>
                    </span>
                    <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <form class="space-y-4" action="/forgot-password" method="POST">
                <input type="hidden" name="action" value="forgot_password">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div>
                    <label for="email" class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">
                        Registered Email Address *
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        placeholder="you@domain.com"
                        class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full py-4 px-5 font-black text-xs uppercase tracking-[0.18em] rounded-full transition shadow-xl active:scale-[0.98] cursor-pointer hover:opacity-90 mt-2 bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white"
                >
                    Send Reset Link &rarr;
                </button>
            </form>

            <div class="mt-6 text-center pt-5 border-t border-neutral-200/80 dark:border-neutral-800">
                <a href="/login" class="text-xs font-black uppercase tracking-wider text-neutral-500 hover:text-[#111111] dark:hover:text-white transition inline-flex items-center gap-1.5">
                    <span>&larr; Return to Sign In</span>
                </a>
            </div>
        </div>
    </div>
</div>