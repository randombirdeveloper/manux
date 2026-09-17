<?php

declare(strict_types=1);

use App\Domain\Entities\UserPrivacySetting;

$user = $user ?? null;
$privacy = $privacy ?? (function_exists('app') && app()->has(\App\Domain\Repositories\UserPrivacySettingRepositoryInterface::class)
    ? app(\App\Domain\Repositories\UserPrivacySettingRepositoryInterface::class)->findByUserId((int)($user->id ?? 0))
    : new UserPrivacySetting());

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
$dmPrivacy = (string)($privacy->dm_privacy ?? UserPrivacySetting::PRIVACY_EVERYONE);
$birthdayVisibility = (string)($privacy->birthday_visibility ?? UserPrivacySetting::PRIVACY_EVERYONE);
$friendsVisibility = (string)($privacy->friends_visibility ?? UserPrivacySetting::PRIVACY_EVERYONE);
$showVisitors = (bool)($privacy->show_profile_visitors ?? true);
?>
<div class="profile-content-wrap space-y-6" id="profile-privacy-settings">
    <div class="profile-content-header mb-4">
        <h1 class="text-2xl font-bold text-color mb-1"><?= sanitize(__('theme.profile_nav.privacy')) ?></h1>
        <p class="text-sm text-muted m-0"><?= sanitize(__('theme.profile_nav.manage_account')) ?></p>
    </div>

    <div class="card p-6 border rounded-xl">
        <form id="profile-privacy-form" class="space-y-6" data-ajax-profile-form method="POST" action="<?= sanitize(route('api.v1.post.social.privacy')) ?>">
            <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="form-group space-y-1.5">
                    <label for="dm_privacy" class="block text-sm font-semibold text-color">
                        <?= sanitize(__('theme.profile.dm_privacy')) ?>
                    </label>
                    <select id="dm_privacy" name="dm_privacy" class="form-control w-full">
                        <option value="everyone" <?= $dmPrivacy === UserPrivacySetting::PRIVACY_EVERYONE ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_everyone')) ?>
                        </option>
                        <option value="friends" <?= $dmPrivacy === UserPrivacySetting::PRIVACY_FRIENDS ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_friends')) ?>
                        </option>
                        <option value="nobody" <?= $dmPrivacy === UserPrivacySetting::PRIVACY_NOBODY ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_nobody')) ?>
                        </option>
                    </select>
                </div>

                <div class="form-group space-y-1.5">
                    <label for="birthday_visibility" class="block text-sm font-semibold text-color">
                        <?= sanitize(__('theme.profile.birthday_visibility')) ?>
                    </label>
                    <select id="birthday_visibility" name="birthday_visibility" class="form-control w-full">
                        <option value="everyone" <?= $birthdayVisibility === UserPrivacySetting::PRIVACY_EVERYONE ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_everyone')) ?>
                        </option>
                        <option value="friends" <?= $birthdayVisibility === UserPrivacySetting::PRIVACY_FRIENDS ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_friends')) ?>
                        </option>
                        <option value="nobody" <?= $birthdayVisibility === UserPrivacySetting::PRIVACY_NOBODY ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_nobody')) ?>
                        </option>
                    </select>
                </div>

                <div class="form-group space-y-1.5 md:col-span-2">
                    <label for="friends_visibility" class="block text-sm font-semibold text-color">
                        <?= sanitize(__('theme.profile.friends_visibility')) ?>
                    </label>
                    <select id="friends_visibility" name="friends_visibility" class="form-control w-full">
                        <option value="everyone" <?= $friendsVisibility === UserPrivacySetting::PRIVACY_EVERYONE ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_everyone')) ?>
                        </option>
                        <option value="friends" <?= $friendsVisibility === UserPrivacySetting::PRIVACY_FRIENDS ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_friends')) ?>
                        </option>
                        <option value="nobody" <?= $friendsVisibility === UserPrivacySetting::PRIVACY_NOBODY ? 'selected' : '' ?>>
                            <?= sanitize(__('theme.profile.privacy_nobody')) ?>
                        </option>
                    </select>
                </div>

                <div class="md:col-span-2 pt-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox"
                               name="show_profile_visitors"
                               value="1"
                               class="form-checkbox rounded border-base-300 text-primary focus:ring-primary"
                               <?= $showVisitors ? 'checked' : '' ?> />
                        <span class="text-sm font-medium text-color"><?= sanitize(__('theme.profile.show_visitors')) ?></span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end pt-4 border-t">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i><?= sanitize(__('theme.profile.save_privacy')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
