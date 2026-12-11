<?php
// Make sure $post variable is available when this file is included
if (!isset($post)) return;

$thumbnail = !empty($post['featured_image']) ? '/' . htmlspecialchars($post['featured_image']) : '/assets/images/placeholder-blog.png';
$title     = htmlspecialchars($post['title']);
$date      = date('M d, Y', strtotime($post['published_at']));
$slug      = htmlspecialchars($post['slug']);
?>

<div class="bg-white dark:bg-slate-900 rounded-2xl shadow-xs border border-slate-200/90 dark:border-slate-800 overflow-hidden hover:shadow-2xl dark:hover:shadow-sky-950/20 hover:-translate-y-1 hover:border-sky-600 dark:hover:border-sky-500 transition-all duration-300 flex flex-col h-full group" style="font-family: 'Poppins', sans-serif;">
    
    <!-- Thumbnail Image -->
    <a href="/blog/<?php echo $slug; ?>" class="block relative overflow-hidden aspect-video bg-slate-100 dark:bg-slate-800">
        <img src="<?php echo $thumbnail; ?>" alt="<?php echo $title; ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
        
        <!-- Category Badge overlaid on image -->
        <?php if(!empty($post['cat_names'])): ?>
            <span class="absolute top-3 left-3 bg-sky-700/90 dark:bg-sky-600/90 backdrop-blur-md text-white text-[10px] font-black px-2.5 py-1 rounded-lg uppercase tracking-wider shadow-sm border border-white/20">
                <?php 
                $cats = explode(',', $post['cat_names']); 
                echo htmlspecialchars(trim($cats[0])); 
                ?>
            </span>
        <?php endif; ?>
    </a>

    <!-- Card Content -->
    <div class="p-5 sm:p-6 flex flex-col flex-1 bg-white dark:bg-slate-900 transition-colors">
        
        <div class="flex items-center text-xs text-slate-400 dark:text-slate-500 font-medium mb-2.5 gap-2">
            <svg class="w-3.5 h-3.5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            <span><?php echo $date; ?></span>
        </div>
        
        <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-slate-100 leading-snug mb-2 line-clamp-2">
            <a href="/blog/<?php echo $slug; ?>" class="group-hover:text-sky-600 dark:group-hover:text-sky-400 transition-colors">
                <?php echo $title; ?>
            </a>
        </h3>

        <!-- Excerpt -->
        <?php if(!empty($post['excerpt'])): ?>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 line-clamp-2 mb-4 leading-relaxed flex-1">
                <?php echo htmlspecialchars($post['excerpt']); ?>
            </p>
        <?php else: ?>
            <div class="flex-1"></div>
        <?php endif; ?>

        <!-- Read More Button -->
        <div class="mt-auto pt-3.5 border-t border-slate-100 dark:border-slate-800">
            <a href="/blog/<?php echo $slug; ?>" class="inline-flex items-center text-xs sm:text-sm font-bold text-sky-600 dark:text-sky-400 hover:text-sky-700 dark:hover:text-sky-300 transition-colors">
                <span>Read Article</span>
                <svg class="w-4 h-4 ml-1.5 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </a>
        </div>
        
    </div>
</div>