<?php

declare(strict_types=1);

use App\Domain\Entities\Role;

$user = $user ?? null;
$currentUserId = (int)(current_user_id() ?? 0);
$userId = (int)($user->id ?? 0);
$isSelf = $currentUserId > 0 && $currentUserId === $userId;

$uName = (string)($user->username ?? ($_SESSION['username'] ?? __('components.forum.author')));
$uEmail = (string)($user->email ?? '');
$uRoleId = (int)($user->role_id ?? 5);
$uRole = (string)($user->role ?? ($user->role_name ?? __('components.navbar.members')));
$uRep = (int)($user->reputation ?? ($_SESSION['reputation'] ?? 0));
$uAvatar = (string)($user->avatar ?? '');
$uJoined = (string)($user->created_at ?? '');
$uCustomTitle = (string)($user->custom_title ?? '');
$uSignature = (string)($user->signature ?? '');
$uPostCount = (int)($user->post_count ?? 0);
$initials = mb_strtoupper(mb_substr($uName !== '' ? $uName : 'M', 0, 2, 'UTF-8'), 'UTF-8');

$badgeClass = 'badge--primary';
if ($uRoleId === Role::ROLE_SUPER_ADMIN || $uRoleId === Role::ROLE_ADMIN || $uRole === 'admin') {
    $badgeClass = 'badge--danger';
} elseif ($uRoleId === Role::ROLE_MODERATOR || $uRole === 'moderator') {
    $badgeClass = 'badge--warning';
}

