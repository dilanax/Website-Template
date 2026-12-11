<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. STRICT SECURITY: Admin Only Access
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
$limit = 10;
$page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$offset = ($page - 1) * $limit;

// Fetch Attributes with Terms Count
$sql = "
    SELECT a.*, 
           (SELECT COUNT(*) FROM attribute_terms t WHERE t.attribute_id = a.id) as terms_count
    FROM attributes a
    ORDER BY a.name ASC
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->query($sql);
$attributes = $stmt->fetchAll();

// Total count
$total_stmt = $pdo->query("SELECT COUNT(*) FROM attributes");
$total_rows = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garment Attributes &amp; Specifications | 4MEN COLLECTION Admin</title>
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
        
        <!-- Sticky Top Header -->
        <header class="bg-white/95 backdrop-blur-md border-b border-neutral-200/90 px-5 sm:px-8 py-4 flex justify-between items-center z-10 sticky top-0 flex-wrap gap-4">
            <div class="flex items-center gap-3.5">
                <button id="mobile-menu-open-header" type="button" class="md:hidden p-2 text-neutral-600 hover:text-black focus:outline-none rounded-xl hover:bg-neutral-100 transition">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Atelier Specifications</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">Garment Attributes</h1>
                </div>
            </div>
            
            <button type="button" onclick="openModal('attributeModal', 'add')" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98 cursor-pointer">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>New Attribute</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">

            <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden mb-7">
                <div class="desktop-table">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                                <th class="px-6 py-4">Attribute Name</th>
                                <th class="px-6 py-4">Slug Identifier</th>
                                <th class="px-6 py-4">Display Type</th>
                                <th class="px-6 py-4">Configured Terms</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 text-sm">
                            <?php if (!empty($attributes)): ?>
                                <?php foreach ($attributes as $attr): ?>
                                <tr class="hover:bg-neutral-50/70 transition group">
                                    <td class="px-6 py-4">
                                        <p class="font-black text-neutral-900 text-base uppercase tracking-tight">
                                            <?php echo htmlspecialchars($attr['name']); ?>
                                        </p>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-neutral-500 font-mono text-xs">
                                        <span class="bg-neutral-100 px-2.5 py-1 rounded-md text-neutral-700 font-semibold"><?php echo htmlspecialchars($attr['slug']); ?></span>
                                    </td>
                                    
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 bg-neutral-100 border border-neutral-200 text-neutral-800 rounded-lg font-bold text-xs uppercase tracking-wider">
                                            <?php 
                                            if ($attr['type'] === 'color') echo 'Color Swatch';
                                            elseif ($attr['type'] === 'button') echo 'Button / Label';
                                            else echo 'Dropdown Select';
                                            ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4">
                                        <a href="manage_terms.php?attr_id=<?php echo $attr['id']; ?>" class="inline-flex items-center gap-2 text-black hover:text-neutral-700 font-black text-xs uppercase tracking-wider bg-neutral-100 hover:bg-neutral-200 px-3.5 py-2 rounded-xl border border-neutral-200 transition">
                                            <span>Configure Terms</span>
                                            <span class="bg-black text-white px-2 py-0.5 rounded-full text-[10px]"><?php echo $attr['terms_count']; ?></span>
                                        </a>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick='openModal("attributeModal", "edit", <?php echo json_encode($attr, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="p-2 text-neutral-700 hover:text-black rounded-xl hover:bg-neutral-100 transition cursor-pointer" title="Edit Attribute">
                                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                            <button type="button" onclick="confirmDelete(<?php echo $attr['id']; ?>)" class="p-2 text-rose-500 hover:text-rose-700 rounded-xl hover:bg-rose-50 transition cursor-pointer" title="Delete Attribute">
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
                                            <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                        </div>
                                        <p class="text-neutral-900 font-black text-base uppercase tracking-wider mb-1">No attributes configured</p>
                                        <p class="text-neutral-400 text-sm mb-5">Create attributes like Size, Color, or Fit to enable variable products.</p>
                                        <button type="button" onclick="openModal('attributeModal', 'add')" class="inline-block bg-black text-white px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider shadow-sm hover:bg-neutral-800 transition cursor-pointer">Add First Attribute</button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="mobile-card-grid p-4 sm:p-5">
                    <?php if (!empty($attributes)): ?>
                        <?php foreach ($attributes as $attr): ?>
                        <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex flex-col gap-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-base font-black text-neutral-900 uppercase tracking-tight mb-1">
                                        <?php echo htmlspecialchars($attr['name']); ?>
                                    </p>
                                    <p class="text-xs text-neutral-400 font-mono mb-2"><?php echo htmlspecialchars($attr['slug']); ?></p>
                                    <span class="px-2.5 py-1 bg-neutral-100 border border-neutral-200 text-neutral-800 rounded-lg font-bold text-[10px] uppercase tracking-wider">
                                        <?php echo htmlspecialchars($attr['type']); ?>
                                    </span>
                                </div>
                                <div class="flex gap-1.5">
                                    <button type="button" onclick='openModal("attributeModal", "edit", <?php echo json_encode($attr, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="p-2 text-neutral-700 bg-neutral-100 rounded-xl hover:bg-neutral-200 transition cursor-pointer">
                                        <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button type="button" onclick="confirmDelete(<?php echo $attr['id']; ?>)" class="p-2 text-rose-600 bg-rose-50 rounded-xl hover:bg-rose-100 transition cursor-pointer">
                                        <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="pt-3 border-t border-neutral-100">
                                <a href="manage_terms.php?attr_id=<?php echo $attr['id']; ?>" class="w-full flex items-center justify-center gap-2 text-neutral-900 font-black text-xs uppercase tracking-wider bg-neutral-100 hover:bg-neutral-200 py-3 rounded-2xl border border-neutral-200 transition">
                                    <span>Configure Terms</span>
                                    <span class="bg-black text-white px-2 py-0.5 rounded-full text-[10px]"><?php echo $attr['terms_count']; ?></span>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-8 text-center text-neutral-400 text-sm">No attributes found.</div>
                    <?php endif; ?>
                </div>
            </div>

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
    <form id="deleteForm" action="add_attribute_action.php" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_attribute">
        <input type="hidden" name="attribute_id" id="delete_id">
    </form>

    <!-- Attribute Modal (Add / Edit) -->
    <div id="attributeModal" class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-neutral-100 rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden transform transition-all">
            <div class="flex justify-between items-center px-6 py-5 border-b border-neutral-100 bg-neutral-50/70">
                <h3 id="modalTitle" class="font-black uppercase tracking-tight text-neutral-900 text-base sm:text-lg">Add New Attribute</h3>
                <button type="button" onclick="closeModal('attributeModal')" class="text-neutral-400 hover:text-black p-2 rounded-full hover:bg-neutral-100 transition cursor-pointer">
                    <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <form action="add_attribute_action.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="save_attribute">
                <input type="hidden" name="attribute_id" id="attr_id">

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Attribute Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="attr_name" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium" placeholder="e.g. Size, Color, Fit, Fabric">
                    <p class="text-xs text-neutral-400 mt-1">Attribute label shown on the single product page.</p>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">URL Slug</label>
                    <input type="text" name="slug" id="attr_slug" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 focus:bg-white focus:border-black outline-none transition font-mono text-xs sm:text-sm font-semibold" placeholder="auto-generated-from-name">
                    <p class="text-xs text-neutral-400 mt-1">Unique identifier (leave blank to auto-generate).</p>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Display Style <span class="text-rose-500">*</span></label>
                    <select name="type" id="attr_type" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-semibold cursor-pointer">
                        <option value="button">Button / Tile Swatch (Recommended for Sizes/Fit)</option>
                        <option value="color">Color Swatch (Picks hex color circle)</option>
                        <option value="select">Dropdown Select Menu</option>
                    </select>
                    <p class="text-xs text-neutral-400 mt-1">Controls how customers interact with the option on product pages.</p>
                </div>

                <div class="pt-5 border-t border-neutral-100 flex justify-end gap-3">
                    <button type="button" onclick="closeModal('attributeModal')" class="px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-bold text-neutral-600 hover:bg-neutral-100 transition cursor-pointer">Cancel</button>
                    <button type="submit" id="submitBtn" class="bg-black text-white px-6 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider hover:bg-neutral-800 transition shadow-sm active:scale-98 cursor-pointer">Save Attribute</button>
                </div>
            </form>
        </div>
    </div>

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

        // Safe Delete Confirmation
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete this attribute?',
                text: "If this attribute has configured terms or is linked to products, deletion will be blocked.",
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

        // Modal Logic
        function openModal(modalId, mode, data = null) {
            const modal = document.getElementById(modalId);
            const title = document.getElementById('modalTitle');
            const btn = document.getElementById('submitBtn');
            
            if (mode === 'edit' && data) {
                title.innerText = 'Edit Attribute';
                btn.innerText = 'Update Changes';
                document.getElementById('attr_id').value = data.id;
                document.getElementById('attr_name').value = data.name;
                document.getElementById('attr_slug').value = data.slug;
                document.getElementById('attr_type').value = data.type;
            } else {
                title.innerText = 'Add New Attribute';
                btn.innerText = 'Save Attribute';
                document.getElementById('attr_id').value = '';
                document.getElementById('attr_name').value = '';
                document.getElementById('attr_slug').value = '';
                document.getElementById('attr_type').value = 'button';
            }
            
            modal.classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // Auto Slug
        document.getElementById('attr_name')?.addEventListener('keyup', function() {
            let name = this.value;
            let slug = name.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
            document.getElementById('attr_slug').value = slug;
        });

        // Mobile Menu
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