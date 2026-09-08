<?php

declare(strict_types=1);

use App\Events\Hook;

if (!isset($post)) {
    return;
}

$isObj = is_object($post);
$postId = (int)($isObj ? ($post->id ?? 0) : ($post['id'] ?? 0));
$postAuthorId = (int)($isObj ? ($post->user_id ?? 0) : ($post['user_id'] ?? 0));
$postAuthorName = (string)($isObj
    ? ($post->author_name ?? ($post->username ?? ''))
    : ($post['author_name'] ?? ($post['username'] ?? '')));
if ($postAuthorName === '') {
    $postAuthorName = (string)__('admin.common.admin_user');
}
$postAuthorAvatar = (string)($isObj
    ? ($post->author_avatar ?? ($post->avatar ?? ''))
    : ($post['author_avatar'] ?? ($post['avatar'] ?? '')));
$postAuthorRole = (string)($isObj ? ($post->role_name ?? '') : ($post['role_name'] ?? ''));
if ($postAuthorRole === '') {
    $postAuthorRole = (string)__('admin.nav.members');
}
$postAuthorTitle = (string)($isObj ? ($post->custom_title ?? '') : ($post['custom_title'] ?? ''));
$postAuthorPostsCount = (int)($isObj ? ($post->author_posts_count ?? 1) : ($post['author_posts_count'] ?? 1));
$postAuthorJoined = (string)($isObj ? ($post->author_joined ?? '') : ($post['author_joined'] ?? ''));
$postAuthorRep = (int)($isObj ? ($post->author_reputation ?? 0) : ($post['author_reputation'] ?? 0));
$postIsOnline = !empty($isObj ? ($post->is_online ?? false) : ($post['is_online'] ?? false));
$postCreatedAt = (string)($isObj ? ($post->created_at ?? '') : ($post['created_at'] ?? ''));
$postNumber = (int)($postIndex ?? 1);
$isSolution = !empty($isObj ? ($post->is_solution ?? false) : ($post['is_solution'] ?? false));
$postContent = (string)($isObj ? ($post->content ?? '') : ($post['content'] ?? ''));
$postSignature = (string)($isObj ? ($post->signature ?? '') : ($post['signature'] ?? ''));

$currentUserId = current_user_id() ?? 0;
$currentUserRoleId = (int)($_SESSION['role_id'] ?? 2);
$currentUserRep = (int)($_SESSION['reputation'] ?? 0);

if ($postAuthorId > 0 && isset($authorsMap[$postAuthorId]) && $authorsMap[$postAuthorId]) {
    $authorObj = $authorsMap[$postAuthorId];
    if ($postAuthorName === (string)__('admin.common.admin_user') || $postAuthorName === '') {
        $postAuthorName = (string)($authorObj->username ?? $postAuthorName);
    }
    if ($postAuthorAvatar === '') {
        $postAuthorAvatar = (string)($authorObj->avatar ?? '');
    }
    if ($postAuthorRole === (string)__('admin.nav.members')) {
        $postAuthorRole = (string)($authorObj->role_name ?? ($authorObj->role ?? __('admin.nav.members')));
    }
    if ($postAuthorJoined === '') {
        $postAuthorJoined = (string)($authorObj->created_at ?? '');
    }
    if ($postAuthorRep === 0) {
        $postAuthorRep = (int)($authorObj->reputation ?? 0);
    }
}

$filteredContent = class_exists(Hook::class)
    ? Hook::applyFilters('post.content.filter', $postContent, ['viewer_reputation' => $currentUserRep, 'viewer_role_id' => $currentUserRoleId])
    : $postContent;

$formatter = new \App\View\Editor\MarkdownEditorFormatter();
$renderedContent = $formatter->render((string)$filteredContent);

$postAttachmentsHtml = function_exists('render_slot') ? render_slot('post.attachments', ['post_id' => $postId]) : '';

