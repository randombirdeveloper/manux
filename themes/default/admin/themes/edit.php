<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$themeForm = FormBuilder::create(route('admin.themes.update', ['id' => urlencode($themeId)]), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->color('primary_color', [
        'label' => __('admin.modules.themes.primary_color'),
        'value' => '#6366f1',
    ])
    ->select('dark_mode_preset', [
        'slate' => 'Dark Slate',
        'zinc' => 'Deep Zinc',
        'midnight' => 'Midnight Blue',
        'oled' => 'Pure OLED Black',
    ], [
        'label' => __('admin.modules.themes.dark_mode_preset'),
        'value' => 'slate',
    ]);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-paint-roller text-brand-600"></i>
                <span><?= htmlspecialchars($pageTitle) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.themes') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6">
        <?= $themeForm->render() ?>
    </div>
</div>
