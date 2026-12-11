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

// SweetAlert Messages
$message = $_SESSION['swal_msg'] ?? '';
$messageType = $_SESSION['swal_type'] ?? 'info';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

// Fetch All Categories
try {
    $categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM blog_post_categories WHERE category_id = c.id) as post_count FROM blog_categories c ORDER BY c.name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categories = [];
}

// Function to build hierarchical tree
function buildCategoryTree($elements, $parentId = 0) {
    $branch = [];
    foreach ($elements as $element) {
        if ((int)$element['parent_id'] === (int)$parentId) {
            $children = buildCategoryTree($elements, $element['id']);
            if ($children) { 
                $element['children'] = $children; 
            }
            $branch[] = $element;
        }
    }
    return $branch;
}
$catTree = buildCategoryTree($categories);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal Topics &amp; Categories | 4MEN COLLECTION Admin</title>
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
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Editorial Taxonomies</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Journal Topics &amp; Categories</h1>
                </div>
            </div>
            <button type="button" onclick="openModal('categoryModal', 'add')" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98 cursor-pointer whitespace-nowrap">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>Add Topic</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9 space-y-6">
            
            <div class="bg-white rounded-3xl border border-neutral-200/90 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs sm:text-sm text-neutral-500 font-medium leading-relaxed">
                    Classify your menswear journal articles, sartorial insights, and collection lookbooks into structured topics.
                </p>
                <span class="text-xs font-black uppercase tracking-wider text-neutral-400 shrink-0 bg-neutral-50 border border-neutral-200 px-3.5 py-1.5 rounded-xl">
                    Total Topics: <?= count($categories); ?>
                </span>
            </div>

            <!-- Full Width Container -->
            <div class="w-full">
                
                <!-- Desktop Table View -->
                <div class="bg-white rounded-3xl shadow-xs border border-neutral-200/90 overflow-hidden desktop-table mb-7">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                                <th class="px-6 py-4 w-[40%]">Topic Name &amp; Hierarchy</th>
                                <th class="px-6 py-4 w-[30%]">Slug Identifier</th>
                                <th class="px-6 py-4 text-center w-[15%]">Linked Articles</th>
                                <th class="px-6 py-4 text-right w-[15%]">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 text-sm">
                            <?php
                            function renderTable($tree, $level = 0) {
                                foreach ($tree as $cat) {
                                    $dash = str_repeat('<span class="text-neutral-300 mr-1.5 font-bold">—</span>', $level);
                                    $bgColor = $level === 0 ? 'bg-white' : 'bg-neutral-50/40';
                                    $cat_json = htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8');
                                    
                                    echo '<tr class="hover:bg-neutral-50/70 transition group '.$bgColor.'">';
                                    echo '<td class="px-6 py-4 font-bold text-neutral-900 flex items-center text-sm sm:text-base">'.$dash.htmlspecialchars($cat['name']).'</td>';
                                    echo '<td class="px-6 py-4 text-xs font-mono text-neutral-500"><span class="bg-neutral-100 px-2 py-0.5 rounded text-neutral-700">/blog/category/'.htmlspecialchars($cat['slug']).'</span></td>';
                                    echo '<td class="px-6 py-4 text-center"><span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider '.((int)$cat['post_count'] > 0 ? 'bg-neutral-900 text-white border border-neutral-900' : 'bg-neutral-100 text-neutral-500 border border-neutral-200').'">'.$cat['post_count'].' '.( (int)$cat['post_count'] === 1 ? 'Article' : 'Articles' ).'</span></td>';
                                    echo '<td class="px-6 py-4 text-right">
                                            <div class="inline-flex items-center gap-1.5 justify-end">
                                                <button type="button" onclick="openModal(\'categoryModal\', \'edit\', '.$cat_json.')" class="p-2 text-neutral-700 hover:text-black rounded-xl hover:bg-neutral-100 transition cursor-pointer" title="Edit Topic">
                                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" onclick="confirmDelete('.$cat['id'].')" class="p-2 text-rose-600 hover:text-rose-700 rounded-xl hover:bg-rose-50 transition cursor-pointer" title="Delete Topic">
                                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                          </td>';
                                    echo '</tr>';
                                    
                                    if (!empty($cat['children'])) { 
                                        renderTable($cat['children'], $level + 1); 
                                    }
                                }
                            }

                            if (!empty($catTree)) {
                                renderTable($catTree);
                            } else {
                                echo '<tr><td colspan="4" class="px-6 py-16 text-center text-neutral-400 font-medium">No journal topics found. Click "+ Add Topic" to start.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="mobile-card-grid pb-10">
                    <?php if (empty($categories)): ?>
                        <div class="bg-white border border-neutral-200 rounded-3xl p-8 text-center shadow-xs text-neutral-400 font-medium">No journal topics found.</div>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex flex-col gap-4">
                                <div class="flex justify-between items-start border-b border-neutral-100 pb-3.5">
                                    <div class="min-w-0 flex-1 pr-3">
                                        <h3 class="font-bold text-neutral-900 text-base leading-tight mb-1 truncate">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </h3>
                                        <p class="text-xs text-neutral-400 font-mono truncate">/blog/category/<?php echo htmlspecialchars($cat['slug']); ?></p>
                                    </div>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider <?php echo (int)$cat['post_count'] > 0 ? 'bg-neutral-900 text-white' : 'bg-neutral-100 text-neutral-500 border border-neutral-200'; ?>">
                                        <?php echo $cat['post_count']; ?> Articles
                                    </span>
                                </div>

                                <?php if (!empty($cat['description'])): ?>
                                    <p class="text-xs text-neutral-500 font-normal line-clamp-2"><?php echo htmlspecialchars($cat['description']); ?></p>
                                <?php endif; ?>

                                <div class="flex gap-2 pt-2 border-t border-neutral-100">
                                    <?php $cat_json_mobile = htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8'); ?>
                                    <button type="button" onclick="openModal('categoryModal', 'edit', <?php echo $cat_json_mobile; ?>)" class="flex-1 text-center text-xs bg-neutral-100 hover:bg-black hover:text-white border border-neutral-200 px-3 py-2.5 rounded-xl font-bold uppercase tracking-wider transition shadow-2xs cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" onclick="confirmDelete(<?php echo $cat['id']; ?>)" class="flex-1 text-center text-xs bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 px-3 py-2.5 rounded-xl font-bold uppercase tracking-wider transition shadow-2xs cursor-pointer">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </main>

    <!-- Modal for Add/Edit Category -->
    <div id="categoryModal" class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-neutral-100 rounded-3xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all">
            <div class="flex justify-between items-center px-6 py-5 border-b border-neutral-100 bg-neutral-50/70">
                <h3 id="modalTitle" class="font-black uppercase tracking-tight text-neutral-900 text-base sm:text-lg flex items-center gap-2">
                    <svg class="w-5 h-5 text-neutral-900 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                    <span>Add New Topic</span>
                </h3>
                <button type="button" onclick="closeModal('categoryModal')" class="text-neutral-400 hover:text-black p-2 rounded-full hover:bg-neutral-100 transition cursor-pointer">
                    <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <form action="blog_category_action.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" id="formAction" value="add_category">
                <input type="hidden" name="category_id" id="edit_category_id" value="">
                
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Topic Title <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="cat_name" required placeholder="e.g. Bespoke Tailoring, Fabric Care" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium">
                </div>
                
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Slug Identifier <span class="text-neutral-400 font-normal">(Auto-generated)</span></label>
                    <input type="text" name="slug" id="cat_slug" placeholder="e.g. bespoke-tailoring" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-800 font-mono text-xs sm:text-sm font-semibold rounded-2xl px-4 py-3 focus:bg-white focus:border-black outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Parent Topic</label>
                    <select name="parent_id" id="cat_parent" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-semibold cursor-pointer">
                        <option value="0">None (Top-Level Topic)</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Topic Description <span class="text-neutral-400 font-normal">(Optional)</span></label>
                    <textarea name="description" id="cat_desc" rows="3" placeholder="Brief outline of what this topic covers..." class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl p-4 text-xs sm:text-sm focus:bg-white focus:border-black outline-none transition font-medium resize-none"></textarea>
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-neutral-100">
                    <button type="button" onclick="closeModal('categoryModal')" class="flex-1 bg-neutral-100 text-neutral-700 hover:bg-neutral-200 px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition cursor-pointer">Cancel</button>
                    <button type="submit" id="submitBtn" class="flex-1 bg-black text-white hover:bg-neutral-800 px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer">Save Topic</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Form for Deletion -->
    <form id="deleteForm" action="blog_category_action.php" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_category">
        <input type="hidden" name="category_id" id="delete_id">
    </form>

    <script>
        // SweetAlert 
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

        let isEditMode = false;

        // Modal Logic
        function openModal(modalId, mode, data = null) {
            const modal = document.getElementById(modalId);
            const title = document.querySelector('#' + modalId + ' #modalTitle span');
            const formAction = document.getElementById('formAction');
            const submitBtn = document.getElementById('submitBtn');
            const parentSelect = document.getElementById('cat_parent');

            if (mode === 'edit' && data) {
                isEditMode = true;
                title.innerText = 'Edit Topic';
                formAction.value = 'update_category';
                submitBtn.innerText = 'Update Changes';
                
                document.getElementById('edit_category_id').value = data.id;
                document.getElementById('cat_name').value = data.name;
                document.getElementById('cat_slug').value = data.slug;
                document.getElementById('cat_desc').value = data.description || '';
                
                // Disable selecting self as parent
                for (let i = 0; i < parentSelect.options.length; i++) {
                    parentSelect.options[i].disabled = false;
                    if (parentSelect.options[i].value == data.id) {
                        parentSelect.options[i].disabled = true;
                    }
                }
                parentSelect.value = data.parent_id;

            } else {
                isEditMode = false;
                title.innerText = 'Add New Topic';
                formAction.value = 'add_category';
                submitBtn.innerText = 'Save Topic';
                
                document.getElementById('edit_category_id').value = '';
                document.getElementById('cat_name').value = '';
                document.getElementById('cat_slug').value = '';
                document.getElementById('cat_desc').value = '';
                
                for (let i = 0; i < parentSelect.options.length; i++) {
                    parentSelect.options[i].disabled = false;
                }
                parentSelect.value = '0';
            }
            
            modal.classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // Auto Slug Generation
        document.getElementById('cat_name')?.addEventListener('keyup', function() {
            if (!isEditMode) {
                document.getElementById('cat_slug').value = this.value.toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
            }
        });

        // Delete Confirmation
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete this topic?',
                text: "Articles tagged under this category will not be deleted, but will lose this topic assignment.",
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