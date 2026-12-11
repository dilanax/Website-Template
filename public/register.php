<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pdo)) {
    require_once dirname(__DIR__) . '/config/db.php';
}
require_once dirname(__DIR__) . '/config/zoho.php';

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

$error   = '';
$success = '';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect logged in clients
if (isset($_SESSION['user_id'])) {
    header("Location: /");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    // CSRF Validation
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        die("Security Validation Failed (CSRF).");
    }

    $username         = trim(htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'));
    $email            = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = "Please fill in all the required fields.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,25}$/', $username)) {
        $error = "Username must be 3-25 characters long and contain only letters, numbers, and underscores.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match. Please re-enter.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute(['username' => $username, 'email' => $email]);

        if ($stmt->rowCount() > 0) {
            $error = "That username or email is already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

            $insert_stmt = $pdo->prepare("INSERT INTO users (username, email, password, user_role) VALUES (:username, :email, :password, 'customer')");

            if ($insert_stmt->execute([
                'username' => $username,
                'email'    => $email,
                'password' => $hashed_password
            ])) {

                // ==========================================
                // DISPATCH WELCOME EMAIL VIA CENTRAL ZOHO MAILER
                // ==========================================
                $loginUrl       = $site_url . '/login';
                $welcomeSubject = "Welcome to " . $biz_name . " — Your Account is Ready";

                $welcomeHtml = "
                    <div style='text-align: center; margin-bottom: 24px;'>
                        <span style='background-color: #111111; color: #FAF8F5; font-size: 10px; font-weight: 800; padding: 6px 16px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.18em;'>
                            LOOPZ Membership
                        </span>
                        <h3 style='font-size: 20px; font-weight: 900; color: #111111; margin: 16px 0 4px; text-transform: uppercase; letter-spacing: 0.08em;'>Welcome to " . htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8') . "</h3>
                    </div>

                    <p>Hello <strong>" . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                    <p>Welcome to <strong>" . htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8') . "</strong>. Your account is now active — enjoy priority access to new drops, saved delivery details, and real-time order tracking.</p>

                    <div style='background-color: #FAF8F5; border: 1px solid #e4e4e7; border-radius: 12px; padding: 18px; margin: 22px 0;'>
                        <p style='margin: 0 0 6px; font-size: 12px;'><strong>Username:</strong> <span style='color: #111111; font-weight: bold;'>" . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "</span></p>
                        <p style='margin: 0; font-size: 12px;'><strong>Registered Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>
                    </div>

                    <div style='margin: 26px 0; text-align: center;'>
                        <a href='" . htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') . "' style='background-color: #111111; color: #FAF8F5; padding: 14px 32px; border-radius: 9999px; font-weight: 800; text-decoration: none; display: inline-block; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase;'>
                            Sign In to Your Account &rarr;
                        </a>
                    </div>

                    <p style='font-size: 11px; color: #71717a; line-height: 1.6; margin-top: 20px;'>
                        If you ever forget your password, you can easily request an instant reset link using your registered email address.
                    </p>
                ";

                sendZohoMail($email, $welcomeSubject, $welcomeHtml, $username, false, $pdo);

                $_SESSION['success_msg'] = "Account created successfully! We've sent a welcome email to your inbox.";
                header("Location: /login");
                exit;
            } else {
                $error = "An error occurred while creating your account. Please try again.";
            }
        }
    }
}
?>

<script>document.title = "Create Account | <?= htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8'); ?>";</script>

<div class="min-h-[82vh] flex flex-col justify-center py-10 sm:py-14 px-4 sm:px-6 lg:px-8 bg-[#FAF8F5] dark:bg-[#09090b] text-[#111111] dark:text-neutral-100 transition-colors duration-300 selection:bg-[#111111] selection:text-[#FAF8F5] dark:selection:bg-white dark:selection:text-black">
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
            Create an Account
        </h2>
        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-2 font-medium">
            Join LOOPZ Clothing for priority drop alerts, order tracking, and faster checkouts.
        </p>
    </div>

    <div class="mt-7 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white dark:bg-neutral-900/80 py-8 px-6 sm:px-10 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 shadow-xl transition-colors">

            <?php if (!empty($error)): ?>
                <div class="mb-5 p-4 rounded-2xl text-xs font-bold leading-relaxed flex items-start gap-3 bg-rose-50 text-rose-950 border border-rose-200 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800">
                    <span class="shrink-0 mt-0.5">
                        <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </span>
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <form class="space-y-4" method="POST" action="/register">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 mb-1.5">Username *</label>
                    <input
                        type="text"
                        name="username"
                        value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        required
                        pattern="[a-zA-Z0-9_]{3,25}"
                        title="Only letters, numbers, and underscores (3-25 characters)"
                        placeholder="e.g. kavindi_f"
                        class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                    >
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 mb-1.5">Email Address *</label>
                    <input
                        type="email"
                        name="email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        required
                        placeholder="you@domain.com"
                        class="w-full px-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                    >
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 mb-1.5">Password *</label>
                    <div class="relative">
                        <input
                            id="reg-password"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            placeholder="Minimum 8 characters"
                            class="w-full px-4 pr-11 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                        >
                        <button type="button" onclick="togglePassVisibility('reg-password', this)" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-400 hover:text-[#111111] dark:hover:text-white transition cursor-pointer" aria-label="Toggle Password Visibility">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 mb-1.5">Confirm Password *</label>
                    <div class="relative">
                        <input
                            id="reg-confirm-password"
                            type="password"
                            name="confirm_password"
                            required
                            minlength="8"
                            placeholder="Re-enter password"
                            class="w-full px-4 pr-11 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                        >
                        <button type="button" onclick="togglePassVisibility('reg-confirm-password', this)" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-400 hover:text-[#111111] dark:hover:text-white transition cursor-pointer" aria-label="Toggle Password Visibility">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        name="register"
                        class="w-full py-4 px-5 font-black text-xs uppercase tracking-[0.18em] rounded-full transition shadow-xl active:scale-[0.98] cursor-pointer hover:opacity-90 bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white"
                    >
                        Create Account &rarr;
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-6 border-t border-neutral-200/80 dark:border-neutral-800 text-center">
                <p class="text-xs text-neutral-500 dark:text-neutral-400 font-medium">
                    Already have an account?
                    <a href="/login" class="font-black text-[#111111] dark:text-white underline hover:opacity-75 transition ml-1">
                        Sign In
                    </a>
                </p>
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