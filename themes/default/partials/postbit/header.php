<?php

declare(strict_types=1);

?>
<div class="postbit__header">
    <div class="postbit__header-user">
        <?php if (!empty($visibleUserFields['avatar'])): ?>
            <div class="postbit__avatar-wrap" <?= $postAuthorId > 0 ? 'data-user-card-hover data-user-id="' . $postAuthorId . '"' : '' ?>>
                <?php if ($postAuthorId > 0): ?>
                <a href="<?= sanitize($authorProfileUrl) ?>" class="block" aria-label="<?= sanitize($postAuthorName) ?>">
                    <?php load_partial('avatar', [
                        'username' => $postAuthorName,
                        'avatarUrl' => $postAuthorAvatar,
                        'userId' => $postAuthorId,
                        'size' => 44,
                        'loading' => $postNumber > 1 ? 'lazy' : 'eager',
                        'class' => 'rounded-xl',
                    ]); ?>
                </a>
                <?php else: ?>
                <div class="block" aria-label="<?= sanitize($postAuthorName) ?>">
                    <?php load_partial('avatar', [
                        'username' => $postAuthorName,
                        'avatarUrl' => $postAuthorAvatar,
                        'userId' => 0,
                        'size' => 44,
                        'loading' => $postNumber > 1 ? 'lazy' : 'eager',
                        'class' => 'rounded-xl',
                    ]); ?>
                </div>
                <?php endif; ?>
                <?php if ($postAuthorId > 0 && !empty($visibleUserFields['online_status']) && $hasVerifiedOnline): ?>
                    <span class="postbit__online-dot <?= $postIsOnline ? 'postbit__online-dot--online' : 'postbit__online-dot--offline' ?>" title="<?= sanitize($postIsOnline ? (string)__('theme.postbit.online') : (string)__('theme.postbit.offline')) ?>"></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="postbit__user-info">
            <div class="postbit__user-main">
                <?php if (!empty($visibleUserFields['username'])): ?>
                    <?php if ($postAuthorId > 0): ?>
                    <a href="<?= sanitize($authorProfileUrl) ?>" class="postbit__username hover:text-primary font-bold" data-user-card-hover data-user-id="<?= $postAuthorId ?>" title="<?= sanitize($postAuthorName) ?>">
                        <?= sanitize($postAuthorName) ?>
                    </a>
                    <?php else: ?>
                    <span class="postbit__username font-bold" title="<?= sanitize($postAuthorName) ?>">
                        <?= sanitize($postAuthorName) ?>
                    </span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($isThreadOp): ?>
                    <span class="postbit__op-badge" title="<?= sanitize((string)__('theme.thread_view.op_badge')) ?>"><i class="fa-solid fa-crown text-[9px] mr-1" aria-hidden="true"></i><?= sanitize((string)__('theme.thread_view.op_badge')) ?></span>
                <?php endif; ?>

                <?php if ($postAuthorId <= 0): ?>
                    <span class="postbit__user-badge postbit__user-badge--guest"><?= sanitize((string)__('threads.guest_author_prefix')) ?></span>
                <?php elseif ($showRoleBadge): ?>
                    <span class="postbit__user-badge"><?= sanitize($postAuthorRole) ?></span>
                <?php endif; ?>

                <?php if (!empty($visibleUserFields['custom_title']) && $postAuthorTitle !== ''): ?>
                    <span class="postbit__user-title"><?= sanitize($postAuthorTitle) ?></span>
                <?php endif; ?>
            </div>

            <div class="postbit__header-sub">
                <time datetime="<?= sanitize($postCreatedAt) ?>" class="postbit__date"><i class="fa-regular fa-clock mr-1 text-[10px]" aria-hidden="true"></i><?= sanitize($displayDate) ?></time>
                <?php if (!empty($lastReadPostId) && $postId > (int)$lastReadPostId): ?>
                    <span class="badge badge--primary text-[10px]">
                        <i class="fa-solid fa-sparkles mr-1" aria-hidden="true"></i><?= sanitize((string)__('theme.read_position.new_posts')) ?>
                    </span>
                <?php endif; ?>
                <?php if ($isSolution): ?>
                    <span class="badge badge--success text-[10px]">
                        <i class="fa-solid fa-check mr-1" aria-hidden="true"></i><?= sanitize(__('theme.postbit.solution')) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($postAuthorId > 0): ?>
        <div class="postbit__user-action">
            <button type="button"
                    class="postbit__member-info-btn postbit__member-info-btn--header"
                    data-user-card-trigger
                    data-card-mode="detailed"
                    aria-controls="user-hover-card"
                    data-user-id="<?= $postAuthorId ?>"
                    data-username="<?= sanitize($postAuthorName) ?>"
                    data-avatar="<?= sanitize(!empty($visibleUserFields['avatar']) ? $postAuthorAvatar : '') ?>"
                    data-role="<?= sanitize($showRoleBadge ? $postAuthorRole : '') ?>"
                    data-title="<?= sanitize(!empty($visibleUserFields['custom_title']) ? $postAuthorTitle : '') ?>"
                    data-posts="<?= !empty($visibleUserFields['posts_count']) ? $postAuthorPostsCount : '' ?>"
                    data-reputation="<?= !empty($visibleUserFields['reputation']) ? $postAuthorRep : '' ?>"
                    data-joined="<?= sanitize(!empty($visibleUserFields['join_date']) ? (function_exists('format_localized_date') ? format_localized_date($postAuthorJoined) : substr($postAuthorJoined, 0, 10)) : '') ?>"
                    data-profile-url="<?= sanitize($authorProfileUrl) ?>"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    aria-label="<?= sanitize((string)__('threads.member_info')) ?>"
                    title="<?= sanitize((string)__('threads.member_info')) ?>">
                <i class="fa-solid fa-circle-info text-[11px]" aria-hidden="true"></i>
                <span><?= sanitize((string)__('threads.member_info')) ?></span>
            </button>
        </div>
        <?php endif; ?>
    </div>

    <div class="postbit__header-actions">
        <span class="postbit__number">#<?= $postNumber ?></span>
        <a href="#post-<?= $postId ?>"
           class="postbit__permalink"
           data-action="copy-permalink"
           data-post-id="<?= $postId ?>"
           data-copied-msg="<?= sanitize((string)__('theme.share.link_copied')) ?>"
           role="button"
           aria-label="<?= sanitize((string)__('threads.link_to_post')) ?>"
           title="<?= sanitize((string)__('threads.link_to_post')) ?>">
            <i class="fa-solid fa-link text-xs" aria-hidden="true"></i>
        </a>

        <?php if ($hasPostMenu): ?>
            <div class="dropdown postbit__menu-dropdown">
                <button type="button" class="btn btn--ghost btn--icon btn--xs dropdown-toggle" aria-expanded="false" aria-haspopup="true" aria-label="<?= sanitize((string)__('threads.more_actions')) ?>" title="<?= sanitize((string)__('threads.more_actions')) ?>">
                    <i class="fa-solid fa-ellipsis text-xs" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu--right text-xs">
                    <?php if ($canEditThis && $postNumber === 1 && isset($thread) && is_object($thread)): ?>
                        <a href="<?= sanitize(route('threads.edit', ['id' => $thread->id])) ?>" class="dropdown-item">
                            <i class="fa-solid fa-pen-to-square mr-1.5" aria-hidden="true"></i><?= sanitize(__('theme.postbit.edit')) ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($canDeleteThis): ?>
                        <button type="button" class="dropdown-item dropdown-item--danger w-full text-left" data-action="delete-post" data-post-id="<?= $postId ?>" data-delete-url="<?= sanitize(route('api.v1.delete.posts.id', ['id' => $postId]), 'url') ?>" data-confirm="<?= sanitize(__('theme.postbit.delete_confirm')) ?>" data-swal-confirm-text="<?= sanitize(__('theme.postbit.delete')) ?>" data-swal-cancel-text="<?= sanitize(__('admin.common.cancel')) ?>" data-swal-post-deleted="<?= sanitize(__('theme.postbit.delete_success')) ?>">
                            <i class="fa-solid fa-trash mr-1.5" aria-hidden="true"></i><?= sanitize(__('theme.postbit.delete')) ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($canReportThis): ?>
                        <button type="button" class="dropdown-item w-full text-left text-dim" data-report-post="<?= $postId ?>" data-post-id="<?= $postId ?>" aria-label="<?= sanitize(__('theme.postbit.report')) ?>" data-report-title="<?= sanitize(__('theme.postbit.report_title')) ?>" data-report-placeholder="<?= sanitize(__('theme.postbit.report_placeholder')) ?>" data-report-submit="<?= sanitize(__('messages.submit')) ?>" data-report-cancel="<?= sanitize(__('admin.common.cancel')) ?>" data-report-required="<?= sanitize(__('theme.postbit.report_reason_required')) ?>" data-report-success="<?= sanitize(__('theme.postbit.report_success')) ?>" data-report-fail="<?= sanitize(__('theme.postbit.operation_failed')) ?>">
                            <i class="fa-solid fa-flag mr-1.5" aria-hidden="true"></i><?= sanitize(__('theme.postbit.report')) ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
