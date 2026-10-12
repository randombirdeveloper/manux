<?php

declare(strict_types=1);

?>
<aside class="postbit__side-panel">
    <?php if (!empty($visibleUserFields['avatar'])): ?>
        <div class="postbit__avatar-frame" <?= $postAuthorId > 0 ? 'data-user-card-hover data-user-id="' . $postAuthorId . '"' : '' ?>>
            <span class="postbit__avatar-accent postbit__avatar-accent--tl" aria-hidden="true"></span>
            <span class="postbit__avatar-accent postbit__avatar-accent--br" aria-hidden="true"></span>
            <?php if ($postAuthorId > 0): ?>
            <a href="<?= sanitize($authorProfileUrl) ?>" class="postbit__avatar-link" aria-label="<?= sanitize($postAuthorName) ?>">
                <?php load_partial('avatar', [
                    'username' => $postAuthorName,
                    'avatarUrl' => $postAuthorAvatar,
                    'userId' => $postAuthorId,
                    'size' => 112,
                    'loading' => $postNumber > 1 ? 'lazy' : 'eager',
                    'class' => 'rounded-[14px]',
                ]); ?>
            </a>
            <?php else: ?>
            <div class="postbit__avatar-link" aria-label="<?= sanitize($postAuthorName) ?>">
                <?php load_partial('avatar', [
                    'username' => $postAuthorName,
                    'avatarUrl' => $postAuthorAvatar,
                    'userId' => 0,
                    'size' => 112,
                    'loading' => $postNumber > 1 ? 'lazy' : 'eager',
                    'class' => 'rounded-[14px]',
                ]); ?>
            </div>
            <?php endif; ?>
            <?php if ($postAuthorId > 0 && !empty($visibleUserFields['online_status']) && $hasVerifiedOnline): ?>
                <span class="postbit__online-dot <?= $postIsOnline ? 'postbit__online-dot--online' : 'postbit__online-dot--offline' ?>" title="<?= sanitize($postIsOnline ? (string)__('theme.postbit.online') : (string)__('theme.postbit.offline')) ?>"></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="postbit__side-details">
        <?php if (!empty($visibleUserFields['username'])): ?>
            <div class="postbit__side-name-wrap">
                <?php if ($postAuthorId > 0): ?>
                <a href="<?= sanitize($authorProfileUrl) ?>" class="postbit__username postbit__side-username hover:text-primary" data-user-card-hover data-user-id="<?= $postAuthorId ?>" title="<?= sanitize($postAuthorName) ?>">
                    <?= sanitize($postAuthorName) ?>
                </a>
                <?php else: ?>
                <span class="postbit__username postbit__side-username" title="<?= sanitize($postAuthorName) ?>">
                    <?= sanitize($postAuthorName) ?>
                </span>
                <?php endif; ?>
                <?php if ($isThreadOp): ?>
                    <span class="postbit__op-badge" title="<?= sanitize((string)__('theme.thread_view.op_badge')) ?>"><i class="fa-solid fa-crown text-[9px] mr-1" aria-hidden="true"></i><?= sanitize((string)__('theme.thread_view.op_badge')) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($postAuthorId <= 0): ?>
            <div class="postbit__rank-band postbit__rank-band--guest" title="<?= sanitize((string)__('threads.guest_author_prefix')) ?>">
                <span class="postbit__rank-icon" aria-hidden="true"><i class="fa-solid fa-user-secret"></i></span>
                <span class="postbit__rank-divider" aria-hidden="true"></span>
                <span class="postbit__rank-label"><?= sanitize((string)__('threads.guest_author_prefix')) ?></span>
            </div>
        <?php elseif ($showRoleBadge): ?>
            <div class="postbit__rank-band" title="<?= sanitize($postAuthorRole) ?>">
                <span class="postbit__rank-icon" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
                <span class="postbit__rank-divider" aria-hidden="true"></span>
                <span class="postbit__rank-label"><?= sanitize($postAuthorRole) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($visibleUserFields['custom_title']) && $postAuthorTitle !== ''): ?>
            <div class="postbit__user-title"><?= sanitize($postAuthorTitle) ?></div>
        <?php endif; ?>
    </div>

    <?php if ($postAuthorId > 0 && ($hasExtraStats || !empty($postAuthorStats))): ?>
        <div class="postbit__tabs" data-postbit-tabs>
            <div class="postbit__tabs-nav" role="tablist" aria-label="<?= sanitize((string)__('theme.postbit.posts')) ?>">
                <button type="button"
                        class="postbit__tab-btn postbit__tab-btn--active"
                        role="tab"
                        aria-selected="true"
                        data-postbit-tab-btn="general"
                        aria-controls="postbit-pane-general-<?= $postId ?>"
                        title="<?= sanitize((string)__('theme.postbit.tab_general')) ?>"
                        aria-label="<?= sanitize((string)__('theme.postbit.tab_general')) ?>">
                    <i class="fa-solid fa-user text-xs" aria-hidden="true"></i>
                </button>
                <button type="button"
                        class="postbit__tab-btn"
                        role="tab"
                        aria-selected="false"
                        data-postbit-tab-btn="media"
                        aria-controls="postbit-pane-media-<?= $postId ?>"
                        title="<?= sanitize((string)__('theme.postbit.tab_media')) ?>"
                        aria-label="<?= sanitize((string)__('theme.postbit.tab_media')) ?>">
                    <i class="fa-solid fa-film text-xs" aria-hidden="true"></i>
                </button>
                <button type="button"
                        class="postbit__tab-btn"
                        role="tab"
                        aria-selected="false"
                        data-postbit-tab-btn="lists"
                        aria-controls="postbit-pane-lists-<?= $postId ?>"
                        title="<?= sanitize((string)__('theme.postbit.tab_lists')) ?>"
                        aria-label="<?= sanitize((string)__('theme.postbit.tab_lists')) ?>">
                    <i class="fa-solid fa-layer-group text-xs" aria-hidden="true"></i>
                </button>
            </div>

            <div class="postbit__tab-panes">
                <div class="postbit__tab-pane postbit__tab-pane--active"
                     id="postbit-pane-general-<?= $postId ?>"
                     role="tabpanel"
                     data-postbit-pane="general">
                    <dl class="postbit__meta-list">
                        <?php if (!empty($visibleUserFields['join_date']) && $postAuthorJoined !== ''): ?>
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-regular fa-calendar"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.joined')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val" title="<?= sanitize($authorJoinedFormatted) ?>"><?= sanitize($authorJoinedFormatted) ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($visibleUserFields['posts_count']) && $postAuthorPostsCount >= 0): ?>
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-regular fa-comment-dots"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.posts')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= $postAuthorPostsCount ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($visibleUserFields['reputation'])): ?>
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-solid fa-award"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.reputation')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= $postAuthorRep ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                </div>

                <div class="postbit__tab-pane"
                     id="postbit-pane-media-<?= $postId ?>"
                     role="tabpanel"
                     data-postbit-pane="media"
                     hidden>
                    <?php if (!$canViewAuthorStats): ?>
                        <div class="postbit__privacy-card">
                            <div class="postbit__privacy-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></div>
                            <span class="postbit__privacy-title"><?= sanitize((string)__('theme.postbit.private_stats')) ?></span>
                            <span class="postbit__privacy-hint"><?= sanitize((string)__('theme.postbit.private_stats_hint')) ?></span>
                        </div>
                    <?php else: ?>
                        <dl class="postbit__meta-list">
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-solid fa-book-open"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.manga_count')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= (int)($postAuthorStats['manga_count'] ?? 0) ?></dd>
                            </div>
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-solid fa-tv"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.anime_count')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= (int)($postAuthorStats['anime_count'] ?? 0) ?></dd>
                            </div>
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-solid fa-star-half-stroke"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.mean_score')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= number_format((float)($postAuthorStats['mean_score'] ?? 0.0), 1) ?></dd>
                            </div>
                        </dl>
                    <?php endif; ?>
                </div>

                <div class="postbit__tab-pane"
                     id="postbit-pane-lists-<?= $postId ?>"
                     role="tabpanel"
                     data-postbit-pane="lists"
                     hidden>
                    <?php if (!$canViewAuthorStats): ?>
                        <div class="postbit__privacy-card">
                            <div class="postbit__privacy-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></div>
                            <span class="postbit__privacy-title"><?= sanitize((string)__('theme.postbit.private_stats')) ?></span>
                            <span class="postbit__privacy-hint"><?= sanitize((string)__('theme.postbit.private_stats_hint')) ?></span>
                        </div>
                    <?php else: ?>
                        <dl class="postbit__meta-list">
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-solid fa-list-check"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.custom_lists_count')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= (int)($postAuthorStats['custom_lists_count'] ?? 0) ?></dd>
                            </div>
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-solid fa-layer-group"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.tier_lists_count')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= (int)($postAuthorStats['tier_lists_count'] ?? 0) ?></dd>
                            </div>
                            <div class="postbit__meta-row">
                                <dt class="postbit__meta-key">
                                    <span class="postbit__stat-trapezoid" aria-hidden="true"><i class="fa-solid fa-bookmark"></i></span>
                                    <span><?= sanitize((string)__('theme.postbit.bookmarks_count')) ?></span>
                                </dt>
                                <dd class="postbit__meta-val font-mono"><?= (int)($postAuthorStats['bookmarks_count'] ?? 0) ?></dd>
                            </div>
                        </dl>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($postAuthorId > 0): ?>
    <div class="postbit__side-action">
        <button type="button"
                class="postbit__member-info-btn postbit__member-info-btn--side"
                data-user-card-trigger
                data-card-mode="compact"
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
                aria-label="<?= sanitize((string)__('threads.member_actions')) ?>"
                title="<?= sanitize((string)__('threads.member_actions')) ?>">
            <i class="fa-solid fa-user-gear text-[11px]" aria-hidden="true"></i>
            <span><?= sanitize((string)__('threads.member_actions')) ?></span>
        </button>
    </div>
    <?php endif; ?>
</aside>
