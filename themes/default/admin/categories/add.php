<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$parentOptions = ['' => '-- ' . __('admin.modules.categories.parent') . ' --'];
if (!empty($categories)) {
    foreach ($categories as $c) {
        $parentOptions[$c->id] = $c->name;
    }
}

$catForm = FormBuilder::create(route('admin.categories.store'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('name', [
        'label' => __('admin.modules.categories.name'),
        'placeholder' => __('admin.modules.categories.name_placeholder'),
        'required' => true,
        'icon' => 'fa-folder',
    ])
    ->text('slug', [
        'label' => __('admin.modules.categories.slug'),
        'placeholder' => __('admin.modules.categories.slug_placeholder'),
        'icon' => 'fa-link',
    ])
    ->textarea('description', [
        'label' => __('admin.modules.categories.description'),
        'placeholder' => __('admin.modules.categories.description_placeholder'),
        'rows' => 3,
    ])
    ->select('parent_id', $parentOptions, [
        'label' => __('admin.modules.categories.parent'),
        'icon' => 'fa-sitemap',
        'searchable' => true,
    ])
    ->text('icon', [
        'label' => __('admin.modules.categories.icon_emoji'),
        'value' => 'fa-folder',
        'icon' => 'fa-icons',
    ])
    ->select('layout_type', [
        'large' => __('admin.modules.categories.large_card'),
        'compact' => __('admin.modules.categories.compact_card'),
    ], [
        'label' => __('admin.modules.categories.layout_mode'),
        'icon' => 'fa-table-cells-large',
    ])
    ->number('order_position', [
        'label' => __('admin.modules.categories.order'),
        'value' => 0,
        'icon' => 'fa-arrow-down-1-9',
    ])
    ->toggle('is_active', [
        'label' => __('admin.common.active'),
        'checked' => true,
    ]);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-folder-plus text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.categories.new_category'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.categories') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6">
        <?= $catForm->render() ?>
    </div>
</div>
