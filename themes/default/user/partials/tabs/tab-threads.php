<?php

declare(strict_types=1);

$user = $user ?? null;
$uName = (string)($user->username ?? ($_SESSION['username'] ?? __('components.forum.author')));
$initials = mb_strtoupper(mb_substr($uName !== '' ? $uName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$uAvatar = (string)($avatarUrl ?? ($user->avatar ?? ''));
$userThreads = is_array($threads ?? null) ? $threads : ($userThreads ?? []);
?>
<?php if (empty($userThreads)): ?>
    <?= render_status_card([
        'variant' => 'info',
        'icon' => 'fa-solid fa-comments',
        'title' => __('theme.profile.no_threads'),
        'message' => __('theme.profile.no_threads_desc'),
    ]) ?>
<?php else: ?>
    <div class="card profile-thread-list">
        <?php foreach ($userThreads as $th): ?>
            <?php
            $thObj = is_object($th);
            $thId = (int)($thObj ? ($th->id ?? 0) : ($th['id'] ?? 0));
            $thTitle = (string)($thObj ? ($th->title ?? '') : ($th['title'] ?? ''));
            $thReplies = (int)($thObj ? ($th->reply_count ?? ($th->replies_count ?? 0)) : ($th['reply_count'] ?? ($th['replies_count'] ?? 0)));
            $thViews = (int)($thObj ? ($th->views ?? ($th->views_count ?? 0)) : ($th['views'] ?? ($th['views_count'] ?? 0)));
            $thDate = (string)($thObj ? ($th->created_at ?? '') : ($th['created_at'] ?? ''));
            $rawThAvatar = $thObj ? ($th->author_avatar ?? ($th->avatar ?? null)) : ($th['author_avatar'] ?? ($th['avatar'] ?? null));
            $itemThAvatar = !empty($rawThAvatar) ? \App\Core\UploadPathConfig::getAvatarUrl((string)$rawThAvatar) : $uAvatar;
            $thUrl = thread_url($th);
            ?>
            <a href="<?= sanitize($thUrl) ?>" class="profile-thread-item">
                <div class="profile-thread-item__avatar">
                    <?php if ($itemThAvatar !== ''): ?>
                        <img src="<?= sanitize($itemThAvatar) ?>" alt="<?= sanitize($uName) ?>" class="profile-item-avatar" />
                    <?php else: ?>
                        <div class="avatar-fallback avatar-fallback--sm profile-item-avatar"><?= sanitize($initials) ?></div>
                    <?php endif; ?>
                </div>
                <div class="profile-thread-item__main">
                    <span class="profile-thread-item__title">
                        <?= \App\Services\TextPresenter::normalizeTitle($thTitle) ?>
                    </span>
                    <span class="profile-thread-item__date"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($thDate) : substr($thDate, 0, 10)) ?></span>
                </div>
                <div class="profile-thread-item__meta flex items-center gap-2">
                    <span class="counter-badge counter-badge--replies" title="<?= sanitize(__('components.forum.replies')) ?>">
                        <i class="fa-regular fa-message"></i>
                        <span><?= $thReplies ?></span>
                    </span>
                    <span class="counter-badge counter-badge--views" title="<?= sanitize(__('components.forum.views')) ?>">
                        <i class="fa-regular fa-eye"></i>
                        <span><?= $thViews ?></span>
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
