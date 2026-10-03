<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('theme_postbit_js')->enqueue('theme_code_highlight_js');

use App\Events\Hook;
use App\View\AvatarIdentityResolver;

if (!isset($post)) {
    return;
}

$isObj = is_object($post);
$postId = (int)($isObj ? ($post->id ?? 0) : ($post['id'] ?? 0));
$postAuthorId = (int)($isObj ? ($post->user_id ?? 0) : ($post['user_id'] ?? 0));
$anonFallback = (string)__('threads.anonymous_author');
$postAuthorName = (string)($isObj
    ? ($post->author_name ?? ($post->username ?? ''))
    : ($post['author_name'] ?? ($post['username'] ?? '')));
if ($postAuthorName === '') {
    $postAuthorName = $anonFallback;
}
$postAuthorAvatar = (string)($isObj
    ? ($post->author_avatar ?? ($post->avatar ?? ''))
    : ($post['author_avatar'] ?? ($post['avatar'] ?? '')));
$postAuthorRole = (string)($isObj ? ($post->role_name ?? '') : ($post['role_name'] ?? ''));
$postAuthorTitle = (string)($isObj ? ($post->custom_title ?? '') : ($post['custom_title'] ?? ''));
$postAuthorPostsCount = (int)($isObj ? ($post->author_posts_count ?? 0) : ($post['author_posts_count'] ?? 0));
$postAuthorJoined = (string)($isObj ? ($post->author_joined ?? '') : ($post['author_joined'] ?? ''));
$postAuthorRep = (int)($isObj ? ($post->author_reputation ?? 0) : ($post['author_reputation'] ?? 0));
$hasVerifiedOnline = $isObj ? isset($post->is_online) : isset($post['is_online']);
$postIsOnline = !empty($isObj ? ($post->is_online ?? false) : ($post['is_online'] ?? false));
$postCreatedAt = (string)($isObj ? ($post->created_at ?? '') : ($post['created_at'] ?? ''));
$postNumber = (int)($postIndex ?? 1);
$isSolution = !empty($isObj ? ($post->is_solution ?? false) : ($post['is_solution'] ?? false));
$isFirstPost = $postNumber === 1;
$postContent = (string)($isObj ? ($post->content ?? '') : ($post['content'] ?? ''));
$postSignature = (string)($isObj ? ($post->signature ?? '') : ($post['signature'] ?? ''));

$currentUserId = current_user_id() ?? 0;
$currentUserRoleId = (int)($_SESSION['role_id'] ?? 2);
$currentUserRep = (int)($_SESSION['reputation'] ?? 0);
$isAuthor = $currentUserId > 0 && $currentUserId === $postAuthorId;

$isThreadOp = false;
if (isset($thread)) {
    $tUserId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
    $isThreadOp = ($tUserId > 0 && $postAuthorId > 0 && $tUserId === $postAuthorId);
}

$postbitConfig = (array)($postbitConfig ?? []);
$visibleActions = array_merge([
    'quote' => true,
    'reply' => true,
    'edit' => true,
    'delete' => true,
    'report' => true,
    'reactions' => true,
], (array)($postbitConfig['visible_actions'] ?? []));

$visibleUserFields = array_merge([
    'avatar' => true,
    'username' => true,
    'badge' => true,
    'custom_title' => true,
    'posts_count' => true,
    'join_date' => true,
    'reputation' => true,
    'online_status' => true,
], (array)($postbitConfig['visible_user_fields'] ?? []));

$signatureVisible = (bool)($postbitConfig['signature_visible'] ?? true);

