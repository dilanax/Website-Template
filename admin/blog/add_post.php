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

$message = $_SESSION['swal_msg'] ?? '';
$messageType = $_SESSION['swal_type'] ?? 'info';
unset($_SESSION['swal_msg'], $_SESSION['swal_type']);

$edit_mode = false;
$post = null;
$selected_cats = [];

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($post) {
        $cat_stmt = $pdo->prepare("SELECT category_id FROM blog_post_categories WHERE post_id = ?");
        $cat_stmt->execute([$post['id']]);
        $selected_cats = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $edit_mode = false;
    }
}

$categories = $pdo->query("SELECT * FROM blog_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

function renderCatTree($elements, $parentId = 0, $selected = [], $level = 0) {
    foreach ($elements as $cat) {
        if ((int)$cat['parent_id'] === (int)$parentId) {
            $margin = $level * 1.25; 
            $checked = in_array($cat['id'], $selected) ? 'checked' : '';
            echo '<label class="flex items-center gap-2.5 text-xs sm:text-sm text-neutral-700 hover:text-black cursor-pointer py-1 font-medium transition" style="margin-left: '.$margin.'rem;">';
            echo '<input type="checkbox" name="categories[]" value="'.$cat['id'].'" '.$checked.' class="w-4 h-4 rounded-md border-neutral-300 text-black focus:ring-black accent-black cursor-pointer">';
            echo '<span>'.htmlspecialchars($cat['name']).'</span>';
            echo '</label>';
            renderCatTree($elements, $cat['id'], $selected, $level + 1);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit Journal Article' : 'Compose New Article'; ?> | 4MEN COLLECTION Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Quill.js Rich Text Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    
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
        
        /* Monochrome Atelier Quill Customizations */
        .ql-toolbar.ql-snow { 
            border: 1px solid #e5e5e5 !important; 
            border-top-left-radius: 1.5rem !important; 
            border-top-right-radius: 1.5rem !important; 
            background-color: #fafafa; 
            padding: 14px 18px !important;
            border-bottom: 1px solid #f0f0f0 !important;
        }
        .ql-container.ql-snow { 
            border: 1px solid #e5e5e5 !important; 
            border-top: none !important;
            border-bottom-left-radius: 1.5rem !important; 
            border-bottom-right-radius: 1.5rem !important; 
            background-color: #ffffff; 
        }
        .ql-editor { 
            min-height: 420px; 
            font-family: 'Poppins', sans-serif !important; 
            font-size: 14px; 
            color: #171717; 
            line-height: 1.8;
            padding: 20px 24px !important;
        }
        .ql-editor.ql-blank::before {
            color: #a3a3a3;
            font-style: normal;
        }
        .ql-snow.ql-toolbar button:hover, 
        .ql-snow .ql-toolbar button:hover, 
        .ql-snow.ql-toolbar button.ql-active, 
        .ql-snow .ql-toolbar button.ql-active {
            color: #000000 !important;
        }
        .ql-snow.ql-toolbar button:hover .ql-stroke, 
        .ql-snow .ql-toolbar button:hover .ql-stroke, 
        .ql-snow.ql-toolbar button.ql-active .ql-stroke, 
        .ql-snow .ql-toolbar button.ql-active .ql-stroke {
            stroke: #000000 !important;
        }
        .ql-snow.ql-toolbar button:hover .ql-fill, 
        .ql-snow .ql-toolbar button:hover .ql-fill, 
        .ql-snow.ql-toolbar button.ql-active .ql-fill, 
        .ql-snow .ql-toolbar button.ql-active .ql-fill {
            fill: #000000 !important;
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
                    <span class="text-xs font-black uppercase tracking-[0.2em] text-neutral-400 block mb-0.5">Editorial Studio</span>
                    <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-black uppercase tracking-tight">
                        <?php echo $edit_mode ? 'Edit Journal Article' : 'Compose New Article'; ?>
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="blog_posts.php" class="text-xs sm:text-sm font-bold text-neutral-600 hover:text-black bg-neutral-100 hover:bg-neutral-200 px-4 py-2.5 rounded-2xl transition cursor-pointer">
                    &larr; Back to Articles
                </a>
            </div>
        </header>

        <!-- Main Full Width Content -->
        <div class="flex-1 overflow-y-auto p-5 sm:p-7 lg:p-9">
            
            <form action="post_action.php" method="POST" id="postForm" enctype="multipart/form-data" class="w-full flex flex-col lg:flex-row gap-6 lg:gap-8 items-start">
                <input type="hidden" name="action" value="save_post">
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>">
                <?php endif; ?>

                <!-- Left 8 Columns: Article Content, Editor & SEO -->
                <div class="w-full lg:flex-1 space-y-6">
                    
                    <!-- Title & Permalink Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl shadow-xs border border-neutral-200/90 space-y-3">
                        <input type="text" name="title" id="post_title" required value="<?php echo $edit_mode ? htmlspecialchars($post['title']) : ''; ?>" placeholder="Enter article headline..." class="w-full bg-transparent text-2xl sm:text-3xl font-black text-neutral-900 placeholder-neutral-300 border-none focus:ring-0 px-0 py-1 outline-none heading-font uppercase tracking-tight">
                        
                        <div class="flex items-center text-xs sm:text-sm text-neutral-400 font-medium pt-2 border-t border-neutral-100 flex-wrap gap-1">
                            <span>Permalink:</span>
                            <span class="font-mono text-neutral-500">/blog/</span>
                            <input type="text" name="slug" id="post_slug" value="<?php echo $edit_mode ? htmlspecialchars($post['slug']) : ''; ?>" placeholder="article-url-slug" class="bg-transparent border-none focus:ring-0 text-black font-mono text-xs sm:text-sm font-semibold p-0 outline-none flex-1 min-w-[200px]">
                        </div>
                    </div>

                    <!-- Quill Editor Card -->
                    <div class="bg-white rounded-3xl shadow-xs border border-neutral-200/90 overflow-hidden">
                        <!-- Hidden textarea to store the actual HTML content for PHP -->
                        <textarea name="content" id="hidden_content" class="hidden"><?php echo $edit_mode ? htmlspecialchars($post['content'] ?? '') : ''; ?></textarea>
                        
                        <!-- Rich Text Editor Container -->
                        <div id="quill_editor"><?php echo $edit_mode ? ($post['content'] ?? '') : ''; ?></div>
                    </div>

                    <!-- Excerpt Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl shadow-xs border border-neutral-200/90 space-y-2">
                        <h3 class="text-xs font-black uppercase tracking-wider text-neutral-700">Article Brief / Excerpt</h3>
                        <p class="text-xs text-neutral-400 font-medium">Short summary rendered on collection cards, journal grids, and RSS feeds.</p>
                        <textarea name="excerpt" rows="3" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl p-4 text-xs sm:text-sm text-neutral-900 outline-none focus:bg-white focus:border-black transition font-medium resize-none mt-2" placeholder="Write an engaging brief of this article..."><?php echo $edit_mode ? htmlspecialchars($post['excerpt'] ?? '') : ''; ?></textarea>
                    </div>

                    <!-- Search Engine Optimization (SEO) Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl shadow-xs border border-neutral-200/90 space-y-4">
                        <div class="border-b border-neutral-100 pb-3">
                            <h3 class="text-xs font-black uppercase tracking-wider text-neutral-900">SEO &amp; Metadata Configuration</h3>
                            <p class="text-xs text-neutral-400 font-medium mt-0.5">Customize snippet presentation for Google search results and social previews.</p>
                        </div>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Meta Title</label>
                                <input type="text" name="seo_title" value="<?php echo $edit_mode ? htmlspecialchars($post['seo_title'] ?? '') : ''; ?>" placeholder="e.g. Modern Tailoring Principles | 4MEN Journal" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm text-neutral-900 focus:bg-white focus:border-black outline-none transition font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-2">Meta Description</label>
                                <textarea name="seo_desc" rows="3" placeholder="Brief metadata description for search indexation (under 160 characters)..." class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl p-4 text-xs sm:text-sm text-neutral-900 focus:bg-white focus:border-black outline-none transition font-medium resize-none"><?php echo $edit_mode ? htmlspecialchars($post['seo_desc'] ?? '') : ''; ?></textarea>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Right 4 Columns: Publishing Controls, Categories, Tags & Cover -->
                <div class="w-full lg:w-[380px] xl:w-[420px] shrink-0 space-y-6">
                    
                    <!-- Publishing Panel Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl shadow-xs border border-neutral-200/90 space-y-4">
                        <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900 border-b border-neutral-100 pb-3">
                            Publishing Workflow
                        </h3>
                        
                        <div>
                            <label class="text-xs font-black uppercase tracking-wider text-neutral-700 block mb-2">Schedule / Published Date</label>
                            <input type="datetime-local" name="published_at" value="<?php echo $edit_mode && !empty($post['published_at']) ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : date('Y-m-d\TH:i'); ?>" class="w-full bg-neutral-50 border border-neutral-200 text-neutral-900 font-semibold rounded-2xl px-4 py-3 text-xs sm:text-sm focus:bg-white focus:border-black outline-none cursor-pointer">
                        </div>

                        <div class="pt-3 border-t border-neutral-100 flex gap-3">
                            <button type="submit" name="save_draft" class="flex-1 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 font-bold py-3 px-4 rounded-2xl text-xs uppercase tracking-wider transition shadow-2xs active:scale-98 cursor-pointer text-center">
                                Save Draft
                            </button>
                            <button type="submit" name="publish" class="flex-1 bg-black hover:bg-neutral-800 text-white font-black py-3 px-4 rounded-2xl text-xs uppercase tracking-wider transition shadow-sm active:scale-98 cursor-pointer text-center">
                                <?php echo ($edit_mode && ($post['status'] ?? '') === 'published') ? 'Update Live' : 'Publish Article'; ?>
                            </button>
                        </div>
                    </div>

                    <!-- Categories Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl shadow-xs border border-neutral-200/90 space-y-3">
                        <div class="flex items-center justify-between border-b border-neutral-100 pb-3">
                            <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900">Journal Topics</h3>
                            <span class="text-xs font-bold text-neutral-400"><?= count($categories); ?> Available</span>
                        </div>
                        <div class="max-h-56 overflow-y-auto bg-neutral-50 p-4 rounded-2xl border border-neutral-200/80 divide-y divide-neutral-200/50">
                            <?php if (empty($categories)): ?>
                                <p class="text-xs text-neutral-400 py-2 text-center">No categories found.</p>
                            <?php else: ?>
                                <?php renderCatTree($categories, 0, $selected_cats); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tags Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl shadow-xs border border-neutral-200/90 space-y-3">
                        <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900 border-b border-neutral-100 pb-3">
                            Article Tags
                        </h3>
                        <div>
                            <input type="text" name="tags" value="<?php echo $edit_mode ? htmlspecialchars($post['tags'] ?? '') : ''; ?>" placeholder="style, fabrics, sartorial, seasonal drop" class="w-full bg-neutral-50 border border-neutral-200 rounded-2xl px-4 py-3 text-xs sm:text-sm text-neutral-900 focus:bg-white focus:border-black outline-none font-medium">
                            <p class="text-[11px] font-semibold text-neutral-400 mt-2">Separate multiple tags with commas.</p>
                        </div>
                    </div>

                    <!-- Featured Cover Image Card -->
                    <div class="bg-white p-6 sm:p-7 rounded-3xl shadow-xs border border-neutral-200/90 space-y-4">
                        <div class="flex items-center justify-between border-b border-neutral-100 pb-3">
                            <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900">Featured Editorial Cover</h3>
                        </div>

                        <?php if ($edit_mode && !empty($post['featured_image'])): ?>
                            <div class="relative group rounded-2xl overflow-hidden border border-neutral-200 shadow-2xs">
                                <img src="/<?php echo htmlspecialchars(ltrim($post['featured_image'], '/')); ?>" class="w-full h-44 object-cover">
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                    <span class="text-xs text-white font-bold uppercase tracking-wider bg-black/70 px-3 py-1.5 rounded-xl">Current Cover</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <input type="hidden" name="existing_image" value="<?php echo $edit_mode ? htmlspecialchars($post['featured_image'] ?? '') : ''; ?>">
                        
                        <div class="relative border-2 border-dashed border-neutral-200 hover:border-black rounded-2xl p-5 text-center bg-neutral-50/50 hover:bg-neutral-100/50 transition cursor-pointer">
                            <input type="file" name="featured_image" accept="image/jpeg, image/png, image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <div class="flex flex-col items-center justify-center py-1">
                                <svg class="w-8 h-8 text-neutral-800 mb-2 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span class="text-xs font-bold text-neutral-800">Upload Editorial Image</span>
                                <span class="text-[11px] text-neutral-400 mt-1">JPEG, PNG, or WEBP (16:9 ratio recommended)</span>
                            </div>
                        </div>
                    </div>

                </div>
            </form>
            
        </div>
    </main>

    <script>
        // SweetAlert Flash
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
        
        // Auto-generate Slug from Title
        document.getElementById('post_title')?.addEventListener('keyup', function() {
            <?php if (!$edit_mode): ?>
                const titleVal = this.value;
                const slugVal = titleVal.toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
                document.getElementById('post_slug').value = slugVal;
            <?php endif; ?>
        });

        // Initialize Quill Rich Editor
        var quill = new Quill('#quill_editor', {
            theme: 'snow',
            placeholder: 'Craft your bespoke style story, fabrication notes, or brand announcements here...',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, 4, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    ['blockquote', 'code-block'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    [{ 'color': [] }, { 'background': [] }],
                    [{ 'align': [] }],
                    ['link', 'image', 'video'],
                    ['clean']
                ]
            }
        });

        // Sync Quill HTML content to hidden input prior to submission
        var form = document.getElementById('postForm');
        form.onsubmit = function() {
            var hiddenContent = document.getElementById('hidden_content');
            hiddenContent.value = quill.root.innerHTML;
            
            if (hiddenContent.value === '<p><br></p>') {
                hiddenContent.value = '';
            }
            return true;
        };
        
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