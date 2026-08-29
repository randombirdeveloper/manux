<?php

declare(strict_types=1);

?>
<div class="card extracted-style-145dd3f06d6e">
    <div class="extracted-style-af483040a60a">
        <div class="extracted-style-7ae09e82568d">
            <?= htmlspecialchars(mb_strtoupper(mb_substr((string)($user->username ?? __('messages.user_profile')), 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div>
            <h2 class="extracted-style-ddc71f1e2e33"><?= htmlspecialchars($user->username ?? __('messages.user_profile')) ?></h2>
            <p class="extracted-style-735b93538639"><?= htmlspecialchars($user->email ?? '') ?></p>
            <span class="badge extracted-style-7ff0105f823e"><?= htmlspecialchars(__('admin.modules.members.role'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($user->role ?? __('messages.default_member_role')) ?></span>
        </div>
    </div>

    <div class="extracted-style-8b6b19cac26c">
        <h3><?= htmlspecialchars(__('messages.recent_threads'), ENT_QUOTES, 'UTF-8') ?></h3>
        <?php if (empty($threads)): ?>
            <p class="extracted-style-3321ecde3a46"><?= htmlspecialchars(__('messages.no_threads_found'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($threads as $thread): ?>
                <div class="extracted-style-f7698bc1b6d7">
                    <a href="<?= function_exists('route') ? route('threads.show', ['id' => $thread->id]) : "/threads/{$thread->id}" ?>" class="extracted-style-4a14da4abd14">
                        <?= htmlspecialchars($thread->title) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
