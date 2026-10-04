<?php

declare(strict_types=1);
use App\Form\FormBuilder;

$groupIcons = [
    'threads' => 'fa-layer-group',
    'posts' => 'fa-comments',
    'categories' => 'fa-folder-tree',
    'members' => 'fa-users',
    'roles' => 'fa-shield-halved',
    'appearance' => 'fa-palette',
    'languages' => 'fa-language',
    'moderation' => 'fa-user-shield',
    'system' => 'fa-gears',
];
?>

<div class="admin-page-container">
    <?php if (!empty($success)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize(__('admin.common.success')) ?>" data-swal-text="<?= sanitize($success) ?>" class="hidden"></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div data-swal-type="error" data-swal-title="<?= sanitize(__('messages.error.title')) ?>" data-swal-text="<?= sanitize($error) ?>" class="hidden"></div>
    <?php endif; ?>

    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-key"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.roles.configure_for', ['role' => sanitize($roleName)])) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.roles') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
            <button type="button" data-action="select-all" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-check-double text-emerald-400"></i>
                <span><?= sanitize(__('admin.common.select_all')) ?></span>
            </button>
            <button type="button" data-action="deselect-all" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-xmark text-rose-400"></i>
                <span><?= sanitize(__('admin.common.deselect_all')) ?></span>
            </button>
            <button type="submit" form="permissions-form" class="admin-btn admin-btn--primary">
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
            ])
            ->number('max_dm_messages', [
                'label' => __('admin.modules.roles.max_dm_messages'),
                'value' => (int)($role?->max_dm_messages ?? 100),
                'icon' => 'fa-envelope',
            ])
            ->number('max_dm_conversations', [
                'label' => __('admin.modules.roles.max_dm_conversations'),
                'value' => (int)($role?->max_dm_conversations ?? 20),
                'icon' => 'fa-comments',
            ]);
        ?>

        <div class="admin-panel">
            <div class="admin-panel__header">
                <div class="admin-panel__icon">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <h3 class="admin-panel__title"><?= sanitize(__('admin.modules.roles.role_name')) ?> &amp; <?= sanitize(__('admin.modules.roles.badge_settings')) ?></h3>
            </div>
            <?= $roleDetailsForm->renderFieldsOnly() ?>
        </div>

        <?php
        $badgeDesign = isset($role) && method_exists($role, 'getBadgeDesign') ? $role->getBadgeDesign() : new \App\Domain\ValueObjects\RoleBadgeDesign();
        \App\Core\FileLoader::include('theme.default.admin_badge_designer', get_defined_vars());
        ?>

        <?php if (!empty($permissionGroups)): ?>
            <div class="admin-panel">
                <div class="admin-perm-toolbar">
                    <div>
                        <h3 class="admin-panel__title">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span><?= sanitize(__('admin.modules.roles.permission_groups')) ?></span>
                        </h3>
                        <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.roles.permission_help_toggle')) ?></p>
                    </div>
                    <div class="admin-perm-search-box">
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

                <div class="admin-perm-tabs">
                    <button type="button" data-perm-tab="all" title="<?= sanitize(__('admin.modules.roles.permission_help_toggle')) ?>" class="perm-tab-btn admin-perm-tab active">
                        <i class="fa-solid fa-list-check perm-tab-icon"></i>
                        <span><?= sanitize(__('admin.modules.roles.all_groups')) ?></span>
                        <span data-tab-count class="perm-tab-count admin-perm-tab-count">0/0</span>
                    </button>
                    <?php foreach ($permissionGroups as $groupKey => $group): ?>
                        <?php $iconClass = $groupIcons[$groupKey] ?? 'fa-lock'; ?>
                        <button type="button" data-perm-tab="<?= sanitize($groupKey) ?>" title="<?= sanitize(__('admin.modules.roles.permission_help_toggle')) ?>" class="perm-tab-btn admin-perm-tab">
                            <i class="fa-solid <?= $iconClass ?> perm-tab-icon"></i>
                            <span><?= sanitize($group['title']) ?></span>
                            <span data-tab-count class="perm-tab-count admin-perm-tab-count">0/0</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <?php foreach ($permissionGroups as $groupKey => $group): ?>
                    <?php
                    $groupId = "perm-group-" . sanitize($groupKey);
                    $iconClass = $groupIcons[$groupKey] ?? 'fa-lock';
                    ?>
                    <div class="admin-perm-group" data-permission-group data-group-key="<?= sanitize($groupKey) ?>">
                        <div class="admin-perm-group__header roles-accordion-header" data-accordion-toggle="<?= $groupId ?>">
                            <h3 class="admin-perm-group__title">
                                <i class="fa-solid <?= $iconClass ?>"></i>
                                <span><?= sanitize($group['title']) ?></span>
                            </h3>
                            <div class="admin-perm-group__actions">
                                <button type="button" data-group-toggle class="admin-btn admin-btn--secondary">
                                    <i class="fa-solid fa-check"></i>
                                    <span><?= sanitize(__('admin.common.toggle_group')) ?></span>
                                </button>
                                <i class="fa-solid fa-chevron-down roles-accordion-chevron" data-chevron></i>
                            </div>
                        </div>
                        <div id="<?= $groupId ?>" class="admin-perm-group__body">
                            <div class="admin-perm-grid">
                                <?php foreach ($group['permissions'] as $permKey => $permLabel): ?>
                                    <?php $isChecked = in_array($permKey, $activePermissions ?? [], true); ?>
                                    <label class="admin-perm-card roles-permission-card" data-perm-item="<?= strtolower(sanitize($permLabel . ' ' . $permKey)) ?>">
                                        <input type="checkbox" name="permissions[]" value="<?= sanitize($permKey) ?>" class="custom-checkbox" data-perm-checkbox <?= $isChecked ? 'checked' : '' ?> aria-label="<?= sanitize($permLabel) ?>">
                                        <div class="admin-perm-card__info">
                                            <p class="admin-perm-card__label"><?= sanitize($permLabel) ?></p>
                                            <p class="admin-perm-card__key"><?= sanitize($permKey) ?></p>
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
