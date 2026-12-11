<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pdo)) {
    require_once dirname(__DIR__) . '/config/db.php';
}

// Fetch Business Name & Logo dynamically from email_settings
$biz_name = 'LOOPZ CLOTHING';
$biz_logo = '/assets/images/loopzclothinglogo.webp';
try {
    $b_stmt = $pdo->query("SELECT business_name, business_logo FROM email_settings WHERE id = 1 LIMIT 1");
    if ($b_stmt) {
        $b_row = $b_stmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($b_row['business_name'])) {
            $biz_name = trim($b_row['business_name']);
        }
        if (!empty($b_row['business_logo'])) {
            $raw_logo = trim($b_row['business_logo']);
            $biz_logo = (str_starts_with($raw_logo, 'http://') || str_starts_with($raw_logo, 'https://') || str_starts_with($raw_logo, '//'))
                ? $raw_logo
                : '/' . ltrim($raw_logo, '/');
        }
    }
} catch (Throwable $e) {}

$error   = '';
$success = '';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Flash Message from Password Reset or Registration
if (isset($_SESSION['success_msg'])) {
    $success = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])) {
        header("Location: /admin");
    } else {
        header("Location: /");
    }
    exit;
}

// Brute Force Lockout Check (5 minutes lockout after 5 failed attempts)
if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
    $time_left = ceil(($_SESSION['lockout_time'] - time()) / 60);
    $error     = "Too many failed attempts. Please try again in {$time_left} minute(s).";
} elseif (isset($_SESSION['lockout_time']) && time() >= $_SESSION['lockout_time']) {
    unset($_SESSION['login_attempts']);
    unset($_SESSION['lockout_time']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login']) && empty($error)) {

    // CSRF Check
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Security Validation Failed (CSRF).");
    }

    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login_id) || empty($password)) {
        $error = "Please enter both your Username/Email and Password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :login_id OR email = :login_id LIMIT 1");
        $stmt->execute(['login_id' => $login_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            unset($_SESSION['login_attempts']);
            unset($_SESSION['lockout_time']);

            $_SESSION['user_id']    = $user['id'];
            $_SESSION['username']   = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
            $_SESSION['user_name']  = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
            $_SESSION['user_role']  = $user['user_role'];
            $_SESSION['last_login'] = time();

            if (in_array($user['user_role'], ['admin', 'shop_admin'])) {
                header("Location: /admin");
            } else {
                header("Location: /");
            }
            exit;
        } else {
            if (!isset($_SESSION['login_attempts'])) {
                $_SESSION['login_attempts'] = 0;
            }
            $_SESSION['login_attempts']++;

            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['lockout_time'] = time() + (5 * 60);
                $error                    = "Too many failed attempts. Please try again in 5 minutes.";
            } else {
                $attempts_left = 5 - $_SESSION['login_attempts'];
                $error         = "Invalid Username/Email or Password. ({$attempts_left} attempts left)";
            }
        }
    }
}
?>

<script>document.title = "Sign In | <?= htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8'); ?>";</script>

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
            Member Sign In
        </h2>
        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-2 font-medium">
            Sign in to your LOOPZ Clothing account to manage orders and saved details.
        </p>
    </div>

    <div class="mt-7 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white dark:bg-neutral-900/80 py-8 px-6 sm:px-10 rounded-3xl border border-neutral-200/80 dark:border-neutral-800 shadow-xl transition-colors">

            <?php if (!empty($success)): ?>
                <div class="mb-5 p-4 rounded-2xl text-xs font-bold leading-relaxed flex items-start gap-3 bg-emerald-50 text-emerald-950 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800">
                    <span class="shrink-0 mt-0.5">
                        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <span><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="mb-5 p-4 rounded-2xl text-xs font-bold leading-relaxed flex items-start gap-3 bg-rose-50 text-rose-950 border border-rose-200 dark:bg-rose-950/60 dark:text-rose-200 dark:border-rose-800">
                    <span class="shrink-0 mt-0.5">
                        <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </span>
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <form class="space-y-4" method="POST" action="/login">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div>
                    <label for="login_id" class="block text-[10px] font-black uppercase tracking-widest text-neutral-500 mb-1.5">Username or Email *</label>
                    <div class="relative">
                        <input
                            id="login_id"
                            type="text"
                            name="login_id"
                            value="<?= htmlspecialchars($_POST['login_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            required
                            placeholder="username or you@domain.com"
                            class="w-full pl-11 pr-4 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                        >
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-neutral-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-[10px] font-black uppercase tracking-widest text-neutral-500">Password *</label>
                        <a href="/forgot-password" class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 hover:text-[#111111] dark:hover:text-white transition hover:underline">
                            Forgot password?
                        </a>
                    </div>
                    <div class="relative">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="Enter your password"
                            class="w-full pl-11 pr-11 py-3.5 bg-[#FAF8F5] dark:bg-neutral-950 border border-neutral-200 dark:border-neutral-800 rounded-2xl text-xs sm:text-sm text-[#111111] dark:text-white placeholder-neutral-400 outline-none focus:bg-white focus:border-[#111111] dark:focus:border-white transition font-medium"
                        >
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-neutral-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <button type="button" onclick="togglePassVisibility('password', this)" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-400 hover:text-[#111111] dark:hover:text-white transition cursor-pointer" aria-label="Toggle Password Visibility">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        name="login"
                        class="w-full py-4 px-5 font-black text-xs uppercase tracking-[0.18em] rounded-full transition shadow-xl active:scale-[0.98] cursor-pointer hover:opacity-90 bg-[#111111] text-[#FAF8F5] hover:bg-neutral-800 dark:bg-[#FAF8F5] dark:text-[#111111] dark:hover:bg-white"
                    >
                        Sign In Securely &rarr;
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-6 border-t border-neutral-200/80 dark:border-neutral-800 text-center">
                <p class="text-xs text-neutral-500 dark:text-neutral-400 font-medium">
                    New to <?= htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8'); ?>?
                    <a href="/register" class="font-black text-[#111111] dark:text-white underline hover:opacity-75 transition ml-1">
                        Create an account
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