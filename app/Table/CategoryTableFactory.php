<?php

declare(strict_types=1);

namespace App\Table;

use App\I18n\Translator;

final class CategoryTableFactory
{
    public function __construct(
        private readonly Translator $translator
    ) {}

    public function createTable(array $categories, array $treeList, array $roleAccessMap): TableBuilder
    {
        $subBadgeText = htmlspecialchars($this->translator->trans('admin.modules.categories.subcategory'));
        $confirmDeleteText = htmlspecialchars($this->translator->trans('admin.modules.categories.confirm_delete'));
        $bulkUrl = route('admin.categories.bulk');
        $dragLabel = htmlspecialchars($this->translator->trans('admin.modules.categories.drag_reorder'));
        $moveUpLabel = htmlspecialchars($this->translator->trans('admin.modules.social.move_up'));
        $moveDownLabel = htmlspecialchars($this->translator->trans('admin.modules.social.move_down'));
        $mainCategoryLabel = htmlspecialchars($this->translator->trans('admin.modules.categories.main_category'));
        $publicAccessLabel = htmlspecialchars($this->translator->trans('admin.modules.categories.public_access'));
        $allowedLabel = htmlspecialchars($this->translator->trans('admin.modules.categories.allowed'));
        $blockedLabel = htmlspecialchars($this->translator->trans('admin.modules.categories.blocked'));
        $activeLabel = htmlspecialchars($this->translator->trans('admin.common.active'));
        $inactiveLabel = htmlspecialchars($this->translator->trans('admin.common.inactive'));
        $popularBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.categories.status_popular'));

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions($bulkUrl, [
                'activate' => ['label' => $this->translator->trans('admin.common.activate'), 'icon' => 'fa-circle-check', 'color' => 'emerald', 'confirm' => false],
                'deactivate' => ['label' => $this->translator->trans('admin.common.deactivate'), 'icon' => 'fa-ban', 'color' => 'amber', 'confirm' => false],
                'set_parent' => ['label' => $this->translator->trans('admin.modules.categories.bulk_set_parent'), 'icon' => 'fa-sitemap', 'color' => 'indigo', 'confirm' => false],
                'set_roles' => ['label' => $this->translator->trans('admin.modules.categories.bulk_set_roles'), 'icon' => 'fa-user-shield', 'color' => 'purple', 'confirm' => false],
                'delete' => ['label' => $this->translator->trans('admin.common.delete'), 'icon' => 'fa-trash', 'color' => 'rose', 'confirm' => true],
            ])
            ->addStatCard($this->translator->trans('admin.modules.categories.title'), count($categories), 'fa-folder-tree', 'brand')
            ->addStatCard($this->translator->trans('admin.modules.categories.parent'), count(array_filter($categories, static fn($c) => empty($c->parent_id))), 'fa-folder', 'emerald')
            ->addStatCard($this->translator->trans('admin.modules.categories.subcategory'), count(array_filter($categories, static fn($c) => !empty($c->parent_id))), 'fa-folder-minus', 'amber')
            ->addColumn('order', $this->translator->trans('admin.modules.categories.order'), static function($val, $row) use ($dragLabel, $moveUpLabel, $moveDownLabel) {
                $id = (int)$row['id'];
                $upUrl = route('admin.categories.move_up', ['id' => $id]);
                $downUrl = route('admin.categories.move_down', ['id' => $id]);
                $csrfToken = csrf_field();

                return "<div class='flex items-center gap-1.5' data-sort-id='{$id}'>
                    <button type='button' class='p-1 text-dark-muted hover:text-white cursor-grab active:cursor-grabbing transition-colors' data-drag-handle title='{$dragLabel}' aria-label='{$dragLabel}'>
                        <i class='fa-solid fa-grip-vertical text-sm'></i>
                    </button>
                    <span class='font-mono text-[11px] font-bold text-dark-muted px-1.5 py-0.5 bg-dark-bg rounded border border-dark-border data-order-badge'>#{$val}</span>
                    <div class='flex flex-col gap-0.5 ml-1 opacity-60 hover:opacity-100 transition-opacity'>
                        <form action='{$upUrl}' method='POST' class='inline m-0 p-0'>{$csrfToken}
                            <button type='submit' title='{$moveUpLabel}' aria-label='{$moveUpLabel}' class='px-1.5 py-0.5 text-[9px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                                <i class='fa-solid fa-chevron-up'></i>
                            </button>
                        </form>
                        <form action='{$downUrl}' method='POST' class='inline m-0 p-0'>{$csrfToken}
                            <button type='submit' title='{$moveDownLabel}' aria-label='{$moveDownLabel}' class='px-1.5 py-0.5 text-[9px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                                <i class='fa-solid fa-chevron-down'></i>
                            </button>
                        </form>
                    </div>
                </div>";
            }, 'left')
            ->addColumn('icon', $this->translator->trans('admin.modules.categories.icon_emoji'), static function($val) {
                $iconStr = (string)$val;
                if (is_fa_icon($iconStr) || str_starts_with($iconStr, 'fa-') || str_contains($iconStr, 'fa-')) {
                    $normalized = normalize_fa_icon($iconStr, 'fa-folder');
                    return "<span class='w-8 h-8 rounded-xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-400 text-sm shadow-sm'><i class='" . htmlspecialchars($normalized) . "'></i></span>";
                }
                return "<span class='text-xl'>" . htmlspecialchars($iconStr) . "</span>";
            }, 'center')
            ->addColumn('name', $this->translator->trans('admin.modules.categories.name'), static function($val, $row) use ($subBadgeText, $mainCategoryLabel, $popularBadgeLabel) {
                $depth = (int)($row['depth'] ?? 0);
                $depthClass = 'category-depth-' . min(8, max(0, $depth));
                $connector = $depth > 0 ? "<span class='text-brand-500 font-mono mr-2 opacity-70'>└──</span>" : "";
                $depthBadge = $depth > 0 
                    ? "<span class='px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30 ml-2 font-sans'>{$subBadgeText}</span>" 
                    : "<span class='px-2 py-0.5 rounded-md text-[10px] font-semibold bg-brand-500/15 text-brand-400 border border-brand-500/30 ml-2 font-sans'>{$mainCategoryLabel}</span>";
                $popularBadge = !empty($row['is_popular']) 
                    ? "<span class='px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 ml-2 font-sans inline-flex items-center gap-1'><i class='fa-solid fa-fire text-[9px]'></i>{$popularBadgeLabel}</span>" 
                    : "";
                $nameClass = $depth === 0 ? "text-white font-extrabold text-sm" : "text-slate-200 font-semibold text-sm";
                
                return "<div class='flex items-center tree-node-cell py-0.5 {$depthClass}'>
                    {$connector}
                    <span class='{$nameClass}'>" . htmlspecialchars((string)$val) . "</span>
                    {$depthBadge}
                    {$popularBadge}
                </div>";
            })
            ->addColumn('parent_id', $this->translator->trans('admin.modules.categories.parent_hierarchy'), static function($val, $row) use ($categories, $mainCategoryLabel) {
                $catId = (int)$row['id'];
                $currentParentId = (int)($val ?? 0);

                $optionsHtml = "<option value='0'" . ($currentParentId === 0 ? " selected" : "") . ">{$mainCategoryLabel}</option>";
                foreach ($categories as $c) {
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
            ->addColumn('roles', $this->translator->trans('admin.modules.categories.access_permission'), static function($val, $row) use ($publicAccessLabel, $allowedLabel, $blockedLabel) {
                $roles = (array)($row['roles'] ?? []);
                $accType = (string)($row['access_type'] ?? 'whitelist');

                if (empty($roles)) {
                    return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 inline-flex items-center gap-1.5'><i class='fa-solid fa-earth-americas'></i>{$publicAccessLabel}</span>";
                }

                $isWhitelist = $accType === 'whitelist';
                $prefixBadge = $isWhitelist
                    ? "<span class='px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 inline-flex items-center gap-1'><i class='fa-solid fa-circle-check'></i>{$allowedLabel}</span>"
                    : "<span class='px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 inline-flex items-center gap-1'><i class='fa-solid fa-ban'></i>{$blockedLabel}</span>";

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
            ->addColumn('layout_type', $this->translator->trans('admin.modules.categories.layout_mode'), function($val) {
                $isCompact = ($val === 'compact');
                $badgeColor = $isCompact ? 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30' : 'bg-brand-600/15 text-brand-400 border-brand-500/30';
                $label = $isCompact 
                    ? $this->translator->trans('admin.modules.categories.compact_card')
                    : $this->translator->trans('admin.modules.categories.large_card');
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border {$badgeColor}'>" . htmlspecialchars($label) . "</span>";
            })
            ->addColumn('is_active', $this->translator->trans('admin.common.status'), static function($val) use ($activeLabel, $inactiveLabel) {
                if (!empty($val)) {
                    return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5 w-fit'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse'></span>{$activeLabel}</span>";
                }
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 flex items-center gap-1.5 w-fit'><span class='w-1.5 h-1.5 rounded-full bg-rose-400'></span>{$inactiveLabel}</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), static function($val, $row) use ($confirmDeleteText) {
                $editRoute = route('admin.categories.edit', ['id' => $row['id']]);
                $delRoute = route('admin.categories.delete', ['id' => $row['id']]);
                $editLabel = htmlspecialchars(__('admin.common.edit'));
                $delLabel = htmlspecialchars(__('admin.common.delete'));
                $childCount = (int)($row['child_count'] ?? 0);
                $csrfToken = csrf_field();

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
                        {$csrfToken}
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
                    'description' => $cat->description ?? '',
                    'layout_type' => $cat->layout_type ?? 'large',
                    'depth' => $cat->depth ?? 0,
                    'parent_id' => $cat->parent_id ?? 0,
                    'child_count' => $childCountMap[$catId] ?? 0,
                    'is_active' => $cat->is_active ?? true,
                    'is_popular' => (bool)($cat->is_popular ?? false),
                    'access_type' => $cat->access_type ?? 'whitelist',
                    'roles' => $roleAccessMap[$catId] ?? [],
                ]);
            }
        }

        return $tableBuilder;
    }
}
