<?php

declare(strict_types=1);

$activeTab = $activeTab ?? 'templates';
$templates = $templates ?? [];
$assignments = $assignments ?? [];
$purposes = $purposes ?? [];
$layouts = $layouts ?? [];
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-envelope"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('mail_templates.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle">
                    <?= sanitize(__('mail_templates.subtitle')) ?>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <button type="button" class="admin-btn admin-btn--primary" data-toggle-modal="create-template-modal">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('mail_templates.create_template')) ?></span>
            </button>
        </div>
    </div>

    <div class="mail-tabs-bar">
        <a href="<?= route('admin.mail_templates', ['tab' => 'templates']) ?>" class="mail-tab-link <?= $activeTab === 'templates' ? 'mail-tab-link--active' : '' ?>">
            <i class="fa-solid fa-list mr-1"></i>
            <span><?= sanitize(__('mail_templates.templates_tab')) ?></span>
        </a>
        <a href="<?= route('admin.mail_templates', ['tab' => 'assignments']) ?>" class="mail-tab-link <?= $activeTab === 'assignments' ? 'mail-tab-link--active' : '' ?>">
            <i class="fa-solid fa-sliders mr-1"></i>
            <span><?= sanitize(__('mail_templates.assignments_tab')) ?></span>
        </a>
    </div>

    <?php if ($activeTab === 'templates'): ?>
        <div class="admin-card">
            <div class="admin-table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-left"><?= sanitize(__('mail_templates.template_name')) ?></th>
                            <th scope="col" class="text-center"><?= sanitize(__('mail_templates.purpose')) ?></th>
                            <th scope="col" class="text-center"><?= sanitize(__('mail_templates.layout')) ?></th>
                            <th scope="col" class="text-center"><?= sanitize(__('mail_templates.status')) ?></th>
                            <th scope="col" class="text-center"><?= sanitize(__('mail_templates.last_updated')) ?></th>
                            <th scope="col" class="text-right"><?= sanitize(__('mail_templates.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($templates)): ?>
                            <tr>
                                <td colspan="6" class="text-center p-8 text-muted">
                                    <?= sanitize(__('mail_templates.empty_canvas')) ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($templates as $tpl): ?>
                                <?php
                                $purposeObj = $purposes[$tpl->purpose] ?? null;
                                $purposeName = $purposeObj ? $purposeObj->getName() : $tpl->purpose;
                                $layoutObj = $layouts[$tpl->layout_id] ?? null;
                                $layoutName = $layoutObj ? $layoutObj->getName() : $tpl->layout_id;
                                ?>
                                <tr>
                                    <td class="text-left font-semibold">
                                        <a href="<?= route('admin.mail_templates.edit', ['id' => (string)$tpl->id]) ?>" class="text-inherit">
                                            <?= sanitize($tpl->name) ?>
                                        </a>
                                        <?php if ($tpl->isSystem()): ?>
                                            <span class="mail-status-badge--system">
                                                <?= sanitize(__('mail_templates.status_system')) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge--neutral">
                                            <?= sanitize($purposeName) ?>
                                        </span>
                                    </td>
                                    <td class="text-center text-muted">
                                        <?= sanitize($layoutName) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($tpl->hasDraft()): ?>
                                            <span class="mail-status-badge--draft">
                                                <?= sanitize(__('mail_templates.status_draft')) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="mail-status-badge--published">
                                                <?= sanitize(__('mail_templates.status_published')) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-muted">
                                        <?= sanitize($tpl->updated_at) ?>
                                    </td>
                                    <td class="text-right">
                                        <div class="inline-flex gap-1 items-center">
                                            <a href="<?= route('admin.mail_templates.edit', ['id' => (string)$tpl->id]) ?>" class="admin-btn admin-btn--secondary admin-btn--sm" title="<?= sanitize(__('mail_templates.edit_template')) ?>" aria-label="<?= sanitize(__('mail_templates.edit_template')) ?>">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <form action="<?= route('admin.mail_templates.duplicate', ['id' => (string)$tpl->id]) ?>" method="POST" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm" title="<?= sanitize(__('mail_templates.duplicate_template')) ?>" aria-label="<?= sanitize(__('mail_templates.duplicate_template')) ?>">
                                                    <i class="fa-solid fa-copy"></i>
                                                </button>
                                            </form>
                                            <?php if (!$tpl->isSystem()): ?>
                                                <form action="<?= route('admin.mail_templates.delete', ['id' => (string)$tpl->id]) ?>" method="POST" class="d-inline" data-confirm="<?= sanitize(__('mail_templates.confirm_delete')) ?>" <?= confirmation_dataset(route('admin.mail_templates.delete', ['id' => (string)$tpl->id]), 'DELETE') ?>>
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="_method" value="DELETE">
                                                    <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm" title="<?= sanitize(__('mail_templates.delete_template')) ?>" aria-label="<?= sanitize(__('mail_templates.delete_template')) ?>">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="admin-card p-6">
            <div class="mb-5">
                <h3 class="m-0 mb-1 text-lg font-bold">
                    <?= sanitize(__('mail_templates.assign_title')) ?>
                </h3>
                <p class="m-0 text-sm text-muted">
                    <?= sanitize(__('mail_templates.assign_subtitle')) ?>
                </p>
            </div>

            <form action="<?= route('admin.mail_templates.assign') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="mail-assignments-grid">
                    <?php foreach ($purposes as $purposeId => $purpose): ?>
                        <?php
                        $assignedTemplateId = $assignments[$purposeId]->template_id ?? null;
                        $purposeTemplates = array_filter($templates, static fn ($t) => $t->purpose === $purposeId);
                        ?>
                        <div class="mail-assignment-card">
                            <div class="font-bold text-base mb-1">
                                <?= sanitize($purpose->getName()) ?>
                            </div>
                            <div class="text-xs text-muted mb-3">
                                <?= sanitize($purpose->getDescription()) ?>
                            </div>

                            <label class="admin-form-label mb-1 block">
                                <?= sanitize(__('mail_templates.assigned_template')) ?>
                            </label>
                            <select name="assignments[<?= sanitize($purposeId) ?>]" class="admin-form-input w-full">
                                <?php foreach ($purposeTemplates as $pTpl): ?>
                                    <option value="<?= (int)$pTpl->id ?>" <?= $assignedTemplateId === $pTpl->id ? 'selected' : '' ?>>
                                        <?= sanitize($pTpl->name) ?> <?= $pTpl->isSystem() ? '(' . __('mail_templates.status_system') . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="admin-btn admin-btn--primary">
                        <i class="fa-solid fa-save mr-1"></i>
                        <span><?= sanitize(__('mail_templates.save_assignments')) ?></span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<div id="create-template-modal" class="admin-modal d-none">
    <div class="admin-modal__dialog">
        <div class="flex justify-between items-center mb-4">
            <h3 class="m-0 text-lg font-bold">
                <?= sanitize(__('mail_templates.create_template')) ?>
            </h3>
            <button type="button" class="btn-close" data-close-modal="create-template-modal" aria-label="<?= sanitize(__('mail_templates.close')) ?>">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= route('admin.mail_templates.create') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="admin-form-group mb-4">
                <label for="create_template_name" class="admin-form-label font-semibold mb-1 block">
                    <?= sanitize(__('mail_templates.template_name')) ?>
                </label>
                <input type="text" id="create_template_name" name="name" class="admin-form-input w-full" placeholder="<?= sanitize(__('mail_templates.template_name_placeholder')) ?>" aria-label="<?= sanitize(__('mail_templates.template_name')) ?>" required>
            </div>

            <div class="admin-form-group mb-4">
                <label for="create_template_purpose" class="admin-form-label font-semibold mb-1 block">
                    <?= sanitize(__('mail_templates.purpose')) ?>
                </label>
                <select id="create_template_purpose" name="purpose" class="admin-form-input w-full" aria-label="<?= sanitize(__('mail_templates.purpose')) ?>" required>
                    <?php foreach ($purposes as $pId => $purpose): ?>
                        <option value="<?= sanitize($pId) ?>">
                            <?= sanitize($purpose->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="admin-form-group mb-6">
                <label for="create_template_layout" class="admin-form-label font-semibold mb-1 block">
                    <?= sanitize(__('mail_templates.layout')) ?>
                </label>
                <select id="create_template_layout" name="layout_id" class="admin-form-input w-full" aria-label="<?= sanitize(__('mail_templates.layout')) ?>" required>
                    <?php foreach ($layouts as $lId => $layout): ?>
                        <option value="<?= sanitize($lId) ?>">
                            <?= sanitize($layout->getName()) ?> &mdash; <?= sanitize($layout->getDescription()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" class="admin-btn admin-btn--secondary" data-close-modal="create-template-modal">
                    <?= sanitize(__('mail_templates.cancel')) ?>
                </button>
                <button type="submit" class="admin-btn admin-btn--primary">
                    <?= sanitize(__('mail_templates.create_template')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
