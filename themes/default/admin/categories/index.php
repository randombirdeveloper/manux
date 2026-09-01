<?php

declare(strict_types=1);

use App\Table\TableBuilder;

$subBadgeText = htmlspecialchars(__('admin.modules.categories.subcategory'));
$confirmDeleteText = htmlspecialchars(__('admin.modules.categories.confirm_delete'));
$reorderAjaxUrl = route('admin.categories.reorder_ajax');
$bulkUrl = route('admin.categories.bulk');

$tableBuilder = TableBuilder::create()
    ->enableBulkActions($bulkUrl, [
        'activate' => ['label' => 'Aktif Yap', 'icon' => 'fa-circle-check', 'color' => 'emerald', 'confirm' => false],
        'deactivate' => ['label' => 'Pasif Yap', 'icon' => 'fa-ban', 'color' => 'amber', 'confirm' => false],
        'set_parent' => ['label' => 'Üst Kategori Ata (Parent)', 'icon' => 'fa-sitemap', 'color' => 'indigo', 'confirm' => false],
        'set_roles' => ['label' => 'Erişim İzni Ata (Rol)', 'icon' => 'fa-user-shield', 'color' => 'purple', 'confirm' => false],
        'delete' => ['label' => 'Sil', 'icon' => 'fa-trash', 'color' => 'rose', 'confirm' => true],
    ])
    ->addStatCard(__('admin.modules.categories.title'), count($categories ?? []), 'fa-folder-tree', 'brand')
    ->addStatCard(__('admin.modules.categories.parent'), count(array_filter($categories ?? [], static fn($c) => empty($c->parent_id))), 'fa-folder', 'emerald')
    ->addStatCard(__('admin.modules.categories.subcategory'), count(array_filter($categories ?? [], static fn($c) => !empty($c->parent_id))), 'fa-folder-minus', 'amber')
    ->addColumn('order', 'SIRA', static function($val, $row) {
        $id = (int)$row['id'];
        $upUrl = route('admin.categories.move_up', ['id' => $id]);
        $downUrl = route('admin.categories.move_down', ['id' => $id]);
        $csrfToken = csrf_field();

        return "<div class='flex items-center gap-1.5' data-sort-id='{$id}'>
            <button type='button' class='p-1 text-dark-muted hover:text-white cursor-grab active:cursor-grabbing transition-colors' data-drag-handle title='Sürükleyerek yer değiştirin'>
                <i class='fa-solid fa-grip-vertical text-sm'></i>
            </button>
            <span class='font-mono text-[11px] font-bold text-dark-muted px-1.5 py-0.5 bg-dark-bg rounded border border-dark-border data-order-badge'>#{$val}</span>
            <div class='flex flex-col gap-0.5 ml-1 opacity-60 hover:opacity-100 transition-opacity'>
                <form action='{$upUrl}' method='POST' class='inline m-0 p-0'>{$csrfToken}
                    <button type='submit' title='Yukarı Taşı' class='px-1.5 py-0.5 text-[9px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                        <i class='fa-solid fa-chevron-up'></i>
                    </button>
                </form>
                <form action='{$downUrl}' method='POST' class='inline m-0 p-0'>{$csrfToken}
                    <button type='submit' title='Aşağı Taşı' class='px-1.5 py-0.5 text-[9px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                        <i class='fa-solid fa-chevron-down'></i>
                    </button>
                </form>
            </div>
        </div>";
    }, 'left')
    ->addColumn('icon', __('admin.modules.categories.icon_emoji'), static function($val) {
        $iconStr = (string)$val;
        if (str_starts_with($iconStr, 'fa-') || str_contains($iconStr, 'fa-')) {
            return "<span class='w-8 h-8 rounded-xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-400 text-sm shadow-sm'><i class='fa-solid " . htmlspecialchars($iconStr) . "'></i></span>";
        }
        return "<span class='text-xl'>" . htmlspecialchars($iconStr) . "</span>";
    }, 'center')
    ->addColumn('name', __('admin.modules.categories.name'), static function($val, $row) {
        $depth = (int)($row['depth'] ?? 0);
        $indentPx = $depth * 28;
        $indentStyle = $indentPx > 0 ? "style='padding-left: {$indentPx}px;'" : "";
        $connector = $depth > 0 ? "<span class='text-brand-500 font-mono mr-2 opacity-70'>└──</span>" : "";
        $depthBadge = $depth > 0 
            ? "<span class='px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30 ml-2 font-sans'>Alt Kategori</span>" 
            : "<span class='px-2 py-0.5 rounded-md text-[10px] font-semibold bg-brand-500/15 text-brand-400 border border-brand-500/30 ml-2 font-sans'>Ana Kategori</span>";
        $nameClass = $depth === 0 ? "text-white font-extrabold text-sm" : "text-slate-200 font-semibold text-sm";
        
        return "<div class='flex items-center tree-node-cell py-0.5' {$indentStyle}>
            {$connector}
            <span class='{$nameClass}'>" . htmlspecialchars((string)$val) . "</span>
            {$depthBadge}
        </div>";
    })
    ->addColumn('parent_id', 'ÜST KATEGORİ (HİYERARŞİ)', static function($val, $row) use ($categories) {
        $catId = (int)$row['id'];
        $currentParentId = (int)($val ?? 0);

        $optionsHtml = "<option value='0'" . ($currentParentId === 0 ? " selected" : "") . ">-- Ana Kategori (Yok) --</option>";
        foreach ($categories ?? [] as $c) {
            $cId = (int)$c->id;
            if ($cId === $catId) {
                continue;
            }
            $selectedStr = ($currentParentId === $cId) ? " selected" : "";
            $optionsHtml .= "<option value='{$cId}'{$selectedStr} data-icon='fa-folder'>" . htmlspecialchars($c->name) . "</option>";
        }

        return "<div class='w-44 max-w-[180px] min-w-0 table-inline-select'>
            <select name='inline_parent_id_{$catId}' data-searchable='true' class='w-full bg-dark-bg border border-dark-border/60 rounded-xl px-3 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors' data-inline-parent-select data-cat-id='{$catId}'>
                {$optionsHtml}
            </select>
        </div>";
    })
    ->addColumn('roles', 'ERİŞİM İZNİ', static function($val, $row) {
        $roles = (array)($row['roles'] ?? []);
        $accType = (string)($row['access_type'] ?? 'whitelist');

        if (empty($roles)) {
            return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 inline-flex items-center gap-1.5'><i class='fa-solid fa-earth-americas'></i>Herkese Açık</span>";
        }

        $isWhitelist = $accType === 'whitelist';
        $prefixBadge = $isWhitelist
            ? "<span class='px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 inline-flex items-center gap-1'><i class='fa-solid fa-circle-check'></i>İzinli</span>"
            : "<span class='px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 inline-flex items-center gap-1'><i class='fa-solid fa-ban'></i>Engelli</span>";

        $html = "<div class='flex items-center gap-1 flex-wrap'>{$prefixBadge}";
        foreach ($roles as $r) {
            $badgeColor = match(strtolower((string)$r)) {
                'admin', 'super_admin' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                'moderator' => 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30',
                'member' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                default => 'bg-dark-bg text-slate-300 border-dark-border',
            };
            $html .= "<span class='px-2 py-0.5 rounded-md text-[10px] font-bold border {$badgeColor}'>" . htmlspecialchars((string)$r) . "</span>";
        }
        $html .= "</div>";
        return $html;
    })
    ->addColumn('layout_type', __('admin.modules.categories.layout_mode'), static function($val) {
        $isCompact = ($val === 'compact');
        $badgeColor = $isCompact ? 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30' : 'bg-brand-600/15 text-brand-400 border-brand-500/30';
        $label = $isCompact 
            ? __('admin.modules.categories.compact_card')
            : __('admin.modules.categories.large_card');
        return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border {$badgeColor}'>" . htmlspecialchars($label) . "</span>";
    })
    ->addColumn('is_active', 'DURUM', static function($val) {
        if (!empty($val)) {
            return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5 w-fit'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse'></span>Aktif</span>";
        }
        return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 flex items-center gap-1.5 w-fit'><span class='w-1.5 h-1.5 rounded-full bg-rose-400'></span>Pasif</span>";
    })
    ->addColumn('actions', __('admin.common.actions'), static function($val, $row) use ($confirmDeleteText) {
        $editRoute = route('admin.categories.edit', ['id' => $row['id']]);
        $delRoute = route('admin.categories.delete', ['id' => $row['id']]);
        $editLabel = htmlspecialchars(__('admin.common.edit'));
        $delLabel = htmlspecialchars(__('admin.common.delete'));
        $childCount = (int)($row['child_count'] ?? 0);

        if ($childCount > 0) {
            return "<div class='flex items-center justify-end gap-2'>
                <a href='{$editRoute}' class='bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold px-3 py-1.5 rounded-xl transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                    <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                    <span>{$editLabel}</span>
                </a>
                <button type='button' data-category-delete-modal data-cat-id='{$row['id']}' data-cat-name='" . htmlspecialchars((string)$row['name']) . "' data-child-count='{$childCount}' data-del-url='{$delRoute}' class='bg-rose-600/15 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-bold px-3 py-1.5 rounded-xl border border-rose-600/30 transition-all cursor-pointer'>{$delLabel}</button>
            </div>";
        }

        return "<div class='flex items-center justify-end gap-2'>
            <a href='{$editRoute}' class='bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold px-3 py-1.5 rounded-xl transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                <span>{$editLabel}</span>
            </a>
            <form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDeleteText}' " . confirmation_dataset($delRoute, 'DELETE') . ">
                <button type='submit' class='bg-rose-600/15 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-bold px-3 py-1.5 rounded-xl border border-rose-600/30 transition-all cursor-pointer'>{$delLabel}</button>
            </form>
        </div>";
    }, 'right');

