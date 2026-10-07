<?php

declare(strict_types=1);

$metric = $metric ?? null;
if ($metric === null) {
    return;
}

$id = sanitize((string)$metric->getId());
$icon = sanitize((string)$metric->getIcon());
$label = sanitize((string)__($metric->getLabelKey()));
$formattedValue = sanitize($metric->getFormattedValue());
$title = $metric->getTitle() !== null ? sanitize($metric->getTitle()) : '';
$href = $metric->getHref() !== null ? sanitize($metric->getHref()) : '';
$isText = $metric->getValueFormat() === 'text';
$valueClass = 'stat-metric-value' . ($isText ? ' stat-metric-value--text' : '');
$toneClass = $metric->getTone() !== 'neutral' ? ' stat-metric-card--' . sanitize($metric->getTone()) : '';
?>
<?php if ($href !== ''): ?>
<a href="<?= $href ?>" class="stat-metric-card<?= $toneClass ?>" data-stat-card="<?= $id ?>"<?= $title !== '' ? ' title="' . $title . '"' : '' ?>>
<?php else: ?>
<div class="stat-metric-card<?= $toneClass ?>" data-stat-card="<?= $id ?>"<?= $title !== '' ? ' title="' . $title . '"' : '' ?>>
<?php endif; ?>
    <div class="stat-metric-icon">
        <i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i>
    </div>
    <div class="stat-metric-content">
        <div class="<?= $valueClass ?>"<?= $title !== '' ? ' title="' . $title . '"' : '' ?>><?= $formattedValue ?></div>
        <div class="stat-metric-label" data-i18n-key="<?= sanitize($metric->getLabelKey()) ?>"><?= $label ?></div>
    </div>
<?php if ($href !== ''): ?>
</a>
<?php else: ?>
</div>
<?php endif; ?>
