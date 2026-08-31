<?php

declare(strict_types=1);

use App\Table\TableBuilder;

$subBadgeText = htmlspecialchars(__('admin.modules.categories.subcategory'));
$confirmDeleteText = htmlspecialchars(__('admin.modules.categories.confirm_delete'));

$tableBuilder = TableBuilder::create()
    ->addStatCard(__('admin.modules.categories.title'), count($categories ?? []), 'fa-folder-tree', 'brand')
    ->addStatCard(__('admin.modules.categories.parent'), count($categoryTree ?? []), 'fa-folder', 'emerald')
    ->addStatCard(__('admin.modules.categories.subcategory'), count($categories ?? []) - count($categoryTree ?? []), 'fa-folder-minus', 'amber')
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
        $editRoute = route('admin.categories.edit', ['id' => $row['id']]);
        $delRoute = route('admin.categories.delete', ['id' => $row['id']]);
        $editLabel = htmlspecialchars(__('admin.common.edit'));
        $delLabel = htmlspecialchars(__('admin.common.delete'));
        return "<div class='flex items-center justify-end gap-2'>
            <a href='{$editRoute}' class='bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                <span>{$editLabel}</span>
            </a>
            <form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDeleteText}' " . confirmation_dataset($delRoute, 'DELETE') . ">
                <button type='submit' class='bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-semibold px-3 py-1.5 rounded-lg border border-rose-600/30 transition-all'>{$delLabel}</button>
            </form>
        </div>";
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
                    'icon' => $child->icon ?? 'fa-folder',
                    'name' => $child->name,
                    'description' => $child->description,
                    'layout_type' => $child->layout_type ?? 'large',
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
                <span><?= htmlspecialchars(__('admin.modules.categories.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.categories.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="<?= route('admin.categories.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full flex items-center gap-2 transition-all">
            <i class="fa-solid fa-plus"></i>
            <span><?= htmlspecialchars(__('admin.common.create'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div>
        <?= $tableBuilder->render() ?>
    </div>
</div>