if (!empty($treeList)) {
    $childCountMap = [];
    foreach ($treeList as $c) {
        if (!empty($c->parent_id)) {
            $p = (int)$c->parent_id;
            $childCountMap[$p] = ($childCountMap[$p] ?? 0) + 1;
        }
    }

    foreach ($treeList as $idx => $cat) {
        $catId = (int)$cat->id;
        $tableBuilder->addRow([
            'id' => $catId,
            'order' => $cat->order_position ?: ($idx + 1),
            'icon' => $cat->icon ?? 'fa-folder',
            'name' => $cat->name,
            'description' => $cat->description,
            'layout_type' => $cat->layout_type ?? 'large',
            'depth' => $cat->depth ?? 0,
            'parent_id' => $cat->parent_id ?? 0,
            'child_count' => $childCountMap[$catId] ?? 0,
            'is_active' => $cat->is_active ?? true,
            'access_type' => $cat->access_type ?? 'whitelist',
            'roles' => $roleAccessMap[$catId] ?? [],
        ]);
    }
}
?>

<div class="space-y-6 max-w-7xl mx-auto" data-sortable-container data-reorder-url="<?= htmlspecialchars($reorderAjaxUrl, ENT_QUOTES, 'UTF-8') ?>">
    <!-- HEADER CARD -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-dark-surface border border-dark-border/60 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30 shrink-0">
                <i class="fa-solid fa-folder-tree"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-white tracking-tight m-0 flex items-center gap-2">
                    <span><?= htmlspecialchars(__('admin.modules.categories.title'), ENT_QUOTES, 'UTF-8') ?></span>
                </h1>
                <p class="text-xs text-dark-muted m-0 mt-1">Sürükle-bırak sıralaması, hiyerarşi eşleştirme ve erişim izinleri yönetimi</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="<?= route('admin.categories.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl flex items-center gap-2 transition-all shadow-md shadow-brand-600/30 no-underline">
                <i class="fa-solid fa-plus"></i>
                <span><?= htmlspecialchars(__('admin.common.create'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <!-- HİYERARŞİ REHBERİ İPUCU KARTI -->
    <div class="bg-dark-surface/60 border border-dark-border/60 rounded-2xl p-4 flex items-center gap-3 text-xs text-dark-muted shadow-inner">
        <div class="w-8 h-8 rounded-xl bg-brand-500/10 text-brand-400 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-lightbulb"></i>
        </div>
        <div class="space-y-0.5">
            <span class="font-bold text-dark-text block">Kullanım İpucu:</span>
            <span>Ana kategorileri sürüklediğinizde alt kategorileri ile birlikte taşınır. Alt kategoriler kendi grubu içinde sıralanabilir. Üst kategoriyi değiştirmek için tablodaki <strong>Üst Kategori</strong> menüsünü kullanabilirsiniz.</span>
        </div>
    </div>

    <div>
        <?= $tableBuilder->render() ?>
    </div>
</div>

<!-- Category Tree Options Template for Bulk Set Parent -->
<template id="categoryTreeOptionsTemplate">
    <option value="0">--- Ana Kategori Yap (Root) ---</option>
    <?php if (!empty($categories)): ?>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c->id ?>"><?= htmlspecialchars($c->name) ?></option>
        <?php endforeach; ?>
    <?php endif; ?>
</template>
