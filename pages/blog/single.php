<?php
// Ensure database connection is loaded
require_once 'config/db.php'; 

// Get the slug from URL
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    header("Location: /blog");
    exit;
}

try {
    // Fetch the single post
    $sql = "SELECT p.*, u.username as author_name, 
            GROUP_CONCAT(c.name SEPARATOR ', ') as cat_names 
            FROM blog_posts p 
            LEFT JOIN users u ON p.author_id = u.id 
            LEFT JOIN blog_post_categories bpc ON p.id = bpc.post_id 
            LEFT JOIN blog_categories c ON bpc.category_id = c.id 
            WHERE p.slug = ? AND p.status = 'published' AND p.published_at <= NOW()
            GROUP BY p.id";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$slug]);
    $post = $stmt->fetch();

    if (!$post) {
        header("Location: /404");
        exit;
    }

} catch (Exception $e) {
    die("Database Error");
}

// SEO Details
$page_title = !empty($post['seo_title']) ? $post['seo_title'] : $post['title'];
$meta_desc  = !empty($post['seo_desc']) ? $post['seo_desc'] : $post['excerpt'];
$thumbnail  = !empty($post['featured_image']) ? '/' . htmlspecialchars($post['featured_image']) : '/assets/images/placeholder-blog.png';
$date       = date('F d, Y', strtotime($post['published_at']));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Tags -->
    <title><?php echo htmlspecialchars($page_title); ?> | ReadersHub</title>
    <meta name="description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    
    <!-- Open Graph (For Social Media Sharing) -->
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta property="og:image" content="<?php echo $thumbnail; ?>">
    <meta property="og:type" content="article">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class'
        };
        // Avoid theme flashing
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Poppins', sans-serif; }
        
        /* Typography for Rich Text Content (Light & Dark Support) */
        .blog-content h1 { font-size: 2.25rem; font-weight: 800; margin-top: 2rem; margin-bottom: 1rem; color: #0f172a; }
        .blog-content h2 { font-size: 1.875rem; font-weight: 800; margin-top: 2rem; margin-bottom: 1rem; color: #0f172a; }
        .blog-content h3 { font-size: 1.5rem; font-weight: 700; margin-top: 1.5rem; margin-bottom: 0.75rem; color: #0f172a; }
        .blog-content h4 { font-size: 1.25rem; font-weight: 700; margin-top: 1.5rem; margin-bottom: 0.75rem; color: #0f172a; }
        .blog-content p { margin-bottom: 1.25rem; color: #334155; line-height: 1.85; font-size: 1.05rem; }
        .blog-content a { color: #0284c7; text-decoration: underline; font-weight: 600; }
        .blog-content ul { list-style-type: disc; margin-left: 1.5rem; margin-bottom: 1.5rem; color: #334155; }
        .blog-content ol { list-style-type: decimal; margin-left: 1.5rem; margin-bottom: 1.5rem; color: #334155; }
        .blog-content li { margin-bottom: 0.5rem; }
        .blog-content blockquote { border-left: 4px solid #0284c7; padding: 1.25rem; font-style: italic; color: #475569; margin-bottom: 1.5rem; background: #f0f9ff; border-radius: 0 0.75rem 0.75rem 0; }
        .blog-content img { max-width: 100%; height: auto; border-radius: 1rem; margin: 2rem auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08); }
        .blog-content iframe { width: 100%; aspect-ratio: 16/9; border-radius: 1rem; margin: 2rem 0; }

        /* Dark Mode Rich-Text Rules */
        .dark .blog-content h1, 
        .dark .blog-content h2, 
        .dark .blog-content h3, 
        .dark .blog-content h4 { color: #f8fafc; }
        .dark .blog-content p { color: #cbd5e1; }
        .dark .blog-content a { color: #38bdf8; }
        .dark .blog-content ul, 
        .dark .blog-content ol { color: #cbd5e1; }
        .dark .blog-content blockquote { border-left-color: #38bdf8; background: #0f172a; color: #94a3b8; }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased transition-colors">

    <!-- INSERT YOUR HEADER HERE (e.g., include 'header.php') -->

    <main class="flex-grow">
        
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-16">
            
            <!-- Breadcrumbs -->
            <nav class="flex text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-medium mb-8 overflow-hidden truncate">
                <a href="/" class="hover:text-sky-600 dark:hover:text-sky-400 transition">Home</a>
                <span class="mx-2 text-slate-400 dark:text-slate-600">/</span>
                <a href="/blog" class="hover:text-sky-600 dark:hover:text-sky-400 transition">Blog</a>
                <span class="mx-2 text-slate-400 dark:text-slate-600">/</span>
                <span class="text-slate-900 dark:text-white font-semibold truncate"><?php echo htmlspecialchars($post['title']); ?></span>
            </nav>

            <!-- Post Header -->
            <header class="mb-10 text-center md:text-left">
                <?php if(!empty($post['cat_names'])): ?>
                    <div class="mb-4 flex flex-wrap gap-2 justify-center md:justify-start">
                        <?php 
                        $cats = explode(',', $post['cat_names']);
                        foreach($cats as $c): ?>
                            <span class="bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wider border border-sky-100 dark:border-sky-800/60 shadow-2xs">
                                <?php echo htmlspecialchars(trim($c)); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-black text-slate-900 dark:text-white tracking-tight leading-tight mb-6">
                    <?php echo htmlspecialchars($post['title']); ?>
                </h1>

                <div class="flex items-center justify-center md:justify-start gap-4 text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-medium flex-wrap">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-sky-100 dark:bg-slate-800 flex items-center justify-center text-sky-800 dark:text-sky-300 font-black border border-sky-200 dark:border-slate-700">
                            <?php echo strtoupper(substr($post['author_name'] ?: 'R', 0, 1)); ?>
                        </div>
                        <span class="text-slate-900 dark:text-slate-200 font-bold"><?php echo htmlspecialchars($post['author_name'] ?: 'ReadersHub'); ?></span>
                    </div>
                    <span>•</span>
                    <div class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <time datetime="<?php echo date('Y-m-d', strtotime($post['published_at'])); ?>"><?php echo $date; ?></time>
                    </div>
                </div>
            </header>

            <!-- Featured Image -->
            <?php if(!empty($post['featured_image'])): ?>
                <div class="mb-12 rounded-3xl overflow-hidden shadow-md dark:shadow-none border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <img src="<?php echo $thumbnail; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" class="w-full h-auto max-h-[520px] object-cover">
                </div>
            <?php endif; ?>

            <!-- Post Content (Rich Text) -->
            <div class="blog-content bg-white dark:bg-slate-900 p-6 sm:p-10 md:p-12 rounded-3xl shadow-xs border border-slate-200/80 dark:border-slate-800 transition-colors">
                <?php 
                    echo $post['content']; 
                ?>
            </div>

            <!-- Tags -->
            <?php if(!empty($post['tags'])): ?>
                <div class="mt-10 flex flex-wrap items-center gap-2 pt-6 border-t border-slate-200 dark:border-slate-800">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mr-2">Tags:</span>
                    <?php 
                    $tags = explode(',', $post['tags']);
                    foreach($tags as $tag): ?>
                        <span class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-sky-600 dark:hover:border-sky-500 transition-colors cursor-pointer">
                            #<?php echo htmlspecialchars(trim($tag)); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </article>

    </main>

    <!-- INSERT YOUR FOOTER HERE (e.g., include 'footer.php') -->

</body>
</html>