<?php

declare(strict_types=1);

$popularCategories = header_config()->getPopularCategories(10);
?>
<div class="mini-header">
    <div class="mini-header__inner">
        <div class="mini-header__popular">
            <span class="mini-header__label">
                <i class="fa-solid fa-fire text-xs"></i>
                <span><?= sanitize(__('theme.header.popular_categories')) ?>:</span>
            </span>
            
            <?php if (!empty($popularCategories)): ?>
                <?php foreach ($popularCategories as $cat): ?>
                    <?php
                    $cSlug = is_array($cat) ? (string)($cat['slug'] ?? ($cat['id'] ?? '')) : (string)($cat->slug ?? $cat->id);
                    $rawName = is_array($cat) ? ($cat['name'] ?? '') : ($cat->name ?? '');
                    $cName = localized_value($rawName);
                    $cIcon = is_array($cat) ? (string)($cat['icon'] ?? 'fa-folder') : (string)($cat->icon ?? 'fa-folder');
                    $catUrl = function_exists('route')
                        ? route('categories.show', ['slug' => $cSlug])
                        : route('categories.show', ['slug' => $cSlug]);
                    ?>
                    <a href="<?= sanitize($catUrl) ?>" class="mini-header__item">
                        <i class="<?= sanitize(normalize_fa_icon($cIcon, 'fa-folder')) ?> text-[10px] text-primary"></i>
                        <span><?= sanitize($cName) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <a href="<?= sanitize(route('categories.index')) ?>" class="mini-header__item">
                    <i class="fa-solid fa-folder-open text-[10px]"></i>
                    <span><?= sanitize(__('components.navbar.categories')) ?></span>
                </a>
            <?php endif; ?>
        </div>

        <div class="mini-header__cta">
            <a href="<?= sanitize(route('threads.create')) ?>" class="btn btn--primary btn--sm">
                <i class="fa-solid fa-plus text-[10px] mr-1"></i>
                <span><?= sanitize(__('threads.create_title')) ?></span>
            </a>
        </div>
    </div>
</div>
