<?php

declare(strict_types=1);

$user = $user ?? null;
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
$userId = (int)($user->id ?? (current_user_id() ?? 0));
$tenantId = 'default';

$pref = null;
if (function_exists('app') && app()->has(\App\Domain\Repositories\UserPreferenceRepositoryInterface::class)) {
    try {
        $pref = app(\App\Domain\Repositories\UserPreferenceRepositoryInterface::class)->findByUser($userId, $tenantId);
    } catch (\Throwable) {
        $pref = null;
    }
}

$feedTab = (string)($pref->default_feed_tab ?? 'community');
$revision = (int)($pref->revision ?? 1);
?>
<div class="profile-content-wrap space-y-6" id="profile-preferences-settings">
    <div class="profile-content-header mb-4">
        <h1 class="text-2xl font-bold text-color mb-1"><?= sanitize(__('theme.profile_nav.preferences')) ?></h1>
        <p class="text-sm text-muted m-0"><?= sanitize(__('theme.profile_nav.manage_account')) ?></p>
    </div>

    <div class="card p-6 border rounded-xl">
        <form id="profile-preferences-form" class="space-y-6" data-ajax-profile-form method="POST" action="/api/v1/user/preferences/feed-tab">
            <input type="hidden" name="_method" value="PUT" />
            <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />
            <input type="hidden" name="revision" value="<?= $revision ?>" />

            <div class="form-group space-y-3">
                <label class="block text-sm font-semibold text-color">
                    <?= sanitize(__('feeds.default_tab') ?? __('theme.profile_nav.preferences')) ?>
                </label>

                <div class="space-y-3">
                    <?= render_form_radio([
                        'id' => 'feed_tab_community',
                        'name' => 'default_feed_tab',
                        'value' => 'community',
                        'label' => (string)(__('feeds.tabs.community') ?? __('theme.profile.threads')),
                        'description' => (string)(__('feeds.tabs.community_desc') ?? ''),
                        'checked' => $feedTab === 'community',
                        'card' => true,
                    ]) ?>

                    <?= render_form_radio([
                        'id' => 'feed_tab_personal',
                        'name' => 'default_feed_tab',
                        'value' => 'personal',
                        'label' => (string)(__('feeds.tabs.personal') ?? __('theme.profile_nav.subscriptions')),
                        'description' => (string)(__('feeds.tabs.personal_desc') ?? ''),
                        'checked' => $feedTab === 'personal',
                        'card' => true,
                    ]) ?>
                </div>
            </div>

            <div class="flex items-center justify-end pt-4 border-t">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i><?= sanitize(__('members.save_changes')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
