<?php
declare(strict_types=1);
?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-robot text-brand-500"></i>
                <?= htmlspecialchars(__('plugins.bot_notifier.title'), ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="text-xs text-dark-muted mt-1">
                <?= htmlspecialchars(__('plugins.bot_notifier.description'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <form action="<?= htmlspecialchars(route('admin.bot_notifications.test'), ENT_QUOTES, 'UTF-8') ?>" method="POST" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="px-4 py-2.5 rounded-full text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white hover:border-brand-500/50 transition-all flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-paper-plane text-brand-500"></i>
                    <span><?= htmlspecialchars(__('plugins.bot_notifier.test_sent'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </form>
        </div>
    </div>

    <form action="<?= htmlspecialchars(route('admin.bot_notifications.save'), ENT_QUOTES, 'UTF-8') ?>" method="POST" class="space-y-6">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-dark-surface/60 border border-dark-border/80 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm">
                            <i class="fa-brands fa-discord"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white"><?= htmlspecialchars(__('plugins.bot_notifier.discord_integration'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-[11px] text-dark-muted"><?= htmlspecialchars(__('plugins.bot_notifier.discord_enabled'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="discord_enabled" value="1" class="sr-only peer" <?= !empty($config['discord_enabled']) ? 'checked' : '' ?>>
                        <div class="w-9 h-5 bg-dark-bg peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-600"></div>
                    </label>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-semibold text-dark-muted"><?= htmlspecialchars(__('plugins.bot_notifier.discord_webhook'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="url" name="discord_webhook" value="<?= htmlspecialchars((string)($config['discord_webhook'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.bot_notifier.discord_webhook_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg/80 border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-brand-500 transition-colors">
                </div>
            </div>

            <div class="bg-dark-surface/60 border border-dark-border/80 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center text-sm">
                            <i class="fa-brands fa-telegram"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white"><?= htmlspecialchars(__('plugins.bot_notifier.telegram_integration'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-[11px] text-dark-muted"><?= htmlspecialchars(__('plugins.bot_notifier.telegram_enabled'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="telegram_enabled" value="1" class="sr-only peer" <?= !empty($config['telegram_enabled']) ? 'checked' : '' ?>>
                        <div class="w-9 h-5 bg-dark-bg peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-600"></div>
                    </label>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="text-xs font-semibold text-dark-muted"><?= htmlspecialchars(__('plugins.bot_notifier.telegram_bot_token'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" name="telegram_bot_token" value="<?= htmlspecialchars((string)($config['telegram_bot_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.bot_notifier.telegram_token_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg/80 border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-brand-500 transition-colors">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-dark-muted"><?= htmlspecialchars(__('plugins.bot_notifier.telegram_chat_id'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" name="telegram_chat_id" value="<?= htmlspecialchars((string)($config['telegram_chat_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.bot_notifier.telegram_chat_id_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg/80 border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-brand-500 transition-colors">
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-dark-surface/60 border border-dark-border/80 rounded-2xl p-5 space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400"><?= htmlspecialchars(__('plugins.bot_notifier.trigger_conditions'), ENT_QUOTES, 'UTF-8') ?></h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-center gap-3 p-3 rounded-xl bg-dark-bg/60 border border-dark-border cursor-pointer hover:border-brand-500/40 transition-colors">
                    <input type="checkbox" name="notify_new_topics" value="1" class="rounded border-dark-border text-brand-600 focus:ring-0 bg-dark-surface" <?= !empty($config['notify_new_topics']) ? 'checked' : '' ?>>
                    <span class="text-xs font-medium text-white"><?= htmlspecialchars(__('plugins.bot_notifier.notify_new_topics'), ENT_QUOTES, 'UTF-8') ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl bg-dark-bg/60 border border-dark-border cursor-pointer hover:border-brand-500/40 transition-colors">
                    <input type="checkbox" name="notify_urgent_reports" value="1" class="rounded border-dark-border text-brand-600 focus:ring-0 bg-dark-surface" <?= !empty($config['notify_urgent_reports']) ? 'checked' : '' ?>>
                    <span class="text-xs font-medium text-white"><?= htmlspecialchars(__('plugins.bot_notifier.notify_urgent_reports'), ENT_QUOTES, 'UTF-8') ?></span>
                </label>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-full text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 shadow-lg shadow-brand-600/30 transition-all flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </form>
</div>
