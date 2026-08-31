<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$parentOptions = ['' => '-- ' . __('admin.modules.categories.parent') . ' --'];
if (!empty($categories)) {
    foreach ($categories as $c) {
        if ($c->id !== $category->id) {
            $parentOptions[$c->id] = $c->name;
        }
    }
}

$updateUrl = route('admin.categories.update', ['id' => $category->id]);
$catForm = FormBuilder::create($updateUrl, 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('name', [
        'label' => __('admin.modules.categories.name'),
        'value' => $category->name,
        'required' => true,
        'icon' => 'fa-folder',
    ])
    ->text('slug', [
        'label' => __('admin.modules.categories.slug'),
        'value' => $category->slug,
        'icon' => 'fa-link',
    ])
    ->textarea('description', [
        'label' => __('admin.modules.categories.description'),
        'value' => $category->description ?? '',
        'rows' => 3,
    ])
    ->select('parent_id', $parentOptions, [
        'label' => __('admin.modules.categories.parent'),
        'value' => (string)($category->parent_id ?? ''),
        'icon' => 'fa-sitemap',
        'searchable' => true,
    ])
    ->text('icon', [
        'label' => __('admin.modules.categories.icon_emoji'),
        'value' => $category->icon ?? 'fa-folder',
        'icon' => 'fa-icons',
    ])
    ->select('layout_type', [
        'large' => __('admin.modules.categories.large_card'),
        'compact' => __('admin.modules.categories.compact_card'),
    ], [
        'label' => __('admin.modules.categories.layout_mode'),
        'value' => $category->layout_type ?? 'large',
        'icon' => 'fa-table-cells-large',
    ])
    ->number('order_position', [
        'label' => __('admin.modules.categories.order'),
        'value' => $category->order_position ?? 0,
        'icon' => 'fa-arrow-down-1-9',
    ])
    ->toggle('is_active', [
        'label' => __('admin.common.active'),
        'checked' => !empty($category->is_active),
    ]);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-folder-pen text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.categories.edit_category'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($category->name) ?></span>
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
