<?php

declare(strict_types=1);

?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= htmlspecialchars(__('admin.modules.announcements.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= htmlspecialchars(__('admin.modules.announcements.description')) ?></p>
            </div>
        </div>
    </div>

    <div class="admin-announcements-layout">
        <div class="admin-panel admin-announcements-form-panel p-6">
            <div class="admin-announcements-card-header">
                <i class="fa-solid fa-plus-circle text-brand-400"></i>
                <h2 class="text-sm font-bold text-white"><?= htmlspecialchars(__('admin.modules.announcements.create_banner')) ?></h2>
            </div>
            <form method="POST" action="<?= htmlspecialchars(route('admin.announcements.create')) ?>" class="admin-announcements-form">
                <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">

                <div class="form-group">
                    <label for="announcement_title" class="form-label form-label--required">
                        <?= htmlspecialchars(__('admin.modules.announcements.banner_title')) ?>
                        <span class="sr-only">(<?= htmlspecialchars(__('admin.common.required') ?? 'zorunlu') ?>)</span>
                    </label>
                    <input type="text" id="announcement_title" name="title" required placeholder="<?= htmlspecialchars(__('admin.modules.announcements.banner_title')) ?>" class="admin-input" aria-required="true">
                </div>

                <div class="form-group">
                    <label for="announcement_content" class="form-label form-label--required">
                        <?= htmlspecialchars(__('admin.modules.announcements.banner_content')) ?>
                        <span class="sr-only">(<?= htmlspecialchars(__('admin.common.required') ?? 'zorunlu') ?>)</span>
                    </label>
                    <textarea id="announcement_content" name="content" required rows="3" placeholder="<?= htmlspecialchars(__('admin.modules.announcements.banner_content')) ?>" class="admin-input" aria-required="true"></textarea>
                </div>

                <div class="admin-announcement-select-grid">
                    <div class="form-group">
                        <label for="announcement_type" class="form-label"><?= htmlspecialchars(__('admin.modules.announcements.banner_type')) ?></label>
                        <select id="announcement_type" name="type" class="admin-input" data-searchable="false">
                            <option value="info" data-icon="fa-circle-info" selected><?= htmlspecialchars(__('admin.modules.announcements.type_info')) ?></option>
                            <option value="warning" data-icon="fa-triangle-exclamation"><?= htmlspecialchars(__('admin.modules.announcements.type_warning')) ?></option>
                            <option value="danger" data-icon="fa-circle-exclamation"><?= htmlspecialchars(__('admin.modules.announcements.type_danger')) ?></option>
                            <option value="success" data-icon="fa-circle-check"><?= htmlspecialchars(__('admin.modules.announcements.type_success')) ?></option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="announcement_target_audience" class="form-label"><?= htmlspecialchars(__('admin.modules.announcements.target_audience')) ?></label>
                        <select id="announcement_target_audience" name="target_audience" class="admin-input" data-searchable="false">
                            <option value="all" data-icon="fa-users" selected><?= htmlspecialchars(__('admin.modules.announcements.audience_all')) ?></option>
                            <option value="guests" data-icon="fa-user-slash"><?= htmlspecialchars(__('admin.modules.announcements.audience_guests')) ?></option>
                            <option value="members" data-icon="fa-user-check"><?= htmlspecialchars(__('admin.modules.announcements.audience_members')) ?></option>
                        </select>
                    </div>
                </div>

                <div class="admin-announcements-switches">
                    <label class="admin-toggle-row" for="announcement_is_active">
                        <div class="admin-toggle-text">
                            <div class="admin-toggle-label text-sm font-semibold text-white"><?= htmlspecialchars(__('admin.modules.announcements.active_label')) ?></div>
                            <div class="admin-field-help"><?= htmlspecialchars(__('admin.modules.announcements.active_help')) ?></div>
                        </div>
                        <span class="admin-toggle">
                            <input type="checkbox" name="is_active" id="announcement_is_active" value="1" checked class="admin-toggle__input">
                            <span class="admin-toggle__track" aria-hidden="true"></span>
                        </span>
                    </label>

                    <label class="admin-toggle-row" for="announcement_is_dismissable">
                        <div class="admin-toggle-text">
                            <div class="admin-toggle-label text-sm font-semibold text-white"><?= htmlspecialchars(__('admin.modules.announcements.dismissable_label')) ?></div>
                            <div class="admin-field-help"><?= htmlspecialchars(__('admin.modules.announcements.dismissable_help')) ?></div>
                        </div>
                        <span class="admin-toggle">
                            <input type="checkbox" name="is_dismissable" id="announcement_is_dismissable" value="1" checked class="admin-toggle__input">
                            <span class="admin-toggle__track" aria-hidden="true"></span>
                        </span>
                    </label>
                </div>

                <button type="submit" class="admin-btn admin-btn-primary w-full">
                    <i class="fa-solid fa-plus"></i>
                    <span><?= htmlspecialchars(__('admin.modules.announcements.save_banner')) ?></span>
                </button>
            </form>
        </div>

        <div class="admin-panel p-6">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-dark-border">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-list-ul text-brand-400"></i>
                    <h2 class="text-sm font-bold text-white"><?= htmlspecialchars(__('admin.modules.announcements.existing_banners')) ?></h2>
                    <?php if (isset($bannersCount)): ?>
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-dark-elevated text-dark-muted border border-dark-border"><?= (int)$bannersCount ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="admin-announcements-table-wrap">
                <?= $tableHtml ?? '' ?>
            </div>
        </div>
    </div>
</div>
