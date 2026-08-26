<div class="card">
    <h2><?= __('messages.forum_discussions') ?></h2>
    <?php if (empty($threads)): ?>
        <p><?= __('messages.no_threads_found') ?></p>
    <?php else: ?>
        <?php foreach ($threads as $thread): ?>
            <div style="border-bottom: 1px solid #334155; padding: 1rem 0;">
                <h3 style="margin: 0 0 0.5rem 0;">
                    <a href="<?= htmlspecialchars(function_exists('route') ? route('thread_show', ['id' => $thread->id]) : site_url('/thread/' . $thread->id)) ?>" style="color: #38bdf8; text-decoration: none;">
                        <?= htmlspecialchars($thread->title) ?>
                    </a>
                </h3>
                <span class="badge"><?= __('messages.views') ?>: <?= $thread->views ?></span>
                <span class="badge"><?= htmlspecialchars($thread->created_at) ?></span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
