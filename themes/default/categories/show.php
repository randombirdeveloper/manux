<?php

declare(strict_types=1);

?>
<div class="card">
    <h2><?= htmlspecialchars($category->name ?? __('messages.default_category')) ?></h2>
    <?php if (!empty($category->description)): ?>
        <p class="extracted-style-c274ba87bccd"><?= htmlspecialchars($category->description) ?></p>
    <?php endif; ?>

    <h3><?= htmlspecialchars(__('messages.threads'), ENT_QUOTES, 'UTF-8') ?></h3>
    <?php if (empty($threads)): ?>
        <p><?= htmlspecialchars(__('messages.no_threads_found'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <?php foreach ($threads as $thread): ?>
            <div class="extracted-style-ecec27930918">
                <h4 class="extracted-style-f248f18e07be">
                    <a href="<?= function_exists('route') ? route('threads.show', ['id' => $thread->id]) : "/threads/{$thread->id}" ?>" class="extracted-style-18c30798c218">
                        <?= htmlspecialchars($thread->title) ?>
                    </a>
                </h4>
                <span class="badge extracted-style-b578c1182f5d"><?= htmlspecialchars($thread->created_at) ?></span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
