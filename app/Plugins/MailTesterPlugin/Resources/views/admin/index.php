<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-dark-border">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight"><?= htmlspecialchars(__('admin.modules.mail_test.title')) ?></h1>
            <p class="text-xs text-dark-muted mt-1"><?= htmlspecialchars(__('admin.modules.mail_test.smtp_config')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-server text-brand-400"></i>
                <?= htmlspecialchars(__('admin.modules.mail_test.smtp_config')) ?>
            </h3>
            <div class="space-y-3 text-xs">
                <div class="flex justify-between py-1.5 border-b border-dark-border/40">
                    <span class="text-dark-muted"><?= htmlspecialchars(__('admin.modules.mail_test.driver')) ?></span>
                    <span class="font-mono text-white font-semibold"><?= htmlspecialchars((string)($config['driver'] ?? '')) ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-dark-border/40">
                    <span class="text-dark-muted"><?= htmlspecialchars(__('admin.modules.mail_test.host')) ?></span>
                    <span class="font-mono text-white font-semibold"><?= htmlspecialchars((string)($config['host'] ?? '')) ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-dark-border/40">
                    <span class="text-dark-muted"><?= htmlspecialchars(__('admin.modules.mail_test.port')) ?></span>
                    <span class="font-mono text-white font-semibold"><?= htmlspecialchars((string)($config['port'] ?? '')) ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-dark-border/40">
                    <span class="text-dark-muted"><?= htmlspecialchars(__('admin.modules.mail_test.encryption')) ?></span>
                    <span class="font-mono text-white font-semibold"><?= htmlspecialchars((string)($config['encryption'] ?? '')) ?></span>
                </div>
                <div class="flex justify-between py-1.5">
                    <span class="text-dark-muted"><?= htmlspecialchars(__('admin.modules.mail_test.from_address')) ?></span>
                    <span class="font-mono text-brand-400 font-semibold truncate"><?= htmlspecialchars((string)($config['from_address'] ?? '')) ?></span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-paper-plane text-emerald-400"></i>
                <?= htmlspecialchars(__('admin.modules.mail_test.send_test')) ?>
            </h3>
            <form method="POST" action="<?= htmlspecialchars(route('admin.mail_test.send')) ?>" class="space-y-4">
                <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.mail_test.recipient')) ?></label>
                    <input type="email" name="recipient" required placeholder="<?= htmlspecialchars(__('admin.modules.mail_test.recipient')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.mail_test.subject')) ?></label>
                    <input type="text" name="subject" value="<?= htmlspecialchars(__('admin.modules.mail_test.preview_subject')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.mail_test.preview_body')) ?></label>
                    <textarea name="body" rows="3" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all"><?= htmlspecialchars(__('admin.modules.mail_test.preview_body')) ?></textarea>
                </div>
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-5 py-3 rounded-xl transition-all shadow-md shadow-emerald-600/20 cursor-pointer border-0 flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    <?= htmlspecialchars(__('admin.modules.mail_test.send_test')) ?>
                </button>
            </form>
        </div>
    </div>
</div>
