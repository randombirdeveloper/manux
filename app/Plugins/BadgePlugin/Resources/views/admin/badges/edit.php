<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$updateUrl = route('admin.badges.update', ['id' => $badge->id]);
$badgeForm = FormBuilder::create($updateUrl, 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('name', [
        'label' => __('admin.modules.badges.name'),
        'value' => $badge->name,
        'required' => true,
        'icon' => 'fa-award',
    ])
    ->textarea('description', [
        'label' => __('admin.modules.badges.description'),
        'value' => $badge->description ?? '',
        'rows' => 3,
    ])
    ->number('min_reputation', [
        'label' => __('admin.modules.badges.min_reputation'),
        'value' => $badge->min_reputation ?? 0,
        'icon' => 'fa-star',
    ])
    ->toggle('is_active', [
        'label' => __('admin.common.active'),
        'checked' => !empty($badge->is_active),
    ]);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-award text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.badges.edit_badge'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($badge->name) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.badges') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6">
        <?= $badgeForm->render() ?>
    </div>
</div>
