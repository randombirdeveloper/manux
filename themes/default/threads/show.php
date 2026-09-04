<?php

declare(strict_types=1);

use App\Events\Hook;

$filteredThreadContent = class_exists(Hook::class)
    ? Hook::applyFilters('post.content.filter', $thread->content, ['viewer_reputation' => $_SESSION['reputation'] ?? 0, 'viewer_role_id' => $_SESSION['role_id'] ?? 2])
    : $thread->content;

$threadAttachmentsHtml = render_slot('thread.attachments', ['thread_id' => (int)($thread->id ?? 0)]);
?>
<div class="space-y-6 max-w-4xl mx-auto" data-live-thread="<?= (int)($thread->id ?? 0) ?>">
    <div class="flex items-center gap-3" data-live-presence aria-live="polite"></div>
    <?php if (($aiSummary ?? null) instanceof \App\Plugins\AiAssistantPlugin\Entities\AiSummary): ?>
        <section class="card p-6 border border-violet-500/40 bg-violet-500/10" aria-label="<?= htmlspecialchars(__('plugins.ai_assistant.summary_title'), ENT_QUOTES, 'UTF-8') ?>">
            <h2 class="text-lg font-bold text-violet-300 m-0 mb-3"><?= htmlspecialchars(__('plugins.ai_assistant.summary_title'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="text-sm text-dark-muted leading-relaxed m-0"><?= nl2br(htmlspecialchars($aiSummary->summary, ENT_QUOTES, 'UTF-8')) ?></p>
        </section>
    <?php elseif (($aiEnabled ?? false) && count($posts) >= 50 && (int)($_SESSION['user_id'] ?? 0) > 0): ?>
        <form action="<?= htmlspecialchars(route('threads.summarize', ['id' => $thread->id]), ENT_QUOTES, 'UTF-8') ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn bg-violet-600 hover:bg-violet-700 text-white text-xs px-4 py-2 rounded-lg"><?= htmlspecialchars(__('plugins.ai_assistant.summarize'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    <?php endif; ?>
    <div class="card extracted-style-002dc26c478b p-6">
        <div class="flex items-center gap-3 flex-wrap mb-2">
            <?php if (!empty($thread->prefix_id)): ?>
                <span class="badge px-3 py-1 rounded-md text-xs font-bold bg-brand-600/20 text-brand-400 border border-brand-500/30">
                    <i class="fa-solid fa-tag mr-1"></i><?= htmlspecialchars((string)($thread->prefix_name ?? ('Prefix #' . $thread->prefix_id))) ?>
                </span>
            <?php endif; ?>
            <h1 class="text-2xl font-bold text-white m-0"><?= htmlspecialchars($thread->title) ?></h1>
        </div>

        <div class="extracted-style-1e348ef34618 flex items-center gap-3 text-xs text-dark-muted mb-4 border-b border-dark-border/60 pb-3">
            <span class="badge extracted-style-df45b62f7859 bg-dark-bg px-2.5 py-1 rounded-md border border-dark-border"><?= htmlspecialchars(__('messages.created'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($thread->created_at) ?></span>
            <span class="badge extracted-style-1972862e937e bg-dark-bg px-2.5 py-1 rounded-md border border-dark-border"><?= htmlspecialchars(__('messages.views'), ENT_QUOTES, 'UTF-8') ?>: <?= $thread->views ?></span>
            <?php if (!empty($thread->is_locked)): ?>
                <span class="badge bg-amber-500/10 text-amber-400 border border-amber-500/20 px-2.5 py-1 rounded-md font-semibold"><i class="fa-solid fa-lock mr-1"></i><?= htmlspecialchars(__('admin.common.locked'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="extracted-style-61b5c0746693 text-sm text-dark-muted leading-relaxed">
            <?= nl2br((string)$filteredThreadContent) ?>
        </div>

        <?php if ($threadAttachmentsHtml !== ''): ?>
            <?= $threadAttachmentsHtml ?>
        <?php endif; ?>
    </div>

    <div class="card extracted-style-002dc26c478b p-6 space-y-4">
        <h3 class="text-lg font-bold text-white border-b border-dark-border/60 pb-3 m-0">
            <?= htmlspecialchars(__('messages.replies'), ENT_QUOTES, 'UTF-8') ?> (<?= count($posts) ?>)
        </h3>
        <?php if (empty($posts)): ?>
            <p class="extracted-style-ec53afb161ad text-xs text-dark-muted"><?= htmlspecialchars(__('messages.no_replies_yet'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($posts as $post): ?>
                    <?php
                    $filteredPostContent = class_exists(Hook::class)
                        ? Hook::applyFilters('post.content.filter', $post->content, ['viewer_reputation' => $_SESSION['reputation'] ?? 0, 'viewer_role_id' => $_SESSION['role_id'] ?? 2])
                        : $post->content;
                    $postAttachmentsHtml = render_slot('post.attachments', ['post_id' => (int)($post->id ?? 0)]);
                    ?>
                    <div class="extracted-style-ecec27930918 p-4 rounded-xl <?= $post->is_solution ? 'bg-emerald-500/10 border border-emerald-500/40' : 'bg-dark-surface border border-dark-border/60' ?> space-y-2" data-post-id="<?= (int)($post->id ?? 0) ?>">
                        <?php if ($post->is_solution): ?>
                            <span class="badge px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">✓ <?= htmlspecialchars(__('threads.solution_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <div class="text-sm text-dark-muted leading-relaxed">
                            <?= nl2br((string)$filteredPostContent) ?>
                        </div>
                        <?php if ($postAttachmentsHtml !== ''): ?>
                            <?= $postAttachmentsHtml ?>
                        <?php endif; ?>
                        <div class="text-[11px] text-dark-muted font-mono pt-2 border-t border-dark-border/30">
                            <?= htmlspecialchars($post->created_at) ?>
                        </div>
                        <div class="reactions-bar flex flex-wrap items-center gap-1.5 pt-2" data-post-id="<?= (int)($post->id ?? 0) ?>">
                            <?php
                            $pId = (int)($post->id ?? 0);
                            $postReactionSummary = $reactions[$pId] ?? ['total' => 0, 'reactions' => []];
                            $activeTypes = [];
                            foreach ($postReactionSummary['reactions'] ?? [] as $r) {
                                if (!empty($r['reacted_by_me'])) {
                                    $activeTypes[$r['type']] = true;
                                }
                            }
                            $emojiIcons = [
                                'like' => ['emoji' => '👍', 'label' => __('reactions.types.like')],
                                'love' => ['emoji' => '❤️', 'label' => __('reactions.types.love')],
                                'insightful' => ['emoji' => '💡', 'label' => __('reactions.types.insightful')],
                                'funny' => ['emoji' => '😄', 'label' => __('reactions.types.funny')],
                                'celebrate' => ['emoji' => '🎉', 'label' => __('reactions.types.celebrate')],
                                'support' => ['emoji' => '🤝', 'label' => __('reactions.types.support')],
                            ];
                            ?>
                            <?php foreach ($emojiIcons as $type => $item): ?>
                                <?php
                                $count = 0;
                                foreach ($postReactionSummary['reactions'] ?? [] as $r) {
                                    if ($r['type'] === $type) {
                                        $count = (int)$r['count'];
                                        break;
                                    }
                                }
                                $isActive = isset($activeTypes[$type]);
                                $endpoint = "/api/v1/posts/{$pId}/reactions/{$type}";
                                ?>
                                <button type="button"
                                    class="reaction-btn text-xs px-2 py-1 rounded-lg border transition-all flex items-center gap-1 <?= $isActive ? 'bg-brand-500/20 border-brand-500/50 text-brand-300' : 'bg-dark-bg/60 border-dark-border/60 text-dark-muted hover:border-dark-border hover:text-white' ?>"
                                    data-endpoint="<?= htmlspecialchars($endpoint, ENT_QUOTES, 'UTF-8') ?>"
                                    data-post-id="<?= $pId ?>"
                                    data-reaction-type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"
                                    data-type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"
                                    data-active="<?= $isActive ? 'true' : 'false' ?>"
                                    data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
                                    data-swal-title="<?= htmlspecialchars(__('reactions.messages.added'), ENT_QUOTES, 'UTF-8') ?>"
                                    data-swal-error-title="<?= htmlspecialchars(__('reactions.errors.failed'), ENT_QUOTES, 'UTF-8') ?>"
                                    data-swal-icon="success"
                                    aria-label="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>">
                                    <span><?= $item['emoji'] ?></span>
                                    <span class="count text-[11px]"><?= $count > 0 ? $count : '' ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <?php if ((int)($_SESSION['user_id'] ?? 0) === (int)$thread->user_id && !$post->is_solution): ?>
                            <?php $solutionUrl = route('posts.accept_solution', ['threadId' => $thread->id, 'postId' => $post->id]); ?>
                            <form action="<?= htmlspecialchars($solutionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" data-confirm="<?= htmlspecialchars(__('threads.solution_confirm'), ENT_QUOTES, 'UTF-8') ?>" <?= confirmation_dataset($solutionUrl) ?>>
                                <?= csrf_field() ?>
                                <button type="submit" class="btn bg-emerald-600 hover:bg-emerald-700 text-white text-xs px-3 py-2 rounded-lg"><?= htmlspecialchars(__('threads.solution_mark'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($thread->is_locked)): ?>
    <div class="card p-6 space-y-4">
        <h4 class="text-base font-bold text-white m-0"><?= htmlspecialchars(__('messages.leave_reply'), ENT_QUOTES, 'UTF-8') ?></h4>
        <form action="<?= function_exists('route') ? route('posts.store', ['threadId' => $thread->id]) : "/threads/{$thread->id}/reply" ?>" method="POST" class="space-y-4">
            <div class="extracted-style-726cf47beb6f">
                <textarea name="content" rows="4" required placeholder="<?= htmlspecialchars(__('messages.write_your_reply'), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-xl bg-dark-bg border border-dark-border p-3 text-sm text-white focus:border-brand-500 focus:outline-none transition-colors"></textarea>
            </div>
            <button type="submit" class="btn bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-xl transition-all shadow-lg shadow-brand-600/20"><?= htmlspecialchars(__('messages.submit'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    </div>
    <?php endif; ?>
</div>
