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
<?php
$lines = $logLines ?? [];
$totalLines = count($lines);
$errorCount = count(array_filter($lines, fn($l) => str_contains(strtolower((string)$l), 'error') || str_contains(strtolower((string)$l), 'fatal')));
$warningCount = count(array_filter($lines, fn($l) => str_contains(strtolower((string)$l), 'warning') || str_contains(strtolower((string)$l), 'notice')));
?>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-xl bg-dark-surface border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-brand-600/15 border border-brand-600/30 flex items-center justify-center text-brand-400 text-xl font-bold">
                <i class="fa-solid fa-file-lines"></i>
            </div>
            <div>
                <span class="block text-2xl font-extrabold text-white leading-tight"><?= $totalLines ?></span>
                <span class="text-xs text-dark-muted font-medium"><?= htmlspecialchars(__('admin.modules.logs.total_lines'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
        <div class="p-4 rounded-xl bg-dark-surface border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-rose-500/15 border border-rose-500/30 flex items-center justify-center text-rose-400 text-xl font-bold">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <span class="block text-2xl font-extrabold text-white leading-tight"><?= $errorCount ?></span>
                <span class="text-xs text-dark-muted font-medium"><?= htmlspecialchars(__('admin.modules.logs.critical_errors'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
        <div class="p-4 rounded-xl bg-dark-surface border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-amber-400 text-xl font-bold">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
            <div>
                <span class="block text-2xl font-extrabold text-white leading-tight"><?= $warningCount ?></span>
                <span class="text-xs text-dark-muted font-medium"><?= htmlspecialchars(__('admin.modules.logs.warnings'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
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