$membersFallback = (string)__('components.navbar.members');
if ($postAuthorId > 0 && isset($authorsMap[$postAuthorId]) && $authorsMap[$postAuthorId]) {
    $authorObj = $authorsMap[$postAuthorId];
    if ($postAuthorName === $anonFallback || $postAuthorName === '') {
        $postAuthorName = (string)($authorObj->username ?? $postAuthorName);
    }
    if ($postAuthorAvatar === '') {
        $postAuthorAvatar = (string)($authorObj->avatar ?? '');
    }
    if ($postAuthorRole === '') {
        $postAuthorRole = (string)($authorObj->role_name ?? ($authorObj->role ?? ''));
    }
    if ($postAuthorJoined === '') {
        $postAuthorJoined = (string)($authorObj->created_at ?? '');
    }
    if ($postAuthorRep === 0 && isset($authorObj->reputation)) {
        $postAuthorRep = (int)$authorObj->reputation;
    }
    if (isset($authorObj->is_online)) {
        $hasVerifiedOnline = true;
        $postIsOnline = !empty($authorObj->is_online);
    }
}
$postAuthorAvatar = \App\Core\UploadPathConfig::getAvatarUrl($postAuthorAvatar);
$showRoleBadge = !empty($visibleUserFields['badge']) && $postAuthorRole !== '' && $postAuthorRole !== $membersFallback;

