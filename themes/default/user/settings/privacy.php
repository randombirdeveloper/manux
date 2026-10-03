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
                <?= render_form_select([
                    'id' => 'dm_privacy',
                    'name' => 'dm_privacy',
                    'label' => (string)__('theme.profile.dm_privacy'),
                    'value' => $dmPrivacy,
                    'icon' => 'fa-solid fa-comments',
                    'options' => [
                        UserPrivacySetting::PRIVACY_EVERYONE => (string)__('theme.profile.privacy_everyone'),
                        UserPrivacySetting::PRIVACY_FRIENDS => (string)__('theme.profile.privacy_friends'),
                        UserPrivacySetting::PRIVACY_NOBODY => (string)__('theme.profile.privacy_nobody'),
                    ],
                ]) ?>

                <?= render_form_select([
                    'id' => 'birthday_visibility',
                    'name' => 'birthday_visibility',
                    'label' => (string)__('theme.profile.birthday_visibility'),
                    'value' => $birthdayVisibility,
                    'icon' => 'fa-solid fa-cake-candles',
                    'options' => [
                        UserPrivacySetting::PRIVACY_EVERYONE => (string)__('theme.profile.privacy_everyone'),
                        UserPrivacySetting::PRIVACY_FRIENDS => (string)__('theme.profile.privacy_friends'),
                        UserPrivacySetting::PRIVACY_NOBODY => (string)__('theme.profile.privacy_nobody'),
                    ],
                ]) ?>

                <div class="md:col-span-2">
                    <?= render_form_select([
                        'id' => 'friends_visibility',
                        'name' => 'friends_visibility',
                        'label' => (string)__('theme.profile.friends_visibility'),
                        'value' => $friendsVisibility,
                        'icon' => 'fa-solid fa-user-group',
                        'options' => [
                            UserPrivacySetting::PRIVACY_EVERYONE => (string)__('theme.profile.privacy_everyone'),
                            UserPrivacySetting::PRIVACY_FRIENDS => (string)__('theme.profile.privacy_friends'),
                            UserPrivacySetting::PRIVACY_NOBODY => (string)__('theme.profile.privacy_nobody'),
                        ],
                    ]) ?>
                </div>

                <div class="md:col-span-2 pt-2">
                    <?= render_form_checkbox([
                        'id' => 'show_profile_visitors',
                        'name' => 'show_profile_visitors',
                        'value' => '1',
                        'label' => (string)__('theme.profile.show_visitors'),
                        'checked' => $showVisitors,
                        'switch' => true,
                    ]) ?>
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
