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

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'] ?? 'info';
    unset($_SESSION['swal_msg'], $_SESSION['swal_type']);
}

// Fetch all posts with author and categories using a JOIN and GROUP_CONCAT
try {
    $sql = "SELECT p.*, u.username as author_name, 
            GROUP_CONCAT(c.name SEPARATOR ', ') as cat_names 
            FROM blog_posts p 
            LEFT JOIN users u ON p.author_id = u.id 
            LEFT JOIN blog_post_categories bpc ON p.id = bpc.post_id 
            LEFT JOIN blog_categories c ON bpc.category_id = c.id 
            GROUP BY p.id 
            ORDER BY p.created_at DESC";
    $posts = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $posts = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal &amp; Style Articles | 4MEN COLLECTION Admin</title>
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
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Editorial Content</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Journal &amp; Style Guides</h1>
                </div>
            </div>
            
            <a href="add_post.php" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98 cursor-pointer whitespace-nowrap">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>New Article</span>
            </a>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">

            <!-- Desktop Table View -->
            <div class="bg-white rounded-3xl shadow-xs border border-neutral-200/90 overflow-hidden desktop-table mb-7">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                            <th class="px-6 py-4 w-24">Cover</th>
                            <th class="px-6 py-4">Article Title &amp; Slug</th>
                            <th class="px-6 py-4">Categories</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4">Published Date</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-sm">
                        <?php if (empty($posts)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center text-neutral-400">
                                    <div class="w-14 h-14 rounded-2xl bg-neutral-100 text-neutral-400 flex items-center justify-center mx-auto mb-3.5">
                                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                                    </div>
                                    <p class="font-black text-neutral-900 text-base uppercase tracking-wider mb-1">No journal articles found</p>
                                    <p class="text-neutral-400 text-sm mb-4">Start sharing style guides, fabric stories, and atelier updates.</p>
                                    <a href="add_post.php" class="inline-block bg-black text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider shadow-sm hover:bg-neutral-800 transition">Write First Article</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($posts as $p): ?>
                                <tr class="hover:bg-neutral-50/70 transition group">
                                    <td class="px-6 py-4">
                                        <?php if (!empty($p['featured_image'])): ?>
                                            <img src="/<?php echo htmlspecialchars(ltrim($p['featured_image'], '/')); ?>" class="w-16 h-12 object-cover rounded-xl border border-neutral-200 shadow-2xs" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                        <?php else: ?>
                                            <div class="w-16 h-12 bg-neutral-100 rounded-xl flex items-center justify-center border border-neutral-200 text-neutral-400">
                                                <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="add_post.php?edit=<?php echo $p['id']; ?>" class="font-bold text-neutral-900 text-sm sm:text-base hover:underline transition block line-clamp-1 mb-1">
                                            <?php echo htmlspecialchars($p['title']); ?>
                                        </a>
                                        <p class="text-xs text-neutral-400 font-mono">/blog/<?php echo htmlspecialchars($p['slug']); ?></p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-xs font-bold text-neutral-700 block line-clamp-1">
                                            <?php echo $p['cat_names'] ? htmlspecialchars($p['cat_names']) : '<span class="text-neutral-400 font-normal italic">Uncategorized</span>'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($p['status'] === 'published'): ?>
                                            <span class="inline-flex items-center px-3 py-1 border rounded-lg text-xs font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border-emerald-200">
                                                Published
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-3 py-1 border rounded-lg text-xs font-black uppercase tracking-wider bg-neutral-100 text-neutral-600 border-neutral-200">
                                                Draft
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="text-xs sm:text-sm font-bold text-neutral-900"><?php echo !empty($p['published_at']) ? date('M d, Y', strtotime($p['published_at'])) : date('M d, Y', strtotime($p['created_at'])); ?></p>
                                        <p class="text-xs text-neutral-400 font-medium">By <?php echo htmlspecialchars($p['author_name'] ?? 'Editorial'); ?></p>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-2 justify-end">
                                            <a href="add_post.php?edit=<?php echo $p['id']; ?>" class="text-xs font-bold text-neutral-800 bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-3.5 py-1.5 rounded-xl transition shadow-2xs">
                                                Edit
                                            </a>
                                            <form action="post_action.php" method="POST" class="inline" id="deleteForm_<?php echo $p['id']; ?>">
                                                <input type="hidden" name="action" value="delete_post">
                                                <input type="hidden" name="post_id" value="<?php echo $p['id']; ?>">
                                                <button type="button" onclick="confirmDelete(<?php echo $p['id']; ?>)" class="text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-3.5 py-1.5 rounded-xl transition shadow-2xs cursor-pointer">
                                                    Delete
                                                </button>
                                            </form>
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
                <?php if (empty($posts)): ?>
                    <div class="bg-white border border-neutral-200 rounded-3xl p-8 text-center shadow-xs text-neutral-400 font-medium">
                        No journal posts found.
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $p): ?>
                        <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex flex-col gap-4">
                            <div class="flex items-center gap-4 border-b border-neutral-100 pb-4">
                                <?php if (!empty($p['featured_image'])): ?>
                                    <img src="/<?php echo htmlspecialchars(ltrim($p['featured_image'], '/')); ?>" class="w-16 h-16 object-cover rounded-2xl border border-neutral-200 shadow-2xs shrink-0" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                <?php else: ?>
                                    <div class="w-16 h-16 bg-neutral-100 rounded-2xl flex items-center justify-center border border-neutral-200 text-neutral-400 shrink-0">
                                        <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-neutral-900 text-sm sm:text-base line-clamp-2 leading-tight mb-1.5"><?php echo htmlspecialchars($p['title']); ?></h3>
                                    <?php if ($p['status'] === 'published'): ?>
                                        <span class="px-2.5 py-0.5 border rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border-emerald-200">Published</span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-0.5 border rounded-md text-[10px] font-black uppercase tracking-wider bg-neutral-100 text-neutral-600 border-neutral-200">Draft</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-bold text-neutral-800 truncate mr-2"><?php echo $p['cat_names'] ? htmlspecialchars($p['cat_names']) : 'Uncategorized'; ?></span>
                                <span class="text-neutral-400 font-medium whitespace-nowrap"><?php echo !empty($p['published_at']) ? date('M d, Y', strtotime($p['published_at'])) : date('M d, Y', strtotime($p['created_at'])); ?></span>
                            </div>

                            <div class="flex gap-2.5 pt-2 border-t border-neutral-100">
                                <a href="add_post.php?edit=<?php echo $p['id']; ?>" class="flex-1 text-center text-xs bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-3 py-2.5 rounded-xl font-bold uppercase tracking-wider transition shadow-2xs">
                                    Edit
                                </a>
                                <form action="post_action.php" method="POST" id="deleteFormMobile_<?php echo $p['id']; ?>" class="flex-1">
                                    <input type="hidden" name="action" value="delete_post">
                                    <input type="hidden" name="post_id" value="<?php echo $p['id']; ?>">
                                    <button type="button" onclick="confirmDeleteMobile(<?php echo $p['id']; ?>)" class="w-full text-center text-xs bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 px-3 py-2.5 rounded-xl font-bold uppercase tracking-wider transition shadow-2xs cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <script>
        // SweetAlert Flash Notifications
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

        // SweetAlert Delete Confirmation (Desktop)
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete this journal post?',
                text: "This article will be permanently removed. This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deleteForm_' + id).submit();
                }
            });
        }
        
        // SweetAlert Delete Confirmation (Mobile)
        function confirmDeleteMobile(id) {
            Swal.fire({
                title: 'Delete this journal post?',
                text: "This article will be permanently removed.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deleteFormMobile_' + id).submit();
                }
            });
        }

        // Mobile Sidebar Toggle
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