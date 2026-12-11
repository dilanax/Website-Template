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

require_once '../../../config/db.php'; 

$current_user_id = (int)$_SESSION['user_id'];

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'] ?? 'info';
    unset($_SESSION['swal_msg'], $_SESSION['swal_type']);
}

// ==========================================
// FILTERING & DATA FETCHING
// ==========================================
$where_clauses = ["1=1"];
$params = [];

// 1. Search Filter
$search = trim(htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'));
if (!empty($search)) {
    $where_clauses[] = "(username LIKE ? OR email LIKE ?)";
    $searchTerm = "%$search%";
    array_push($params, $searchTerm, $searchTerm);
}

// 2. Role Filter
$filter_role = htmlspecialchars($_GET['role'] ?? '', ENT_QUOTES, 'UTF-8');
if (!empty($filter_role) && in_array($filter_role, ['admin', 'shop_admin', 'customer'])) {
    $where_clauses[] = "user_role = ?";
    $params[] = $filter_role;
}

$where_sql = implode(' AND ', $where_clauses);

// Fetch Users
$sql = "SELECT id, username, email, user_role, created_at FROM users WHERE $where_sql ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$usersList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Role Badge Color Helper
function getRoleBadge($role) {
    switch ($role) {
        case 'admin': return 'bg-neutral-900 text-white border-neutral-900';
        case 'shop_admin': return 'bg-neutral-100 text-neutral-800 border-neutral-300';
        case 'customer': return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        default: return 'bg-neutral-100 text-neutral-600 border-neutral-200';
    }
}

function getRoleName($role) {
    switch ($role) {
        case 'admin': return 'Super Admin';
        case 'shop_admin': return 'Atelier Manager';
        case 'customer': return 'Registered Client';
        default: return ucfirst($role);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Accounts &amp; Atelier Roles | 4MEN COLLECTION Admin</title>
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
        
        @media (max-width: 1023px) {
            .mobile-card-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
            .desktop-table { display: none; }
        }
        @media (min-width: 1024px) {
            .mobile-card-grid { display: none; }
            .desktop-table { display: table; width: 100%; }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists('../../../sidebar.php')) { require_once '../../../sidebar.php'; } 
    elseif (file_exists('../../includes/sidebar.php')) { require_once '../../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Access &amp; Clients</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Client Accounts &amp; Atelier Roles</h1>
                </div>
            </div>
            <button type="button" onclick="openModal('addUserModal')" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98 cursor-pointer">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>Add User / Client</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            
            <!-- Filter Bar -->
            <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs p-5 sm:p-7 mb-7">
                <form action="users.php" method="GET" class="flex flex-col md:flex-row gap-3.5">
                    <div class="flex-1">
                        <div class="relative">
                            <svg class="w-5 h-5 absolute left-4 top-3.5 text-neutral-400 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search client username or email address..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl pl-12 pr-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                        </div>
                    </div>
                    <div class="flex gap-2.5 flex-wrap sm:flex-nowrap">
                        <select name="role" class="bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 text-xs sm:text-sm font-semibold focus:bg-white focus:border-black outline-none cursor-pointer w-full sm:w-auto">
                            <option value="">All Roles</option>
                            <option value="admin" <?php echo $filter_role == 'admin' ? 'selected' : ''; ?>>Super Admin</option>
                            <option value="shop_admin" <?php echo $filter_role == 'shop_admin' ? 'selected' : ''; ?>>Atelier Manager</option>
                            <option value="customer" <?php echo $filter_role == 'customer' ? 'selected' : ''; ?>>Registered Client</option>
                        </select>
                        <button type="submit" class="bg-black hover:bg-neutral-800 text-white px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer w-full sm:w-auto">Filter</button>
                        <?php if(!empty($_GET)): ?>
                            <a href="users.php" class="bg-neutral-100 hover:bg-neutral-200 text-neutral-700 px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center justify-center text-center border border-neutral-200 w-full sm:w-auto">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Desktop Table View -->
            <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden desktop-table mb-7">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                            <th class="px-6 py-4 w-20">ID</th>
                            <th class="px-6 py-4">Client / User Profile</th>
                            <th class="px-6 py-4">Role Permission</th>
                            <th class="px-6 py-4">Registered Date</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-sm">
                        <?php if(empty($usersList)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center text-neutral-400">
                                    <div class="w-14 h-14 rounded-2xl bg-neutral-100 text-neutral-400 flex items-center justify-center mx-auto mb-3.5">
                                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    </div>
                                    <p class="font-black text-neutral-900 text-base uppercase tracking-wider mb-1">No user accounts found</p>
                                    <p class="text-neutral-400 text-sm">Try clearing active filters or add a new account.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($usersList as $u): ?>
                                <tr class="hover:bg-neutral-50/70 transition group">
                                    <td class="px-6 py-4 font-mono font-bold text-neutral-400 text-xs">
                                        #<?php echo $u['id']; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3.5">
                                            <div class="w-10 h-10 rounded-2xl bg-neutral-100 flex items-center justify-center text-neutral-800 font-black text-sm border border-neutral-200 shadow-2xs shrink-0">
                                                <?php echo strtoupper(substr($u['username'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="font-bold text-neutral-900 text-sm sm:text-base leading-snug"><?php echo htmlspecialchars($u['username']); ?></p>
                                                <p class="text-xs text-neutral-400 font-mono mt-0.5"><?php echo htmlspecialchars($u['email']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 border rounded-lg text-xs font-black uppercase tracking-wider <?php echo getRoleBadge($u['user_role']); ?>">
                                            <?php echo getRoleName($u['user_role']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-xs sm:text-sm font-medium text-neutral-500">
                                        <?php echo date('M d, Y', strtotime($u['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-1.5 justify-end">
                                            <button type="button" onclick="openEditModal(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['email'], ENT_QUOTES); ?>', '<?php echo $u['user_role']; ?>')" class="p-2 text-neutral-700 hover:text-black rounded-xl hover:bg-neutral-100 transition cursor-pointer" title="Edit User">
                                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            
                                            <button type="button" onclick="openResetModal(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>')" class="p-2 text-amber-600 hover:text-amber-800 rounded-xl hover:bg-amber-50 transition cursor-pointer" title="Force Reset Password">
                                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                            </button>

                                            <?php if($u['id'] != $current_user_id): ?>
                                                <form id="deleteForm_<?php echo $u['id']; ?>" action="users_action.php?<?php echo http_build_query($_GET); ?>" method="POST" class="inline-block">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="button" onclick="confirmDelete(<?php echo $u['id']; ?>)" class="p-2 text-rose-600 hover:text-rose-700 rounded-xl hover:bg-rose-50 transition cursor-pointer" title="Delete Account">
                                                        <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="p-2 text-neutral-300 cursor-not-allowed" title="Current Active Session">
                                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="mobile-card-grid pb-10">
                <?php if(empty($usersList)): ?>
                    <div class="bg-white border border-neutral-200 rounded-3xl p-8 text-center shadow-xs">
                        <p class="text-neutral-400 font-medium">No user accounts found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($usersList as $u): ?>
                        <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex flex-col gap-4">
                            
                            <div class="flex justify-between items-start border-b border-neutral-100 pb-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-2xl bg-neutral-100 flex items-center justify-center text-neutral-800 font-black text-sm border border-neutral-200 shadow-2xs shrink-0">
                                        <?php echo strtoupper(substr($u['username'], 0, 1)); ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-neutral-900 text-sm sm:text-base leading-tight truncate"><?php echo htmlspecialchars($u['username']); ?></p>
                                        <p class="text-xs text-neutral-400 font-mono mt-0.5 truncate"><?php echo htmlspecialchars($u['email']); ?></p>
                                    </div>
                                </div>
                                <span class="font-mono text-xs font-bold text-neutral-400">#<?php echo $u['id']; ?></span>
                            </div>

                            <div class="flex justify-between items-center text-xs">
                                <span class="inline-flex items-center px-3 py-1 border rounded-lg font-black uppercase tracking-wider text-[10px] <?php echo getRoleBadge($u['user_role']); ?>">
                                    <?php echo getRoleName($u['user_role']); ?>
                                </span>
                                <span class="text-neutral-400 font-medium"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></span>
                            </div>

                            <div class="flex gap-2 pt-2 border-t border-neutral-100">
                                <button type="button" onclick="openEditModal(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['email'], ENT_QUOTES); ?>', '<?php echo $u['user_role']; ?>')" class="flex-1 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 text-center py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                    <span>Edit</span>
                                </button>
                                
                                <button type="button" onclick="openResetModal(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>')" class="flex-1 bg-amber-50 hover:bg-amber-100 text-amber-700 text-center py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition flex items-center justify-center gap-1.5 cursor-pointer border border-amber-200">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                    <span>Reset</span>
                                </button>
                                
                                <?php if($u['id'] != $current_user_id): ?>
                                    <form id="deleteFormMobile_<?php echo $u['id']; ?>" action="users_action.php?<?php echo http_build_query($_GET); ?>" method="POST" class="shrink-0">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <button type="button" onclick="confirmDeleteMobile(<?php echo $u['id']; ?>)" class="p-2.5 text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition cursor-pointer border border-rose-200" title="Delete">
                                            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <!-- Modal 1: Add User -->
    <div id="addUserModal" class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-neutral-100 rounded-3xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all">
            <div class="flex justify-between items-center px-6 py-5 border-b border-neutral-100 bg-neutral-50/70">
                <h3 class="font-black uppercase tracking-tight text-neutral-900 text-base sm:text-lg">Add New Account</h3>
                <button type="button" onclick="closeModal('addUserModal')" class="text-neutral-400 hover:text-black p-2 rounded-full hover:bg-neutral-100 transition cursor-pointer">
                    <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form action="users_action.php?<?php echo http_build_query($_GET); ?>" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="add_user">
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" required placeholder="e.g. john_doe" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Email Address <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" required placeholder="john@example.com" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Password <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="Minimum 6 characters" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">User Role <span class="text-rose-500">*</span></label>
                    <select name="user_role" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-semibold cursor-pointer">
                        <option value="customer">Registered Client</option>
                        <option value="shop_admin">Atelier Manager</option>
                        <option value="admin">Super Admin</option>
                    </select>
                </div>
                <div class="pt-5 flex gap-3 border-t border-neutral-100">
                    <button type="button" onclick="closeModal('addUserModal')" class="flex-1 bg-neutral-100 text-neutral-700 hover:bg-neutral-200 px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer">Cancel</button>
                    <button type="submit" class="flex-1 bg-black text-white hover:bg-neutral-800 px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">Create User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Edit User -->
    <div id="editUserModal" class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-neutral-100 rounded-3xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all">
            <div class="flex justify-between items-center px-6 py-5 border-b border-neutral-100 bg-neutral-50/70">
                <h3 class="font-black uppercase tracking-tight text-neutral-900 text-base sm:text-lg">Edit User Profile</h3>
                <button type="button" onclick="closeModal('editUserModal')" class="text-neutral-400 hover:text-black p-2 rounded-full hover:bg-neutral-100 transition cursor-pointer">
                    <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form action="users_action.php?<?php echo http_build_query($_GET); ?>" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" id="edit_username" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Email Address <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" id="edit_email" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">User Role <span class="text-rose-500">*</span></label>
                    <select name="user_role" id="edit_role" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-semibold cursor-pointer">
                        <option value="customer">Registered Client</option>
                        <option value="shop_admin">Atelier Manager</option>
                        <option value="admin">Super Admin</option>
                    </select>
                </div>
                <div class="pt-5 flex gap-3 border-t border-neutral-100">
                    <button type="button" onclick="closeModal('editUserModal')" class="flex-1 bg-neutral-100 text-neutral-700 hover:bg-neutral-200 px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer">Cancel</button>
                    <button type="submit" class="flex-1 bg-black text-white hover:bg-neutral-800 px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 3: Reset Password -->
    <div id="resetPassModal" class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-neutral-100 rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden transform transition-all">
            <div class="flex justify-between items-center px-6 py-5 border-b border-neutral-100 bg-neutral-50/70">
                <h3 class="font-black uppercase tracking-tight text-neutral-900 text-base">Reset Password</h3>
                <button type="button" onclick="closeModal('resetPassModal')" class="text-neutral-400 hover:text-black p-2 rounded-full hover:bg-neutral-100 transition cursor-pointer">
                    <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form action="users_action.php?<?php echo http_build_query($_GET); ?>" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                
                <div class="bg-amber-50 border border-amber-200/80 p-3.5 rounded-2xl">
                    <p class="text-xs text-amber-900 font-medium">Resetting password for <strong id="reset_username" class="text-neutral-950 font-black"></strong>. This forces immediate session termination.</p>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">New Password <span class="text-rose-500">*</span></label>
                    <input type="password" name="new_password" required minlength="6" placeholder="Enter at least 6 characters" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition">
                </div>
                
                <div class="pt-4 flex gap-3 border-t border-neutral-100">
                    <button type="button" onclick="closeModal('resetPassModal')" class="flex-1 bg-neutral-100 text-neutral-700 hover:bg-neutral-200 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer">Cancel</button>
                    <button type="submit" class="flex-1 bg-black text-white hover:bg-neutral-800 px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">Force Reset</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // SweetAlert
        <?php if($message): ?>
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

        // Safe Delete Confirmation
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete this user account?',
                text: "This action cannot be undone and will revoke all access.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, delete account!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deleteForm_' + id).submit();
                }
            });
        }
        
        function confirmDeleteMobile(id) {
            Swal.fire({
                title: 'Delete this user account?',
                text: "This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, delete!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deleteFormMobile_' + id).submit();
                }
            });
        }

        // Mobile Sidebar Toggle
        const headerOpenBtn = document.getElementById('mobile-menu-open-header');
        if(headerOpenBtn) {
            headerOpenBtn.addEventListener('click', function() {
                const actualOpenBtn = document.getElementById('mobile-menu-open');
                if(actualOpenBtn) actualOpenBtn.click();
            });
        }

        // Modal Logic
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // Populate Edit Modal Data
        function openEditModal(id, username, email, role) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_role').value = role;
            openModal('editUserModal');
        }

        // Populate Reset Password Modal Data
        function openResetModal(id, username) {
            document.getElementById('reset_user_id').value = id;
            document.getElementById('reset_username').innerText = username;
            openModal('resetPassModal');
        }
    </script>
</body>
</html>