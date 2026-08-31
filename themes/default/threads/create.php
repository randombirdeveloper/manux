<?php

declare(strict_types=1);

?>
<div class="card extracted-style-058e06396358">
    <h2><?= htmlspecialchars(__('messages.create_thread'), ENT_QUOTES, 'UTF-8') ?></h2>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger extracted-style-a75c96facf57">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <form action="<?= function_exists('route') ? route('threads.store') : '/threads/create' ?>" method="POST">
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-988ac3223afb"><?= htmlspecialchars(__('messages.title'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="text" name="title" required class="extracted-style-9a40adacf846">
        </div>
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-988ac3223afb"><?= htmlspecialchars(__('admin.modules.categories.title'), ENT_QUOTES, 'UTF-8') ?></label>
            <select name="category_id" class="extracted-style-9a40adacf846">
                <?php foreach ($categories ?? [] as $category): ?>
                    <option value="<?= $category->id ?>"><?= htmlspecialchars($category->name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-988ac3223afb"><?= htmlspecialchars(__('messages.content'), ENT_QUOTES, 'UTF-8') ?></label>
            <textarea name="content" rows="8" required class="extracted-style-9a40adacf846"></textarea>
        </div>
        <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('thread_form_seo') ?>
        <button type="submit" class="btn extracted-style-ed041c798b6a"><?= htmlspecialchars(__('messages.submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
</div>
