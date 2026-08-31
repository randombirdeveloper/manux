<?php

declare(strict_types=1);

$verifyUrl = route('2fa.verify');
?>

<div class="max-w-md mx-auto my-10 space-y-6">
    <div class="bg-dark-surface border border-dark-border rounded-2xl p-8 shadow-xl">
        <div class="text-center mb-6">
            <div class="w-14 h-14 rounded-2xl bg-brand-600/10 border border-brand-600/20 text-brand-500 flex items-center justify-center text-2xl mx-auto mb-3">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h2 class="text-xl font-bold text-white m-0"><?= htmlspecialchars(__('plugins.two_factor.setup_title'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('plugins.two_factor.setup_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="bg-dark-bg p-4 rounded-xl border border-dark-border text-center space-y-2 mb-6">
            <p class="text-[11px] font-bold text-dark-muted uppercase tracking-wider m-0"><?= htmlspecialchars(__('plugins.two_factor.secret_key'), ENT_QUOTES, 'UTF-8') ?></p>
            <p class="font-mono text-base font-bold text-brand-400 m-0 tracking-widest"><?= htmlspecialchars($secret, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="mb-6">
            <p class="text-xs font-bold text-dark-muted uppercase tracking-wider mb-2"><?= htmlspecialchars(__('plugins.two_factor.recovery_codes'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="grid grid-cols-2 gap-2 bg-dark-bg p-3 rounded-xl border border-dark-border">
                <?php foreach ($recoveryCodes ?? [] as $code): ?>
                    <span class="font-mono text-xs text-center text-dark-text py-1 bg-dark-surface rounded border border-dark-border/60"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
            </div>
            <p class="text-[11px] text-rose-400/80 m-0 mt-2"><?= htmlspecialchars(__('plugins.two_factor.recovery_codes_warning'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <form action="<?= $verifyUrl ?>" method="POST" class="space-y-4">
            <div>
                <label for="two-factor-code" class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                    <?= htmlspecialchars(__('plugins.two_factor.enter_code'), ENT_QUOTES, 'UTF-8') ?>
                </label>
                <input type="text" name="code" id="two-factor-code" required maxlength="6" pattern="[0-9]{6}" placeholder="123456" class="w-full bg-dark-bg border border-dark-border text-white text-center font-mono text-lg tracking-widest rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors">
            </div>

            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3 rounded-xl transition-all cursor-pointer border-0 shadow-md shadow-brand-600/30">
                <?= htmlspecialchars(__('plugins.two_factor.confirm_and_activate'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </form>
    </div>
</div>
