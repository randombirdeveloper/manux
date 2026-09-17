<?php

declare(strict_types=1);

?>
<div class="profile-visitors-widget bg-dark-surface p-4 rounded-xl border border-dark-border">
    <h3 class="text-sm font-bold text-white mb-3 flex items-center gap-2">
        <i class="fa-solid fa-users text-indigo-400"></i>
        <span><?= sanitize(__('visitors.title')) ?></span>
    </h3>
    <?php if (empty($visitors)): ?>
        <p class="text-xs text-slate-400"><?= sanitize(__('visitors.empty')) ?></p>
    <?php else: ?>
        <div class="grid grid-cols-4 gap-2">
            <?php foreach ($visitors as $v): ?>
                <a href="/u/<?= sanitize($v['username']) ?>" class="block text-center group" title="<?= sanitize($v['username']) ?>">
                    <div class="w-10 h-10 mx-auto rounded-full bg-dark-card border border-dark-border overflow-hidden flex items-center justify-center text-xs text-white group-hover:border-indigo-500 transition">
                        <?php if (!empty($v['avatar'])): ?>
                            <img src="<?= sanitize($v['avatar']) ?>" alt="<?= sanitize($v['username']) ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span><?= sanitize(mb_substr((string)$v['username'], 0, 1)) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="text-2xs text-slate-300 truncate block mt-1"><?= sanitize($v['username']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
