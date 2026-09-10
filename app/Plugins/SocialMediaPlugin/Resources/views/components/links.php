<?php

declare(strict_types=1);
?>
<div class="social-links-container" data-social-variant="<?= htmlspecialchars((string)($variant ?? 'footer'), ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($links as $link): ?>
        <a href="<?= htmlspecialchars((string)($link['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" 
           target="_blank" 
           rel="noopener noreferrer" 
           title="<?= htmlspecialchars((string)($link['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" 
           aria-label="<?= htmlspecialchars((string)($link['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" 
           data-platform="<?= htmlspecialchars((string)($link['platform'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" 
           data-color="<?= htmlspecialchars((string)($link['color'] ?? '#6366F1'), ENT_QUOTES, 'UTF-8') ?>" 
           class="social-link-btn">
            <i class="<?= htmlspecialchars((string)($link['icon'] ?? 'fa-solid fa-globe'), ENT_QUOTES, 'UTF-8') ?>"></i>
        </a>
    <?php endforeach; ?>
</div>
