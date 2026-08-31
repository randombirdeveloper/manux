<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-file-waveform text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.logs.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div>
            <a href="<?= route('admin.logs.download') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-brand-600 hover:bg-brand-500 text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-download"></i>
                <span><?= htmlspecialchars(__('admin.modules.logs.download'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="glass-panel p-4 rounded-2xl border border-dark-border bg-dark-bg/60">
        <?php if (empty($logLines)): ?>
            <div class="text-center py-12 text-dark-muted">
                <i class="fa-solid fa-check-circle text-4xl mb-3 text-emerald-500/40"></i>
                <p><?= htmlspecialchars(__('admin.modules.logs.empty'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php else: ?>
            <div class="font-mono text-xs text-dark-muted space-y-1 max-h-[650px] overflow-y-auto p-3 bg-black/40 rounded-xl">
                <?php foreach ($logLines as $line): ?>
                    <div class="py-1 border-b border-dark-border/30 last:border-0 hover:text-white transition-colors">
                        <?= htmlspecialchars((string)$line, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
