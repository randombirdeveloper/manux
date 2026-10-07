<?php

declare(strict_types=1);

use App\View\ViewModels\Common\StateViewModel;

$model = isset($stateModel) && $stateModel instanceof StateViewModel ? $stateModel : null;
$empty = $empty ?? [];

$currentState = $model !== null ? $model->state : (string)($empty['state'] ?? StateViewModel::STATE_EMPTY);
$icon = sanitize($model !== null ? $model->icon : (string)($empty['icon'] ?? 'inbox'));
$title = sanitize($model !== null && $model->titleKey !== ''
    ? (string)__($model->titleKey, $model->translationParams)
    : (string)($empty['title'] ?? ''));
$description = sanitize($model !== null && $model->descriptionKey !== ''
    ? (string)__($model->descriptionKey, $model->translationParams)
    : (string)($empty['description'] ?? ''));
$actionUrl = sanitize($model !== null ? $model->actionUrl : (string)($empty['actionUrl'] ?? ''));
$actionLabel = sanitize($model !== null && $model->actionLabelKey !== ''
    ? (string)__($model->actionLabelKey, $model->translationParams)
    : (string)($empty['actionLabel'] ?? ''));
$variant = sanitize($model !== null ? $model->variant : (string)($empty['variant'] ?? 'neutral'));

$variantClass = match ($variant) {
    'danger' => 'border-rose-500/30 bg-rose-500/5 text-rose-300',
    'warning' => 'border-amber-500/30 bg-amber-500/5 text-amber-300',
    'success' => 'border-emerald-500/30 bg-emerald-500/5 text-emerald-300',
    default => 'border-dashed border-border bg-surface/50 text-muted'
};

$iconBgClass = match ($variant) {
    'danger' => 'bg-rose-500/15 text-rose-400',
    'warning' => 'bg-amber-500/15 text-amber-400',
    'success' => 'bg-emerald-500/15 text-emerald-400',
    default => 'bg-primary/10 text-primary'
};
?>
<div class="empty-state-card flex flex-col items-center justify-center p-8 text-center rounded-2xl border <?= $variantClass ?> my-4" data-component="empty-state" data-state="<?= $currentState ?>" role="<?= $currentState === StateViewModel::STATE_ERROR ? 'alert' : 'status' ?>" aria-live="polite">
    <div class="empty-state-icon w-12 h-12 rounded-full <?= $iconBgClass ?> flex items-center justify-center text-xl mb-3" aria-hidden="true">
        <i class="fa-solid fa-<?= $icon ?>"></i>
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
