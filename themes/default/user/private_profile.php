<?php

declare(strict_types=1);

?>
<div class="max-w-2xl mx-auto py-12 px-4">
    <div class="bg-dark-surface rounded-2xl border border-dark-border p-8 text-center shadow-xl">
        <div class="w-24 h-24 mx-auto rounded-full bg-dark-card border-2 border-dark-border overflow-hidden flex items-center justify-center text-3xl font-bold text-white shadow-inner mb-4">
            <?php if (!empty($user->avatar)): ?>
                <img src="<?= sanitize(\App\Core\UploadPathConfig::getAvatarUrl($user->avatar)) ?>" alt="<?= sanitize($user->username) ?>" class="w-full h-full object-cover">
            <?php else: ?>
                <span><?= sanitize(mb_substr((string)$user->username, 0, 1)) ?></span>
            <?php endif; ?>
        </div>
        <h1 class="text-2xl font-bold text-white"><?= sanitize($user->username) ?></h1>
        <?php if (!empty($user->custom_title)): ?>
            <p class="text-xs text-indigo-400 mt-1 font-medium"><?= sanitize($user->custom_title) ?></p>
        <?php endif; ?>

        <div class="my-8 py-6 border-y border-dark-border/60 flex flex-col items-center justify-center gap-3">
            <div class="w-12 h-12 rounded-full bg-amber-500/10 text-amber-400 flex items-center justify-center text-xl">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h2 class="text-lg font-semibold text-slate-200"><?= sanitize(__('privacy.profile_private')) ?></h2>
            <p class="text-sm text-slate-400 max-w-sm"><?= sanitize(__('privacy.profile_private_desc')) ?></p>
        </div>

        <a href="<?= sanitize(route('home')) ?>" class="inline-flex items-center gap-2 px-5 py-2.5 bg-dark-card border border-dark-border hover:bg-dark-hover text-white text-sm font-medium rounded-xl transition">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= sanitize(__('privacy.return_to_home')) ?></span>
        </a>
    </div>
</div>
