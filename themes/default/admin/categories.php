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
        'placeholder' => 'e.g. PHP Architecture',
        'required' => true,
        'icon' => 'fa-folder',
    ])
    ->text('slug', [
        'label' => __('admin.modules.categories.slug'),
        'placeholder' => 'php-architecture',
        'icon' => 'fa-link',
    ])
    ->textarea('description', [
        'label' => __('admin.common.status'),
        'placeholder' => 'Category summary...',
        'rows' => 2,
    ])
    ->select('parent_id', $parentOptions, [
        'label' => __('admin.modules.categories.parent'),
        'icon' => 'fa-sitemap',
        'searchable' => true,
    ])
    ->text('icon', [
        'label' => 'Icon / Emoji',
        'value' => '📁',
        'icon' => 'fa-icons',
    ])
    ->select('layout_type', [
        'large' => 'Large Category Card',
        'compact' => 'Compact / Small Category',
    ], [
        'label' => 'Layout Mode',
        'icon' => 'fa-table-cells-large',
    ])
    ->number('order_position', [
        'label' => __('admin.modules.categories.order'),
        'value' => 0,
        'icon' => 'fa-arrow-down-1-9',
    ]);

// Build Table Rows for TableBuilder
$tableBuilder = TableBuilder::create()
    ->addColumn('icon', 'Icon', function($val) {
        return "<span class='text-xl'>" . htmlspecialchars((string)$val) . "</span>";
    }, 'center')
    ->addColumn('name', __('admin.modules.categories.name'), function($val, $row) {
        $prefix = !empty($row['is_sub']) ? "<span class='text-brand-500 mr-1'>└──</span>" : "";
        $subBadge = !empty($row['is_sub']) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-dark-elevated text-dark-muted ml-2'>Subcategory</span>" : "<span class='px-2 py-0.5 rounded text-[10px] bg-dark-bg text-dark-muted border border-dark-border ml-2 font-mono'>ID: {$row['id']}</span>";
        return "{$prefix}<span class='text-white font-bold text-sm'>" . htmlspecialchars((string)$val) . "</span>{$subBadge}";
    })
    ->addColumn('description', 'Description', function($val) {
        return "<span class='text-dark-muted'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
    })
    ->addColumn('layout_type', 'Layout', function($val) {
        $badgeColor = $val === 'compact' ? 'bg-cyan-500/15 text-cyan-400' : 'bg-brand-600/15 text-brand-500';
        return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {$badgeColor}'>" . htmlspecialchars((string)($val ?: 'large')) . "</span>";
    })
    ->addColumn('actions', __('admin.common.actions'), function($val, $row) {
        $delRoute = route('admin.categories.delete', ['id' => $row['id']]);
        $delLabel = htmlspecialchars(__('admin.common.delete'));
        return "<form action='{$delRoute}' method='POST' class='inline' onsubmit=\"return confirm('Delete category?');\">
            <button type='submit' class='bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-semibold px-3 py-1.5 rounded-lg border border-rose-600/30 transition-all'>{$delLabel}</button>
        </form>";
    }, 'right');

if (!empty($categoryTree)) {
    foreach ($categoryTree as $treeNode) {
        $cat = $treeNode['category'];
        $tableBuilder->addRow([
            'id' => $cat->id,
            'icon' => $cat->icon ?? '📁',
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
            <p class="text-xs text-dark-muted m-0 mt-1">Manage parent-child category tree, left side icons, descriptions, and layout modes.</p>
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
