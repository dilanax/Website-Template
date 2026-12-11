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

$settings = function_exists('getZohoSettings') ? (getZohoSettings($pdo) ?: []) : [];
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

$message     = '';
$messageType = '';
$token_valid = false;
$user_id     = null;

// 1. Verify token from URL parameter
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $message     = "Invalid or missing password reset link.";
    $messageType = "error";
} else {
    // 2. Check token validity and expiry in database
    $current_time = date('Y-m-d H:i:s');
    $stmt         = $pdo->prepare("SELECT id, username, email FROM users WHERE reset_token = ? AND reset_token_expire > ? LIMIT 1");
    $stmt->execute([$token, $current_time]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $token_valid = true;
        $user_id     = $user['id'];
    } else {
        $message     = "This password reset link is invalid or has expired. Please request a new link.";
        $messageType = "error";
    }
}

// 3. Process new password submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {

    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $post_token       = $_POST['token'] ?? '';
    $post_user_id     = (int)($_POST['user_id'] ?? 0);

    // Verify token one more time
    $check_stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE id = ? AND reset_token = ? AND reset_token_expire > ? LIMIT 1");
    $check_stmt->execute([$post_user_id, $post_token, date('Y-m-d H:i:s')]);
    $verified_user = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$verified_user) {
        $message     = "Session expired or invalid token. Please request a new reset link.";
        $messageType = "error";
        $token_valid = false;
    } elseif (strlen($new_password) < 8) {
        $message     = "New password must be at least 8 characters long.";
        $messageType = "error";
    } elseif ($new_password !== $confirm_password) {
        $message     = "Password confirmation does not match.";
        $messageType = "error";
    } else {
        // Hash password and invalidate token
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $update_stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expire = NULL WHERE id = ?");

        if ($update_stmt->execute([$hashed_password, $post_user_id])) {

            // Send Security Confirmation Email via central Zoho Mailer
            if (!empty($verified_user['email']) && function_exists('sendZohoMail')) {
                $sub  = "Password Updated — " . $biz_name;
                $html = "
                    <div style='text-align: center; margin-bottom: 24px;'>
                        <span style='background-color: #111111; color: #FAF8F5; font-size: 10px; font-weight: 800; padding: 6px 16px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.18em;'>
                            Account Security
                        </span>
                        <h3 style='font-size: 20px; font-weight: 900; color: #111111; margin: 16px 0 4px; text-transform: uppercase; letter-spacing: 0.08em;'>Password Successfully Reset</h3>
                    </div>

                    <p>Hello <strong>" . htmlspecialchars($verified_user['username'], ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                    <p>The password for your <strong>" . htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8') . "</strong> account was successfully updated.</p>

                    <div style='background-color: #FAF8F5; border: 1px solid #e4e4e7; border-radius: 12px; padding: 18px; margin: 20px 0; font-size: 12px; color: #18181b;'>
                        <strong>Security Log:</strong> Updated on " . date('Y-m-d H:i:s') . " (Sri Lanka Time).
                    </div>

                    <p style='color: #71717a; font-size: 11px; line-height: 1.6;'>
                        If you made this change, you can safely disregard this email.<br>
                        If you did <strong>not</strong> authorize this change, please contact our support team immediately.
                    </p>
                ";
                sendZohoMail($verified_user['email'], $sub, $html, $verified_user['username'], false, $pdo);
            }

            $_SESSION['swal_msg']  = "Password reset successfully! You can now sign in.";
            $_SESSION['swal_type'] = "success";
            header("Location: /login");
            exit;
        } else {
            $message     = "Something went wrong while updating your password. Please try again.";
            $messageType = "error";
        }
    }
}
?>

<script>document.title = "Set New Password | <?= htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8'); ?>";</script>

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
            Set New Password
        </h2>
        <p class="mt-2 text-xs text-neutral-500 dark:text-neutral-400 font-medium">
            <?= $token_valid ? "Create a strong password with at least 8 characters." : "Unable to proceed with this security link."; ?>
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

            <?php if ($token_valid): ?>
                <form class="space-y-4" action="/reset-password?token=<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>" method="POST">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="user_id" value="<?= (int)$user_id; ?>">

                    <div>
                        <label for="new_password" class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">
                            New Password *
                        </label>
                        <div class="relative">
                            <input
                                id="new_password"
                                name="new_password"
                                type="password"
                                required
                                minlength="8"
                                placeholder="At least 8 characters"
                                class="w-full px-4 pr-11 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                            >
                            <button type="button" onclick="togglePassVisibility('new_password', this)" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-400 hover:text-[#111111] dark:hover:text-white transition cursor-pointer" aria-label="Toggle Password Visibility">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-[10px] font-black text-neutral-500 uppercase tracking-widest mb-1.5">
                            Confirm New Password *
                        </label>
                        <div class="relative">
                            <input
                                id="confirm_password"
                                name="confirm_password"
                                type="password"
                                required
                                minlength="8"
                                placeholder="Re-enter password"
                                class="w-full px-4 pr-11 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                            >
                            <button type="button" onclick="togglePassVisibility('confirm_password', this)" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-400 hover:text-[#111111] dark:hover:text-white transition cursor-pointer" aria-label="Toggle Password Visibility">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-4 px-5 font-black text-xs uppercase tracking-[0.18em] rounded-full transition shadow-xl active:scale-[0.98] cursor-pointer hover:opacity-90 mt-2 bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white"
                    >
                        Save &amp; Update Password &rarr;
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center pt-2">
                    <a href="/forgot-password" class="inline-block w-full py-3.5 px-5 rounded-full text-xs font-black uppercase tracking-[0.16em] text-[#111111] dark:text-white bg-[#F2EFE9] dark:bg-neutral-800 hover:bg-[#111111] hover:text-white transition border border-neutral-200/80 dark:border-neutral-700">
                        Request New Reset Link
                    </a>
                </div>
            <?php endif; ?>

            <div class="mt-6 text-center pt-5 border-t border-neutral-200/80 dark:border-neutral-800">
                <a href="/login" class="text-xs font-black uppercase tracking-wider text-neutral-500 hover:text-[#111111] dark:hover:text-white transition inline-flex items-center gap-1.5">
                    <span>&larr; Return to Sign In</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.classList.add('text-[#111111]', 'dark:text-white');
        } else {
            input.type = 'password';
            btn.classList.remove('text-[#111111]', 'dark:text-white');
        }
    }
</script>