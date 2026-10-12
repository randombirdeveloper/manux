<?php

declare(strict_types=1);

$categories = $categories ?? [];
if (empty($categories) && function_exists('app')) {
    if (app()->has(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class)) {
        try {
            $categories = app(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class)->findAll();
        } catch (\Throwable) {
            $categories = [];
        }
    } elseif (app()->has(\App\Domain\Repositories\CategoryRepositoryInterface::class)) {
        try {
            $categories = app(\App\Domain\Repositories\CategoryRepositoryInterface::class)->findAll();
        } catch (\Throwable) {
            $categories = [];
        }
    }
}
?>
<div class="profile-mod-overlay" id="profile-mod-overlay"></div>

<div class="profile-mod-modal" id="profile-mod-warn-modal" role="dialog" aria-modal="true" aria-labelledby="warn-modal-title">
    <div class="profile-mod-modal__header">
        <h3 class="profile-mod-modal__title" id="warn-modal-title">
            <i class="fa-solid fa-triangle-exclamation profile-mod-icon--warn"></i>
            <?= sanitize(__('moderation.profile_warn')) ?>
        </h3>
        <button type="button" class="profile-mod-modal__close" data-mod-close aria-label="<?= sanitize(__('moderation.cancel')) ?>">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="profile-mod-modal__body">
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.reason')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-list-check"></i></span>
                <select class="profile-mod-field__select input-with-icon" id="mod-warn-reason">
                    <option value=""><?= sanitize(__('moderation.profile_select_reason')) ?></option>
                </select>
            </div>
        </div>
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.profile_custom_reason')) ?></label>
            <div class="input-icon-wrapper has-textarea">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-comment-dots"></i></span>
                <textarea class="profile-mod-field__textarea input-with-icon" id="mod-warn-custom-reason" placeholder="<?= sanitize(__('moderation.reason_placeholder')) ?>" rows="3"></textarea>
            </div>
        </div>
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.points')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-scale-unbalanced"></i></span>
                <input type="number" class="profile-mod-field__input input-with-icon" id="mod-warn-points" min="1" max="100" placeholder="20">
            </div>
        </div>
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.profile_ban_duration')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-clock"></i></span>
                <input type="number" class="profile-mod-field__input input-with-icon" id="mod-warn-duration" min="1" max="365" placeholder="30">
            </div>
        </div>
    </div>
    <div class="profile-mod-modal__footer">
        <button type="button" class="profile-mod-btn profile-mod-btn--cancel" data-mod-close><?= sanitize(__('moderation.cancel')) ?></button>
        <button type="button" class="profile-mod-btn profile-mod-btn--warn" id="mod-warn-submit">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <?= sanitize(__('moderation.profile_warn')) ?>
        </button>
    </div>
</div>

