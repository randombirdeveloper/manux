<?php

declare(strict_types=1);

$empty = $empty ?? [];
$icon = sanitize((string)($empty['icon'] ?? 'inbox'));
$title = sanitize((string)($empty['title'] ?? ''));
$description = sanitize((string)($empty['description'] ?? ''));
$actionUrl = sanitize((string)($empty['actionUrl'] ?? ''));
$actionLabel = sanitize((string)($empty['actionLabel'] ?? ''));
?>
<div class="empty-state-card flex flex-col items-center justify-center p-8 text-center rounded-2xl border border-dashed border-border bg-surface/50 my-4" data-component="empty-state">
    <div class="empty-state-icon w-12 h-12 rounded-full bg-primary/10 text-primary flex items-center justify-center text-xl mb-3">
        <i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i>
    </div>
    <?php if ($title !== ''): ?>
        <h3 class="empty-state-title text-base font-semibold text-text mb-1"><?= $title ?></h3>
    <?php endif; ?>
    <?php if ($description !== ''): ?>
        <p class="empty-state-description text-sm text-muted max-w-md mb-4"><?= $description ?></p>
    <?php endif; ?>
    <?php if ($actionUrl !== '' && $actionLabel !== ''): ?>
        <a href="<?= $actionUrl ?>" class="btn btn-primary px-4 py-2 text-xs font-semibold text-white bg-primary hover:bg-primary-hover rounded-xl shadow-sm transition">
            <?= $actionLabel ?>
        </a>
    <?php endif; ?>
</div>