$orientation = (string)($postbitOrientation ?? 'horizontal');
$authorInitials = mb_strtoupper(mb_substr($postAuthorName !== '' ? $postAuthorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
?>
<article class="postbit <?= $orientation === 'vertical' ? 'postbit--vertical' : 'postbit--horizontal' ?> <?= $isSolution ? 'postbit--solution' : '' ?>" id="post-<?= $postId ?>" data-post-id="<?= $postId ?>">
    <div class="postbit__header">
        <div class="postbit__header-meta">
            <span class="postbit__number">#<?= $postNumber ?></span>
            <time datetime="<?= htmlspecialchars($postCreatedAt) ?>"><?= htmlspecialchars($postCreatedAt) ?></time>
            <?php if ($isSolution): ?>
                <span class="badge badge--success">
                    <i class="fa-solid fa-check mr-1"></i><?= htmlspecialchars(__('threads.solution_badge')) ?>
                </span>
            <?php endif; ?>
        </div>
        <div>
            <a href="#post-<?= $postId ?>" class="text-dim hover:text-white" aria-label="<?= htmlspecialchars((string)__('threads.link_to_post')) ?>" title="<?= htmlspecialchars((string)__('threads.link_to_post')) ?>">
                <i class="fa-solid fa-link text-xs"></i>
            </a>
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
            <div class="postbit__avatar-wrap">
                <a href="<?= htmlspecialchars($authorProfileUrl) ?>" class="block">
                    <?php if ($postAuthorAvatar !== ''): ?>
                        <img src="<?= htmlspecialchars($postAuthorAvatar) ?>" alt="<?= htmlspecialchars($postAuthorName) ?>" class="postbit__avatar" />
                    <?php else: ?>
                        <div class="postbit__avatar-fallback"><?= htmlspecialchars($authorInitials) ?></div>
                    <?php endif; ?>
                </a>
                <span class="postbit__online-dot <?= $postIsOnline ? 'postbit__online-dot--online' : 'postbit__online-dot--offline' ?>" title="<?= htmlspecialchars($postIsOnline ? __('theme.postbit.online') : __('theme.postbit.offline')) ?>"></span>
            </div>

            <div class="postbit__user-details">
                <a href="<?= htmlspecialchars($authorProfileUrl) ?>" class="postbit__username hover:text-primary">
                    <?= htmlspecialchars($postAuthorName) ?>
                </a>
                <span class="postbit__user-badge"><?= htmlspecialchars($postAuthorRole) ?></span>
                <?php if ($postAuthorTitle !== ''): ?>
                    <span class="postbit__user-title"><?= htmlspecialchars($postAuthorTitle) ?></span>
                <?php endif; ?>
            </div>

            <div class="postbit__stats-list">
                <div class="postbit__stat-row">
                    <span class="postbit__stat-label"><?= htmlspecialchars(__('theme.postbit.posts')) ?>:</span>
                    <span class="postbit__stat-value"><?= $postAuthorPostsCount ?></span>
                </div>
                <div class="postbit__stat-row">
                    <span class="postbit__stat-label"><?= htmlspecialchars(__('theme.postbit.reputation')) ?>:</span>
                    <span class="postbit__stat-value"><?= $postAuthorRep ?></span>
                </div>
                <?php if ($postAuthorJoined !== ''): ?>
                    <div class="postbit__stat-row">
                        <span class="postbit__stat-label"><?= htmlspecialchars(__('theme.postbit.joined')) ?>:</span>
                        <span class="postbit__stat-value"><?= htmlspecialchars(substr($postAuthorJoined, 0, 10)) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="postbit__content-wrap">
            <div class="postbit__message">
                <?= $renderedContent ?>
            </div>

            <?php if ($postAttachmentsHtml !== ''): ?>
                <div class="mt-4"><?= $postAttachmentsHtml ?></div>
            <?php endif; ?>

            <?php if ($postSignature !== ''): ?>
                <div class="postbit__signature">
                    <?= nl2br(htmlspecialchars($postSignature)) ?>
                </div>
            <?php endif; ?>

            <div class="postbit__actions-bar">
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
                        'like' => ['emoji' => '👍', 'label' => __('reactions.types.like')],
                        'love' => ['emoji' => '❤️', 'label' => __('reactions.types.love')],
                        'insightful' => ['emoji' => '💡', 'label' => __('reactions.types.insightful')],
                        'funny' => ['emoji' => '😄', 'label' => __('reactions.types.funny')],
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
                            <span><?= $typeItem['emoji'] ?></span>
                            <span class="count"><?= $count > 0 ? $count : '' ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="postbit__actions-group">
                    <?php if (isset($thread) && $currentUserId === (int)($thread->user_id ?? 0) && !$isSolution && $currentUserId !== $postAuthorId): ?>
                        <?php $solutionUrl = route('posts.accept_solution', ['threadId' => (int)$thread->id, 'postId' => $postId]); ?>
                        <form action="<?= htmlspecialchars($solutionUrl) ?>" method="POST" class="inline m-0" data-confirm="<?= htmlspecialchars(__('threads.solution_confirm')) ?>" <?= confirmation_dataset($solutionUrl) ?>>
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm btn--primary">
                                <i class="fa-solid fa-check mr-1"></i><?= htmlspecialchars(__('threads.solution_mark')) ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <button type="button" class="btn btn--ghost btn--sm" data-action="quote" data-author="<?= htmlspecialchars($postAuthorName) ?>" data-content="<?= htmlspecialchars((string)$filteredContent) ?>">
                        <i class="fa-solid fa-quote-left mr-1"></i><?= htmlspecialchars(__('threads.quote')) ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</article>
