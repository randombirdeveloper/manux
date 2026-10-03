<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6 max-w-3xl mx-auto">
    <div class="bg-dark-surface p-6 rounded-xl border border-dark-border">
        <h2 class="text-lg font-bold text-white mb-6"><?= sanitize(__('moderation.edit_post')) ?> #<?= (int)$post->id ?></h2>
        <?php if ($thread): ?>
            <p class="text-sm text-slate-400 mb-4"><?= sanitize(__('moderation.threads')) ?>: <span class="text-white font-medium"><?= sanitize($thread->title) ?></span></p>
        <?php endif; ?>
        <form method="POST" action="<?= sanitize(route('moderation.posts.edit', ['id' => $post->id]), 'url') ?>" class="space-y-4">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5"><?= sanitize(__('moderation.content')) ?></label>
                <?= (new \App\View\Components\Forum\RichEditorComponent())->render([
                    'name' => 'content',
                    'id' => 'modPostContent',
                    'value' => (string)($post->content ?? ''),
                    'min_height' => '200px',
                ]) ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5"><?= sanitize(__('moderation.reason')) ?></label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-comment-dots"></i></span>
                    <input type="text" name="edit_reason" placeholder="<?= sanitize(__('moderation.moderator_edit')) ?>" class="w-full bg-dark-card border border-dark-border rounded-lg px-4 py-2.5 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-dark-border">
                <a href="<?= route('moderation.posts') ?>" class="px-4 py-2 bg-dark-card border border-dark-border text-slate-300 hover:text-white rounded-lg text-sm font-medium transition">
                    <?= sanitize(__('moderation.cancel')) ?>
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition">
                    <?= sanitize(__('moderation.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
