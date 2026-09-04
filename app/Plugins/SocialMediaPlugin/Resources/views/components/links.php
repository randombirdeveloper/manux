<?php

declare(strict_types=1);
?>
<div class="social-links-container flex items-center justify-center gap-2.5 my-3 flex-wrap" data-social-variant="<?= htmlspecialchars((string)($variant ?? 'footer'), ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($links as $link): ?>
        <a href="<?= htmlspecialchars((string)($link['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" title="<?= htmlspecialchars((string)($link['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars((string)($link['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-platform="<?= htmlspecialchars((string)($link['platform'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-color="<?= htmlspecialchars((string)($link['color'] ?? '#6366F1'), ENT_QUOTES, 'UTF-8') ?>" class="social-link-btn inline-flex items-center justify-center w-9 h-9 rounded-xl bg-dark-surface/80 hover:bg-brand-600 text-dark-muted hover:text-white border border-dark-border/60 hover:border-brand-500 transition-all duration-200 shadow-sm no-underline group">
            <i class="<?= htmlspecialchars((string)($link['icon'] ?? 'fa-solid fa-globe'), ENT_QUOTES, 'UTF-8') ?> text-sm group-hover:scale-110 transition-transform"></i>
        </a>
    <?php endforeach; ?>
</div>
