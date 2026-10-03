<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('theme_postbit_js')
    ->enqueue('theme_thread_sidebar_js')
    ->enqueue('theme_code_highlight_js')
    ->enqueue('poll_css')
    ->enqueue('poll_js');

if (\App\Plugins\SpoilerPlugin\SpoilerPlugin::isAttached()) {
    \App\View\Theme\StyleLoader::getInstance()->enqueue('spoiler_css')->enqueue('spoiler_js');
}

$postbitOrientation = (string)($postbitOrientation ?? 'vertical');
$postbitOrientation = in_array($postbitOrientation, ['horizontal', 'vertical'], true) ? $postbitOrientation : 'vertical';
$displayPosts = $posts ?? [];
if (empty($displayPosts) && isset($thread) && ($pagination['page'] ?? 1) === 1) {
    $displayPosts = [(object)[
        'id' => 0,
        'thread_id' => $thread->id,
        'user_id' => $thread->user_id,
        'author_name' => $thread->author_name ?? $thread->username ?? __('threads.anonymous_author'),
        'author_avatar' => $thread->author_avatar ?? $thread->avatar ?? '',
        'content' => $thread->content,
        'created_at' => $thread->created_at,
        'is_solution' => false,
    ]];
}

$solutionPost = $solutionPost ?? null;
if ($solutionPost === null) {
    foreach ($displayPosts as $p) {
        if (!empty($p->is_solution) || (is_array($p) && !empty($p['is_solution']))) {
            $solutionPost = $p;
            break;
        }
    }
}
if ($solutionPost !== null) {
    if (is_object($thread)) {
        $thread->is_solved = true;
    } elseif (is_array($thread)) {
        $thread['is_solved'] = true;
    }
}

$threadId = (int)($thread->id ?? 0);
$threadUrl = thread_url($thread);

$componentSlots = [
    'thread' => $thread,
    'category' => $category ?? null,
    'posts' => $displayPosts,
    'solutionPost' => $solutionPost,
    'solutionJumpUrl' => $solutionJumpUrl ?? null,
    'postbitOrientation' => $postbitOrientation,
    'totalReplies' => $totalReplies ?? count($displayPosts),
    'reactions' => $reactions ?? [],
    'aiSummary' => $aiSummary ?? null,
    'aiEnabled' => $aiEnabled ?? false,
    'title' => $thread->title ?? '',
    'threadUrl' => $threadUrl,
    'replyAvailability' => $replyAvailability ?? [],
    'postsPermissions' => $postsPermissions ?? [],
    'pagination' => $pagination ?? [],
    'postbitConfig' => $postbitConfig ?? [],
    'postbitPreferenceKey' => $postbitPreferenceKey ?? '',
    'lastReadPostId' => $lastReadPostId ?? null,
    'jumpToUnreadUrl' => $jumpToUnreadUrl ?? null,
    'isThreadDetail' => true,
    'similarTopics' => $similarTopics ?? null,
];

$breadcrumbComp = new \App\View\Components\Forum\BreadcrumbComponent();
$threadHeaderComp = new \App\View\Components\Forum\ThreadHeaderComponent();
$postListComp = new \App\View\Components\Forum\PostListComponent();
$replyEditorComp = new \App\View\Components\Forum\ReplyEditorComponent();
$forumStatsComp = new \App\View\Components\Forum\ForumStatsComponent();
$threadSidebarComp = new \App\View\Components\Forum\ThreadSidebarComponent();
?>
<div class="site-container py-6 max-w-[1440px] mx-auto w-full px-4 sm:px-6 lg:px-8 thread-page-shell">
    <div class="thread-detail-stream w-full flex flex-col gap-6" data-live-thread="<?= $threadId ?>" data-presence-url="<?= sanitize(route('api.v1.post.threads.id.presence', ['id' => $threadId]), 'url') ?>" data-typing-url="<?= sanitize(route('api.v1.post.threads.id.typing', ['id' => $threadId]), 'url') ?>">
        <div class="thread-detail__breadcrumb w-full">
            <?= $breadcrumbComp->render([], $componentSlots) ?>
        </div>

        <div class="thread-view-grid">
            <div class="thread-detail__header w-full">
                <?= $threadHeaderComp->render(['show_badges' => true, 'show_actions' => true, 'show_search' => true], $componentSlots) ?>
            </div>

            <aside class="thread-view__sidebar" id="thread-topic-info-container">
                <?= $threadSidebarComp->render([], $componentSlots) ?>
            </aside>

            <main class="thread-view__main">
                <?php if (!empty($aiEnabled) && !empty($aiSummary)): ?>
                    <div class="ai-summary-card card p-5 rounded-2xl border border-white/10 bg-surface-elevated">
                        <div class="ai-summary-card__header flex items-center gap-2 text-primary text-sm font-semibold mb-2">
                            <i class="fa-solid fa-robot" aria-hidden="true"></i>
                            <span><?= sanitize((string)__('threads.ai_summary_title')) ?></span>
                        </div>
                        <div class="ai-summary-card__body text-sm text-muted leading-relaxed">
                            <?= nl2br(sanitize((string)($aiSummary->summary ?? ''))) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?= render_slot('thread.detail.before_posts', ['thread' => $thread, 'thread_id' => $threadId]) ?>

                <div class="thread-detail__posts w-full">
                    <?= $postListComp->render(['postbit_orientation' => $postbitOrientation], array_merge($componentSlots, ['hide_postbit_switch' => true])) ?>
                </div>

                <div class="thread-detail__reply w-full">
                    <?= $replyEditorComp->render(['show_preview' => true, 'show_attachments' => true], $componentSlots) ?>
                </div>
            </main>
        </div>
    </div>
</div>

<div class="site-container pb-6 mx-auto w-full">
    <div class="thread-detail__stats w-full">
        <?= $forumStatsComp->render(['scope' => 'global', 'compact' => true], $componentSlots) ?>
    </div>
</div>

<?= render_slot('thread.detail.modals', ['thread' => $thread, 'thread_id' => $threadId]) ?>
