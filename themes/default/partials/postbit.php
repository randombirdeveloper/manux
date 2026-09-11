<?php

declare(strict_types=1);

use App\Events\Hook;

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
if ($postAuthorRole === '') {
    $postAuthorRole = (string)__('components.navbar.members');
}
$postAuthorTitle = (string)($isObj ? ($post->custom_title ?? '') : ($post['custom_title'] ?? ''));
$postAuthorPostsCount = (int)($isObj ? ($post->author_posts_count ?? 0) : ($post['author_posts_count'] ?? 0));
$postAuthorJoined = (string)($isObj ? ($post->author_joined ?? '') : ($post['author_joined'] ?? ''));
$postAuthorRep = (int)($isObj ? ($post->author_reputation ?? 0) : ($post['author_reputation'] ?? 0));
$hasVerifiedOnline = $isObj ? isset($post->is_online) : isset($post['is_online']);
$postIsOnline = !empty($isObj ? ($post->is_online ?? false) : ($post['is_online'] ?? false));
$postCreatedAt = (string)($isObj ? ($post->created_at ?? '') : ($post['created_at'] ?? ''));
$postNumber = (int)($postIndex ?? 1);
$isSolution = !empty($isObj ? ($post->is_solution ?? false) : ($post['is_solution'] ?? false));
$postContent = (string)($isObj ? ($post->content ?? '') : ($post['content'] ?? ''));
$postSignature = (string)($isObj ? ($post->signature ?? '') : ($post['signature'] ?? ''));

$currentUserId = current_user_id() ?? 0;
$currentUserRoleId = (int)($_SESSION['role_id'] ?? 2);
$currentUserRep = (int)($_SESSION['reputation'] ?? 0);
$isAuthor = $currentUserId > 0 && $currentUserId === $postAuthorId;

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

