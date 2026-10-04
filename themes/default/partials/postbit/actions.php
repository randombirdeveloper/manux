<?php

declare(strict_types=1);

?>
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
