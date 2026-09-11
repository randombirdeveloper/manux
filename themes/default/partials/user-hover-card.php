<?php

declare(strict_types=1);

$currentUserId = function_exists('current_user_id') ? (current_user_id() ?? 0) : 0;
$blockPluginEnabled = function_exists('plugin_active') ? plugin_active('user_block') : false;
$dmPluginEnabled = function_exists('plugin_active') ? plugin_active('direct_message') : false;

$userCardI18n = [
    'block' => (string)__('theme.user_card.block'),
    'unblock' => (string)__('theme.user_card.unblock'),
    'blockConfirm' => (string)__('theme.user_card.block_confirm'),
    'blockedSuccess' => (string)__('theme.user_card.blocked_success'),
    'unblockedSuccess' => (string)__('theme.user_card.unblocked_success'),
    'blockTitle' => (string)__('theme.user_card.block_title'),
    'confirmBtn' => (string)__('theme.user_card.confirm_btn'),
    'cancelBtn' => (string)__('theme.user_card.cancel_btn'),
    'unauthorized' => (string)__('theme.user_card.unauthorized'),
    'forbidden' => (string)__('theme.user_card.forbidden'),
    'rateLimited' => (string)__('theme.user_card.rate_limited'),
    'blockedNotice' => (string)__('theme.user_card.blocked_notice'),
    'showContent' => (string)__('theme.user_card.show_content'),
    'hideContent' => (string)__('theme.user_card.hide_content'),
];
?>
<dialog id="user-hover-card" 
     class="user-hover-card" 
     aria-labelledby="user-card-name" 
     aria-modal="false" 
     aria-hidden="true" 
     tabindex="-1"
     data-current-user-id="<?= $currentUserId ?>"
     data-block-enabled="<?= $blockPluginEnabled ? 'true' : 'false' ?>"
     data-dm-enabled="<?= $dmPluginEnabled ? 'true' : 'false' ?>"
     data-i18n="<?= htmlspecialchars((string)json_encode($userCardI18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?>"
     hidden>
    <div class="user-hover-card__backdrop" data-user-card-close></div>
    <div class="user-hover-card__panel">
        <div class="user-hover-card__header">
            <div class="user-hover-card__identity">
                <div class="user-hover-card__avatar-wrap">
                    <img alt="" class="user-hover-card__avatar" data-card-avatar hidden />
                    <div class="user-hover-card__avatar-fallback" data-card-avatar-fallback></div>
                </div>
                <div class="user-hover-card__user-info">
                    <div class="user-hover-card__username font-bold text-white text-base leading-tight" id="user-card-name" data-card-username></div>
                    <div class="user-hover-card__role text-xs text-primary font-medium" data-card-role></div>
                    <div class="user-hover-card__title text-xs text-muted" data-card-title hidden></div>
                </div>
            </div>
            <button type="button" class="user-hover-card__close-btn btn btn--ghost btn--icon btn--xs" data-user-card-close aria-label="<?= htmlspecialchars((string)__('theme.user_card.close')) ?>" title="<?= htmlspecialchars((string)__('theme.user_card.close')) ?>">
                <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
            </button>
        </div>

        <div class="user-hover-card__stats grid grid-cols-2 gap-2 my-3 pt-3 border-t border-white/10 text-xs">
            <div class="user-hover-card__stat p-2 rounded-lg bg-surface-elevated flex flex-col">
                <span class="text-muted text-[11px]"><?= htmlspecialchars((string)__('theme.postbit.posts')) ?></span>
                <span class="font-bold text-white text-sm" data-card-posts>0</span>
            </div>
            <div class="user-hover-card__stat p-2 rounded-lg bg-surface-elevated flex flex-col">
                <span class="text-muted text-[11px]"><?= htmlspecialchars((string)__('theme.postbit.reputation')) ?></span>
                <span class="font-bold text-white text-sm" data-card-reputation>0</span>
            </div>
            <div class="user-hover-card__stat p-2 rounded-lg bg-surface-elevated flex flex-col col-span-2">
                <span class="text-muted text-[11px]"><?= htmlspecialchars((string)__('theme.postbit.joined')) ?></span>
                <span class="font-medium text-white text-xs" data-card-joined>-</span>
            </div>
        </div>

        <div class="user-hover-card__actions flex flex-col gap-2 pt-2">
            <a href="#" class="btn btn--outline btn--sm w-full justify-center text-xs" data-card-profile-link>
                <i class="fa-regular fa-user mr-1.5" aria-hidden="true"></i>
                <span><?= htmlspecialchars((string)__('theme.user_card.view_profile')) ?></span>
            </a>

            <button type="button" class="btn btn--primary btn--sm w-full justify-center text-xs" data-card-dm-btn hidden>
                <i class="fa-regular fa-paper-plane mr-1.5" aria-hidden="true"></i>
                <span><?= htmlspecialchars((string)__('theme.user_card.send_message')) ?></span>
            </button>
        </div>

        <div class="user-hover-card__footer pt-3 mt-3 border-t border-white/10" data-card-block-section hidden>
            <button type="button" class="btn btn--ghost btn--sm w-full justify-center text-xs text-rose-400 hover:text-rose-300 hover:bg-rose-500/10" data-card-block-btn>
                <i class="fa-solid fa-ban mr-1.5" aria-hidden="true"></i>
                <span data-card-block-label><?= htmlspecialchars((string)__('theme.user_card.block')) ?></span>
            </button>
        </div>
    </div>
</dialog>
