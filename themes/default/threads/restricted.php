<?php

declare(strict_types=1);

?>
<div class="max-w-xl mx-auto py-12 px-4">
    <div class="bg-dark-surface rounded-2xl border border-dark-border p-8 text-center shadow-xl">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-2xl mb-4 font-bold border border-rose-500/20">
            18+
        </div>
        <h1 class="text-xl font-bold text-white mb-2"><?= sanitize(__('adult_content.restricted_title')) ?></h1>
        <p class="text-sm text-slate-300 mb-6">
            <?php if (($reason ?? '') === \App\Domain\Enums\RestrictionReason::GUEST->value): ?>
                <?= sanitize(__('adult_content.guest_notice')) ?>
            <?php elseif (($reason ?? '') === \App\Domain\Enums\RestrictionReason::BIRTHDAY_MISSING->value): ?>
                <?= sanitize(__('adult_content.birthday_missing_notice')) ?>
            <?php elseif (($reason ?? '') === \App\Domain\Enums\RestrictionReason::UNDERAGE->value): ?>
                <?= sanitize(__('adult_content.underage_notice')) ?>
            <?php else: ?>
                <?= sanitize(__('adult_content.generic_notice')) ?>
            <?php endif; ?>
        </p>

        <div class="flex items-center justify-center gap-3">
            <?php if (($reason ?? '') === \App\Domain\Enums\RestrictionReason::GUEST->value): ?>
                <a href="<?= sanitize(route('login'), 'url') ?>" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition">
                    <?= sanitize(__('auth.login_submit')) ?>
                </a>
            <?php elseif (($reason ?? '') === \App\Domain\Enums\RestrictionReason::BIRTHDAY_MISSING->value): ?>
                <a href="<?= sanitize(route('user.settings.index'), 'url') ?>" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition">
                    <?= sanitize(__('adult_content.update_birthday_action')) ?>
                </a>
            <?php endif; ?>
            <a href="<?= sanitize(route('forum.index'), 'url') ?>" class="px-5 py-2.5 bg-dark-card border border-dark-border hover:bg-dark-hover text-white text-sm font-medium rounded-xl transition">
                <?= sanitize(__('theme.breadcrumbs.home')) ?>
            </a>
        </div>
    </div>
</div>
