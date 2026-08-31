<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$langForm = FormBuilder::create(route('admin.languages.store'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('code', [
        'label' => __('admin.modules.languages.code'),
        'placeholder' => 'fr, es, it...',
        'required' => true,
        'icon' => 'fa-language',
    ])
    ->text('name', [
        'label' => __('admin.modules.languages.name'),
        'placeholder' => 'Français, Español...',
        'required' => true,
        'icon' => 'fa-font',
    ])
    ->text('country', [
        'label' => __('admin.common.flag'),
        'placeholder' => 'fr, es, it...',
        'required' => true,
        'icon' => 'fa-flag',
    ]);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-language text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.languages.add_language'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.languages') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6">
        <?= $langForm->render() ?>
    </div>
</div>
