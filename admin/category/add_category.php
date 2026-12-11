<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'shop_admin'])) {
    header("Location: /login");
    exit;
}

require_once '../../config/db.php';

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'];
    unset($_SESSION['swal_msg']);
    unset($_SESSION['swal_type']);
}

// ==========================================
// PAGINATION & DATA FETCHING
// ==========================================
$limit = 12;
$page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$offset = ($page - 1) * $limit;

// Fetch Main Categories for Dropdown
$main_cats_stmt = $pdo->query("SELECT id, name FROM categories WHERE parent_id = 0 ORDER BY name ASC");
$main_categories = $main_cats_stmt->fetchAll();

// Fetch Hierarchy AND Product Count using 'product_categories' table
$sql = "
    SELECT c.*, 
           (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id = c.id) as product_count,
           p_cat.name as parent_name
    FROM categories c
    LEFT JOIN categories p_cat ON c.parent_id = p_cat.id
    ORDER BY COALESCE(NULLIF(c.parent_id, 0), c.id), c.parent_id, c.name
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->query($sql);
$categories = $stmt->fetchAll();

// Total count
$total_stmt = $pdo->query("SELECT COUNT(*) FROM categories");
$total_rows = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apparel Departments &amp; Categories | 4MEN COLLECTION Admin</title>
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
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-[#fafafa] text-neutral-800 antialiased text-sm">

    <?php 
    if (file_exists('../../sidebar.php')) { require_once '../../sidebar.php'; } 
    elseif (file_exists('../includes/sidebar.php')) { require_once '../includes/sidebar.php'; } 
    ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-[#fafafa]">
        
        <!-- Sticky Top Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Organization</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Departments &amp; Categories</h1>
                </div>
            </div>

            <button type="button" onclick="openModal('categoryModal', 'add')" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98 cursor-pointer">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>New Category</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">

            <!-- Desktop Table View -->
            <div class="hidden lg:block bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden mb-7">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                            <th class="px-6 py-4 w-24">Visual</th>
                            <th class="px-6 py-4">Department &amp; Hierarchy</th>
                            <th class="px-6 py-4">Store URL Path</th>
                            <th class="px-6 py-4 text-center">Assigned Garments</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-sm">
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $cat): ?>
                            <tr class="hover:bg-neutral-50/70 transition group">
                                <td class="px-6 py-4">
                                    <?php if ($cat['image']): ?>
                                        <img src="/<?php echo htmlspecialchars(ltrim($cat['image'], '/')); ?>" class="w-14 h-14 rounded-2xl object-cover border border-neutral-200 shadow-2xs" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                    <?php else: ?>
                                        <div class="w-14 h-14 rounded-2xl bg-neutral-100 flex items-center justify-center border border-neutral-200 text-neutral-400">
                                            <svg class="w-6 h-6 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="<?php echo $cat['parent_id'] == 0 ? 'font-black text-neutral-900 text-base uppercase tracking-tight' : 'font-bold text-neutral-700 ml-4 text-sm'; ?>">
                                        <?php echo $cat['parent_id'] != 0 ? '<span class="text-neutral-300 font-bold mr-1.5">—</span> ' : ''; ?>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </p>
                                    <?php if ($cat['parent_id'] != 0 && !empty($cat['parent_name'])): ?>
                                        <span class="text-xs text-neutral-400 block ml-4 mt-0.5">Parent: <strong class="text-neutral-700 font-semibold"><?php echo htmlspecialchars($cat['parent_name']); ?></strong></span>
                                    <?php endif; ?>
                                </td>

                                <td class="px-6 py-4 text-neutral-500 font-mono text-xs">
                                    <span class="bg-neutral-100 px-2.5 py-1 rounded-md text-neutral-700 font-semibold">/category/<?php echo htmlspecialchars($cat['slug']); ?></span>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center justify-center px-3 py-1 text-xs font-black rounded-lg border <?php echo $cat['product_count'] > 0 ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-neutral-100 text-neutral-500 border-neutral-200'; ?>">
                                        <?php echo $cat['product_count']; ?> Pieces
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" onclick='openModal("categoryModal", "edit", <?php echo json_encode($cat, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="p-2 text-neutral-700 hover:text-black rounded-xl hover:bg-neutral-100 transition cursor-pointer" title="Edit Category">
                                            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        <button type="button" onclick="confirmDelete(<?php echo $cat['id']; ?>)" class="p-2 text-rose-500 hover:text-rose-700 rounded-xl hover:bg-rose-50 transition cursor-pointer" title="Delete Category">
                                            <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-neutral-100 text-neutral-400 mb-3.5">
                                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                    <p class="text-neutral-900 font-black text-base uppercase tracking-wider mb-1">No categories configured</p>
                                    <p class="text-neutral-400 text-sm mb-5">Create departments to structure your apparel drops and menswear catalog.</p>
                                    <button type="button" onclick="openModal('categoryModal', 'add')" class="inline-block bg-black text-white px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider shadow-sm hover:bg-neutral-800 transition cursor-pointer">Add First Category</button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Responsive Card Grid View (Mobile: 1 Column | Tablet sm/md: 2 Columns) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:hidden gap-4 mb-7">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                    <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex flex-col justify-between hover:border-black transition-all duration-200 group">
                        
                        <div class="flex items-start gap-4">
                            <!-- Category Thumbnail Stage -->
                            <div class="relative shrink-0">
                                <?php if ($cat['image']): ?>
                                    <img src="/<?php echo htmlspecialchars(ltrim($cat['image'], '/')); ?>" class="w-16 h-16 rounded-2xl object-cover border border-neutral-200 shadow-2xs" onerror="this.src='/assets/images/placeholder-apparel.jpg'">
                                <?php else: ?>
                                    <div class="w-16 h-16 rounded-2xl bg-neutral-100 flex items-center justify-center border border-neutral-200 text-neutral-400">
                                        <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Name, Parent & Slug Information -->
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base font-black text-neutral-900 leading-snug truncate uppercase tracking-tight" title="<?php echo htmlspecialchars($cat['name']); ?>">
                                    <?php echo $cat['parent_id'] != 0 ? '<span class="text-neutral-400 font-bold mr-1">—</span>' : ''; ?>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </h3>
                                
                                <?php if ($cat['parent_id'] != 0 && !empty($cat['parent_name'])): ?>
                                    <p class="text-xs text-neutral-400 font-medium truncate mt-0.5">
                                        Parent: <span class="text-neutral-700 font-semibold"><?php echo htmlspecialchars($cat['parent_name']); ?></span>
                                    </p>
                                <?php endif; ?>

                                <p class="text-xs text-neutral-500 font-mono truncate mt-1">
                                    /category/<?php echo htmlspecialchars($cat['slug']); ?>
                                </p>
                            </div>
                        </div>

                        <!-- Card Footer: Counts & Action Buttons -->
                        <div class="pt-4 mt-4 border-t border-neutral-100 flex items-center justify-between">
                            <span class="inline-flex items-center px-3 py-1 text-xs font-black rounded-lg border <?php echo $cat['product_count'] > 0 ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-neutral-100 text-neutral-500 border-neutral-200'; ?>">
                                <?php echo $cat['product_count']; ?> Pieces
                            </span>

                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick='openModal("categoryModal", "edit", <?php echo json_encode($cat, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="px-3 py-1.5 text-xs font-bold text-neutral-700 bg-neutral-100 hover:bg-neutral-200 rounded-xl transition flex items-center gap-1 cursor-pointer">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Edit</span>
                                </button>
                                <button type="button" onclick="confirmDelete(<?php echo $cat['id']; ?>)" class="p-2 text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition cursor-pointer" title="Delete Category">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>

                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-full p-10 text-center text-neutral-400 bg-white rounded-3xl border border-neutral-200 text-sm">
                        No categories found in the catalog.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="flex items-center justify-between bg-white px-5 py-3.5 sm:px-7 rounded-2xl border border-neutral-200/90 shadow-xs mb-8 flex-wrap gap-3">
                    <div class="text-xs sm:text-sm text-neutral-600">
                        Page <strong class="text-neutral-900 font-bold"><?php echo $page; ?></strong> of <strong class="text-neutral-900 font-bold"><?php echo $total_pages; ?></strong>
                    </div>

                    <div class="inline-flex items-center gap-1.5">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?p=<?php echo $i; ?>" class="px-3.5 py-2 border rounded-xl text-xs sm:text-sm font-bold transition <?php echo $i == $page ? 'bg-black text-white border-black shadow-xs' : 'border-neutral-200 text-neutral-800 hover:bg-neutral-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Hidden Form for Safe Deletion -->
    <form id="deleteForm" action="add_category_action.php" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_category">
        <input type="hidden" name="category_id" id="delete_id">
    </form>

    <!-- Category Modal (Add / Edit) with Image Remove Feature -->
    <div id="categoryModal" class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-neutral-100 rounded-3xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all">
            
            <div class="flex justify-between items-center px-6 py-5 border-b border-neutral-100 bg-neutral-50/70">
                <h3 id="modalTitle" class="font-black uppercase tracking-tight text-neutral-900 text-base sm:text-lg">Add New Category</h3>
                <button type="button" onclick="closeModal('categoryModal')" class="text-neutral-400 hover:text-black p-2 rounded-full hover:bg-neutral-100 transition cursor-pointer">
                    <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form action="add_category_action.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                <input type="hidden" name="action" value="save_category">
                <input type="hidden" name="category_id" id="cat_id">
                <input type="hidden" name="existing_image" id="existing_image">
                <input type="hidden" name="remove_image" id="remove_image" value="0">

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Category Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="cat_name" required placeholder="e.g. Formal Shirts, Blazers, Trousers" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">URL Slug</label>
                    <input type="text" name="slug" id="cat_slug" placeholder="auto-generated-from-name" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 focus:bg-white focus:border-black outline-none transition font-mono text-xs sm:text-sm font-semibold">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Parent Department</label>
                    <select name="parent_id" id="parent_id" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition cursor-pointer font-semibold">
                        <option value="0">None (Main Top-Level Department)</option>
                        <?php foreach ($main_categories as $m_cat): ?>
                            <option value="<?php echo $m_cat['id']; ?>"><?php echo htmlspecialchars($m_cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Category Image Upload & Removable Preview -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Department Visual Image</label>
                    
                    <div id="cat_image_dropzone" class="relative border-2 border-dashed border-neutral-200 hover:border-black rounded-2xl p-5 text-center bg-neutral-50/50 hover:bg-neutral-100/50 transition-all cursor-pointer">
                        <input type="file" id="cat_image_input" name="image" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                        <div class="flex flex-col items-center justify-center py-1">
                            <svg class="w-8 h-8 text-neutral-800 mb-2 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span class="text-xs font-bold text-neutral-800">Upload Department Image</span>
                            <span class="text-[11px] text-neutral-400 mt-1">JPEG, PNG, or WEBP (1:1 square recommended)</span>
                        </div>
                    </div>

                    <div id="img_preview_container" class="hidden mt-3 relative text-center bg-neutral-50 p-4 rounded-2xl border border-neutral-200">
                        <div class="relative inline-block">
                            <img id="img_preview" src="" class="w-24 h-24 object-cover rounded-2xl border border-neutral-300 shadow-xs">
                            <button type="button" id="remove_image_btn" class="absolute -top-2.5 -right-2.5 bg-black hover:bg-neutral-800 text-white rounded-full p-1.5 shadow-md transition-transform active:scale-95 cursor-pointer" title="Remove image">
                                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <span id="img_name_preview" class="text-xs font-bold text-neutral-600 mt-2 block truncate max-w-xs mx-auto"></span>
                    </div>
                </div>

                <div class="pt-5 border-t border-neutral-100 flex justify-end gap-3">
                    <button type="button" onclick="closeModal('categoryModal')" class="px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-bold text-neutral-600 hover:bg-neutral-100 transition cursor-pointer">Cancel</button>
                    <button type="submit" id="submitBtn" class="bg-black text-white px-6 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider hover:bg-neutral-800 transition shadow-sm active:scale-98 cursor-pointer">Save Category</button>
                </div>
            </form>
        </div>
    </div>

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

        // Safe Delete Confirmation
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete this category?',
                text: "If garments or products are assigned to this category, deletion will be blocked.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000000',
                cancelButtonColor: '#737373',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_id').value = id;
                    document.getElementById('deleteForm').submit();
                }
            });
        }

        // Image Preview & Removal Logic
        const catImageInput = document.getElementById('cat_image_input');
        const catDropzone = document.getElementById('cat_image_dropzone');
        const imgPreviewContainer = document.getElementById('img_preview_container');
        const imgPreview = document.getElementById('img_preview');
        const imgNamePreview = document.getElementById('img_name_preview');
        const existingImage = document.getElementById('existing_image');
        const removeImageInput = document.getElementById('remove_image');
        const removeImageBtn = document.getElementById('remove_image_btn');

        catImageInput?.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const reader = new FileReader();
                reader.onload = function(e) {
                    imgPreview.src = e.target.result;
                    imgNamePreview.innerText = file.name;
                    catDropzone.classList.add('hidden');
                    imgPreviewContainer.classList.remove('hidden');
                    removeImageInput.value = '0';
                };
                reader.readAsDataURL(file);
            }
        });

        removeImageBtn?.addEventListener('click', function(e) {
            e.stopPropagation();
            catImageInput.value = '';
            imgPreview.src = '';
            imgNamePreview.innerText = '';
            existingImage.value = '';
            removeImageInput.value = '1';
            imgPreviewContainer.classList.add('hidden');
            catDropzone.classList.remove('hidden');
        });

        // Modal Open / Close Logic
        function openModal(modalId, mode, data = null) {
            const modal = document.getElementById(modalId);
            const title = document.getElementById('modalTitle');
            const btn = document.getElementById('submitBtn');
            
            removeImageInput.value = '0';
            catImageInput.value = '';
            
            if (mode === 'edit' && data) {
                title.innerText = 'Edit Department';
                btn.innerText = 'Update Changes';
                document.getElementById('cat_id').value = data.id;
                document.getElementById('cat_name').value = data.name;
                document.getElementById('cat_slug').value = data.slug;
                document.getElementById('parent_id').value = data.parent_id;
                
                if (data.image) {
                    existingImage.value = data.image;
                    imgPreview.src = '/' + data.image.replace(/^\//, '');
                    imgNamePreview.innerText = data.image.split('/').pop();
                    imgPreviewContainer.classList.remove('hidden');
                    catDropzone.classList.add('hidden');
                } else {
                    existingImage.value = '';
                    imgPreviewContainer.classList.add('hidden');
                    catDropzone.classList.remove('hidden');
                }
            } else {
                title.innerText = 'Add New Department';
                btn.innerText = 'Save Category';
                document.getElementById('cat_id').value = '';
                document.getElementById('cat_name').value = '';
                document.getElementById('cat_slug').value = '';
                document.getElementById('parent_id').value = '0';
                existingImage.value = '';
                imgPreviewContainer.classList.add('hidden');
                catDropzone.classList.remove('hidden');
            }
            
            modal.classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // Auto Slug from Name
        document.getElementById('cat_name')?.addEventListener('keyup', function() {
            let name = this.value;
            let slug = name.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
            document.getElementById('cat_slug').value = slug;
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