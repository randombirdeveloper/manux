<?php

declare(strict_types=1);

?>
<div class="card p-6 space-y-4">
    <h2 class="text-xl font-bold text-white border-b border-dark-border/60 pb-3 m-0"><?= htmlspecialchars(__('messages.forum_discussions'), ENT_QUOTES, 'UTF-8') ?></h2>
    <?php if (empty($threads)): ?>
        <p class="text-xs text-dark-muted"><?= htmlspecialchars(__('messages.no_threads_found'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($threads as $thread): ?>
                <div class="extracted-style-ecec27930918 p-4 rounded-xl bg-dark-surface hover:bg-dark-elevated border border-dark-border/60 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <?php if (!empty($thread->prefix_id)): ?>
                                <span class="badge px-2.5 py-0.5 rounded text-[11px] font-bold bg-brand-600/20 text-brand-400 border border-brand-500/30">
                                    <?= htmlspecialchars((string)($thread->prefix_name ?? ('Prefix #' . $thread->prefix_id))) ?>
                                </span>
                            <?php endif; ?>
                            <h3 class="extracted-style-f248f18e07be text-sm font-semibold m-0">
                                <a href="<?= htmlspecialchars(function_exists('route') ? route('threads.show', ['id' => $thread->id]) : site_url('/thread/' . $thread->id)) ?>" class="extracted-style-18c30798c218 text-white hover:text-brand-400 no-underline transition-colors">
                                    <?= htmlspecialchars($thread->title) ?>
                                </a>
                            </h3>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-dark-muted font-mono whitespace-nowrap">
                        <span class="badge px-2 py-0.5 rounded bg-dark-bg border border-dark-border text-[11px]"><?= htmlspecialchars(__('messages.views'), ENT_QUOTES, 'UTF-8') ?>: <?= $thread->views ?></span>
                        <span class="badge px-2 py-0.5 rounded bg-dark-bg border border-dark-border text-[11px]"><?= htmlspecialchars($thread->created_at) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
