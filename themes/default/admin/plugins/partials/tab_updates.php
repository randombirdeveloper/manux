<?php

declare(strict_types=1);

$updates = $availableUpdates ?? [];
$advisories = $securityAdvisories ?? [];
?>

<div class="space-y-8">
    <div class="admin-panel p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-dark-border/60">
            <div>
                <h2 class="text-base font-bold text-white"><?= sanitize(__('admin.modules.plugins.tab_updates')) ?></h2>
                <p class="text-xs text-dark-muted mt-1">
                    <?= !empty($updates)
                        ? sanitize(__('admin.modules.plugins.updates_available_count', ['count' => (string)count($updates)]))
                        : sanitize(__('admin.modules.plugins.no_updates_available')) ?>
                </p>
            </div>
            <form action="<?= route('admin.plugins.check_updates') ?>" method="POST" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--secondary text-xs">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span><?= sanitize(__('admin.modules.plugins.check_updates')) ?></span>
                </button>
            </form>
        </div>

        <?php if (empty($updates)): ?>
            <div class="py-12 text-center text-dark-muted">
                <i class="fa-solid fa-circle-check text-4xl mb-3 text-emerald-500/40"></i>
                <p class="text-sm font-medium text-white"><?= sanitize(__('admin.modules.plugins.no_updates_available')) ?></p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-dark-border/40 mt-4">
                <?php foreach ($updates as $upd): ?>
                    <?php
                    $slug = (string)($upd['slug'] ?? '');
                    $name = (string)($upd['name'] ?? $slug);
                    $currentVer = (string)($upd['current_version'] ?? '1.0.0');
                    $latestVer = (string)($upd['latest_version'] ?? '1.0.0');
                    $updateUrl = route('admin.plugins.marketplace_update');
                    ?>
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center text-sm">
                                <i class="fa-solid fa-arrow-up-from-bracket"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-white text-sm"><?= sanitize($name) ?></h3>
                                <div class="flex items-center gap-2 text-xs text-dark-muted mt-0.5">
                                    <span class="font-mono bg-dark-bg px-2 py-0.5 rounded border border-dark-border"><?= sanitize('v' . $currentVer) ?></span>
                                    <i class="fa-solid fa-arrow-right text-[10px] text-dark-border"></i>
                                    <span class="font-mono bg-emerald-500/15 text-emerald-400 px-2 py-0.5 rounded border border-emerald-500/30"><?= sanitize('v' . $latestVer) ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <form action="<?= $updateUrl ?>" method="POST" class="inline"
                                  data-confirm="<?= sanitize(__('admin.modules.plugins.update_now') . ': ' . $name . ' (v' . $latestVer . ')') ?>"
                                  <?= confirmation_dataset($updateUrl, 'POST') ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="slug" value="<?= sanitize($slug) ?>">
                                <input type="hidden" name="target_version" value="<?= sanitize($latestVer) ?>">
                                <button type="submit" class="admin-btn admin-btn--primary px-3 py-1.5 text-xs font-semibold">
                                    <i class="fa-solid fa-arrow-up-from-bracket"></i>
                                    <span><?= sanitize(__('admin.modules.plugins.update_now')) ?></span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($advisories)): ?>
        <div class="admin-panel p-6 border-rose-500/30">
            <h2 class="text-base font-bold text-rose-400 flex items-center gap-2 mb-4">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= sanitize(__('admin.modules.plugins.security_advisories')) ?></span>
            </h2>
            <div class="space-y-3">
                <?php foreach ($advisories as $adv): ?>
                    <div class="p-4 rounded-lg bg-rose-500/10 border border-rose-500/20 text-xs">
                        <div class="flex items-center justify-between gap-2 font-bold text-white mb-1">
                            <span><?= sanitize((string)($adv['title'] ?? '')) ?></span>
                            <span class="px-2 py-0.5 rounded uppercase font-bold text-[10px] bg-rose-500/20 text-rose-400 border border-rose-500/30">
                                <?= sanitize((string)($adv['severity'] ?? 'medium')) ?>
                            </span>
                        </div>
                        <p class="text-dark-muted mb-2"><?= sanitize((string)($adv['description'] ?? '')) ?></p>
                        <div class="font-mono text-[11px] text-dark-muted">
                            <?= sanitize(__('admin.modules.plugins.advisory_versions', [
                                'affected' => (string)($adv['affected_versions'] ?? '*'),
                                'patched' => (string)($adv['patched_versions'] ?? 'Latest'),
                            ])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
