<?php

declare(strict_types=1);

$userVisitors = is_array($visitors ?? null) ? $visitors : ($userVisitors ?? []);
?>
<?php if (empty($userVisitors)): ?>
    <?= render_status_card([
        'variant' => 'purple',
        'icon' => 'fa-solid fa-eye',
        'title' => __('theme.profile.no_visitors'),
        'message' => __('theme.profile.no_visitors_desc'),
    ]) ?>
<?php else: ?>
    <div class="profile-visitors-toolbar">
        <div class="profile-visitors-toolbar__title">
            <i class="fa-regular fa-eye text-primary"></i>
            <span><?= sanitize(__('theme.profile.visitors')) ?> (<?= count($userVisitors) ?>)</span>
        </div>
        <div class="view-mode-switcher profile-visitors-view-switcher" data-visitors-switcher data-target="profile-visitors-container" role="group" aria-label="<?= sanitize(__('components.category_list.view_grid')) ?>">
            <button type="button" class="view-mode-btn is-active" data-visitors-view="grid" title="<?= sanitize(__('components.category_list.view_grid')) ?>" aria-label="<?= sanitize(__('components.category_list.view_grid')) ?>" aria-pressed="true">
                <i class="fa-solid fa-table-cells-large"></i>
            </button>
            <button type="button" class="view-mode-btn" data-visitors-view="list" title="<?= sanitize(__('components.category_list.view_list')) ?>" aria-label="<?= sanitize(__('components.category_list.view_list')) ?>" aria-pressed="false">
                <i class="fa-solid fa-list"></i>
            </button>
        </div>
    </div>

    <div class="profile-user-grid profile-visitors-container" id="profile-visitors-container" data-view="grid">
        <?php foreach ($userVisitors as $visitor): ?>
            <?php
            $vId = (int)($visitor['id'] ?? 0);
            $vName = (string)($visitor['username'] ?? '');
            $vAvatarRaw = (string)($visitor['avatar'] ?? '');
            $vAvatar = \App\Core\UploadPathConfig::getAvatarUrl($vAvatarRaw);
            $vTitle = (string)($visitor['custom_title'] ?? '');
            $vDate = (string)($visitor['visited_at'] ?? '');
            $vInitials = mb_strtoupper(mb_substr($vName !== '' ? $vName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
            $vUrl = route('user.profile', ['username' => $vName, 'id' => (string)$vId]);
            $formattedDate = function_exists('format_localized_date') ? format_localized_date($vDate) : substr($vDate, 0, 10);
            ?>
            <a href="<?= sanitize($vUrl) ?>" class="profile-user-card profile-visitor-card">
                <div class="profile-user-card__avatar user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center">
                    <div class="avatar-fallback absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true"><?= sanitize($vInitials) ?></div>
                    <?php if ($vAvatar !== ''): ?>
                        <img src="<?= sanitize($vAvatar) ?>" alt="<?= sanitize($vName) ?>" data-avatar-img class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" loading="eager" decoding="async" />
                    <?php endif; ?>
                </div>
                <div class="profile-user-card__info">
                    <span class="profile-user-card__name"><?= sanitize($vName) ?></span>
                    <?php if ($vTitle !== ''): ?>
                        <span class="profile-user-card__title"><?= sanitize($vTitle) ?></span>
                    <?php endif; ?>
                    <span class="profile-user-card__date">
                        <i class="fa-regular fa-clock"></i>
                        <span><?= sanitize($formattedDate) ?></span>
                    </span>
                </div>
                <div class="profile-visitor-card__meta-side">
                    <span class="profile-visitor-card__badge">
                        <i class="fa-regular fa-clock"></i>
                        <span><?= sanitize($formattedDate) ?></span>
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
