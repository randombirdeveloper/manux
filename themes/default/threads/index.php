<?php

declare(strict_types=1);

?>
<div class="card">
    <h2><?= htmlspecialchars(__('messages.forum_discussions'), ENT_QUOTES, 'UTF-8') ?></h2>
    <?php if (empty($threads)): ?>
        <p><?= htmlspecialchars(__('messages.no_threads_found'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <?php foreach ($threads as $thread): ?>
            <div class="extracted-style-ecec27930918">
                <h3 class="extracted-style-f248f18e07be">
                    <a href="<?= htmlspecialchars(function_exists('route') ? route('threads.show', ['id' => $thread->id]) : site_url('/thread/' . $thread->id)) ?>" class="extracted-style-18c30798c218">
                        <?= htmlspecialchars($thread->title) ?>
                    </a>
                </h3>
                <span class="badge"><?= htmlspecialchars(__('messages.views'), ENT_QUOTES, 'UTF-8') ?>: <?= $thread->views ?></span>
                <span class="badge"><?= htmlspecialchars($thread->created_at) ?></span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
