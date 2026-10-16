<?php

declare(strict_types=1);

namespace App\Table;

use App\I18n\Translator;

final class CategoryTableFactory
{
    public function __construct(
        private readonly Translator $translator
    ) {
    }

    public function createTable(array $categories, array $treeList, array $roleAccessMap): TableBuilder
    {
        $confirmDeleteText = sanitize($this->translator->trans('admin.modules.categories.confirm_delete'));
        $bulkUrl = route('admin.categories.bulk');
        $dragLabel = sanitize($this->translator->trans('admin.modules.categories.drag_reorder'));
        $moveUpLabel = sanitize($this->translator->trans('admin.modules.social.move_up'));
        $moveDownLabel = sanitize($this->translator->trans('admin.modules.social.move_down'));
        $mainCategoryLabel = sanitize($this->translator->trans('admin.modules.categories.main_category'));
        $publicAccessLabel = sanitize($this->translator->trans('admin.modules.categories.public_access'));
        $allowedLabel = sanitize($this->translator->trans('admin.modules.categories.allowed'));
        $blockedLabel = sanitize($this->translator->trans('admin.modules.categories.blocked'));
        $activeLabel = sanitize($this->translator->trans('admin.common.active'));
        $inactiveLabel = sanitize($this->translator->trans('admin.common.inactive'));
        $popularBadgeLabel = sanitize($this->translator->trans('admin.modules.categories.status_popular'));
        $showcaseBadgeLabel = sanitize($this->translator->trans('admin.modules.categories.showcase_badge'));
        $showcaseTitleLabel = sanitize($this->translator->trans('admin.modules.categories.showcase_title'));
        $layoutWideLabel = sanitize($this->translator->trans('admin.modules.categories.layout_wide'));
        $layoutCompactLabel = sanitize($this->translator->trans('admin.modules.categories.layout_compact'));
        $layoutWideDesc = sanitize($this->translator->trans('admin.modules.categories.large_card'));
        $layoutCompactDesc = sanitize($this->translator->trans('admin.modules.categories.compact_card'));

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions($bulkUrl, [
                'activate' => ['label' => $this->translator->trans('admin.common.activate'), 'icon' => 'fa-circle-check', 'color' => 'emerald', 'confirm' => false],
                'deactivate' => ['label' => $this->translator->trans('admin.common.deactivate'), 'icon' => 'fa-ban', 'color' => 'amber', 'confirm' => false],
                'set_parent' => ['label' => $this->translator->trans('admin.modules.categories.bulk_set_parent'), 'icon' => 'fa-sitemap', 'color' => 'indigo', 'confirm' => false],
                'set_roles' => ['label' => $this->translator->trans('admin.modules.categories.bulk_set_roles'), 'icon' => 'fa-user-shield', 'color' => 'purple', 'confirm' => false],
                'delete' => ['label' => $this->translator->trans('admin.common.delete'), 'icon' => 'fa-trash', 'color' => 'rose', 'confirm' => true],
            ])
            ->addStatCard($this->translator->trans('admin.modules.categories.title'), count($categories), 'fa-folder-tree', 'brand')
            ->addStatCard($this->translator->trans('admin.modules.categories.parent'), count(array_filter($categories, static fn ($c) => empty($c->parent_id))), 'fa-folder', 'emerald')
            ->addStatCard($this->translator->trans('admin.modules.categories.subcategory'), count(array_filter($categories, static fn ($c) => !empty($c->parent_id))), 'fa-folder-minus', 'amber')
            ->addStatCard($this->translator->trans('admin.modules.categories.showcase_badge'), count(array_filter($categories, static fn ($c) => !empty($c->show_on_homepage))), 'fa-star', 'indigo')
            ->addColumn('order', $this->translator->trans('admin.modules.categories.order'), static function ($val, $row) use ($dragLabel, $moveUpLabel, $moveDownLabel) {
                $id = (int)$row['id'];
                $upUrl = route('admin.categories.move_up', ['id' => $id]);
                $downUrl = route('admin.categories.move_down', ['id' => $id]);
                $csrfToken = csrf_field();

                return "<div class='category-table__order' data-sort-id='{$id}'>
                    <button type='button' class='category-table__drag-handle' data-drag-handle title='{$dragLabel}' aria-label='{$dragLabel}'>
                        <i class='fa-solid fa-grip-vertical'></i>
                    </button>
                    <span class='category-table__order-badge data-order-badge'>#{$val}</span>
                    <div class='category-table__order-stepper'>
                        <form action='{$upUrl}' method='POST' class='inline m-0 p-0'>{$csrfToken}
                            <button type='submit' title='{$moveUpLabel}' aria-label='{$moveUpLabel}' class='category-table__order-btn category-table__order-btn--up'>
                                <i class='fa-solid fa-chevron-up'></i>
                            </button>
                        </form>
                        <form action='{$downUrl}' method='POST' class='inline m-0 p-0'>{$csrfToken}
                            <button type='submit' title='{$moveDownLabel}' aria-label='{$moveDownLabel}' class='category-table__order-btn category-table__order-btn--down'>
                                <i class='fa-solid fa-chevron-down'></i>
                            </button>
                        </form>
                    </div>
                </div>";
            }, 'left')
            ->addColumn('icon', $this->translator->trans('admin.modules.categories.icon_emoji'), static function ($val) {
                $iconStr = (string)$val;
                if (is_fa_icon($iconStr) || str_starts_with($iconStr, 'fa-') || str_contains($iconStr, 'fa-')) {
                    $normalized = normalize_fa_icon($iconStr, 'fa-folder');
                    return "<span class='category-table__icon-badge'><i class='" . sanitize($normalized) . "'></i></span>";
                }
                return "<span class='category-table__emoji-badge text-xl'>" . sanitize($iconStr) . "</span>";
            }, 'center')
            ->addColumn('name', $this->translator->trans('admin.modules.categories.name'), static function ($val, $row) use ($popularBadgeLabel, $showcaseBadgeLabel, $showcaseTitleLabel) {
                $depth = (int)($row['depth'] ?? 0);
                $depthClass = 'category-depth-' . min(8, max(0, $depth));
                $connector = $depth > 0 ? "<span class='category-table__name-connector font-mono' aria-hidden='true'>└──</span>" : "";
                $popularBadge = !empty($row['is_popular'])
                    ? "<span class='category-table__badge-popular'><i class='fa-solid fa-fire'></i><span>{$popularBadgeLabel}</span></span>"
                    : "";
                $showcaseBadge = !empty($row['show_on_homepage'])
                    ? "<span class='category-table__badge-showcase inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[11px] font-medium bg-amber-500/15 text-amber-300 border border-amber-500/30' title='{$showcaseTitleLabel} (#" . (int)($row['homepage_order'] ?? 0) . ")'><i class='fa-solid fa-star text-amber-400'></i><span>{$showcaseBadgeLabel} #" . (int)($row['homepage_order'] ?? 0) . "</span></span>"
                    : "";
                $nameClass = $depth === 0 ? "category-table__name-title category-table__name-title--root" : "category-table__name-title category-table__name-title--sub";

                return "<div class='category-table__name-cell tree-node-cell py-0.5 {$depthClass} flex items-center gap-2 flex-wrap'>
                    {$connector}
                    <span class='{$nameClass}'>" . sanitize((string)$val) . "</span>
                    {$popularBadge}
                    {$showcaseBadge}
                </div>";
            })
            ->addColumn('parent_id', $this->translator->trans('admin.modules.categories.parent_hierarchy'), static function ($val, $row) use ($categories, $mainCategoryLabel) {
                $catId = (int)$row['id'];
                $currentParentId = (int)($val ?? 0);

                $optionsHtml = "<option value='0'" . ($currentParentId === 0 ? " selected" : "") . ">{$mainCategoryLabel}</option>";
                foreach ($categories as $c) {
                    $cId = (int)$c->id;
                    if ($cId === $catId) {
                        continue;
                    }
                    $selectedStr = ($currentParentId === $cId) ? " selected" : "";
                    $optionsHtml .= "<option value='{$cId}'{$selectedStr} data-icon='fa-folder'>" . sanitize(localized_value($c->name)) . "</option>";
                }

                return "<div class='category-table__parent-select-wrap table-inline-select'>
                    <select name='inline_parent_id_{$catId}' data-searchable='true' class='admin-select category-table__parent-select' data-inline-parent-select data-cat-id='{$catId}'>
                        {$optionsHtml}
                    </select>
                </div>";
            })
            ->addColumn('roles', $this->translator->trans('admin.modules.categories.access_permission'), static function ($val, $row) use ($publicAccessLabel, $allowedLabel, $blockedLabel) {
                $roles = (array)($row['roles'] ?? []);
                $accType = (string)($row['access_type'] ?? 'whitelist');

                if (empty($roles)) {
                    return "<span class='category-table__access-badge category-table__access-badge--public'><i class='fa-solid fa-earth-americas'></i><span>{$publicAccessLabel}</span></span>";
                }

                $isWhitelist = $accType === 'whitelist';
                $prefixBadge = $isWhitelist
                    ? "<span class='category-table__access-badge category-table__access-badge--allowed'><i class='fa-solid fa-circle-check'></i><span>{$allowedLabel}</span></span>"
                    : "<span class='category-table__access-badge category-table__access-badge--blocked'><i class='fa-solid fa-ban'></i><span>{$blockedLabel}</span></span>";

                $html = "<div class='category-table__roles-wrap'>{$prefixBadge}";
                foreach ($roles as $r) {
                    $roleKey = strtolower((string)$r);
                    $roleSlug = match($roleKey) {
                        'admin', 'super_admin' => 'admin',
                        'moderator' => 'moderator',
                        'member' => 'member',
                        default => 'default',
                    };
                    $html .= "<span class='category-table__role-tag category-table__role-tag--{$roleSlug}'>" . sanitize((string)$r) . "</span>";
                }
                $html .= "</div>";
                return $html;
            })
            ->addColumn('layout_type', $this->translator->trans('admin.modules.categories.layout_mode'), static function ($val) use ($layoutWideLabel, $layoutCompactLabel, $layoutWideDesc, $layoutCompactDesc) {
                $isCompact = ($val === 'compact');
                $shortLabel = $isCompact ? $layoutCompactLabel : $layoutWideLabel;
                $longLabel = $isCompact ? $layoutCompactDesc : $layoutWideDesc;
                $badgeModifier = $isCompact ? 'category-table__layout-badge--compact' : 'category-table__layout-badge--wide';
                $iconClass = $isCompact ? 'fa-table-cells' : 'fa-table-cells-large';

                return "<span class='category-table__layout-badge {$badgeModifier}' title='{$longLabel}' aria-label='{$longLabel}'>
                    <i class='fa-solid {$iconClass}'></i>
                    <span>{$shortLabel}</span>
                </span>";
            })
            ->addColumn('is_active', $this->translator->trans('admin.common.status'), static function ($val) use ($activeLabel, $inactiveLabel) {
                if (!empty($val)) {
                    return "<span class='category-table__status-badge category-table__status-badge--active'><span class='category-table__status-dot'></span><span>{$activeLabel}</span></span>";
                }
                return "<span class='category-table__status-badge category-table__status-badge--inactive'><span class='category-table__status-dot'></span><span>{$inactiveLabel}</span></span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), static function ($val, $row) use ($confirmDeleteText) {
                $editRoute = route('admin.categories.edit', ['id' => $row['id']]);
                $delRoute = route('admin.categories.delete', ['id' => $row['id']]);
                $editLabel = sanitize(__('admin.common.edit'));
                $delLabel = sanitize(__('admin.common.delete'));
                $childCount = (int)($row['child_count'] ?? 0);
                $csrfToken = csrf_field();

                if ($childCount > 0) {
                    return "<div class='category-table__actions'>
                        <a href='{$editRoute}' class='category-table__action-btn category-table__action-btn--edit' title='{$editLabel}' aria-label='{$editLabel}'>
                            <i class='fa-solid fa-pen-to-square'></i>
                            <span>{$editLabel}</span>
                        </a>
                        <button type='button' data-category-delete-modal data-cat-id='{$row['id']}' data-cat-name='" . sanitize((string)$row['name']) . "' data-child-count='{$childCount}' data-del-url='{$delRoute}' class='category-table__action-btn category-table__action-btn--delete' title='{$delLabel}' aria-label='{$delLabel}'>
                            <i class='fa-solid fa-trash'></i>
                            <span>{$delLabel}</span>
                        </button>
                    </div>";
                }

                return "<div class='category-table__actions'>
                    <a href='{$editRoute}' class='category-table__action-btn category-table__action-btn--edit' title='{$editLabel}' aria-label='{$editLabel}'>
                        <i class='fa-solid fa-pen-to-square'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDeleteText}' " . confirmation_dataset($delRoute, 'DELETE') . ">
                        {$csrfToken}
                        <button type='submit' class='category-table__action-btn category-table__action-btn--delete' title='{$delLabel}' aria-label='{$delLabel}'>
                            <i class='fa-solid fa-trash'></i>
                            <span>{$delLabel}</span>
                        </button>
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
                    'name' => localized_value($cat->name),
                    'description' => localized_value($cat->description ?? ''),
                    'layout_type' => $cat->layout_type ?? 'large',
                    'depth' => $cat->depth ?? 0,
                    'parent_id' => $cat->parent_id ?? 0,
                    'child_count' => $childCountMap[$catId] ?? 0,
                    'is_active' => $cat->is_active ?? true,
                    'is_popular' => (bool)($cat->is_popular ?? false),
                    'show_on_homepage' => (bool)($cat->show_on_homepage ?? false),
                    'homepage_order' => (int)($cat->homepage_order ?? 0),
                    'access_type' => $cat->access_type ?? 'whitelist',
                    'roles' => $roleAccessMap[$catId] ?? [],
                ]);
            }
        }

        return $tableBuilder;
    }
}
