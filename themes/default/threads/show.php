<?php

declare(strict_types=1);

?>
<div class="card extracted-style-002dc26c478b">
    <h1><?= htmlspecialchars($thread->title) ?></h1>
    <div class="extracted-style-1e348ef34618">
        <span class="badge extracted-style-df45b62f7859"><?= htmlspecialchars(__('messages.created'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($thread->created_at) ?></span>
        <span class="badge extracted-style-1972862e937e"><?= htmlspecialchars(__('messages.views'), ENT_QUOTES, 'UTF-8') ?>: <?= $thread->views ?></span>
    </div>
    <div class="extracted-style-61b5c0746693">
        <?= nl2br(htmlspecialchars($thread->content)) ?>
    </div>
</div>

<div class="card extracted-style-002dc26c478b">
    <h3><?= htmlspecialchars(__('messages.replies'), ENT_QUOTES, 'UTF-8') ?> (<?= count($posts) ?>)</h3>
    <?php if (empty($posts)): ?>
        <p class="extracted-style-ec53afb161ad"><?= htmlspecialchars(__('messages.no_replies_yet'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <div class="extracted-style-ecec27930918">
                <p class="extracted-style-6918d2be19e5"><?= nl2br(htmlspecialchars($post->content)) ?></p>
                <small class="extracted-style-3321ecde3a46"><?= htmlspecialchars($post->created_at) ?></small>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card">
    <h4><?= htmlspecialchars(__('messages.leave_reply'), ENT_QUOTES, 'UTF-8') ?></h4>
    <form action="<?= function_exists('route') ? route('posts.store', ['threadId' => $thread->id]) : "/threads/{$thread->id}/reply" ?>" method="POST">
        <div class="extracted-style-726cf47beb6f">
            <textarea name="content" rows="4" required placeholder="<?= htmlspecialchars(__('messages.write_your_reply'), ENT_QUOTES, 'UTF-8') ?>" class="extracted-style-c6e9826022de"></textarea>
        </div>
        <button type="submit" class="btn extracted-style-4cb915c34601"><?= htmlspecialchars(__('messages.submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
</div>
