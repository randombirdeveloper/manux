<?php

declare(strict_types=1);

$lines = $logLines ?? [];
$totalLines = count($lines);
$errorCount = count(array_filter($lines, fn ($l) => str_contains(strtolower((string)$l), 'error') || str_contains(strtolower((string)$l), 'fatal')));
$warningCount = count(array_filter($lines, fn ($l) => str_contains(strtolower((string)$l), 'warning') || str_contains(strtolower((string)$l), 'notice')));
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-file-waveform"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.logs.title')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.logs.download') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-download"></i>
                <span><?= sanitize(__('admin.modules.logs.download')) ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.logs.total_lines')) ?></p>
                <h2 class="stat-card__value"><?= $totalLines ?></h2>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-file-lines"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.logs.critical_errors')) ?></p>
                <h2 class="stat-card__value text-rose-400"><?= $errorCount ?></h2>
            </div>
            <div class="stat-card__icon-box bg-rose-500/10 text-rose-400 border-rose-500/20">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.logs.warnings')) ?></p>
                <h2 class="stat-card__value text-amber-400"><?= $warningCount ?></h2>
            </div>
            <div class="stat-card__icon-box bg-amber-500/10 text-amber-400 border-amber-500/20">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
        </div>
    </div>

    <div class="admin-panel">
        <?php if (empty($logLines)): ?>
            <div class="text-center py-12 text-dark-muted">
                <i class="fa-solid fa-check-circle text-4xl mb-3 text-emerald-500/40"></i>
                <p><?= sanitize(__('admin.modules.logs.empty')) ?></p>
            </div>
        <?php else: ?>
            <div class="font-mono text-xs text-dark-muted space-y-1 max-h-[650px] overflow-y-auto p-3 bg-black/40 rounded-xl">
                <?php foreach ($logLines as $line): ?>
                    <div class="py-1 border-b border-dark-border/30 last:border-0 hover:text-white transition-colors">
                        <?= sanitize((string)$line) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
