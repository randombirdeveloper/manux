<?php

declare(strict_types=1);
use App\Form\FormBuilder;

$groupIcons = [
    'threads' => 'fa-layer-group text-blue-600 dark:text-blue-400',
    'posts' => 'fa-comments text-emerald-600 dark:text-emerald-400',
    'categories' => 'fa-folder-tree text-amber-600 dark:text-amber-400',
    'members' => 'fa-users text-purple-600 dark:text-purple-400',
    'roles' => 'fa-shield-halved text-rose-600 dark:text-rose-400',
    'appearance' => 'fa-palette text-cyan-600 dark:text-cyan-400',
    'languages' => 'fa-language text-indigo-600 dark:text-indigo-400',
    'moderation' => 'fa-user-shield text-red-600 dark:text-red-400',
    'system' => 'fa-gears text-orange-600 dark:text-orange-400',
];
?>

<div class="space-y-6">
    <?php if (!empty($success)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize(__('admin.common.success')) ?>" data-swal-text="<?= sanitize($success) ?>" class="hidden"></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div data-swal-type="error" data-swal-title="<?= sanitize(__('messages.error.title')) ?>" data-swal-text="<?= sanitize($error) ?>" class="hidden"></div>
    <?php endif; ?>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="<?= route('admin.roles') ?>" class="text-dark-muted hover:text-white transition-colors" title="<?= sanitize(__('admin.common.back')) ?>">
                    <i class="fa-solid fa-arrow-left text-lg"></i>
                </a>
                <h1 class="text-2xl font-bold text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-key text-brand-600"></i>
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
            </div>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= sanitize(__('admin.modules.roles.configure_for', ['role' => sanitize($roleName)])) ?></p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" data-action="select-all" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all cursor-pointer inline-flex items-center gap-1.5">
                <i class="fa-solid fa-check-double text-[11px] text-emerald-400"></i>
                <span><?= sanitize(__('admin.common.select_all')) ?></span>
            </button>
            <button type="button" data-action="deselect-all" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all cursor-pointer inline-flex items-center gap-1.5">
                <i class="fa-solid fa-xmark text-[11px] text-rose-400"></i>
                <span><?= sanitize(__('admin.common.deselect_all')) ?></span>
            </button>
            <button type="submit" form="permissions-form" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full flex items-center gap-2 transition-all cursor-pointer border-0 shadow-md shadow-brand-600/30">
                <i class="fa-solid fa-floppy-disk"></i>
                <span><?= sanitize(__('admin.modules.roles.save_permissions')) ?></span>
            </button>
        </div>
    </div>

    <form id="permissions-form" action="<?= route('admin.roles.store') ?>" method="POST" class="space-y-6">
        <?= \App\Http\Middlewares\CsrfMiddleware::getField() ?>
        <input type="hidden" name="role_id" value="<?= sanitize((string)($roleId ?? 1)) ?>">

        <?php
        $badgeInfo = isset($role) && method_exists($role, 'getBadgeData') ? $role->getBadgeData() : ['text' => '', 'css' => ''];
        $roleDetailsForm = FormBuilder::create('#', 'POST')
            ->setWrapForm(false)
            ->text('name', [
                'label' => __('admin.modules.roles.role_name'),
                'value' => $role?->name ?? '',
                'required' => true,
                'icon' => 'fa-user-tag',
            ])
            ->text('badge_text', [
                'label' => __('admin.modules.roles.badge_text'),
                'value' => $badgeInfo['text'] ?? '',
                'icon' => 'fa-id-badge',
            ])
            ->textarea('description', [
                'label' => __('admin.modules.roles.role_description'),
                'value' => $role?->description ?? '',
                'rows' => 2,
            ]);
        ?>

        <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-4">
            <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                <i class="fa-solid fa-sliders text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.roles.role_name')) ?> &amp; <?= sanitize(__('admin.modules.roles.badge_settings')) ?></span>
            </h3>
            <?= $roleDetailsForm->renderFieldsOnly() ?>
        </div>

        <?php
        $badgeDesign = isset($role) && method_exists($role, 'getBadgeDesign') ? $role->getBadgeDesign() : new \App\Domain\ValueObjects\RoleBadgeDesign();
        \App\Core\FileLoader::include('theme.default.admin_badge_designer', get_defined_vars());
        ?>

        <?php if (!empty($permissionGroups)): ?>
            <div class="bg-dark-surface border border-dark-border rounded-xl p-5 shadow-md space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-dark-border/60 pb-4">
                    <div>
                        <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
                            <i class="fa-solid fa-shield-halved text-brand-600"></i>
                            <span><?= sanitize(__('admin.modules.roles.permission_groups')) ?></span>
                        </h3>
                        <p class="text-xs text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.roles.permission_help_toggle')) ?></p>
                    </div>
                    <div class="w-full md:w-72">
                        <?php
                        $searchBuilder = FormBuilder::create('#', 'GET')
                            ->setWrapForm(false)
                            ->text('permission_search', [
                                'label' => '',
                                'placeholder' => __('admin.modules.roles.search_permissions'),
                                'icon' => 'fa-magnifying-glass',
                                'class' => 'data-permission-search',
                            ]);
                        echo $searchBuilder->renderFieldsOnly();
                        ?>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap pb-1">
                    <button type="button" data-perm-tab="all" title="<?= sanitize(__('admin.modules.roles.permission_help_toggle')) ?>" class="perm-tab-btn active px-4 py-2.5 rounded-xl text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted cursor-pointer whitespace-nowrap flex items-center gap-2 select-none">
                        <i class="fa-solid fa-list-check text-brand-600 dark:text-brand-400 perm-tab-icon"></i>
                        <span><?= sanitize(__('admin.modules.roles.all_groups')) ?></span>
                        <span data-tab-count class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-dark-surface border border-dark-border text-dark-muted perm-tab-count">0/0</span>
                    </button>
                    <?php foreach ($permissionGroups as $groupKey => $group): ?>
                        <?php $iconClass = $groupIcons[$groupKey] ?? 'fa-lock text-brand-600 dark:text-brand-400'; ?>
                        <button type="button" data-perm-tab="<?= sanitize($groupKey) ?>" title="<?= sanitize(__('admin.modules.roles.permission_help_toggle')) ?>" class="perm-tab-btn px-4 py-2.5 rounded-xl text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted cursor-pointer whitespace-nowrap flex items-center gap-2 select-none">
                            <i class="fa-solid <?= $iconClass ?> perm-tab-icon"></i>
                            <span><?= sanitize($group['title']) ?></span>
                            <span data-tab-count class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-dark-surface border border-dark-border text-dark-muted perm-tab-count">0/0</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="space-y-6">
                <?php foreach ($permissionGroups as $groupKey => $group): ?>
                    <?php
                    $groupId = "perm-group-" . sanitize($groupKey);
                    $iconClass = $groupIcons[$groupKey] ?? 'fa-lock text-brand-600';
                    ?>
                    <div class="bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md" data-permission-group data-group-key="<?= sanitize($groupKey) ?>">
                        <div class="px-6 py-4 bg-dark-bg/40 flex items-center justify-between cursor-pointer border-b border-dark-border select-none hover:bg-dark-hover/40 transition-colors roles-accordion-header" data-accordion-toggle="<?= $groupId ?>">
                            <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2.5">
                                <i class="fa-solid <?= $iconClass ?>"></i>
                                <span><?= sanitize($group['title']) ?></span>
                            </h3>
                            <div class="flex items-center gap-3">
                                <button type="button" data-group-toggle class="px-2.5 py-1 rounded bg-dark-bg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all cursor-pointer flex items-center gap-1.5">
                                    <i class="fa-solid fa-check text-[10px]"></i>
                                    <span><?= sanitize(__('admin.common.toggle_group')) ?></span>
                                </button>
                                <i class="fa-solid fa-chevron-down text-xs text-dark-muted roles-accordion-chevron" data-chevron></i>
                            </div>
                        </div>
                        <div id="<?= $groupId ?>" class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($group['permissions'] as $permKey => $permLabel): ?>
                                    <?php $isChecked = in_array($permKey, $activePermissions ?? [], true); ?>
                                    <label class="checkbox-wrapper flex items-center gap-3 p-3.5 rounded-xl bg-dark-bg border border-brand-600/50 bg-brand-600/5 hover:border-brand-600/50 cursor-pointer transition-all roles-permission-card" data-perm-item="<?= strtolower(sanitize($permLabel . ' ' . $permKey)) ?>">
                                        <input type="checkbox" name="permissions[]" value="<?= sanitize($permKey) ?>" class="custom-checkbox" data-perm-checkbox <?= $isChecked ? 'checked' : '' ?>>
                                        <div class="overflow-hidden">
                                            <p class="text-xs font-semibold text-white m-0"><?= sanitize($permLabel) ?></p>
                                            <p class="text-[10px] font-mono text-dark-muted m-0 mt-0.5"><?= sanitize($permKey) ?></p>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </form>
</div>
