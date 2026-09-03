<?php

declare(strict_types=1);

?>
<?php foreach ($threads as $thread): ?>
    <div class="card card--hoverable p-4 flex justify--between items--center">
        <div>
            <h3 class="text-lg mb-1">
                <a href="<?= htmlspecialchars(route('threads.show', ['id' => $thread->id]), ENT_QUOTES, 'UTF-8') ?>" class="text-primary"><?= htmlspecialchars((string)$thread->title, ENT_QUOTES, 'UTF-8') ?></a>
            </h3>
            <span class="text-xs text-dim"><?= htmlspecialchars((string)$thread->created_at, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <span class="badge badge--primary"><?= htmlspecialchars(__('components.forum.views'), ENT_QUOTES, 'UTF-8') ?>: <?= (int)$thread->views ?></span>
    </div>
<?php endforeach; ?>
<?php if ($hasMore): ?>
    <div class="py-3 text-center text-xs text-muted"
         hx-get="<?= htmlspecialchars(route('forum.index') . '?page=' . ((int)$page + 1), ENT_QUOTES, 'UTF-8') ?>"
         hx-trigger="revealed"
         hx-swap="outerHTML"
         hx-indicator="this"
         aria-live="polite">
        <span class="htmx-indicator"><?= htmlspecialchars(__('messages.loading'), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>
