<?php

declare(strict_types=1);

$popularCategories = header_config()->getPopularCategories(10);
?>
<div class="w-full bg-dark-bg border-t border-white/10 py-2 px-4 sm:px-6">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-4 text-xs">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5 flex-1 min-w-0">
            <span class="flex items-center gap-1.5 font-bold uppercase tracking-wider text-[11px] text-brand-600 shrink-0 pr-1 select-none">
                <i class="fa-solid fa-fire text-xs"></i>
                <span><?= htmlspecialchars(__('admin.modules.categories.status_popular')) ?>:</span>
            </span>
            
            <?php if (!empty($popularCategories)): ?>
                <?php foreach ($popularCategories as $cat): ?>
                    <?php
                    $cSlug = is_array($cat) ? (string)($cat['slug'] ?? ($cat['id'] ?? '')) : (string)($cat->slug ?? $cat->id);
                    $cName = is_array($cat) ? (string)($cat['name'] ?? '') : (string)($cat->name ?? '');
                    $cIcon = is_array($cat) ? (string)($cat['icon'] ?? 'fa-folder') : (string)($cat->icon ?? 'fa-folder');
                    $catUrl = function_exists('route')
                        ? route('categories.show', ['slug' => $cSlug])
                        : url('/category/' . $cSlug);
                    ?>
                    <a href="<?= htmlspecialchars($catUrl) ?>" 
                       class="flex items-center gap-1.5 px-3 py-1 rounded-md bg-dark-surface hover:bg-dark-hover text-dark-muted hover:text-white border border-white/10 hover:border-white/15 transition-all shrink-0 text-xs font-medium no-underline group">
                        <i class="fa-solid <?= htmlspecialchars($cIcon) ?> text-[10px] text-brand-500 group-hover:text-brand-600 transition-colors"></i>
                        <span><?= htmlspecialchars($cName) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <a href="<?= htmlspecialchars(url('/categories')) ?>" 
                   class="flex items-center gap-1.5 px-3 py-1 rounded-md bg-dark-surface hover:bg-dark-hover text-dark-muted hover:text-white border border-white/10 transition-all shrink-0 text-xs font-medium no-underline">
                    <i class="fa-solid fa-folder-open text-[10px]"></i>
                    <span><?= htmlspecialchars(__('components.navbar.categories')) ?></span>
                </a>
            <?php endif; ?>
        </div>

        <div class="hidden sm:flex items-center gap-2 shrink-0">
            <a href="<?= htmlspecialchars(url('/threads/create')) ?>" 
               class="flex items-center gap-1.5 px-3 py-1 rounded-md bg-brand-600/10 hover:bg-brand-600 text-brand-600 hover:text-white border border-brand-600/30 hover:border-brand-600 transition-all font-semibold text-xs group no-underline shadow-sm shadow-brand-600/20">
                <i class="fa-solid fa-plus text-[10px] group-hover:rotate-90 transition-transform duration-200"></i>
                <span><?= htmlspecialchars(__('threads.create_title')) ?></span>
            </a>
        </div>
    </div>
</div>