<div class="profile-mod-modal" id="profile-mod-ban-modal" role="dialog" aria-modal="true" aria-labelledby="ban-modal-title">
    <div class="profile-mod-modal__header">
        <h3 class="profile-mod-modal__title" id="ban-modal-title">
            <i class="fa-solid fa-ban profile-mod-icon--ban"></i>
            <?= sanitize(__('moderation.profile_ban')) ?>
        </h3>
        <button type="button" class="profile-mod-modal__close" data-mod-close aria-label="<?= sanitize(__('moderation.cancel')) ?>">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="profile-mod-modal__body">
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.profile_ban_scope')) ?></label>
            <div class="profile-mod-scope-toggle">
                <button type="button" class="profile-mod-scope-toggle__btn is-active" data-scope="site"><?= sanitize(__('moderation.scope_site')) ?></button>
                <button type="button" class="profile-mod-scope-toggle__btn" data-scope="category"><?= sanitize(__('moderation.scope_category')) ?></button>
            </div>
        </div>
        <div class="profile-mod-field hidden" id="mod-ban-category-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.category')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-folder"></i></span>
                <select class="profile-mod-field__select input-with-icon" id="mod-ban-category">
                    <option value=""><?= sanitize(__('threads.category_select')) ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $cId = (int)($cat->id ?? ($cat['id'] ?? 0));
                        $rawName = $cat->name ?? ($cat['name'] ?? '');
                        $cName = localized_value($rawName);
                        ?>
                        <option value="<?= $cId ?>"><?= sanitize($cName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.reason')) ?></label>
            <div class="input-icon-wrapper has-textarea">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-comment-dots"></i></span>
                <textarea class="profile-mod-field__textarea input-with-icon" id="mod-ban-reason" placeholder="<?= sanitize(__('moderation.reason_placeholder')) ?>" rows="3" required></textarea>
            </div>
        </div>
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.profile_ban_duration')) ?></label>
            <div class="profile-mod-duration">
                <label class="profile-mod-duration__checkbox">
                    <input type="checkbox" id="mod-ban-permanent" checked>
                    <?= sanitize(__('moderation.profile_ban_permanent')) ?>
                </label>
                <div class="profile-mod-duration__days">
                    <div class="input-icon-wrapper">
                        <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
                        <input type="number" class="profile-mod-field__input input-with-icon" id="mod-ban-days" min="1" max="3650" placeholder="30" disabled>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="profile-mod-modal__footer">
        <button type="button" class="profile-mod-btn profile-mod-btn--cancel" data-mod-close><?= sanitize(__('moderation.cancel')) ?></button>
        <button type="button" class="profile-mod-btn profile-mod-btn--ban" id="mod-ban-submit">
            <i class="fa-solid fa-ban"></i>
            <?= sanitize(__('moderation.profile_ban')) ?>
        </button>
    </div>
</div>

<div class="profile-mod-modal" id="profile-mod-role-modal" role="dialog" aria-modal="true" aria-labelledby="role-modal-title">
    <div class="profile-mod-modal__header">
        <h3 class="profile-mod-modal__title" id="role-modal-title">
            <i class="fa-solid fa-user-tag profile-mod-icon--role"></i>
            <?= sanitize(__('moderation.profile_change_role')) ?>
        </h3>
        <button type="button" class="profile-mod-modal__close" data-mod-close aria-label="<?= sanitize(__('moderation.cancel')) ?>">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="profile-mod-modal__body">
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.profile_current_role')) ?></label>
            <div class="profile-mod-field__text-display" id="mod-role-current">
                <?= sanitize($uRole) ?>
            </div>
        </div>
        <div class="profile-mod-field">
            <label class="profile-mod-field__label"><?= sanitize(__('moderation.profile_new_role')) ?></label>
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-shield"></i></span>
                <select class="profile-mod-field__select input-with-icon" id="mod-role-select">
                    <option value=""><?= sanitize(__('moderation.profile_select_role')) ?></option>
                </select>
            </div>
        </div>
    </div>
    <div class="profile-mod-modal__footer">
        <button type="button" class="profile-mod-btn profile-mod-btn--cancel" data-mod-close><?= sanitize(__('moderation.cancel')) ?></button>
        <button type="button" class="profile-mod-btn profile-mod-btn--primary" id="mod-role-submit">
            <i class="fa-solid fa-user-tag"></i>
            <?= sanitize(__('moderation.profile_change_role')) ?>
        </button>
    </div>
</div>

<div class="profile-mod-modal profile-mod-modal--wide" id="profile-mod-info-modal" role="dialog" aria-modal="true" aria-labelledby="info-modal-title">
    <div class="profile-mod-modal__header">
        <h3 class="profile-mod-modal__title" id="info-modal-title">
            <i class="fa-solid fa-circle-info profile-mod-icon--info"></i>
            <?= sanitize(__('moderation.profile_mod_history')) ?>
        </h3>
        <button type="button" class="profile-mod-modal__close" data-mod-close aria-label="<?= sanitize(__('moderation.cancel')) ?>">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="profile-mod-modal__body" id="mod-info-body">
        <div class="profile-mod-loading-wrap">
            <span class="profile-mod-spinner"></span>
            <p class="profile-mod-loading-text"><?= sanitize(__('moderation.profile_loading')) ?></p>
        </div>
    </div>
</div>

<div id="profile-mod-root" class="hidden"
    data-api-url="/api/v1/profile/<?= (int)$userId ?>"
    data-user-id="<?= $userId ?>"
    data-csrf-token="<?= sanitize($csrfToken) ?>"
    data-warn-success="<?= sanitize(__('moderation.profile_warn_success')) ?>"
    data-ban-success="<?= sanitize(__('moderation.profile_ban_success')) ?>"
    data-revoke-ban-success="<?= sanitize(__('moderation.profile_revoke_ban_success')) ?>"
    data-revoke-warning-success="<?= sanitize(__('moderation.profile_revoke_warning_success')) ?>"
    data-role-changed="<?= sanitize(__('moderation.profile_role_changed')) ?>"
    data-confirm-ban="<?= sanitize(__('moderation.profile_confirm_ban')) ?>"
    data-confirm-warn="<?= sanitize(__('moderation.profile_confirm_warn')) ?>"
    data-confirm-role="<?= sanitize(__('moderation.profile_confirm_role')) ?>"
    data-confirm-revoke="<?= sanitize(__('moderation.profile_confirm_revoke')) ?>"
    data-error="<?= sanitize(__('moderation.profile_error')) ?>"
    data-loading="<?= sanitize(__('moderation.profile_loading')) ?>"
    data-warning-points="<?= sanitize(__('moderation.profile_warning_points')) ?>"
    data-active-ban="<?= sanitize(__('moderation.profile_active_ban')) ?>"
    data-no-ban="<?= sanitize(__('moderation.profile_no_ban')) ?>"
    data-warnings="<?= sanitize(__('moderation.warnings')) ?>"
    data-revoke="<?= sanitize(__('moderation.revoked')) ?>"
    data-pts="<?= sanitize(__('moderation.pts')) ?>"
    data-permanent="<?= sanitize(__('moderation.profile_ban_permanent')) ?>"
    data-no-records="<?= sanitize(__('moderation.no_records')) ?>"
    data-confirm-yes="<?= sanitize(__('theme.pagination.next')) ?>"
    data-cancel="<?= sanitize(__('moderation.cancel')) ?>"></div>