$isLocked = !empty($thread->is_locked);
$replyAvail = $replyAvailability ?? [];
$isGuest = !empty($replyAvail['is_guest']) || ($currentUserId <= 0);
$canReply = !empty($replyAvail['can_reply']) || (empty($replyAvail) && !$isLocked && $currentUserId > 0);
$threadTarget = (isset($thread) && is_object($thread)) ? $thread : (int)($post->thread_id ?? 0);
$threadUrl = thread_url($threadTarget);
$loginUrl = (string)($replyAvail['login_url'] ?? (route('login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));

$postsPerms = $postsPermissions ?? [];
$canManageThreads = !empty($postsPerms['can_manage_threads']);
$canDeleteAnyPost = !empty($postsPerms['can_delete_any_post']);
$canEditOwnPost = !empty($postsPerms['can_edit_own_post']) || ($currentUserId > 0);
$canDeleteOwnPost = !empty($postsPerms['can_delete_own_post']) || ($currentUserId > 0);

$canEditThis = !empty($visibleActions['edit']) && (($isAuthor && $canEditOwnPost && !$isLocked) || $canManageThreads) && $postId > 0 && isset($thread) && is_object($thread);
$canDeleteThis = !empty($visibleActions['delete']) && (($isAuthor && $canDeleteOwnPost && !$isLocked) || $canDeleteAnyPost) && $postId > 0 && $postNumber > 1;
$canReportThis = !empty($visibleActions['report']) && $currentUserId > 0 && !$isAuthor && $postId > 0;
$hasPostMenu = $canEditThis || $canDeleteThis || $canReportThis;

$postContentFormat = (string)($isObj ? ($post->content_format ?? 'legacy_auto') : ($post['content_format'] ?? 'legacy_auto'));
$formatter = new \App\View\Editor\MarkdownEditorFormatter();
$richContext = new \App\Application\DTOs\RichContentContext(
    contentFormat: $postContentFormat,
    viewerUserId: $currentUserId > 0 ? $currentUserId : null,
    threadId: $threadId ?? ($isObj ? ($post->thread_id ?? null) : ($post['thread_id'] ?? null)),
    postId: $postId > 0 ? $postId : null
);
$renderedMarkdown = $formatter->render((string)$postContent, $richContext);

$threadId = $threadId ?? ($isObj ? ($post->thread_id ?? null) : ($post['thread_id'] ?? null));
if ($threadId === null && isset($thread)) {
    $threadId = is_object($thread) ? ($thread->id ?? null) : ($thread['id'] ?? null);
}

$filteredContent = class_exists(Hook::class)
    ? Hook::applyFilters('post.content.filter', $renderedMarkdown, [
        'viewer_reputation' => $currentUserRep,
        'viewer_role_id' => $currentUserRoleId,
        'user_id' => $currentUserId,
        'thread_id' => $threadId,
        'post_id' => $postId,
    ])
    : $renderedMarkdown;

$blockRendered = \App\Plugins\Registry\ContentBlockRegistry::getInstance()->parseAndRender(
    (string)$filteredContent,
    $currentUserId > 0 ? $currentUserId : null,
    ['thread_id' => $threadId, 'post_id' => $postId]
);

$ugcProcessor = new \App\Seo\UgcLinkProcessor();
$renderedContent = $ugcProcessor->process($blockRendered);

$postAttachmentsHtml = function_exists('render_slot') ? render_slot('post.attachments', ['post_id' => $postId]) : '';

$orientation = (string)($postbitOrientation ?? 'vertical');
$orientation = in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'vertical';
$authorInitials = AvatarIdentityResolver::resolveInitials($postAuthorName);
$paletteIndex = AvatarIdentityResolver::resolvePaletteIndex($postAuthorName, $postAuthorId);

$postAuthorStats = (array)($isObj ? ($post->authorStats ?? ($post->author_stats ?? [])) : ($post['authorStats'] ?? ($post['author_stats'] ?? [])));
if (empty($postAuthorStats) && $postAuthorId > 0 && class_exists(\App\Services\PostbitAuthorStatsEnricher::class)) {
    $enricher = new \App\Services\PostbitAuthorStatsEnricher();
    $batchStats = $enricher->enrichBatch([$postAuthorId], $currentUserId, in_array($currentUserRoleId, [1, 2], true));
    $postAuthorStats = $batchStats[$postAuthorId] ?? [];
}
$canViewAuthorStats = !empty($postAuthorStats['can_view_stats']);
$authorJoinedFormatted = function_exists('format_localized_date') ? format_localized_date($postAuthorJoined) : substr($postAuthorJoined, 0, 10);

$hasExtraStats = (!empty($visibleUserFields['posts_count']) && $postAuthorPostsCount >= 0)
    || !empty($visibleUserFields['reputation'])
    || (!empty($visibleUserFields['join_date']) && $postAuthorJoined !== '');

$displayDate = function_exists('format_date_role')
    ? format_date_role($postCreatedAt, 'date_time')
    : substr($postCreatedAt, 0, 16);

$authorProfileUrl = (function_exists('route') && $postAuthorId > 0)
    ? route('user.profile', ['username' => ($postAuthorName !== '' ? $postAuthorName : 'user'), 'id' => (string)$postAuthorId])
    : '#';

$extraPostbitClasses = [];
$extraPostbitClasses[] = $orientation === 'vertical' ? 'postbit--vertical' : 'postbit--horizontal';
if ($isSolution) {
    $extraPostbitClasses[] = 'postbit--solution';
}
if ($isFirstPost) {
    $extraPostbitClasses[] = 'postbit--first-post';
}
$postbitClassAttr = implode(' ', $extraPostbitClasses);
?>
<article class="postbit <?= $postbitClassAttr ?>" id="post-<?= $postId ?>" data-post-id="<?= $postId ?>">
    <div class="postbit__header">
        <div class="postbit__header-user">
            <?php if (!empty($visibleUserFields['avatar'])): ?>
                <div class="postbit__avatar-wrap" data-user-card-hover data-user-id="<?= $postAuthorId ?>">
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
                    <?php if (!empty($visibleUserFields['online_status']) && $hasVerifiedOnline): ?>
                        <span class="postbit__online-dot <?= $postIsOnline ? 'postbit__online-dot--online' : 'postbit__online-dot--offline' ?>" title="<?= sanitize($postIsOnline ? (string)__('theme.postbit.online') : (string)__('theme.postbit.offline')) ?>"></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="postbit__user-info">
                <div class="postbit__user-main">
                    <?php if (!empty($visibleUserFields['username'])): ?>
                        <a href="<?= sanitize($authorProfileUrl) ?>" class="postbit__username hover:text-primary font-bold" data-user-card-hover data-user-id="<?= $postAuthorId ?>" title="<?= sanitize($postAuthorName) ?>">
                            <?= sanitize($postAuthorName) ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($isThreadOp): ?>
                        <span class="postbit__op-badge" title="<?= sanitize((string)__('theme.thread_view.op_badge')) ?>"><i class="fa-solid fa-crown text-[9px] mr-1" aria-hidden="true"></i><?= sanitize((string)__('theme.thread_view.op_badge')) ?></span>
                    <?php endif; ?>

                    <?php if ($showRoleBadge): ?>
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
                        <?php if ($canEditThis && $postNumber === 1): ?>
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

    <div class="postbit__body-wrap">
        <aside class="postbit__side-panel">
            <?php if (!empty($visibleUserFields['avatar'])): ?>
                <div class="postbit__avatar-frame" data-user-card-hover data-user-id="<?= $postAuthorId ?>">
                    <span class="postbit__avatar-accent postbit__avatar-accent--tl" aria-hidden="true"></span>
                    <span class="postbit__avatar-accent postbit__avatar-accent--br" aria-hidden="true"></span>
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
                    <?php if (!empty($visibleUserFields['online_status']) && $hasVerifiedOnline): ?>
                        <span class="postbit__online-dot <?= $postIsOnline ? 'postbit__online-dot--online' : 'postbit__online-dot--offline' ?>" title="<?= sanitize($postIsOnline ? (string)__('theme.postbit.online') : (string)__('theme.postbit.offline')) ?>"></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="postbit__side-details">
                <?php if (!empty($visibleUserFields['username'])): ?>
                    <div class="postbit__side-name-wrap">
                        <a href="<?= sanitize($authorProfileUrl) ?>" class="postbit__username postbit__side-username hover:text-primary" data-user-card-hover data-user-id="<?= $postAuthorId ?>" title="<?= sanitize($postAuthorName) ?>">
                            <?= sanitize($postAuthorName) ?>
                        </a>
                        <?php if ($isThreadOp): ?>
                            <span class="postbit__op-badge" title="<?= sanitize((string)__('theme.thread_view.op_badge')) ?>"><i class="fa-solid fa-crown text-[9px] mr-1" aria-hidden="true"></i><?= sanitize((string)__('theme.thread_view.op_badge')) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($showRoleBadge): ?>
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

            <?php if ($hasExtraStats || !empty($postAuthorStats)): ?>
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
        </aside>

        <div class="postbit__side-divider <?= !empty($visibleUserFields['avatar']) ? 'postbit__side-divider--with-avatar' : '' ?>" aria-hidden="true"></div>

        <div class="postbit__content-wrap">
            <div class="postbit__message">
                <?= $renderedContent ?>
            </div>

            <?php if ($postAttachmentsHtml !== ''): ?>
                <div class="postbit__attachments"><?= $postAttachmentsHtml ?></div>
            <?php endif; ?>

            <?php if ($signatureVisible && $postSignature !== ''): ?>
                <div class="postbit__signature-wrap">
                    <div class="postbit__signature" id="signature-<?= $postId ?>">
                        <?= nl2br(sanitize($postSignature)) ?>
                    </div>
                    <?php if (mb_strlen($postSignature) > 120 || substr_count($postSignature, "\n") >= 3): ?>
                        <button type="button" class="postbit__signature-toggle" data-action="toggle-signature" data-target="signature-<?= $postId ?>" aria-expanded="false">
                            <span class="signature-toggle-text"><?= sanitize((string)__('threads.expand_signature')) ?></span>
                            <i class="fa-solid fa-chevron-down text-[10px] ml-1" aria-hidden="true"></i>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="postbit__actions-bar">
                <?php if (!empty($visibleActions['reactions']) && $postId > 0): ?>
                    <div class="postbit__reactions">
                        <?php
                        $postReactions = $reactions[$postId] ?? ['total' => 0, 'reactions' => []];
                        $activeReactionMap = [];
                        foreach ($postReactions['reactions'] ?? [] as $r) {
                            if (!empty($r['reacted_by_me'])) {
                                $activeReactionMap[$r['type']] = true;
                            }
                        }
                        $availableTypes = [
                            'like' => [
                                'icon' => 'fa-solid fa-thumbs-up',
                                'color' => 'text-blue-400',
                                'label' => __('reactions.types.like')
                            ],
                            'love' => [
                                'icon' => 'fa-solid fa-heart',
                                'color' => 'text-rose-500',
                                'label' => __('reactions.types.love')
                            ],
                            'insightful' => [
                                'icon' => 'fa-solid fa-lightbulb',
                                'color' => 'text-amber-400',
                                'label' => __('reactions.types.insightful')
                            ],
                            'funny' => [
                                'icon' => 'fa-solid fa-face-laugh-squint',
                                'color' => 'text-yellow-400',
                                'label' => __('reactions.types.funny')
                            ],
                        ];
                        ?>
                        <?php foreach ($availableTypes as $typeKey => $typeItem): ?>
                            <?php
                            $count = 0;
                            foreach ($postReactions['reactions'] ?? [] as $r) {
                                if ($r['type'] === $typeKey) {
                                    $count = (int)$r['count'];
                                    break;
                                }
                            }
                            $isActive = isset($activeReactionMap[$typeKey]);
                            $endpoint = route_path('api.v1.put.posts.id.reactions.type', ['id' => $postId, 'type' => $typeKey]);
                            ?>
                            <button type="button"
                                class="reaction-btn <?= $isActive ? 'reaction-btn--active' : '' ?>"
                                data-endpoint="<?= sanitize($endpoint) ?>"
                                data-post-id="<?= $postId ?>"
                                data-reaction-type="<?= sanitize($typeKey) ?>"
                                data-active="<?= $isActive ? 'true' : 'false' ?>"
                                data-csrf="<?= sanitize(csrf_token()) ?>"
                                title="<?= sanitize($typeItem['label']) ?>"
                                aria-label="<?= sanitize($typeItem['label']) ?>">
                                <span class="reaction-btn__icon <?= $typeItem['color'] ?>" aria-hidden="true">
                                    <i class="<?= $typeItem['icon'] ?>"></i>
                                </span>
                                <span class="reaction-btn__count count"><?= $count > 0 ? $count : '' ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>

                <div class="postbit__actions-group">
                    <?php if (isset($thread) && $currentUserId === (int)($thread->user_id ?? 0) && !$isSolution && $currentUserId !== $postAuthorId && !$isLocked && $postId > 0): ?>
                        <?php $solutionUrl = route('posts.accept_solution', ['threadId' => (int)$thread->id, 'postId' => $postId]); ?>
                        <form action="<?= sanitize($solutionUrl) ?>" method="POST" class="postbit__action-form" data-confirm="<?= sanitize(__('theme.postbit.solution_confirm')) ?>" data-swal-title="<?= sanitize(__('theme.postbit.solution_confirm_title')) ?>" data-swal-confirm-btn="<?= sanitize(__('theme.postbit.solution_confirm_btn')) ?>" data-swal-cancel-btn="<?= sanitize(__('admin.common.cancel')) ?>" data-swal-type="question" <?= confirmation_dataset($solutionUrl) ?>>
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm btn--primary">
                                <i class="fa-solid fa-check mr-1" aria-hidden="true"></i><?= sanitize(__('theme.postbit.mark_solution')) ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if (!$isLocked && !empty($visibleActions['quote']) && $postId > 0): ?>
                        <?php if ($canReply): ?>
                            <button type="button" class="btn btn--ghost btn--sm" data-action="quote" data-author="<?= sanitize($postAuthorName) ?>" data-content="<?= sanitize((string)$postContent) ?>">
                                <i class="fa-solid fa-quote-left mr-1" aria-hidden="true"></i><?= sanitize(__('theme.postbit.quote')) ?>
                            </button>
                        <?php elseif ($isGuest): ?>
                            <button type="button" class="btn btn--ghost btn--sm" data-action="quote" data-guest-action="login" data-login-url="<?= sanitize($loginUrl) ?>" data-author="<?= sanitize($postAuthorName) ?>" data-content="<?= sanitize((string)$postContent) ?>" title="<?= sanitize((string)__('threads.guest_reply_notice')) ?>">
                                <i class="fa-solid fa-quote-left mr-1" aria-hidden="true"></i><?= sanitize(__('theme.postbit.quote')) ?>
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (!$isLocked && !empty($visibleActions['reply'])): ?>
                        <?php if ($canReply): ?>
                            <a href="#reply-editor" class="btn btn--ghost btn--sm">
                                <i class="fa-solid fa-reply mr-1" aria-hidden="true"></i><?= sanitize(__('theme.postbit.reply')) ?>
                            </a>
                        <?php elseif ($isGuest): ?>
                            <a href="<?= sanitize($loginUrl) ?>" class="btn btn--ghost btn--sm">
                                <i class="fa-solid fa-reply mr-1" aria-hidden="true"></i><?= sanitize(__('theme.postbit.reply')) ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</article>