$userThreads = is_array($threads ?? null) ? $threads : [];
?>
<div class="site-container py-6">
    <div class="profile-hero">
        <div class="profile-cover"></div>
        <div class="profile-header">
            <div class="profile-header__main">
                <div class="profile-avatar-wrap">
                    <?php if ($uAvatar !== ''): ?>
                        <img src="<?= htmlspecialchars($uAvatar) ?>" alt="<?= htmlspecialchars($uName) ?>" class="profile-avatar" />
                    <?php else: ?>
                        <div class="avatar-fallback"><?= htmlspecialchars($initials) ?></div>
                    <?php endif; ?>
                </div>

                <div class="profile-details">
                    <div class="profile-header__badges">
                        <h1 class="profile-name"><?= htmlspecialchars($uName) ?></h1>
                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($uRole) ?></span>
                        <?php if ($uCustomTitle !== ''): ?>
                            <span class="text-xs text-muted italic"><?= htmlspecialchars($uCustomTitle) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($isSelf && $uEmail !== ''): ?>
                        <p class="profile-email"><?= htmlspecialchars($uEmail) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($isSelf): ?>
                <div class="profile-header__action">
                    <a href="#tab-settings" class="btn btn--outline btn--sm tab-link" data-target="#tab-settings">
                        <i class="fa-solid fa-pen-to-square mr-1.5"></i><?= htmlspecialchars(__('theme.profile.edit_avatar')) ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="profile-stats-grid">
        <div class="profile-stat-card">
            <div class="flex items-center justify-between">
                <span class="profile-stat-label"><?= htmlspecialchars(__('theme.profile.joined_date')) ?></span>
                <i class="fa-regular fa-calendar text-muted text-xs"></i>
            </div>
            <span class="profile-stat-value"><?= htmlspecialchars(substr($uJoined, 0, 10)) ?></span>
        </div>
        <div class="profile-stat-card">
            <div class="flex items-center justify-between">
                <span class="profile-stat-label"><?= htmlspecialchars(__('theme.profile.reputation_points')) ?></span>
                <i class="fa-solid fa-award text-primary text-xs"></i>
            </div>
            <span class="profile-stat-value profile-stat-value--primary"><?= $uRep ?></span>
        </div>
        <div class="profile-stat-card">
            <div class="flex items-center justify-between">
                <span class="profile-stat-label"><?= htmlspecialchars(__('theme.profile.threads')) ?></span>
                <i class="fa-regular fa-comment-dots text-muted text-xs"></i>
            </div>
            <span class="profile-stat-value"><?= count($userThreads) ?></span>
        </div>
        <div class="profile-stat-card">
            <div class="flex items-center justify-between">
                <span class="profile-stat-label"><?= htmlspecialchars(__('theme.profile.total_posts')) ?></span>
                <i class="fa-solid fa-pen-nib text-muted text-xs"></i>
            </div>
            <span class="profile-stat-value"><?= $uPostCount > 0 ? $uPostCount : count($userThreads) ?></span>
        </div>
    </div>

    <div class="tabs">
        <ul class="tabs-nav" role="tablist">
            <li class="tab-item">
                <button type="button" class="tab-link tab-link--active" data-target="#tab-threads" role="tab" aria-selected="true">
                    <i class="fa-solid fa-comments text-xs"></i>
                    <span><?= htmlspecialchars(__('theme.profile.threads')) ?></span>
                </button>
            </li>
            <li class="tab-item">
                <button type="button" class="tab-link" data-target="#tab-about" role="tab" aria-selected="false">
                    <i class="fa-solid fa-address-card text-xs"></i>
                    <span><?= htmlspecialchars(__('theme.profile.about')) ?></span>
                </button>
            </li>
            <?php if ($isSelf): ?>
                <li class="tab-item">
                    <button type="button" class="tab-link" data-target="#tab-settings" role="tab" aria-selected="false">
                        <i class="fa-solid fa-gear text-xs"></i>
                        <span><?= htmlspecialchars(__('theme.profile.settings')) ?></span>
                    </button>
                </li>
            <?php endif; ?>
        </ul>

        <div class="tab-content">
            <div class="tab-pane active" id="tab-threads" role="tabpanel">
                <?php if (empty($userThreads)): ?>
                    <div class="card p-8 text-center text-muted">
                        <i class="fa-regular fa-comment-dots text-2xl mb-2 block text-dim"></i>
                        <p class="text-xs m-0"><?= htmlspecialchars(__('theme.profile.no_threads')) ?></p>
                    </div>
                <?php else: ?>
                    <div class="card profile-thread-list">
                        <?php foreach ($userThreads as $th): ?>
                            <?php
                            $thObj = is_object($th);
                            $thId = (int)($thObj ? ($th->id ?? 0) : ($th['id'] ?? 0));
                            $thTitle = (string)($thObj ? ($th->title ?? '') : ($th['title'] ?? ''));
                            $thReplies = (int)($thObj ? ($th->reply_count ?? ($th->replies_count ?? 0)) : ($th['reply_count'] ?? ($th['replies_count'] ?? 0)));
                            $thViews = (int)($thObj ? ($th->views_count ?? 0) : ($th['views_count'] ?? 0));
                            $thDate = (string)($thObj ? ($th->created_at ?? '') : ($th['created_at'] ?? ''));
                            $thUrl = function_exists('route') ? route('threads.show', ['id' => $thId]) : url('/threads/' . $thId);
                            ?>
                            <div class="profile-thread-item">
                                <div class="profile-thread-item__main">
                                    <a href="<?= htmlspecialchars($thUrl) ?>" class="profile-thread-item__title">
                                        <?= \App\Services\TextPresenter::normalizeTitle($thTitle) ?>
                                    </a>
                                    <span class="profile-thread-item__date"><?= htmlspecialchars(substr($thDate, 0, 10)) ?></span>
                                </div>
                                <div class="profile-thread-item__meta">
                                    <span title="<?= htmlspecialchars(__('components.forum.replies')) ?>">
                                        <i class="fa-regular fa-message mr-1"></i><?= $thReplies ?>
                                    </span>
                                    <span title="<?= htmlspecialchars(__('components.forum.views')) ?>">
                                        <i class="fa-regular fa-eye mr-1"></i><?= $thViews ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane" id="tab-about" role="tabpanel">
                <div class="card p-6">
                    <h3 class="page-title text-sm mb-3"><?= htmlspecialchars(__('theme.postbit.signature')) ?></h3>
                    <?php if ($uSignature !== ''): ?>
                        <div class="text-xs text-muted leading-relaxed">
                            <?= nl2br(htmlspecialchars($uSignature)) ?>
                        </div>
                    <?php else: ?>
                        <p class="text-xs text-dim m-0"><?= htmlspecialchars(__('theme.profile.about_empty')) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($isSelf): ?>
                <div class="tab-pane" id="tab-settings" role="tabpanel">
                    <div class="card p-6">
                        <h3 class="page-title text-sm mb-4"><?= htmlspecialchars(__('theme.profile.settings')) ?></h3>
                        <form id="theme-preferences-form" action="<?= htmlspecialchars(function_exists('route') ? route('api.v1.put.user.theme.preferences') : url('/api/v1/user/theme-preferences')) ?>" method="POST" class="profile-settings-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_method" value="PUT" />
                            <div class="profile-settings-grid">
                                <div>
                                    <label class="form-label mb-1"><?= htmlspecialchars(__('theme.header.toggle_theme')) ?></label>
                                    <select name="mode" class="form-select">
                                        <option value="dark"><?= htmlspecialchars(__('theme.presets.default_dark')) ?></option>
                                        <option value="light"><?= htmlspecialchars(__('theme.presets.default_light')) ?></option>
                                    </select>
                                </div>

                                <div>
                                    <label class="form-label mb-1"><?= htmlspecialchars(__('theme.postbit_orientation')) ?></label>
                                    <select name="postbit_orientation" class="form-select">
                                        <option value="horizontal"><?= htmlspecialchars(__('theme.orientation_horizontal')) ?></option>
                                        <option value="vertical"><?= htmlspecialchars(__('theme.orientation_vertical')) ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="profile-settings-actions">
                                <button type="submit" class="btn btn--primary">
                                    <i class="fa-solid fa-floppy-disk mr-1.5"></i><?= htmlspecialchars(__('theme.profile.save_preferences')) ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (isset($forumStats) && is_array($forumStats)): ?>
        <div class="mt-8">
            <?php \App\View\ViewRenderer::include(dirname(__DIR__) . '/partials/forum-statistics.php', array_merge(get_defined_vars(), ['stats' => $forumStats])); ?>
        </div>
    <?php endif; ?>
</div>
