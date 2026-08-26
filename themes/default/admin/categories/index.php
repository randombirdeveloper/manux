<?php
use App\Form\FormBuilder;
use App\Table\TableBuilder;

// Build Parent Category Options
$parentOptions = ['' => '-- ' . __('admin.modules.categories.parent') . ' --'];
if (!empty($categories)) {
    foreach ($categories as $c) {
        $parentOptions[$c->id] = $c->name;
    }
}

// Build Category Form via FormBuilder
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
        'rows' => 2,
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
    ]);

// Build Table Rows for TableBuilder
$subBadgeText = htmlspecialchars(__('admin.modules.categories.subcategory'));
$confirmDeleteText = htmlspecialchars(__('admin.modules.categories.confirm_delete'));

$tableBuilder = TableBuilder::create()
    ->addColumn('icon', __('admin.modules.categories.icon_emoji'), function($val) {
        $iconStr = (string)$val;
        if (str_starts_with($iconStr, 'fa-') || str_contains($iconStr, 'fa-')) {
            return "<span class='text-brand-400 text-base'><i class='fa-solid " . htmlspecialchars($iconStr) . "'></i></span>";
        }
        return "<span class='text-xl'>" . htmlspecialchars($iconStr) . "</span>";
    }, 'center')
    ->addColumn('name', __('admin.modules.categories.name'), function($val, $row) use ($subBadgeText) {
        $prefix = !empty($row['is_sub']) ? "<span class='text-brand-500 mr-1'>└──</span>" : "";
        $subBadge = !empty($row['is_sub']) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-dark-elevated text-dark-muted ml-2'>{$subBadgeText}</span>" : "<span class='px-2 py-0.5 rounded text-[10px] bg-dark-bg text-dark-muted border border-dark-border ml-2 font-mono'>ID: {$row['id']}</span>";
        return "{$prefix}<span class='text-white font-bold text-sm'>" . htmlspecialchars((string)$val) . "</span>{$subBadge}";
    })
    ->addColumn('description', __('admin.modules.categories.description'), function($val) {
        return "<span class='text-dark-muted'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
    })
    ->addColumn('layout_type', __('admin.modules.categories.layout_mode'), function($val) {
        $badgeColor = $val === 'compact' ? 'bg-cyan-500/15 text-cyan-400' : 'bg-brand-600/15 text-brand-500';
        return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {$badgeColor}'>" . htmlspecialchars((string)($val ?: 'large')) . "</span>";
    })
    ->addColumn('actions', __('admin.common.actions'), function($val, $row) use ($confirmDeleteText) {
        $delRoute = route('admin.categories.delete', ['id' => $row['id']]);
        $delLabel = htmlspecialchars(__('admin.common.delete'));
        return "<form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDeleteText}'>
            <button type='submit' class='bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-semibold px-3 py-1.5 rounded-lg border border-rose-600/30 transition-all'>{$delLabel}</button>
        </form>";
    }, 'right');

if (!empty($categoryTree)) {
    foreach ($categoryTree as $treeNode) {
        $cat = $treeNode['category'];
        $tableBuilder->addRow([
            'id' => $cat->id,
            'icon' => $cat->icon ?? 'fa-folder',
            'name' => $cat->name,
            'description' => $cat->description,
            'layout_type' => $cat->layout_type ?? 'large',
            'is_sub' => false,
        ]);
        if (!empty($treeNode['children'])) {
            foreach ($treeNode['children'] as $child) {
                $tableBuilder->addRow([
                    'id' => $child->id,
                    'icon' => $child->icon ?? '🏷️',
                    'name' => $child->name,
                    'description' => $child->description,
                    'layout_type' => $child->layout_type ?? 'compact',
                    'is_sub' => true,
                ]);
            }
        }
    }
}
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-folder-tree text-brand-600"></i>
                <span><?= __('admin.modules.categories.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= __('admin.modules.categories.subtitle') ?></p>
        </div>
        <button type="button" onclick="document.getElementById('createCategoryModal').classList.toggle('hidden')" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full flex items-center gap-2 transition-all">
            <i class="fa-solid fa-plus"></i>
            <span><?= __('admin.common.create') ?></span>
        </button>
    </div>

    <!-- Create Category Form Card via FormBuilder -->
    <div id="createCategoryModal" class="bg-dark-surface border border-dark-border rounded-xl p-6 hidden">
        <h4 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-folder-plus text-brand-600"></i>
            <span><?= __('admin.common.create') ?></span>
        </h4>
        <?= $catForm->render() ?>
    </div>

    <!-- Category Tree View Table via TableBuilder -->
    <div>
        <?= $tableBuilder->render() ?>
    </div>
</div>
