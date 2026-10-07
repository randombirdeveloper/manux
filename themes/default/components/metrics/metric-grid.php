<?php

declare(strict_types=1);

$grid = $grid ?? null;
if ($grid === null) {
    return;
}

$cols = $grid->getColumns();
$variant = $grid->getVariant();
$ariaLabel = sanitize((string)__($grid->getAriaLabelKey()));

$gridClass = 'statistics-grid';
if ($cols === 2) {
    $gridClass .= ' statistics-grid--cols-2';
} elseif ($cols === 3) {
    $gridClass .= ' statistics-grid--cols-3';
} elseif ($cols === 1) {
    $gridClass .= ' statistics-grid--cols-1';
}

if ($variant !== 'forum') {
    $gridClass .= ' statistics-grid--' . sanitize($variant);
}
?>
<div class="<?= $gridClass ?>" role="region" aria-label="<?= $ariaLabel ?>">
    <?php foreach ($grid->getItems() as $metric): ?>
        <?php \App\Core\FileLoader::include(__DIR__ . '/metric-card.php', ['metric' => $metric]); ?>
    <?php endforeach; ?>
</div>
