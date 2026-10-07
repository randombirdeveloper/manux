<?php

declare(strict_types=1);

$status = $status ?? [];
$label = sanitize((string)($status['label'] ?? 'Pending'));
$tone = sanitize((string)($status['tone'] ?? 'neutral'));
$icon = sanitize((string)($status['icon'] ?? ''));

$toneClasses = match ($tone) {
    'danger' => 'bg-danger/10 text-danger border-danger/20',
    'warning' => 'bg-warning/10 text-warning border-warning/20',
    'success' => 'bg-success/10 text-success border-success/20',
    'primary' => 'bg-primary/10 text-primary border-primary/20',
    default => 'bg-surface-variant text-muted border-border',
};
?>
<span class="status-badge inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border <?= $toneClasses ?>" data-status-tone="<?= $tone ?>">
    <?php if ($icon !== ''): ?>
        <i class="fa-solid fa-<?= $icon ?> text-[10px]" aria-hidden="true"></i>
    <?php endif; ?>
    <span><?= $label ?></span>
</span>
