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

// Attribute ID Validation
$attr_id = $_GET['attr_id'] ?? null;
if (!$attr_id) {
    header("Location: add_attribute.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM attributes WHERE id = ?");
$stmt->execute([$attr_id]);
$attribute = $stmt->fetch();

if (!$attribute) {
    header("Location: add_attribute.php");
    exit;
}

// SweetAlert Session Messages
$message = '';
$messageType = '';
if (isset($_SESSION['swal_msg'])) {
    $message = $_SESSION['swal_msg'];
    $messageType = $_SESSION['swal_type'];
    unset($_SESSION['swal_msg']);
    unset($_SESSION['swal_type']);
}

// Fetch Terms for this attribute
$stmt = $pdo->prepare("SELECT * FROM attribute_terms WHERE attribute_id = ? ORDER BY id ASC");
$stmt->execute([$attr_id]);
$terms = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms for <?php echo htmlspecialchars($attribute['name']); ?> | 4MEN COLLECTION Admin</title>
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

        input[type="color"] { -webkit-appearance: none; border: none; padding: 0; border-radius: 12px; overflow: hidden; cursor: pointer; }
        input[type="color"]::-webkit-color-swatch-wrapper { padding: 0; }
        input[type="color"]::-webkit-color-swatch { border: none; border-radius: 12px; }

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
                <a href="add_attribute.php" class="text-neutral-400 hover:text-black transition p-2 bg-neutral-100 rounded-xl border border-neutral-200" title="Back to Attributes">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <div>
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Attribute Values</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">
                        Terms: <span><?php echo htmlspecialchars($attribute['name']); ?></span>
                    </h1>
                </div>
            </div>
            
            <button type="button" onclick="openModal('termModal', 'add')" class="bg-black hover:bg-neutral-800 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider transition shadow-sm flex items-center gap-2 active:scale-98 cursor-pointer">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>New Term</span>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">

            <div class="bg-white rounded-3xl border border-neutral-200/90 shadow-xs overflow-hidden mb-7">
                <div class="desktop-table">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-neutral-50/90 border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-widest font-black">
                                <th class="px-6 py-4">Term Name</th>
                                <th class="px-6 py-4">Slug Identifier</th>
                                <?php if ($attribute['type'] === 'color'): ?>
                                    <th class="px-6 py-4">Color Swatch</th>
                                <?php endif; ?>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 text-sm">
                            <?php if (!empty($terms)): ?>
                                <?php foreach ($terms as $term): ?>
                                <tr class="hover:bg-neutral-50/70 transition group">
                                    <td class="px-6 py-4">
                                        <p class="font-black text-neutral-900 text-base uppercase tracking-tight">
                                            <?php echo htmlspecialchars($term['name']); ?>
                                        </p>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-neutral-500 font-mono text-xs">
                                        <span class="bg-neutral-100 px-2.5 py-1 rounded-md text-neutral-700 font-semibold"><?php echo htmlspecialchars($term['slug']); ?></span>
                                    </td>
                                    
                                    <?php if ($attribute['type'] === 'color'): ?>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-full shadow-inner border border-neutral-300" style="background-color: <?php echo htmlspecialchars($term['color_code'] ?? '#000000'); ?>;"></div>
                                            <span class="text-xs font-mono font-bold text-neutral-600 uppercase"><?php echo htmlspecialchars($term['color_code'] ?? '#000000'); ?></span>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                    
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick='openModal("termModal", "edit", <?php echo json_encode($term, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="p-2 text-neutral-700 hover:text-black rounded-xl hover:bg-neutral-100 transition cursor-pointer" title="Edit Term">
                                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                            <button type="button" onclick="confirmDelete(<?php echo $term['id']; ?>)" class="p-2 text-rose-500 hover:text-rose-700 rounded-xl hover:bg-rose-50 transition cursor-pointer" title="Delete Term">
                                                <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?php echo ($attribute['type'] === 'color') ? '4' : '3'; ?>" class="px-6 py-16 text-center">
                                        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-neutral-100 text-neutral-400 mb-3.5">
                                            <svg class="w-7 h-7 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        </div>
                                        <p class="text-neutral-900 font-black text-base uppercase tracking-wider mb-1">No terms found</p>
                                        <p class="text-neutral-400 text-sm mb-5">Start adding sizes, colors, or specifications for <?php echo htmlspecialchars($attribute['name']); ?>.</p>
                                        <button type="button" onclick="openModal('termModal', 'add')" class="inline-block bg-black text-white px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider shadow-sm hover:bg-neutral-800 transition cursor-pointer">Add First Term</button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="mobile-card-grid p-4 sm:p-5">
                    <?php if (!empty($terms)): ?>
                        <?php foreach ($terms as $term): ?>
                        <div class="bg-white border border-neutral-200/90 rounded-3xl p-5 shadow-xs flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <?php if ($attribute['type'] === 'color'): ?>
                                    <div class="w-10 h-10 rounded-full shadow-inner border border-neutral-300 shrink-0" style="background-color: <?php echo htmlspecialchars($term['color_code'] ?? '#000000'); ?>;"></div>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <p class="text-base font-black text-neutral-900 uppercase tracking-tight truncate">
                                        <?php echo htmlspecialchars($term['name']); ?>
                                    </p>
                                    <p class="text-xs text-neutral-400 font-mono mt-0.5 truncate"><?php echo htmlspecialchars($term['slug']); ?></p>
                                </div>
                            </div>
                            <div class="flex gap-1.5 shrink-0">
                                <button type="button" onclick='openModal("termModal", "edit", <?php echo json_encode($term, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="p-2 text-neutral-700 bg-neutral-100 rounded-xl hover:bg-neutral-200 transition cursor-pointer">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button type="button" onclick="confirmDelete(<?php echo $term['id']; ?>)" class="p-2 text-rose-600 bg-rose-50 rounded-xl hover:bg-rose-100 transition cursor-pointer">
                                    <svg class="w-4 h-4 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-8 text-center text-neutral-400 text-sm">No terms found.</div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>

    <!-- Hidden Form for Safe Deletion -->
    <form id="deleteForm" action="manage_terms_action.php" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_term">
        <input type="hidden" name="attr_id" value="<?php echo $attr_id; ?>">
        <input type="hidden" name="term_id" id="delete_id">
    </form>

    <!-- Term Modal (Add / Edit) -->
    <div id="termModal" class="fixed inset-0 bg-neutral-950/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white border border-neutral-100 rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden transform transition-all">
            <div class="flex justify-between items-center px-6 py-5 border-b border-neutral-100 bg-neutral-50/70">
                <h3 id="modalTitle" class="font-black uppercase tracking-tight text-neutral-900 text-base sm:text-lg">Add New Term</h3>
                <button type="button" onclick="closeModal('termModal')" class="text-neutral-400 hover:text-black p-2 rounded-full hover:bg-neutral-100 transition cursor-pointer">
                    <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <form action="manage_terms_action.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="save_term">
                <input type="hidden" name="attr_id" value="<?php echo $attr_id; ?>">
                <input type="hidden" name="term_id" id="term_id">

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Term Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="term_name" required class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:border-black outline-none transition font-medium" placeholder="e.g. Small, Medium, XL, Midnight Navy, Slim Fit">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">URL Slug</label>
                    <input type="text" name="slug" id="term_slug" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-800 rounded-2xl px-4 py-3 focus:bg-white focus:border-black outline-none transition font-mono text-xs sm:text-sm font-semibold" placeholder="auto-generated-from-name">
                    <p class="text-xs text-neutral-400 mt-1">Leave blank to auto-generate from name.</p>
                </div>

                <?php if ($attribute['type'] === 'color'): ?>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Color Swatch Value <span class="text-rose-500">*</span></label>
                    <div class="flex items-center gap-3 bg-neutral-50 p-2.5 rounded-2xl border border-neutral-200 w-max">
                        <input type="color" name="color_code" id="color_code" value="#000000" class="w-12 h-10 bg-transparent cursor-pointer border border-neutral-300 rounded-xl shadow-xs">
                        <span class="text-xs sm:text-sm font-mono font-bold text-neutral-800 px-2" id="color_hex_display">#000000</span>
                    </div>
                </div>
                <?php endif; ?>

                <div class="pt-5 border-t border-neutral-100 flex justify-end gap-3">
                    <button type="button" onclick="closeModal('termModal')" class="px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-bold text-neutral-600 hover:bg-neutral-100 transition cursor-pointer">Cancel</button>
                    <button type="submit" id="submitBtn" class="bg-black text-white px-6 py-2.5 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider hover:bg-neutral-800 transition shadow-sm active:scale-98 cursor-pointer">Save Term</button>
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
                title: 'Delete this term?',
                text: "This term will be permanently removed from this attribute.",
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
                title.innerText = 'Edit Term';
                btn.innerText = 'Update Changes';
                document.getElementById('term_id').value = data.id;
                document.getElementById('term_name').value = data.name;
                document.getElementById('term_slug').value = data.slug;
                
                <?php if ($attribute['type'] === 'color'): ?>
                if (data.color_code) {
                    document.getElementById('color_code').value = data.color_code;
                    document.getElementById('color_hex_display').innerText = data.color_code.toUpperCase();
                }
                <?php endif; ?>
            } else {
                title.innerText = 'Add New Term';
                btn.innerText = 'Save Term';
                document.getElementById('term_id').value = '';
                document.getElementById('term_name').value = '';
                document.getElementById('term_slug').value = '';
                
                <?php if ($attribute['type'] === 'color'): ?>
                document.getElementById('color_code').value = '#000000';
                document.getElementById('color_hex_display').innerText = '#000000';
                <?php endif; ?>
            }
            
            modal.classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // Auto Slug
        document.getElementById('term_name')?.addEventListener('keyup', function() {
            let name = this.value;
            let slug = name.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
            document.getElementById('term_slug').value = slug;
        });

        // Color Hex Display Update
        <?php if ($attribute['type'] === 'color'): ?>
        document.getElementById('color_code')?.addEventListener('input', function() {
            document.getElementById('color_hex_display').innerText = this.value.toUpperCase();
        });
        <?php endif; ?>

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