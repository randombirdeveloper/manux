<?php

declare(strict_types=1);

$popularCategories = header_config()->getPopularCategories(10);
?>
<div class="mini-header">
    <div class="mini-header__inner">
        <div class="mini-header__popular">
            <span class="mini-header__label">
                <i class="fa-solid fa-fire text-xs"></i>
                <span><?= htmlspecialchars(__('theme.header.popular_categories')) ?>:</span>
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
                    <a href="<?= htmlspecialchars($catUrl) ?>" class="mini-header__item">
                        <i class="<?= htmlspecialchars(normalize_fa_icon($cIcon, 'fa-folder')) ?> text-[10px] text-primary"></i>
                        <span><?= htmlspecialchars($cName) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <a href="<?= htmlspecialchars(function_exists('route') ? route('categories.index') : url('/categories')) ?>" class="mini-header__item">
                    <i class="fa-solid fa-folder-open text-[10px]"></i>
                    <span><?= htmlspecialchars(__('components.navbar.categories')) ?></span>
                </a>
            <?php endif; ?>
        </div>

        <div class="mini-header__cta">
            <a href="<?= htmlspecialchars(function_exists('route') ? route('threads.create') : url('/threads/create')) ?>" class="btn btn--primary btn--sm">
                <i class="fa-solid fa-plus text-[10px] mr-1"></i>
                <span><?= htmlspecialchars(__('threads.create_title')) ?></span>
            </a>
        </div>
    </div>
</div>
