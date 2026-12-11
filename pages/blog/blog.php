<?php
// Ensure database connection is loaded
require_once 'config/db.php';

// Fetch ONLY 'published' posts for the frontend
try {
    $sql = "SELECT p.*, u.username as author_name, 
            GROUP_CONCAT(c.name SEPARATOR ', ') as cat_names 
            FROM blog_posts p 
            LEFT JOIN users u ON p.author_id = u.id 
            LEFT JOIN blog_post_categories bpc ON p.id = bpc.post_id 
            LEFT JOIN blog_categories c ON bpc.category_id = c.id 
            WHERE p.status = 'published' AND p.published_at <= NOW()
            GROUP BY p.id 
            ORDER BY p.published_at DESC";
    
    $stmt = $pdo->query($sql);
    $published_posts = $stmt->fetchAll();
} catch (Exception $e) {
    $published_posts = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Blog & Articles | ReadersHub</title>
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
    </style>
</head>
<body class="flex flex-col min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased transition-colors">

    <!-- INSERT YOUR HEADER HERE (e.g., include 'header.php') -->

    <main class="flex-grow">
        
        <!-- Blog Header Section -->
        <section class="bg-white dark:bg-slate-900 border-b border-slate-200/90 dark:border-slate-800 py-14 lg:py-20 text-center transition-colors">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="text-[11px] font-black uppercase tracking-widest text-sky-700 dark:text-sky-400 block mb-2">Our Journal</span>
                <h1 class="text-3xl sm:text-4xl md:text-5xl font-black text-slate-900 dark:text-white tracking-tight mb-3">Latest News & Articles</h1>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 max-w-2xl mx-auto font-medium leading-relaxed">Discover book reviews, author interviews, literary updates, and reading guides.</p>
            </div>
        </section>

        <!-- Blog Posts Grid -->
        <section class="py-12 lg:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <?php if(empty($published_posts)): ?>
                    <div class="text-center py-20 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-xs max-w-xl mx-auto p-8">
                        <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400 dark:text-slate-500 mx-auto mb-4">
                            <svg class="w-8 h-8 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1">No Posts Yet</h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-medium">Check back later for exciting book articles and literary updates!</p>
                    </div>
                <?php else: ?>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
                        <?php foreach($published_posts as $post): ?>
                            <!-- Include the reusable card component -->
                            <?php include 'card.php'; ?>
                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>

            </div>
        </section>

    </main>

    <!-- INSERT YOUR FOOTER HERE (e.g., include 'footer.php') -->

</body>
</html>