<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6 max-w-4xl mx-auto">
    <div class="bg-dark-surface p-6 rounded-xl border border-dark-border">
        <h2 class="text-lg font-bold text-white mb-6"><?= sanitize(__('moderation.edit_thread')) ?>: <?= sanitize($thread->title) ?></h2>
        <form method="POST" action="<?= route('moderation.threads.edit', ['id' => $thread->id]) ?>" class="space-y-4">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5"><?= sanitize(__('moderation.title')) ?></label>
                <div class="input-icon-wrapper">
                    <i class="fa-solid fa-heading input-icon-lead"></i>
                    <input type="text" name="title" value="<?= sanitize($thread->title) ?>" class="input-with-icon w-full bg-dark-card border border-dark-border rounded-lg px-4 py-2.5 text-white text-sm focus:border-indigo-500 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5"><?= sanitize(__('moderation.prefix')) ?></label>
                <div class="input-icon-wrapper">
                    <i class="fa-solid fa-tag input-icon-lead"></i>
                    <select name="prefix_id" class="input-with-icon w-full bg-dark-card border border-dark-border rounded-lg px-4 py-2.5 text-white text-sm focus:border-indigo-500 focus:outline-none">
                        <option value=""><?= sanitize(__('moderation.no_prefix')) ?></option>
                        <?php foreach ($prefixes ?? [] as $pref): ?>
                            <option value="<?= (int)$pref->id ?>" <?= (int)($thread->prefix_id ?? 0) === (int)$pref->id ? 'selected' : '' ?>>
                                <?= sanitize($pref->name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5"><?= sanitize(__('moderation.content')) ?></label>
                <?= (new \App\View\Components\Forum\RichEditorComponent())->render([
                    'name' => 'content',
                    'id' => 'modThreadContent',
                    'value' => (string)($thread->content ?? ''),
                    'min_height' => '200px',
                ]) ?>
            </div>
            <div class="flex items-center gap-3 p-4 bg-dark-card rounded-lg border border-dark-border">
                <input type="checkbox" name="is_adult" id="is_adult" value="1" <?= !empty($adultContent?->is_adult) ? 'checked' : '' ?> class="rounded bg-dark-surface border-dark-border text-rose-600 focus:ring-0 w-4 h-4">
                <label for="is_adult" class="text-sm font-medium text-slate-200 cursor-pointer">
                    <?= sanitize(__('moderation.adult_only')) ?>
                </label>
            </div>
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-dark-border">
                <a href="<?= route('moderation.threads') ?>" class="px-4 py-2 bg-dark-card border border-dark-border text-slate-300 hover:text-white rounded-lg text-sm font-medium transition">
                    <?= sanitize(__('moderation.cancel')) ?>
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition">
                    <?= sanitize(__('moderation.save')) ?>
                </button>
            </div>
        </form>
    </div>

    <div class="bg-dark-surface p-6 rounded-xl border border-dark-border">
        <h2 class="text-lg font-bold text-white mb-6"><?= sanitize(__('moderation.move_thread')) ?></h2>
        <form method="POST" action="<?= route('moderation.threads.move', ['id' => $thread->id]) ?>" class="space-y-4">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5"><?= sanitize(__('moderation.target_category')) ?></label>
                <div class="input-icon-wrapper">
                    <i class="fa-solid fa-folder input-icon-lead"></i>
                    <select name="target_category_id" class="input-with-icon w-full bg-dark-card border border-dark-border rounded-lg px-4 py-2.5 text-white text-sm focus:border-indigo-500 focus:outline-none" required>
                        <?php foreach ($categories ?? [] as $cat): ?>
                            <option value="<?= (int)$cat->id ?>" <?= (int)$thread->category_id === (int)$cat->id ? 'selected' : '' ?>>
                                <?= sanitize(localized_value($cat->name)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5"><?= sanitize(__('moderation.prefix')) ?></label>
                <div class="input-icon-wrapper">
                    <i class="fa-solid fa-tag input-icon-lead"></i>
                    <select name="prefix_id" class="input-with-icon w-full bg-dark-card border border-dark-border rounded-lg px-4 py-2.5 text-white text-sm focus:border-indigo-500 focus:outline-none">
                        <option value=""><?= sanitize(__('moderation.no_prefix')) ?></option>
                        <?php foreach ($prefixes ?? [] as $pref): ?>
                            <option value="<?= (int)$pref->id ?>" <?= (int)($thread->prefix_id ?? 0) === (int)$pref->id ? 'selected' : '' ?>>
                                <?= sanitize($pref->name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-dark-border">
                <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-medium transition">
                    <?= sanitize(__('moderation.move_thread')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
