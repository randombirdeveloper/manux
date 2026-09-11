<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$form = FormBuilder::create(route('admin.builder.layouts.save'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('slug', [
        'label' => __('builder.page_slug'),
        'value' => $slug ?? 'home',
        'required' => true,
        'icon' => 'fa-file-code',
    ])
    ->textarea('layout_json', [
        'label' => __('builder.layout_schema_json'),
        'value' => $layoutJson ?? "{\n  \"components\": []\n}",
        'required' => true,
        'rows' => 8,
    ]);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-pen-to-square text-brand-600"></i>
                <span><?= htmlspecialchars(__('builder.title'), ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars(__('admin.common.edit'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div>
            <a href="<?= route('admin.builder') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $form->render() ?>
    </div>
</div>
