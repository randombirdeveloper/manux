<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$updateUrl = route('admin.tags.update', ['id' => $tag->id]);
$tagForm = FormBuilder::create($updateUrl, 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('name', [
        'label' => __('admin.modules.tags.name'),
        'value' => $tag->name,
        'required' => true,
        'icon' => 'fa-tag',
    ])
    ->color('color', [
        'label' => __('admin.modules.tags.color'),
        'value' => $tag->color ?? '#3b82f6',
    ])
    ->toggle('is_active', [
        'label' => __('admin.common.active'),
        'checked' => !empty($tag->is_active),
    ]);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-tag text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.tags.edit_tag'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($tag->name) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.tags') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6">
        <?= $tagForm->render() ?>
    </div>
</div>
