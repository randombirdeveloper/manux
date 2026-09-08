<?php

declare(strict_types=1);

$primaryNav = header_config()->getPrimaryNav();
$currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
?>
<nav id="mobile-nav-menu" class="hidden md:hidden bg-dark-surface border-t border-white/10 px-4 py-3 space-y-1.5" role="navigation" aria-label="<?= htmlspecialchars((string)__('theme.mobile_menu')) ?>">
    <?php foreach ($primaryNav as $navItem): ?>
        <?php
        $navUrl = (string)($navItem['url'] ?? '/');
        $navLabel = !empty($navItem['label_key']) ? __((string)$navItem['label_key']) : (string)($navItem['label'] ?? '');
        $navIcon = (string)($navItem['icon'] ?? '');
        $isActive = ($navUrl === '/' && ($currentUri === '/' || $currentUri === ''))
            || ($navUrl !== '/' && str_starts_with($currentUri, $navUrl));
        ?>
        <a href="<?= htmlspecialchars(url($navUrl)) ?>" 
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold <?= $isActive ? 'text-white bg-dark-hover border-l-2 border-brand-600' : 'text-dark-muted hover:text-white hover:bg-dark-hover' ?> transition-colors">
            <?php if ($navIcon !== ''): ?>
                <i class="fa-solid <?= htmlspecialchars($navIcon) ?> text-xs <?= $isActive ? 'text-brand-600' : 'text-dark-dim' ?>"></i>
            <?php endif; ?>
            <span><?= htmlspecialchars($navLabel) ?></span>
        </a>
    <?php endforeach; ?>
</div>