if ($postAuthorId > 0 && isset($authorsMap[$postAuthorId]) && $authorsMap[$postAuthorId]) {
    $authorObj = $authorsMap[$postAuthorId];
    if ($postAuthorName === $anonFallback || $postAuthorName === '') {
        $postAuthorName = (string)($authorObj->username ?? $postAuthorName);
    }
    if ($postAuthorAvatar === '') {
        $postAuthorAvatar = (string)($authorObj->avatar ?? '');
    }
    if ($postAuthorRole === (string)__('components.navbar.members')) {
        $postAuthorRole = (string)($authorObj->role_name ?? ($authorObj->role ?? __('components.navbar.members')));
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

$isLocked = !empty($thread->is_locked);
$replyAvail = $replyAvailability ?? [];
$isGuest = !empty($replyAvail['is_guest']) || ($currentUserId <= 0);
$canReply = !empty($replyAvail['can_reply']) || (empty($replyAvail) && !$isLocked && $currentUserId > 0);
$threadIdVal = isset($thread) && is_object($thread) ? (int)$thread->id : (int)($post->thread_id ?? 0);
$threadUrl = function_exists('route') ? route('threads.show', ['id' => $threadIdVal]) : "/threads/{$threadIdVal}";
$loginUrl = (string)($replyAvail['login_url'] ?? ((function_exists('route') ? route('login') : '/login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));

$postsPerms = $postsPermissions ?? [];
$canManageThreads = !empty($postsPerms['can_manage_threads']);
$canDeleteAnyPost = !empty($postsPerms['can_delete_any_post']);
$canEditOwnPost = !empty($postsPerms['can_edit_own_post']) || ($currentUserId > 0);
$canDeleteOwnPost = !empty($postsPerms['can_delete_own_post']) || ($currentUserId > 0);

$canEditThis = !empty($visibleActions['edit']) && (($isAuthor && $canEditOwnPost && !$isLocked) || $canManageThreads) && $postId > 0 && isset($thread) && is_object($thread);
$canDeleteThis = !empty($visibleActions['delete']) && (($isAuthor && $canDeleteOwnPost && !$isLocked) || $canDeleteAnyPost) && $postId > 0 && $postNumber > 1;
$canReportThis = !empty($visibleActions['report']) && $currentUserId > 0 && !$isAuthor && $postId > 0;
$hasPostMenu = $canEditThis || $canDeleteThis || $canReportThis;

$filteredContent = class_exists(Hook::class)
    ? Hook::applyFilters('post.content.filter', $postContent, ['viewer_reputation' => $currentUserRep, 'viewer_role_id' => $currentUserRoleId])
    : $postContent;

$formatter = new \App\View\Editor\MarkdownEditorFormatter();
$renderedContent = $formatter->render((string)$filteredContent);

$postAttachmentsHtml = function_exists('render_slot') ? render_slot('post.attachments', ['post_id' => $postId]) : '';

$orientation = (string)($postbitOrientation ?? 'horizontal');
$authorInitials = mb_strtoupper(mb_substr($postAuthorName !== '' ? $postAuthorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$paletteIndex = abs(crc32((string)$postAuthorId)) % 6;

$hasExtraStats = (!empty($visibleUserFields['posts_count']) && $postAuthorPostsCount > 0)
    || !empty($visibleUserFields['reputation'])
    || (!empty($visibleUserFields['join_date']) && $postAuthorJoined !== '');

$displayDate = substr($postCreatedAt, 0, 16);
if ($postCreatedAt !== '') {
    $timeVal = strtotime($postCreatedAt);
    if ($timeVal !== false) {
        $locale = function_exists('current_locale') ? current_locale() : ($_SESSION['locale'] ?? 'tr');
        $d = (int)date('j', $timeVal);
        $m = (int)date('n', $timeVal);
        $y = date('Y', $timeVal);
        $hm = date('H:i', $timeVal);
        $trM = [1 => 'Oca', 2 => 'Şub', 3 => 'Mar', 4 => 'Nis', 5 => 'May', 6 => 'Haz', 7 => 'Tem', 8 => 'Ağu', 9 => 'Eyl', 10 => 'Eki', 11 => 'Kas', 12 => 'Ara'];
        $enM = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];
        $deM = [1 => 'Jan', 2 => 'Feb', 3 => 'Mär', 4 => 'Apr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Dez'];
        $monthStr = match ($locale) {
            'en' => $enM[$m] ?? (string)$m,
            'de' => $deM[$m] ?? (string)$m,
            default => $trM[$m] ?? (string)$m,
        };
        $displayDate = "{$d} {$monthStr} {$y} {$hm}";
    }
}
?>
<article class="postbit <?= $orientation === 'vertical' ? 'postbit--vertical' : 'postbit--horizontal' ?> <?= $isSolution ? 'postbit--solution' : '' ?>" id="post-<?= $postId ?>" data-post-id="<?= $postId ?>">
    <div class="postbit__header">
        <div class="postbit__header-meta">
            <span class="postbit__number">#<?= $postNumber ?></span>
            <time datetime="<?= htmlspecialchars($postCreatedAt) ?>"><?= htmlspecialchars($displayDate) ?></time>
            <?php if (!empty($lastReadPostId) && $postId > (int)$lastReadPostId): ?>
                <span class="badge badge--primary text-[10px]">
                    <i class="fa-solid fa-sparkles mr-1" aria-hidden="true"></i><?= htmlspecialchars((string)__('theme.read_position.new_posts')) ?>
                </span>
            <?php endif; ?>
            <?php if ($isSolution): ?>
                <span class="badge badge--success">
                    <i class="fa-solid fa-check mr-1" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.solution')) ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="postbit__header-actions">
            <a href="#post-<?= $postId ?>" class="postbit__permalink" aria-label="<?= htmlspecialchars((string)__('threads.link_to_post')) ?>" title="<?= htmlspecialchars((string)__('threads.link_to_post')) ?>">
                <i class="fa-solid fa-link text-xs" aria-hidden="true"></i>
            </a>

            <?php if ($hasPostMenu): ?>
                <div class="dropdown postbit__menu-dropdown">
                    <button type="button" class="btn btn--ghost btn--icon btn--xs dropdown-toggle" aria-expanded="false" aria-haspopup="true" aria-label="<?= htmlspecialchars((string)__('threads.more_actions')) ?>" title="<?= htmlspecialchars((string)__('threads.more_actions')) ?>">
                        <i class="fa-solid fa-ellipsis text-xs" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu--right text-xs">
                        <?php if ($canEditThis && $postNumber === 1): ?>
                            <a href="<?= htmlspecialchars(route('threads.edit', ['id' => $thread->id])) ?>" class="dropdown-item">
                                <i class="fa-solid fa-pen-to-square mr-1.5" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.edit')) ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($canDeleteThis): ?>
                            <button type="button" class="dropdown-item dropdown-item--danger w-full text-left" data-action="delete-post" data-post-id="<?= $postId ?>" data-confirm="<?= htmlspecialchars(__('theme.postbit.delete_confirm')) ?>">
                                <i class="fa-solid fa-trash mr-1.5" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.delete')) ?>
                            </button>
                        <?php endif; ?>
                        <?php if ($canReportThis): ?>
                            <button type="button" class="dropdown-item w-full text-left text-dim" data-report-post="<?= $postId ?>" data-post-id="<?= $postId ?>" aria-label="<?= htmlspecialchars(__('theme.postbit.report')) ?>">
                                <i class="fa-solid fa-flag mr-1.5" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.report')) ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="postbit__body-wrap">
        <div class="postbit__user">
            <?php
            $authorIdentifier = $postAuthorName !== '' ? $postAuthorName : (string)$postAuthorId;
            $authorProfileUrl = function_exists('route')
                ? route('user.profile', ['username' => $authorIdentifier, 'id' => $authorIdentifier])
                : url('/u/' . rawurlencode($authorIdentifier));
            ?>
            <?php if (!empty($visibleUserFields['avatar'])): ?>
                <div class="postbit__avatar-wrap" data-user-card-hover data-user-id="<?= $postAuthorId ?>">
                    <a href="<?= htmlspecialchars($authorProfileUrl) ?>" class="block">
                        <?php if ($postAuthorAvatar !== ''): ?>
                            <img src="<?= htmlspecialchars($postAuthorAvatar) ?>" alt="<?= htmlspecialchars($postAuthorName) ?>" class="postbit__avatar" />
                        <?php else: ?>
                            <div class="postbit__avatar-fallback postbit__avatar-fallback--palette-<?= $paletteIndex ?>"><?= htmlspecialchars($authorInitials) ?></div>
                        <?php endif; ?>
                    </a>
                    <?php if (!empty($visibleUserFields['online_status']) && $hasVerifiedOnline): ?>
                        <span class="postbit__online-dot <?= $postIsOnline ? 'postbit__online-dot--online' : 'postbit__online-dot--offline' ?>" title="<?= htmlspecialchars($postIsOnline ? __('theme.postbit.online') : __('theme.postbit.offline')) ?>"></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="postbit__user-details">
                <?php if (!empty($visibleUserFields['username'])): ?>
                    <a href="<?= htmlspecialchars($authorProfileUrl) ?>" class="postbit__username hover:text-primary font-bold" data-user-card-hover data-user-id="<?= $postAuthorId ?>">
                        <?= htmlspecialchars($postAuthorName) ?>
                    </a>
                <?php endif; ?>
                <?php if (!empty($visibleUserFields['badge'])): ?>
                    <span class="postbit__user-badge"><?= htmlspecialchars($postAuthorRole) ?></span>
                <?php endif; ?>
                <?php if (!empty($visibleUserFields['custom_title']) && $postAuthorTitle !== ''): ?>
                    <span class="postbit__user-title"><?= htmlspecialchars($postAuthorTitle) ?></span>
                <?php endif; ?>
            </div>

            <div class="postbit__user-action">
                <button type="button"
                        class="postbit__member-info-btn"
                        hidden
                        data-user-card-trigger
                        aria-controls="user-hover-card"
                        data-user-id="<?= $postAuthorId ?>"
                        data-username="<?= htmlspecialchars($postAuthorName) ?>"
                        data-avatar="<?= htmlspecialchars(!empty($visibleUserFields['avatar']) ? $postAuthorAvatar : '') ?>"
                        data-role="<?= htmlspecialchars(!empty($visibleUserFields['badge']) ? $postAuthorRole : '') ?>"
                        data-title="<?= htmlspecialchars(!empty($visibleUserFields['custom_title']) ? $postAuthorTitle : '') ?>"
                        data-posts="<?= !empty($visibleUserFields['posts_count']) ? $postAuthorPostsCount : '' ?>"
                        data-reputation="<?= !empty($visibleUserFields['reputation']) ? $postAuthorRep : '' ?>"
                        data-joined="<?= htmlspecialchars(!empty($visibleUserFields['join_date']) ? substr($postAuthorJoined, 0, 10) : '') ?>"
                        data-profile-url="<?= htmlspecialchars($authorProfileUrl) ?>"
                        aria-haspopup="dialog"
                        aria-expanded="false"
                        aria-label="<?= htmlspecialchars((string)__('threads.member_info')) ?>"
                        title="<?= htmlspecialchars((string)__('threads.member_info')) ?>">
                    <i class="fa-solid fa-circle-info text-[11px]" aria-hidden="true"></i>
                    <span><?= htmlspecialchars((string)__('threads.member_info')) ?></span>
                </button>
            </div>
        </div>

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
                        <?= nl2br(htmlspecialchars($postSignature)) ?>
                    </div>
                    <?php if (mb_strlen($postSignature) > 120 || substr_count($postSignature, "\n") >= 3): ?>
                        <button type="button" class="postbit__signature-toggle" data-action="toggle-signature" data-target="signature-<?= $postId ?>" aria-expanded="false">
                            <span class="signature-toggle-text"><?= htmlspecialchars((string)__('threads.expand_signature')) ?></span>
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
                            $endpoint = "/api/v1/posts/{$postId}/reactions/{$typeKey}";
                            ?>
                            <button type="button"
                                class="reaction-btn <?= $isActive ? 'reaction-btn--active' : '' ?>"
                                data-endpoint="<?= htmlspecialchars($endpoint) ?>"
                                data-post-id="<?= $postId ?>"
                                data-reaction-type="<?= htmlspecialchars($typeKey) ?>"
                                data-active="<?= $isActive ? 'true' : 'false' ?>"
                                data-csrf="<?= htmlspecialchars(csrf_token()) ?>"
                                title="<?= htmlspecialchars($typeItem['label']) ?>"
                                aria-label="<?= htmlspecialchars($typeItem['label']) ?>">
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
                        <form action="<?= htmlspecialchars($solutionUrl) ?>" method="POST" class="postbit__action-form" data-confirm="<?= htmlspecialchars(__('theme.postbit.mark_solution')) ?>" <?= confirmation_dataset($solutionUrl) ?>>
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm btn--primary">
                                <i class="fa-solid fa-check mr-1" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.mark_solution')) ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if (!$isLocked && !empty($visibleActions['quote']) && $postId > 0): ?>
                        <?php if ($canReply): ?>
                            <button type="button" class="btn btn--ghost btn--sm" data-action="quote" data-author="<?= htmlspecialchars($postAuthorName) ?>" data-content="<?= htmlspecialchars((string)$filteredContent) ?>">
                                <i class="fa-solid fa-quote-left mr-1" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.quote')) ?>
                            </button>
                        <?php elseif ($isGuest): ?>
                            <a href="<?= htmlspecialchars($loginUrl) ?>" class="btn btn--ghost btn--sm" title="<?= htmlspecialchars((string)__('threads.guest_reply_notice')) ?>">
                                <i class="fa-solid fa-quote-left mr-1" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.quote')) ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (!$isLocked && !empty($visibleActions['reply'])): ?>
                        <?php if ($canReply): ?>
                            <a href="#reply-editor" class="btn btn--ghost btn--sm">
                                <i class="fa-solid fa-reply mr-1" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.reply')) ?>
                            </a>
                        <?php elseif ($isGuest): ?>
                            <a href="<?= htmlspecialchars($loginUrl) ?>" class="btn btn--ghost btn--sm">
                                <i class="fa-solid fa-reply mr-1" aria-hidden="true"></i><?= htmlspecialchars(__('theme.postbit.reply')) ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</article>
