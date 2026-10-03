<?php

declare(strict_types=1);

$csrfToken = (string)($csrfToken ?? \App\Http\Middlewares\CsrfMiddleware::getToken());
$userAvatarRaw = (string)($userAvatarRaw ?? ($user->avatar ?? ''));
$canUploadAvatar = (bool)($canUploadAvatar ?? false);
$allAvatars = is_array($allAvatars ?? null) ? $allAvatars : \App\Domain\Enums\AvatarPreset::allPresets();
$activePresetAvatarName = (string)($activePresetAvatarName ?? '');
$uAvatar = (string)($uAvatar ?? '');
?>
<div id="profile-avatar-picker-modal" class="profile-avatar-modal hidden" hidden inert aria-hidden="true" role="dialog" aria-labelledby="profile-avatar-modal-title">
    <div class="profile-avatar-modal__backdrop" data-action="close-avatar-modal"></div>
    <div class="profile-avatar-modal__container">
        <div class="profile-avatar-modal__header">
            <div class="profile-avatar-modal__title-wrap">
                <div class="profile-avatar-modal__icon-card">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <h3 id="profile-avatar-modal-title" class="profile-avatar-modal__title">
                    <?= sanitize(__('theme.profile.change_avatar')) ?>
                </h3>
            </div>
            <button type="button" class="btn btn--ghost btn--xs" data-action="close-avatar-modal" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="profile-avatar-modal__tabs" role="tablist">
            <button type="button"
                    class="profile-avatar-modal-tab-btn btn btn--sm btn--primary is-active"
                    data-avatar-tab="presets"
                    role="tab"
                    aria-selected="true">
                <i class="fa-solid fa-images mr-1.5"></i>
                <span><?= sanitize(__('theme.profile.tab_presets')) ?></span>
            </button>
            <button type="button"
                    class="profile-avatar-modal-tab-btn btn btn--sm btn--outline"
                    data-avatar-tab="upload"
                    role="tab"
                    aria-selected="false">
                <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i>
                <span><?= sanitize(__('theme.profile.tab_upload')) ?></span>
            </button>
        </div>

        <div class="profile-avatar-modal__content">
            <div id="profile-avatar-tab-presets" class="profile-avatar-tab-pane space-y-4">
                <div class="profile-avatar-modal-toolbar">
                    <div class="preset-search-wrap w-full">
                        <i class="fa-solid fa-magnifying-glass preset-search-icon"></i>
                        <input type="text"
                               id="modal-avatar-search"
                               class="input input--sm preset-search-input"
                               placeholder="<?= sanitize(__('theme.profile.search_avatars')) ?>"
                               autocomplete="off" />
                        <button type="button" id="modal-avatar-search-clear" class="preset-search-clear hidden" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="profile-avatar-modal-filters" role="tablist">
                        <button type="button" class="profile-avatar-filter-btn btn btn--xs btn--primary is-active" data-gender="all">
                            <?= sanitize(__('theme.profile.category_all')) ?>
                        </button>
                        <button type="button" class="profile-avatar-filter-btn btn btn--xs btn--outline" data-gender="male">
                            <i class="fa-solid fa-mars mr-1"></i><?= sanitize(__('theme.profile.gender_male')) ?>
                        </button>
                        <button type="button" class="profile-avatar-filter-btn btn btn--xs btn--outline" data-gender="female">
                            <i class="fa-solid fa-venus mr-1"></i><?= sanitize(__('theme.profile.gender_female')) ?>
                        </button>
                        <button type="button" class="profile-avatar-filter-btn btn btn--xs btn--outline" data-gender="other">
                            <i class="fa-solid fa-genderless mr-1"></i><?= sanitize(__('theme.profile.gender_other')) ?>
                        </button>
                    </div>
                </div>

                <div class="avatar-selected-indicator">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <i class="fa-solid fa-user-tag text-primary text-xs flex-shrink-0"></i>
                        <span class="text-xs text-muted flex-shrink-0"><?= sanitize(__('theme.profile.selected_character')) ?></span>
                        <span id="modal-avatar-active-name" class="text-xs font-semibold text-color truncate"><?= sanitize($activePresetAvatarName !== '' ? $activePresetAvatarName : __('theme.profile.no_preset_selected')) ?></span>
                    </div>
                    <span class="text-[11px] text-muted flex-shrink-0 hidden sm:inline"><?= sanitize(__('theme.profile.click_to_select')) ?></span>
                </div>

                <div class="avatar-presets-grid profile-avatar-modal-grid" id="modal-avatar-presets-grid" tabindex="0" role="region" aria-label="<?= sanitize(__('theme.profile.avatar_gallery')) ?>">
                    <?php foreach ($allAvatars as $slug => $item): ?>
                        <?php $isActive = ($userAvatarRaw === 'preset:' . $slug); ?>
                        <div class="avatar-preset-item"
                             data-gender="<?= sanitize($item['gender']) ?>"
                             data-name="<?= sanitize(mb_strtolower($item['name'], 'UTF-8')) ?>"
                             data-slug="<?= sanitize($slug) ?>">
                            <button type="button"
                                    class="avatar-preset-select-btn <?= $isActive ? 'is-active border-primary' : '' ?>"
                                    data-preset-slug="<?= sanitize($slug) ?>"
                                    data-preset-name="<?= sanitize($item['name']) ?>"
                                    data-gender="<?= sanitize($item['gender']) ?>"
                                    data-endpoint="<?= sanitize(route('api.v1.post.social.avatar.preset')) ?>"
                                    data-csrf="<?= sanitize($csrfToken) ?>"
                                    title="<?= sanitize($item['name']) ?>"
                                    aria-label="<?= sanitize($item['name']) ?>">
                                <img src="<?= sanitize($item['url']) ?>" alt="<?= sanitize($item['name']) ?>" loading="lazy" decoding="async" data-no-data-saver="1" class="avatar-preset-img" />
                                <?php if ($isActive): ?>
                                    <span class="avatar-preset-check-badge"><i class="fa-solid fa-check"></i></span>
                                <?php endif; ?>
                            </button>
                            <span class="avatar-preset-card-name"><?= sanitize($item['name']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div id="modal-avatar-empty-state" class="preset-empty-state hidden">
                        <i class="fa-solid fa-magnifying-glass text-2xl mb-2 block opacity-40"></i>
                        <span><?= sanitize(__('theme.profile.no_results')) ?></span>
                    </div>
                </div>
            </div>

            <div id="profile-avatar-tab-upload" class="profile-avatar-tab-pane space-y-4 hidden">
                <?php if ($canUploadAvatar): ?>
                    <div class="profile-avatar-upload-dropzone" id="modal-avatar-dropzone">
                        <input type="file" id="modal-avatar-file-input" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" />
                        <div class="text-center space-y-2 py-4">
                            <div class="w-12 h-12 mx-auto rounded-full bg-primary/10 text-primary flex items-center justify-center text-lg">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-color m-0"><?= sanitize(__('theme.profile.drop_avatar_here')) ?></p>
                                <p class="text-xs text-muted m-0 mt-1"><?= sanitize(__('theme.profile.max_size_avatar')) ?></p>
                            </div>
                            <button type="button" class="btn btn--outline btn--sm" id="modal-avatar-browse-btn">
                                <i class="fa-solid fa-folder-open mr-1.5"></i>
                                <span><?= sanitize(__('theme.profile.select_file')) ?></span>
                            </button>
                        </div>
                    </div>

                    <div id="modal-avatar-upload-preview" class="hidden flex items-center justify-between p-3 rounded-xl border bg-surface-elevated">
                        <div class="flex items-center gap-3">
                            <img id="modal-avatar-preview-img" src="" alt="" class="w-12 h-12 rounded-full object-cover border" />
                            <div>
                                <p id="modal-avatar-preview-name" class="text-xs font-semibold text-color truncate max-w-xs m-0"></p>
                                <p id="modal-avatar-preview-size" class="text-[11px] text-muted m-0"></p>
                            </div>
                        </div>
                        <button type="button"
                                id="modal-avatar-upload-confirm-btn"
                                class="btn btn--primary btn--sm"
                                data-endpoint="<?= sanitize(route('api.v1.post.social.avatar.upload')) ?>"
                                data-csrf="<?= sanitize($csrfToken) ?>">
                            <i class="fa-solid fa-check mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.upload_avatar')) ?></span>
                        </button>
                    </div>

                    <?php if ($userAvatarRaw !== ''): ?>
                        <div class="pt-4 border-t flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold text-color m-0"><?= sanitize(__('theme.profile.remove_avatar_btn')) ?></p>
                                <p class="text-[11px] text-muted m-0"><?= sanitize(__('theme.profile.remove_avatar_desc')) ?></p>
                            </div>
                            <button type="button"
                                    id="modal-btn-remove-avatar"
                                    class="btn btn--danger btn--sm"
                                    data-endpoint="<?= sanitize(route('api.v1.delete.user.avatar')) ?>"
                                    data-method="DELETE"
                                    data-csrf="<?= sanitize($csrfToken) ?>"
                                    data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
                                    data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
                                    data-confirm="<?= sanitize(__('theme.profile.avatar_remove_confirm')) ?>">
                                <i class="fa-solid fa-trash-can mr-1.5"></i>
                                <span><?= sanitize(__('members.remove')) ?></span>
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="profile-permission-notice p-4 rounded-xl border flex items-start gap-3 bg-surface-elevated">
                        <i class="fa-solid fa-shield-halved text-warning text-lg flex-shrink-0 mt-0.5"></i>
                        <div>
                            <p class="text-sm font-semibold text-color m-0"><?= sanitize(__('permissions.profile.avatar_upload_denied')) ?></p>
                            <p class="text-xs text-muted m-0 mt-1"><?= sanitize(__('theme.profile.preset_avatar_hint')) ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
